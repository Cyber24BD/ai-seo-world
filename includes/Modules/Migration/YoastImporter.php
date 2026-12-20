<?php
namespace SeoWorld\Modules\Migration;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yoast SEO Importer
 * Safely migrates metadata, redirects, and verification codes from Yoast SEO (Free & Premium).
 */
class YoastImporter implements ImporterInterface {
    public function get_id(): string {
        return 'yoast';
    }

    public function get_title(): string {
        return 'Yoast SEO / Yoast SEO Premium';
    }

    public function detect(): array {
        global $wpdb;

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $active = is_plugin_active('wordpress-seo/wp-seo.php') || is_plugin_active('wordpress-seo-premium/wp-seo-premium.php');

        // Check for post meta in DB
        $posts_count = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} 
             WHERE meta_key IN ('_yoast_wpseo_title', '_yoast_wpseo_focuskw', '_yoast_wpseo_metadesc') 
             AND meta_value != ''"
        );

        // Check for redirects in option or table
        $redirects_count = 0;
        $yoast_redirects = get_option('wpseo_redirects', []);
        if (is_array($yoast_redirects)) {
            $redirects_count += count($yoast_redirects);
        }

        $table_redirects = $wpdb->prefix . 'yoast_seo_redirects';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_redirects)) === $table_redirects) {
            $table_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_redirects");
            $redirects_count = max($redirects_count, $table_count);
        }

        $has_settings = !empty(get_option('wpseo'));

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
             WHERE meta_key IN ('_yoast_wpseo_title', '_yoast_wpseo_focuskw', '_yoast_wpseo_metadesc') 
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
                'logs'        => [__('No more posts found with Yoast SEO data.', 'seo-world')],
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

            // Map Yoast Meta
            $title       = get_post_meta($post_id, '_yoast_wpseo_title', true);
            $desc        = get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
            $focuskw     = get_post_meta($post_id, '_yoast_wpseo_focuskw', true);
            $canonical   = get_post_meta($post_id, '_yoast_wpseo_canonical', true);
            $noindex_raw = get_post_meta($post_id, '_yoast_wpseo_meta-robots-noindex', true);
            $nofollow_raw= get_post_meta($post_id, '_yoast_wpseo_meta-robots-nofollow', true);

            $og_title    = get_post_meta($post_id, '_yoast_wpseo_opengraph-title', true);
            $og_desc     = get_post_meta($post_id, '_yoast_wpseo_opengraph-description', true);
            $og_img      = get_post_meta($post_id, '_yoast_wpseo_opengraph-image', true);

            $tw_title    = get_post_meta($post_id, '_yoast_wpseo_twitter-title', true);
            $tw_desc     = get_post_meta($post_id, '_yoast_wpseo_twitter-description', true);
            $tw_img      = get_post_meta($post_id, '_yoast_wpseo_twitter-image', true);

            if (!empty($title))     update_post_meta($post_id, '_seo_world_title', sanitize_text_field($title));
            if (!empty($desc))      update_post_meta($post_id, '_seo_world_description', sanitize_textarea_field($desc));
            if (!empty($focuskw))   update_post_meta($post_id, '_seo_world_focus_keyword', sanitize_text_field($focuskw));
            if (!empty($canonical)) update_post_meta($post_id, '_seo_world_canonical', esc_url_raw($canonical));

            if ($noindex_raw == 1) {
                update_post_meta($post_id, '_seo_world_robots_noindex', '1');
            }
            if ($nofollow_raw == 1) {
                update_post_meta($post_id, '_seo_world_robots_nofollow', '1');
            }

            if (!empty($og_title)) update_post_meta($post_id, '_seo_world_og_title', sanitize_text_field($og_title));
            if (!empty($og_desc))  update_post_meta($post_id, '_seo_world_og_description', sanitize_textarea_field($og_desc));
            if (!empty($og_img))   update_post_meta($post_id, '_seo_world_og_image', esc_url_raw($og_img));

            if (!empty($tw_title)) update_post_meta($post_id, '_seo_world_twitter_title', sanitize_text_field($tw_title));
            if (!empty($tw_desc))  update_post_meta($post_id, '_seo_world_twitter_description', sanitize_textarea_field($tw_desc));
            if (!empty($tw_img))   update_post_meta($post_id, '_seo_world_twitter_image', esc_url_raw($tw_img));

            $migrated++;
            $logs[] = sprintf(__('Imported post #%d ("%s") SEO tags.', 'seo-world'), $post_id, esc_html($post_title));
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
        $migrated = 0;
        $skipped  = 0;
        $logs     = [];

        // 1. Process wpseo_redirects option
        $opt_redirects = get_option('wpseo_redirects', []);
        if (is_array($opt_redirects)) {
            foreach ($opt_redirects as $origin => $data) {
                $source = '/' . ltrim(is_string($origin) ? $origin : ($data['origin'] ?? ''), '/');
                $target = is_string($data) ? $data : ($data['url'] ?? ($data['target'] ?? ''));
                $code   = (int) ($data['type'] ?? 301);

                if (empty($source) || empty($target)) {
                    continue;
                }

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

        // 2. Check table wp_yoast_seo_redirects
        $table_redirects = $wpdb->prefix . 'yoast_seo_redirects';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_redirects)) === $table_redirects) {
            $rows = $wpdb->get_results("SELECT origin, target, type FROM $table_redirects", ARRAY_A);
            foreach ($rows as $r) {
                $source = '/' . ltrim($r['origin'] ?? '', '/');
                $target = $r['target'] ?? '';
                $code   = (int) ($r['type'] ?? 301);

                if (empty($source) || empty($target)) continue;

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
        $yoast_opts = get_option('wpseo', []);
        $migrated = 0;
        $logs = [];

        if (empty($yoast_opts) || !is_array($yoast_opts)) {
            return [
                'migrated' => 0,
                'logs'     => [__('No Yoast global verification settings found.', 'seo-world')],
            ];
        }

        $current = Options::get();
        $map = [
            'googleverify'    => 'google_verification',
            'msvalidate'      => 'bing_verification',
            'baiduverify'     => 'baidu_verification',
            'yandexverify'    => 'yandex_verification',
            'pinterestverify' => 'pinterest_verification',
        ];

        foreach ($map as $y_key => $sw_key) {
            if (!empty($yoast_opts[$y_key])) {
                if ($safe_mode && !empty($current[$sw_key])) {
                    continue;
                }
                $current[$sw_key] = sanitize_text_field($yoast_opts[$y_key]);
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

        $plugins = ['wordpress-seo/wp-seo.php', 'wordpress-seo-premium/wp-seo-premium.php'];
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
