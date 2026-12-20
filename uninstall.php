<?php
/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if user chose to delete data on uninstall.
// The flag lives inside the plugin options array (Settings -> Data on Uninstall)
// and is written by AdminMenu::save_settings(). Data is kept unless opted in.
$seo_world_options = get_option('seo_world_options', []);
$clear_data = !empty($seo_world_options['delete_data_on_uninstall']);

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
    delete_option('seo_world_flush_rewrite_rules');

    // Clean post meta (escape LIKE wildcards so only the plugin prefix matches)
    $meta_like = $wpdb->esc_like('_seo_world_') . '%';
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $meta_like));
}
