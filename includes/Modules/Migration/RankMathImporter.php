<?php
namespace SeoWorld\Modules\Migration;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Rank Math SEO Importer
 * Safely migrates metadata, multi-focus keywords, redirects, and verification codes from Rank Math (Free & Pro).
 */
class RankMathImporter implements ImporterInterface {
    public function get_id(): string {
        return 'rankmath';
    }

    public function get_title(): string {
        return 'Rank Math SEO / Rank Math PRO';
    }

    public function detect(): array {
        global $wpdb;

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $active = is_plugin_active('seo-by-rank-math/rank-math.php') || is_plugin_active('seo-by-rank-math-pro/rank-math-pro.php');

        // Check for post meta in DB
        $posts_count = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} 
             WHERE meta_key IN ('rank_math_title', 'rank_math_focus_keyword', 'rank_math_description') 
             AND meta_value != ''"
        );

        // Check for redirects in rank_math_redirections table
        $redirects_count = 0;
        $table_redirects = $wpdb->prefix . 'rank_math_redirections';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_redirects)) === $table_redirects) {
            $redirects_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_redirects WHERE status = 'active'");
        }

        $has_settings = !empty(get_option('rank-math-options-general'));

        return [
            'installed'       => ($posts_count > 0 || $active || $has_settings),
            'active'          => $active,
            'posts_count'     => $posts_count,
            'redirects_count' => $redirects_count,
            'has_settings'    => $has_settings,
        ];
    }

    public function migrate_posts(int $offset = 0, int $limit = 50, bool $safe_mode = true): array {
        global $wpdb;

        $post_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT post_id FROM {$wpdb->postmeta} 
             WHERE meta_key IN ('rank_math_title', 'rank_math_focus_keyword', 'rank_math_description') 
             ORDER BY post_id ASC 
             LIMIT %d, %d",
            $offset,
            $limit
        ));

        $total_found = count($post_ids);
        $migrated = 0;
        $skipped  = 0;
        $logs     = [];

        if (empty($post_ids)) {
            return [
                'migrated'    => 0,
                'skipped'     => 0,
                'logs'        => [__('No more posts found with Rank Math data.', 'seo-world')],
                'done'        => true,
                'next_offset' => $offset,
            ];
        }

        foreach ($post_ids as $pid) {
            $post_id = (int) $pid;
            $post_title = get_the_title($post_id);

            // In safe mode: skip if already has SEO World title
            if ($safe_mode && !empty(get_post_meta($post_id, '_seo_world_title', true))) {
                $skipped++;
                $logs[] = sprintf(__('Skipped post #%d ("%s") — SEO World data already exists (Safe Mode).', 'seo-world'), $post_id, esc_html($post_title));
                continue;
            }

            // Map Rank Math Meta
            $title       = get_post_meta($post_id, 'rank_math_title', true);
            $desc        = get_post_meta($post_id, 'rank_math_description', true);
            $raw_kws     = get_post_meta($post_id, 'rank_math_focus_keyword', true);
            $canonical   = get_post_meta($post_id, 'rank_math_canonical_url', true);
            $robots_raw  = get_post_meta($post_id, 'rank_math_robots', true);

            $og_title    = get_post_meta($post_id, 'rank_math_facebook_title', true);
            $og_desc     = get_post_meta($post_id, 'rank_math_facebook_description', true);
            $og_img      = get_post_meta($post_id, 'rank_math_facebook_image', true);

            $tw_title    = get_post_meta($post_id, 'rank_math_twitter_title', true);
            $tw_desc     = get_post_meta($post_id, 'rank_math_twitter_description', true);
            $tw_img      = get_post_meta($post_id, 'rank_math_twitter_image', true);

            if (!empty($title))     update_post_meta($post_id, '_seo_world_title', sanitize_text_field($title));
            if (!empty($desc))      update_post_meta($post_id, '_seo_world_description', sanitize_textarea_field($desc));
            if (!empty($canonical)) update_post_meta($post_id, '_seo_world_canonical', esc_url_raw($canonical));

            // Multi-keyword separation: Primary vs Secondary
            if (!empty($raw_kws)) {
                $kw_list = array_filter(array_map('trim', explode(',', $raw_kws)));
                if (!empty($kw_list)) {
                    $primary_kw = array_shift($kw_list);
                    update_post_meta($post_id, '_seo_world_focus_keyword', sanitize_text_field($primary_kw));

                    if (!empty($kw_list)) {
                        update_post_meta($post_id, '_seo_world_secondary_keywords', sanitize_text_field(implode(', ', $kw_list)));
                    }
                }
            }

            // Robots directives
            if (!empty($robots_raw)) {
                $robots = is_array($robots_raw) ? $robots_raw : maybe_unserialize($robots_raw);
                if (is_array($robots)) {
                    if (in_array('noindex', $robots, true)) {
                        update_post_meta($post_id, '_seo_world_robots_noindex', '1');
                    }
                    if (in_array('nofollow', $robots, true)) {
                        update_post_meta($post_id, '_seo_world_robots_nofollow', '1');
                    }
                    if (in_array('noarchive', $robots, true)) {
                        update_post_meta($post_id, '_seo_world_robots_noarchive', '1');
                    }
                }
            }

            if (!empty($og_title)) update_post_meta($post_id, '_seo_world_og_title', sanitize_text_field($og_title));
            if (!empty($og_desc))  update_post_meta($post_id, '_seo_world_og_description', sanitize_textarea_field($og_desc));
            if (!empty($og_img))   update_post_meta($post_id, '_seo_world_og_image', esc_url_raw($og_img));

            if (!empty($tw_title)) update_post_meta($post_id, '_seo_world_twitter_title', sanitize_text_field($tw_title));
            if (!empty($tw_desc))  update_post_meta($post_id, '_seo_world_twitter_description', sanitize_textarea_field($tw_desc));
            if (!empty($tw_img))   update_post_meta($post_id, '_seo_world_twitter_image', esc_url_raw($tw_img));

            $migrated++;
            $logs[] = sprintf(__('Imported post #%d ("%s") SEO tags & multi-keywords.', 'seo-world'), $post_id, esc_html($post_title));
        }

        $next_offset = $offset + $limit;
        $done = ($total_found < $limit);

        return [
            'migrated'    => $migrated,
            'skipped'     => $skipped,
            'logs'        => $logs,
            'done'        => $done,
            'next_offset' => $next_offset,
        ];
    }

    public function migrate_redirects(bool $safe_mode = true): array {
        global $wpdb;
        $target_table = $wpdb->prefix . 'seo_world_redirects';
        $source_table = $wpdb->prefix . 'rank_math_redirections';
        $migrated = 0;
        $skipped  = 0;
        $logs     = [];

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $source_table)) !== $source_table) {
            return [
                'migrated' => 0,
                'skipped'  => 0,
                'logs'     => [__('Rank Math redirections table not found.', 'seo-world')],
            ];
        }

        $rows = $wpdb->get_results("SELECT sources, url_to, header_code FROM $source_table WHERE status = 'active'", ARRAY_A);

        foreach ($rows as $r) {
            $sources_raw = maybe_unserialize($r['sources']);
            $sources = [];

            if (is_array($sources_raw)) {
                foreach ($sources_raw as $s_item) {
                    if (is_array($s_item) && !empty($s_item['pattern'])) {
                        $sources[] = '/' . ltrim($s_item['pattern'], '/');
                    } elseif (is_string($s_item)) {
                        $sources[] = '/' . ltrim($s_item, '/');
                    }
                }
            } elseif (is_string($sources_raw)) {
                $sources[] = '/' . ltrim($sources_raw, '/');
            }

            $target = $r['url_to'] ?? '';
            $code   = (int) ($r['header_code'] ?? 301);

            if (empty($target) || empty($sources)) {
                continue;
            }

            foreach ($sources as $source) {
                // Check existing
                $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $target_table WHERE source_url = %s", $source));
                if ($exists) {
                    $skipped++;
                    continue;
                }

                $inserted = $wpdb->insert(
                    $target_table,
                    [
                        'source_url'    => $source,
                        'target_url'    => $target,
                        'redirect_code' => $code,
                        'is_regex'      => 0,
                        'status'        => 'active',
                        'created_at'    => current_time('mysql'),
                    ],
                    ['%s', '%s', '%d', '%d', '%s', '%s']
                );
                if ($inserted !== false) {
                    $migrated++;
                }
            }
        }

        $logs[] = sprintf(__('Redirects migrated: %d, skipped (already existed): %d', 'seo-world'), $migrated, $skipped);

        return [
            'migrated' => $migrated,
            'skipped'  => $skipped,
            'logs'     => $logs,
        ];
    }

    public function migrate_settings(bool $safe_mode = true): array {
        $rm_opts = get_option('rank-math-options-general', []);
        $migrated = 0;
        $logs = [];

        if (empty($rm_opts) || !is_array($rm_opts)) {
            return [
                'migrated' => 0,
                'logs'     => [__('No Rank Math general settings found.', 'seo-world')],
            ];
        }

        $current = Options::get();
        $map = [
            'google_verify'    => 'google_verification',
            'bing_verify'      => 'bing_verification',
            'baidu_verify'     => 'baidu_verification',
            'yandex_verify'    => 'yandex_verification',
            'pinterest_verify' => 'pinterest_verification',
        ];

        foreach ($map as $rm_key => $sw_key) {
            if (!empty($rm_opts[$rm_key])) {
                if ($safe_mode && !empty($current[$sw_key])) {
                    continue;
                }
                $current[$sw_key] = sanitize_text_field($rm_opts[$rm_key]);
                $migrated++;
                $logs[] = sprintf(__('Imported %s verification code.', 'seo-world'), esc_html(strtoupper(str_replace('_verification', '', $sw_key))));
            }
        }

        if ($migrated > 0) {
            update_option(Options::OPTION_KEY, $current);
        }

        return [
            'migrated' => $migrated,
            'logs'     => $logs,
        ];
    }

    public function deactivate_plugin(): bool {
        if (!function_exists('deactivate_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = ['seo-by-rank-math/rank-math.php', 'seo-by-rank-math-pro/rank-math-pro.php'];
        $to_deactivate = [];

        foreach ($plugins as $p) {
            if (is_plugin_active($p)) {
                $to_deactivate[] = $p;
            }
        }

        if (!empty($to_deactivate)) {
            deactivate_plugins($to_deactivate);
            return true;
        }

        return false;
    }
}
