<?php
namespace SeoWorld\Modules\Analytics;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tracks keywords and stores Google Search Console / Bing Webmaster ranking snapshots.
 */
class KeywordTracker {
    const HISTORY_DAYS = 28;

    public static function init() {
        add_action('seo_world_daily_maintenance', [__CLASS__, 'refresh_all']);
    }

    /**
     * Current tracked keyword rows.
     */
    public static function get_keywords(): array {
        global $wpdb;
        $table = self::table();

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return [];
        }

        $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY keyword ASC", ARRAY_A);
        return is_array($rows) ? $rows : [];
    }

    /**
     * Tracked keywords with 7-day position deltas (negative = moved up).
     */
    public static function get_tracked_keywords(): array {
        $rows = self::get_keywords();
        if (empty($rows)) {
            return [];
        }

        $ids = array_map('intval', array_column($rows, 'id'));
        $history = self::get_history_map($ids);

        foreach ($rows as &$row) {
            $id = (int) $row['id'];
            $google_history = $history[$id]['google'] ?? [];
            $bing_history = $history[$id]['bing'] ?? [];

            $row['google_change_7d'] = self::calculate_change($google_history, $row['google_position'] ?? null);
            $row['bing_change_7d'] = self::calculate_change($bing_history, $row['bing_position'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Add a keyword to the tracker.
     *
     * @return array{success:bool,message:string,id?:int}
     */
    public static function add_keyword(string $keyword, string $source = 'manual'): array {
        global $wpdb;
        $table = self::table();

        $keyword = trim(sanitize_text_field($keyword));
        if ($keyword === '') {
            return ['success' => false, 'message' => __('Please enter a keyword.', 'seo-world')];
        }

        $length = function_exists('mb_strlen') ? mb_strlen($keyword) : strlen($keyword);
        if ($length > 191) {
            return ['success' => false, 'message' => __('Keywords cannot exceed 191 characters.', 'seo-world')];
        }

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return ['success' => false, 'message' => __('Keyword tables are not installed yet. Reload the page.', 'seo-world')];
        }

        $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE keyword = %s LIMIT 1", $keyword));
        if ($existing) {
            return ['success' => false, 'message' => __('This keyword is already being tracked.', 'seo-world')];
        }

        $source = in_array($source, ['manual', 'gsc', 'ai'], true) ? $source : 'manual';

        $inserted = $wpdb->insert(
            $table,
            [
                'keyword'    => $keyword,
                'source'     => $source,
                'created_at' => current_time('mysql'),
            ],
            ['%s', '%s', '%s']
        );

        if ($inserted === false) {
            return ['success' => false, 'message' => __('Could not save the keyword.', 'seo-world')];
        }

        return [
            'success' => true,
            'id'      => (int) $wpdb->insert_id,
            'message' => __('Keyword added to the tracker.', 'seo-world'),
        ];
    }

    /**
     * Remove a keyword and all of its history rows.
     */
    public static function delete_keyword(int $id): bool {
        global $wpdb;

        if ($id <= 0) {
            return false;
        }

        $wpdb->delete(self::history_table(), ['keyword_id' => $id], ['%d']);
        $deleted = $wpdb->delete(self::table(), ['id' => $id], ['%d']);

        return $deleted !== false && $deleted > 0;
    }

    /**
     * Seed the tracker with the cached Search Console top queries.
     *
     * @return array{success:bool,imported:int,skipped:int,message:string}
     */
    public static function import_top_gsc_queries(): array {
        $data = SearchConsoleClient::get_performance_data(false);

        if (!empty($data['is_demo'])) {
            return [
                'success'  => false,
                'imported' => 0,
                'skipped'  => 0,
                'message'  => $data['status_message'] ?? __('Google Search Console is not connected.', 'seo-world'),
            ];
        }

        $queries = $data['top_queries'] ?? [];
        if (empty($queries)) {
            return [
                'success'  => false,
                'imported' => 0,
                'skipped'  => 0,
                'message'  => __('Search Console returned no queries to import.', 'seo-world'),
            ];
        }

        global $wpdb;
        $table = self::table();
        $imported = 0;
        $skipped = 0;

        foreach ($queries as $query) {
            $keyword = trim((string) ($query['query'] ?? ''));
            if ($keyword === '') {
                continue;
            }

            $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE keyword = %s LIMIT 1", $keyword));
            if ($existing) {
                $skipped++;
                continue;
            }

            $inserted = $wpdb->insert(
                $table,
                [
                    'keyword'            => $keyword,
                    'source'             => 'gsc',
                    'google_position'    => (float) ($query['position'] ?? 0),
                    'google_clicks'      => (int) ($query['clicks'] ?? 0),
                    'google_impressions' => (int) ($query['impressions'] ?? 0),
                    'google_ctr'         => (float) ($query['ctr'] ?? 0),
                    'created_at'         => current_time('mysql'),
                    'last_checked'       => current_time('mysql'),
                ],
                ['%s', '%s', '%f', '%d', '%d', '%f', '%s', '%s']
            );

            if ($inserted !== false) {
                $imported++;
                self::upsert_history((int) $wpdb->insert_id, 'google', [
                    'date'        => date('Y-m-d', strtotime('-1 day')),
                    'position'    => (float) ($query['position'] ?? 0),
                    'clicks'      => (int) ($query['clicks'] ?? 0),
                    'impressions' => (int) ($query['impressions'] ?? 0),
                    'ctr'         => (float) ($query['ctr'] ?? 0),
                ]);
            }
        }

        return [
            'success'  => true,
            'imported' => $imported,
            'skipped'  => $skipped,
            'message'  => sprintf(
                __('Imported %1$d queries, skipped %2$d already tracked.', 'seo-world'),
                $imported,
                $skipped
            ),
        ];
    }

    /**
     * Fetch fresh metrics from Google and Bing and store snapshots.
     *
     * @return array{success:bool,updated:int,messages:array}
     */
    public static function refresh_all(): array {
        global $wpdb;

        $keywords = self::get_keywords();
        if (empty($keywords)) {
            return [
                'success'  => true,
                'updated'  => 0,
                'messages' => [__('No tracked keywords yet.', 'seo-world')],
            ];
        }

        $table = self::table();
        $by_lower = [];
        foreach ($keywords as $row) {
            $by_lower[strtolower($row['keyword'])] = $row;
        }

        $messages = [];
        $updated = [];

        $gsc = SearchConsoleClient::get_keyword_metrics(array_column($keywords, 'keyword'));
        if (!empty($gsc['success']) && empty($gsc['is_demo'])) {
            foreach ($gsc['keywords'] as $lower => $payload) {
                if (!isset($by_lower[$lower]) || empty($payload['latest'])) {
                    continue;
                }

                $row = $by_lower[$lower];
                $latest = $payload['latest'];

                $wpdb->update(
                    $table,
                    [
                        'google_position'    => $latest['position'],
                        'google_clicks'      => $latest['clicks'],
                        'google_impressions' => $latest['impressions'],
                        'google_ctr'         => $latest['ctr'],
                        'last_checked'       => current_time('mysql'),
                    ],
                    ['id' => (int) $row['id']],
                    ['%f', '%d', '%d', '%f', '%s'],
                    ['%d']
                );

                foreach (($payload['history'] ?? []) as $metric) {
                    self::upsert_history((int) $row['id'], 'google', $metric);
                }

                $updated[(int) $row['id']] = true;
            }
        } else {
            $messages[] = $gsc['message'] ?? __('Google Search Console refresh failed.', 'seo-world');
        }

        $bing = BingConnector::get_query_stats();
        if (!empty($bing['success'])) {
            $cutoff = date('Y-m-d', strtotime('-' . self::HISTORY_DAYS . ' days'));
            $grouped = [];

            foreach ($bing['rows'] as $row) {
                $lower = strtolower($row['query']);
                if (!isset($by_lower[$lower]) || $row['date'] === '' || $row['date'] < $cutoff) {
                    continue;
                }
                $grouped[$lower][] = $row;
            }

            foreach ($grouped as $lower => $rows) {
                $tracked = $by_lower[$lower];
                usort($rows, function ($a, $b) {
                    return strcmp($b['date'], $a['date']);
                });
                $latest = $rows[0];

                $wpdb->update(
                    $table,
                    [
                        'bing_position'    => $latest['position'],
                        'bing_clicks'      => $latest['clicks'],
                        'bing_impressions' => $latest['impressions'],
                        'last_checked'     => current_time('mysql'),
                    ],
                    ['id' => (int) $tracked['id']],
                    ['%f', '%d', '%d', '%s'],
                    ['%d']
                );

                foreach ($rows as $metric) {
                    self::upsert_history((int) $tracked['id'], 'bing', $metric);
                }

                $updated[(int) $tracked['id']] = true;
            }
        } else {
            $messages[] = $bing['message'] ?? __('Bing Webmaster refresh failed.', 'seo-world');
        }

        self::prune_history();

        if (empty($updated)) {
            $messages[] = __('No ranking data was returned for the tracked keywords.', 'seo-world');
        }

        return [
            'success'  => true,
            'updated'  => count($updated),
            'messages' => $messages,
        ];
    }

    /**
     * Delete history rows past the configured retention window.
     */
    public static function prune_history(): void {
        global $wpdb;

        $days = max(1, (int) Options::get('keyword_tracker_retention_days', 180));
        $cutoff = date('Y-m-d', strtotime('-' . $days . ' days'));

        $wpdb->query($wpdb->prepare(
            'DELETE FROM ' . self::history_table() . ' WHERE captured_at < %s',
            $cutoff
        ));
    }

    /**
     * Insert or replace one daily snapshot.
     */
    private static function upsert_history(int $keyword_id, string $source, array $metric): void {
        global $wpdb;

        $wpdb->replace(
            self::history_table(),
            [
                'keyword_id'  => $keyword_id,
                'source'      => $source,
                'position'    => $metric['position'] ?? null,
                'clicks'      => (int) ($metric['clicks'] ?? 0),
                'impressions' => (int) ($metric['impressions'] ?? 0),
                'ctr'         => (float) ($metric['ctr'] ?? 0),
                'captured_at' => (string) ($metric['date'] ?? ''),
            ],
            ['%d', '%s', '%f', '%d', '%d', '%f', '%s']
        );
    }

    /**
     * Load recent position history grouped by keyword id and source.
     *
     * @param int[] $keyword_ids
     * @return array<int,array<string,array<string,float>>>
     */
    private static function get_history_map(array $keyword_ids): array {
        global $wpdb;

        if (empty($keyword_ids)) {
            return [];
        }

        $table = self::history_table();
        $placeholders = implode(',', array_fill(0, count($keyword_ids), '%d'));
        $since = date('Y-m-d', strtotime('-30 days'));

        $args = array_merge($keyword_ids, [$since]);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT keyword_id, source, captured_at, position FROM $table WHERE keyword_id IN ($placeholders) AND captured_at >= %s ORDER BY captured_at ASC",
            $args
        ), ARRAY_A);

        $map = [];
        foreach ((array) $rows as $row) {
            if ($row['position'] === null || $row['position'] === '') {
                continue;
            }
            $map[(int) $row['keyword_id']][$row['source']][$row['captured_at']] = (float) $row['position'];
        }

        return $map;
    }

    /**
     * Compare the latest stored position with the closest snapshot at least 7 days older.
     */
    private static function calculate_change(array $positions_by_date, $latest_position): ?float {
        if ($latest_position === null || $latest_position === '' || empty($positions_by_date)) {
            return null;
        }

        krsort($positions_by_date);
        $dates = array_keys($positions_by_date);
        $latest_date = $dates[0];
        $target = date('Y-m-d', strtotime($latest_date . ' -7 days'));

        foreach ($positions_by_date as $date => $position) {
            if ($date <= $target) {
                return round((float) $latest_position - (float) $position, 2);
            }
        }

        return null;
    }

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'seo_world_keywords';
    }

    private static function history_table(): string {
        global $wpdb;
        return $wpdb->prefix . 'seo_world_keyword_history';
    }
}
