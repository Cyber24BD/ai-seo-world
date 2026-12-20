<?php
namespace SeoWorld\AI;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tracks AI token usage and estimated spend.
 *
 * The log table is bounded: rows older than `ai_log_retention_days` are deleted
 * and the table is hard-capped at `ai_log_max_rows` (oldest rows removed).
 */
class TokenTracker {
    const SUMMARY_TRANSIENT = 'seo_world_ai_usage_summary';
    const SUMMARY_TTL       = 300; // 5 minutes

    /**
     * Whether the log table exists (cached per request).
     *
     * @return bool
     */
    private static function table_exists(): bool {
        static $exists = null;
        if ($exists !== null) {
            return $exists;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';
        $exists = ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table);
        return $exists;
    }

    /**
     * Log an AI generation event.
     *
     * @param string $provider
     * @param string $model
     * @param string $action
     * @param int $prompt_tokens
     * @param int $completion_tokens
     * @param float $cost
     */
    public static function log($provider, $model, $action, $prompt_tokens, $completion_tokens, $cost) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';

        $wpdb->insert(
            $table,
            [
                'provider'          => sanitize_text_field($provider),
                'model'             => sanitize_text_field($model),
                'action'            => sanitize_text_field($action),
                'prompt_tokens'     => (int) $prompt_tokens,
                'completion_tokens' => (int) $completion_tokens,
                'cost_estimate'     => (float) $cost,
                'created_at'        => current_time('mysql'),
            ],
            ['%s', '%s', '%s', '%d', '%d', '%f', '%s']
        );

        delete_transient(self::SUMMARY_TRANSIENT);

