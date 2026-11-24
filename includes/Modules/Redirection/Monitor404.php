<?php
namespace SeoWorld\Modules\Redirection;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 404 Error Monitor and Auto-recovery
 */
class Monitor404 {
    public static function init() {
        add_action('template_redirect', [__CLASS__, 'log_and_handle_404'], 10);
    }

    public static function log_and_handle_404() {
        if (!is_404() || is_admin() || (defined('DOING_CRON') && DOING_CRON)) {
            return;
        }

        $url = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        $referrer = sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER'] ?? ''));
        $user_agent = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));

        // Filter out static assets or spam bots
        if (preg_match('/\.(jpg|jpeg|png|gif|ico|css|js|map|woff|woff2)$/i', $url)) {
            return;
        }

        if (Options::get('log_404_enabled', 1)) {
            self::log_404($url, $referrer, $user_agent, $ip);
        }

        // Auto 404 redirection
        $mode = Options::get('redirect_404_to', 'none');
        if ($mode === 'homepage') {
            wp_redirect(home_url('/'), 301);
            exit;
        } elseif ($mode === 'custom') {
            $target = Options::get('redirect_404_custom', '');
            if (!empty($target)) {
                wp_redirect(esc_url_raw($target), 301);
                exit;
            }
        }
    }

    private static function log_404($url, $referrer, $user_agent, $ip) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';

        if ($wpdb->get_var("SHOW TABLES LIKE '$table'") !== $table) {
            return;
        }

        $existing = $wpdb->get_row($wpdb->prepare("SELECT id, hits FROM $table WHERE url = %s LIMIT 1", $url));

        if ($existing) {
            $wpdb->update(
                $table,
                [
                    'hits'          => $existing->hits + 1,
                    'referrer'      => $referrer,
                    'last_occurred' => current_time('mysql'),
                ],
                ['id' => $existing->id],
                ['%d', '%s', '%s'],
                ['%d']
            );
        } else {
            $wpdb->insert(
                $table,
                [
                    'url'           => $url,
                    'referrer'      => $referrer,
                    'user_agent'    => substr($user_agent, 0, 500),
                    'ip_address'    => $ip,
                    'hits'          => 1,
                    'created_at'    => current_time('mysql'),
                    'last_occurred' => current_time('mysql'),
                ],
                ['%s', '%s', '%s', '%s', '%d', '%s', '%s']
            );
        }
    }
}
