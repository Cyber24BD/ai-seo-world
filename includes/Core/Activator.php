<?php
namespace SeoWorld\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles database schema migration and initialization on plugin activation.
 */
class Activator {
    /**
     * Option flag requesting a rewrite flush on the next init.
     */
    const FLUSH_OPTION = 'seo_world_flush_rewrite_rules';

    /**
     * Run activation processes.
     */
    public static function activate() {
        self::maybe_upgrade(true);
    }

    /**
     * Run schema and default-option migrations when the plugin files are newer
     * than the installed database version.
     *
     * Runs on every request but exits immediately once the stored version matches,
     * so a normal page load costs a single autoloaded option lookup. This covers
     * updates applied by the WP updater, FTP or WP-CLI, which never fire the
     * activation hook and would otherwise miss new tables and columns.
     *
     * @param bool $force Run even when the stored version is current (used on activation).
     */
    public static function maybe_upgrade($force = false) {
        $stored = (string) get_option('seo_world_db_version', '0');

        if (!$force && version_compare($stored, SEO_WORLD_VERSION, '>=')) {
            return;
        }

        self::create_tables();
        self::init_default_options();
        self::schedule_events();

        // One-time migration: encrypt legacy plaintext API keys / service JSON.
        Options::migrate_secrets();

        // Generate IndexNow key if missing
        if (!Options::get('indexnow_api_key')) {
            $key = wp_generate_password(32, false, false);
            Options::set('indexnow_api_key', strtolower($key));
        }

        update_option('seo_world_db_version', SEO_WORLD_VERSION);

        // Rewrite rules are added on `init`, which has already fired when the
        // activation hook (or an update check) runs. Queue the flush for the next
        // `init` so the sitemap rules are present when the rules are regenerated.
        update_option(self::FLUSH_OPTION, 1, false);
    }

    /**
     * Flush rewrite rules once after activation/upgrade, on the first `init`
     * where the active modules have registered their rules.
     */
    public static function maybe_flush_rewrites() {
        if (!get_option(self::FLUSH_OPTION)) {
            return;
        }

        delete_option(self::FLUSH_OPTION);
        flush_rewrite_rules(false);
    }

    /**
     * Register the daily maintenance cron event if it is not already scheduled.
     */
    public static function schedule_events() {
        if (!wp_next_scheduled('seo_world_daily_maintenance')) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'seo_world_daily_maintenance');
        }
    }

    /**
     * Create custom database tables.
     */
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // 1. Redirections Table
        $table_redirects = $wpdb->prefix . 'seo_world_redirects';
        $sql_redirects = "CREATE TABLE $table_redirects (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            source_url text NOT NULL,
            target_url text NOT NULL,
            redirect_code smallint(4) NOT NULL DEFAULT 301,
            is_regex tinyint(1) NOT NULL DEFAULT 0,
            hits bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_accessed datetime DEFAULT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql_redirects);

        // 2. 404 Monitor Table
        $table_404 = $wpdb->prefix . 'seo_world_404_logs';
        $sql_404 = "CREATE TABLE $table_404 (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            url text NOT NULL,
            referrer text,
            user_agent varchar(500) DEFAULT '',
            ip_address varchar(100) DEFAULT '',
            hits int(11) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_occurred datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql_404);

        // 3. AI Usage / Audit Logs Table
        $table_ai_logs = $wpdb->prefix . 'seo_world_ai_logs';
        $sql_ai_logs = "CREATE TABLE $table_ai_logs (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            provider varchar(50) NOT NULL,
            model varchar(100) NOT NULL,
            action varchar(100) NOT NULL,
            prompt_tokens int(11) NOT NULL DEFAULT 0,
            completion_tokens int(11) NOT NULL DEFAULT 0,
            cost_estimate decimal(10,6) NOT NULL DEFAULT 0.000000,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY provider (provider),
            KEY action (action),
            KEY created_at (created_at)
        ) $charset_collate;";
        dbDelta($sql_ai_logs);

        // 4. Tracked Keywords Table
        $table_keywords = $wpdb->prefix . 'seo_world_keywords';
        $sql_keywords = "CREATE TABLE $table_keywords (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            keyword varchar(191) NOT NULL,
            source varchar(20) NOT NULL DEFAULT 'manual',
            google_position decimal(6,2) DEFAULT NULL,
            google_clicks int(11) NOT NULL DEFAULT 0,
            google_impressions int(11) NOT NULL DEFAULT 0,
            google_ctr decimal(6,2) NOT NULL DEFAULT 0,
            bing_position decimal(6,2) DEFAULT NULL,
            bing_clicks int(11) NOT NULL DEFAULT 0,
            bing_impressions int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_checked datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY keyword (keyword)
        ) $charset_collate;";
        dbDelta($sql_keywords);

        // 5. Keyword Ranking History Table
        $table_keyword_history = $wpdb->prefix . 'seo_world_keyword_history';
        $sql_keyword_history = "CREATE TABLE $table_keyword_history (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            keyword_id bigint(20) unsigned NOT NULL,
            source varchar(20) NOT NULL DEFAULT 'google',
            position decimal(6,2) DEFAULT NULL,
            clicks int(11) NOT NULL DEFAULT 0,
            impressions int(11) NOT NULL DEFAULT 0,
            ctr decimal(6,2) NOT NULL DEFAULT 0,
            captured_at date NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY keyword_source_date (keyword_id, source, captured_at),
            KEY captured_at (captured_at)
        ) $charset_collate;";
        dbDelta($sql_keyword_history);
    }

    /**
     * Set default options if they don't already exist.
     */
    private static function init_default_options() {
        if (!get_option(Options::OPTION_KEY)) {
            update_option(Options::OPTION_KEY, Options::get_defaults());
        }
        if (!get_option(Options::MODULES_KEY)) {
            update_option(Options::MODULES_KEY, Options::get_default_modules());
        }
    }
}