        // Daily cron is the primary prune, but a rare opportunistic prune keeps
        // busy sites from overshooting the row cap between runs.
        if (function_exists('wp_rand') && wp_rand(1, 100) === 1) {
            self::prune();
        }
    }

    /**
     * Enforce retention days and max-row cap on the AI log table.
     *
     * Hooked to `seo_world_daily_maintenance` and callable from WP-CLI.
     *
     * @return array{expired:int,trimmed:int}
     */
    public static function prune(): array {
        global $wpdb;
        $result = ['expired' => 0, 'trimmed' => 0];

        if (!self::table_exists()) {
            return $result;
        }

        $table = $wpdb->prefix . 'seo_world_ai_logs';

        $retention_days = (int) Options::get('ai_log_retention_days', 90);
        if ($retention_days > 0) {
            $cutoff = date('Y-m-d H:i:s', strtotime(current_time('mysql')) - ($retention_days * DAY_IN_SECONDS));
            $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE created_at < %s", $cutoff));
            $result['expired'] = $deleted === false ? 0 : (int) $deleted;
        }

        $max_rows = (int) Options::get('ai_log_max_rows', 5000);
        if ($max_rows > 0) {
            // Keep the newest $max_rows records by primary key.
            $cutoff_id = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET %d",
                $max_rows - 1
            ));
            if ($cutoff_id) {
                $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id < %d", (int) $cutoff_id));
                $result['trimmed'] = $deleted === false ? 0 : (int) $deleted;
            }
        }

        if ($result['expired'] > 0 || $result['trimmed'] > 0) {
            delete_transient(self::SUMMARY_TRANSIENT);
        }

        return $result;
    }

    /**
     * Empty summary shape used when the table is missing.
     *
     * @return array
     */
    private static function empty_summary(): array {
        return [
            'total_calls'        => 0,
            'total_tokens'       => 0,
            'prompt_tokens'      => 0,
            'completion_tokens'  => 0,
            'total_cost'         => 0.0,
            'by_provider'        => [],
            'by_model'           => [],
            'by_action'          => [],
            'generated_at'       => time(),
        ];
    }

    /**
     * Get aggregate usage statistics (cached for 5 minutes).
     *
     * @param bool $force Bypass the transient cache.
     * @return array
     */
    public static function get_summary($force = false) {
        if (!$force) {
            $cached = get_transient(self::SUMMARY_TRANSIENT);
            if (is_array($cached) && isset($cached['total_calls'])) {
                return $cached;
            }
        }

        if (!self::table_exists()) {
            return self::empty_summary();
        }

        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';

        $row = $wpdb->get_row("
            SELECT
                COUNT(*) as total_calls,
                COALESCE(SUM(prompt_tokens), 0) as prompt_tokens,
                COALESCE(SUM(completion_tokens), 0) as completion_tokens,
                COALESCE(SUM(cost_estimate), 0) as total_cost
            FROM $table
        ", ARRAY_A);

        $summary = self::empty_summary();
        $summary['total_calls']       = (int) ($row['total_calls'] ?? 0);
        $summary['prompt_tokens']     = (int) ($row['prompt_tokens'] ?? 0);
        $summary['completion_tokens'] = (int) ($row['completion_tokens'] ?? 0);
        $summary['total_tokens']      = $summary['prompt_tokens'] + $summary['completion_tokens'];
        $summary['total_cost']        = round((float) ($row['total_cost'] ?? 0), 6);

        // One grouped query feeds all three breakdowns.
        $groups = $wpdb->get_results("
            SELECT provider, model, action,
                COUNT(*) as calls,
                COALESCE(SUM(prompt_tokens + completion_tokens), 0) as tokens,
                COALESCE(SUM(cost_estimate), 0) as cost
            FROM $table
            GROUP BY provider, model, action
        ", ARRAY_A);

        if (is_array($groups)) {
            $by_provider = [];
            $by_model    = [];
            $by_action   = [];
            foreach ($groups as $g) {
                self::add_group($by_provider, 'provider', (string) $g['provider'], $g);
                self::add_group($by_model, 'model', (string) $g['model'], $g);
                self::add_group($by_action, 'action', (string) $g['action'], $g);
            }
            $summary['by_provider'] = self::sort_groups($by_provider);
            $summary['by_model']    = self::sort_groups($by_model);
            $summary['by_action']   = self::sort_groups($by_action);
        }

        $summary['generated_at'] = time();
        set_transient(self::SUMMARY_TRANSIENT, $summary, self::SUMMARY_TTL);
        return $summary;
    }

    /**
     * Merge a grouped SQL row into a breakdown bucket.
     *
     * @param array $bucket
     * @param string $key_name
     * @param string $key_value
     * @param array $row
     */
    private static function add_group(array &$bucket, string $key_name, string $key_value, array $row): void {
        if (!isset($bucket[$key_value])) {
            $bucket[$key_value] = [
                $key_name => $key_value,
                'calls'   => 0,
                'tokens'  => 0,
                'cost'    => 0.0,
            ];
        }
        $bucket[$key_value]['calls']  += (int) $row['calls'];
        $bucket[$key_value]['tokens'] += (int) $row['tokens'];
        $bucket[$key_value]['cost']   += (float) $row['cost'];
    }

    /**
     * Sort breakdown buckets by calls desc, then cost desc.
     *
     * @param array $bucket
     * @return array
     */
    private static function sort_groups(array $bucket): array {
        $list = array_values($bucket);
        foreach ($list as &$item) {
            $item['cost'] = round((float) $item['cost'], 6);
        }
        unset($item);
        usort($list, function ($a, $b) {
            if ($a['calls'] !== $b['calls']) {
                return $b['calls'] <=> $a['calls'];
            }
            return $b['cost'] <=> $a['cost'];
        });
        return $list;
    }

    /**
     * Get the most recent AI calls for admin display / CLI output.
     *
     * @param int $limit
     * @return array
     */
    public static function get_recent($limit = 10): array {
        if (!self::table_exists()) {
            return [];
        }
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';
        $limit = max(1, min(100, (int) $limit));

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT provider, model, action, prompt_tokens, completion_tokens, cost_estimate, created_at
             FROM $table ORDER BY id DESC LIMIT %d",
            $limit
        ), ARRAY_A);

        return is_array($rows) ? $rows : [];
    }
}
