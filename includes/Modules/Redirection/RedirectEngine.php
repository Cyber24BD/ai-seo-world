<?php
namespace SeoWorld\Modules\Redirection;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles 301, 302, 307, and 410 URL Redirections.
 */
class RedirectEngine {
    public static function init() {
        add_action('template_redirect', [__CLASS__, 'check_redirect'], 1);
    }

    public static function check_redirect() {
        if (is_admin() || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        // Check if table exists
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return;
        }

        $request_uri = untrailingslashit(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? '')));
        $clean_uri = parse_url($request_uri, PHP_URL_PATH);
        $clean_uri = '/' . ltrim($clean_uri, '/');

        // 1. Check exact match
        $match = $wpdb->get_row($wpdb->prepare("
            SELECT * FROM $table 
            WHERE status = 'active' AND is_regex = 0 AND (source_url = %s OR source_url = %s)
            LIMIT 1
        ", $clean_uri, rtrim($clean_uri, '/') . '/'));

        // 2. Check regex match if no exact match
        if (!$match) {
            // Regex rules are evaluated one by one on every unmatched request, so the
            // set is capped: a few hundred patterns is already a measurable cost per 404.
            $regex_limit = (int) apply_filters('seo_world_regex_redirect_limit', 200);
            $regex_redirects = $wpdb->get_results($wpdb->prepare("
                SELECT * FROM $table 
                WHERE status = 'active' AND is_regex = 1
                LIMIT %d
            ", $regex_limit));

            if (!empty($regex_redirects)) {
                foreach ($regex_redirects as $rule) {
                    $pattern = '#' . str_replace('#', '\#', $rule->source_url) . '#i';
                    if (@preg_match($pattern, $clean_uri)) {
                        $target = @preg_replace($pattern, $rule->target_url, $clean_uri);
                        if (!empty($target)) {
                            $rule->target_url = $target;
                            $match = $rule;
                            break;
                        }
                    }
                }
            }
        }

        if ($match) {
            // Update stats
            $wpdb->query($wpdb->prepare("
                UPDATE $table 
                SET hits = hits + 1, last_accessed = %s 
                WHERE id = %d
            ", current_time('mysql'), $match->id));

            $code = in_array((int)$match->redirect_code, [301, 302, 307, 410, 451], true) ? (int)$match->redirect_code : 301;

            if ($code === 410) {
                status_header(410);
                nocache_headers();
                echo '410 Gone';
                exit;
            }

            wp_redirect($match->target_url, $code);
            exit;
        }
    }
}
