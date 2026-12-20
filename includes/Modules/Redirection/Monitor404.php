<?php
namespace SeoWorld\Modules\Redirection;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 404 Error Monitor and Auto-recovery
 *
 * Logs genuine broken links only. Crawler traffic, exploit probes and static
 * assets are ignored so the log stays useful and the table stays bounded.
 */
class Monitor404 {
    /**
     * Lower-case user-agent fragments that identify crawlers, scanners and scripts.
     * Matched as substrings against the whole UA string.
     */
    const BOT_UA_FRAGMENTS = [
        'bot', 'crawl', 'spider', 'slurp', 'curl', 'wget', 'python', 'go-http-client',
        'okhttp', 'java/', 'libwww', 'scrapy', 'headless', 'phantomjs', 'puppeteer',
        'masscan', 'zgrab', 'nmap', 'nikto', 'sqlmap', 'nuclei', 'wfuzz', 'dirbuster',
        'semrush', 'ahrefs', 'mj12bot', 'dotbot', 'petalbot', 'bytespider', 'gptbot',
        'ccbot', 'claudebot', 'perplexity', 'amazonbot', 'applebot', 'yandex', 'baidu',
        'seznam', 'uptime', 'pingdom', 'statuscake', 'nagios',
    ];

    /**
     * Request-path patterns that are always probes rather than real missing pages.
     */
    const PROBE_PATH_PATTERN = '/\.(env|git|svn|hg|php[0-9]?|asp|aspx|jsp|cgi|sql|sqlite|bak|old|orig|swp|zip|tar|gz|log|ini|conf|yml|yaml)(\?|$)/i';

    public static function init() {
        add_action('template_redirect', [__CLASS__, 'log_and_handle_404'], 10);
        add_action('seo_world_daily_maintenance', [__CLASS__, 'prune_logs']);
    }

    public static function log_and_handle_404() {
        if (!is_404() || is_admin() || (defined('DOING_CRON') && DOING_CRON)) {
            return;
        }

        $url = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'] ?? ''));
        $referrer = sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER'] ?? ''));
        $user_agent = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));

        // Filter out static assets, crawlers and exploit probes.
        if (self::is_noise($url, $user_agent)) {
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

    /**
     * Decide whether a 404 request should be ignored instead of logged.
     *
     * @param string $url        Requested URI.
     * @param string $user_agent Client user agent.
     * @return bool
     */
    public static function is_noise($url, $user_agent) {
        // Static assets and well-known probes.
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|svg|ico|css|js|map|woff2?|ttf|eot|mp4|mp3|pdf)$/i', $url)) {
            return true;
        }

        if (preg_match(self::PROBE_PATH_PATTERN, $url)) {
            return true;
        }

        $ua = strtolower(trim((string) $user_agent));

        if ($ua === '') {
            // No user agent at all is almost always a script; real browsers always send one.
            return true;
        }

        foreach (self::BOT_UA_FRAGMENTS as $fragment) {
            if (strpos($ua, $fragment) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mask the last IPv4 octet / IPv6 group when anonymization is enabled.
     *
     * @param string $ip Raw remote address.
     * @return string
     */
    public static function anonymize_ip($ip) {
        if (!Options::get('log_404_anonymize_ip', 1) || $ip === '') {
            return $ip;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '0';
            return implode('.', $parts);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $groups = explode(':', $ip);
            // Keep the routing prefix (first 3 groups), drop the interface identifier.
            return implode(':', array_slice($groups, 0, 3)) . '::';
        }

        return ''; // Unparseable: store nothing rather than a junk address.
    }

    private static function table_exists() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
    }

    private static function log_404($url, $referrer, $user_agent, $ip) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';

        if (!self::table_exists()) {
            return;
        }

        $url = substr($url, 0, 2000);
        $ip = self::anonymize_ip($ip);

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

    /**
     * Daily maintenance: drop expired rows, then trim the log to `log_404_limit` rows.
     * Hooked to the `seo_world_daily_maintenance` cron event.
     *
     * @return array{expired:int,trimmed:int}
     */
    public static function prune_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';
        $result = ['expired' => 0, 'trimmed' => 0];

        if (!self::table_exists()) {
            return $result;
        }

        $days = max(1, (int) Options::get('log_404_retention_days', 90));
        $deleted = $wpdb->query($wpdb->prepare(
            "DELETE FROM $table WHERE last_occurred < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        $result['expired'] = $deleted === false ? 0 : (int) $deleted;

        $limit = (int) Options::get('log_404_limit', 500);
        if ($limit > 0) {
            // Id of the oldest row that should survive; everything at or below it goes.
            $threshold = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET %d",
                $limit
            ));

            if (!empty($threshold)) {
                $deleted = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id <= %d", (int) $threshold));
                $result['trimmed'] = $deleted === false ? 0 : (int) $deleted;
            }
        }

        return $result;
    }
}
