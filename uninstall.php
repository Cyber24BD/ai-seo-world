<?php
/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if user chose to delete data on uninstall
$clear_data = get_option('seo_world_delete_data_on_uninstall', false);

if ($clear_data) {
    global $wpdb;

    // Drop custom tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seo_world_redirects");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seo_world_404_logs");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seo_world_ai_logs");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seo_world_keywords");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}seo_world_keyword_history");

    // Delete plugin options
    delete_option('seo_world_options');
    delete_option('seo_world_modules');
    delete_option('seo_world_db_version');
    delete_option('seo_world_delete_data_on_uninstall');

    // Clean post meta
    $wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_seo_world_%'");
}
