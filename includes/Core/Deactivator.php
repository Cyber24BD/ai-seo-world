<?php
namespace SeoWorld\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles cleanup on plugin deactivation.
 */
class Deactivator {
    /**
     * Run deactivation processes.
     */
    public static function deactivate() {
        // Clear any scheduled cron events
        wp_clear_scheduled_hook('seo_world_daily_maintenance');

        // Flush rewrite rules
        flush_rewrite_rules();
    }
}
