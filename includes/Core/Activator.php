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
     * Run activation processes.
     */
    public static function activate() {
        self::create_tables();
        self::init_default_options();

        // Generate IndexNow key if missing
        if (!Options::get('indexnow_api_key')) {
            $key = wp_generate_password(32, false, false);
            Options::set('indexnow_api_key', strtolower($key));
        }

        // Flush rewrite rules for sitemaps and custom endpoints
        flush_rewrite_rules();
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
            KEY action (action)
        ) $charset_collate;";
        dbDelta($sql_ai_logs);

        update_option('seo_world_db_version', SEO_WORLD_VERSION);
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
