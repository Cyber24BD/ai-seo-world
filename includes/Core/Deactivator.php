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

        // Remove the sitemap rules registered during this request before flushing,
        // otherwise the stored rules would keep pointing at the inactive plugin.
        global $wp_rewrite;
        if (isset($wp_rewrite) && is_object($wp_rewrite) && !empty($wp_rewrite->extra_rules_top) && is_array($wp_rewrite->extra_rules_top)) {
            foreach ($wp_rewrite->extra_rules_top as $regex => $query) {
                if (is_string($query) && strpos($query, 'seo_world_sitemap_') !== false) {
                    unset($wp_rewrite->extra_rules_top[$regex]);
                }
            }
        }

        // Flush rewrite rules
        flush_rewrite_rules();
    }
}
