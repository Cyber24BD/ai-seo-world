<?php
namespace SeoWorld\Admin;

use SeoWorld\Core\Options;
use SeoWorld\Modules\ModuleManager;
use SeoWorld\AI\TokenTracker;

if (!defined('ABSPATH')) {
    exit;
}

class AdminMenu {
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'register_menus']);
        add_action('admin_init', [__CLASS__, 'save_settings']);
    }

    public static function register_menus() {
        // Main Menu
        add_menu_page(
            __('SEO World AI — Next-Gen WordPress SEO', 'seo-world'),
            __('SEO World AI', 'seo-world'),
            'manage_options',
            'seo-world',
            [__CLASS__, 'render_dashboard'],
            'dashicons-superhero-alt',
            98
        );

        // Submenus
        add_submenu_page(
            'seo-world',
            __('Dashboard — SEO World AI', 'seo-world'),
            __('Dashboard', 'seo-world'),
            'manage_options',
            'seo-world',
            [__CLASS__, 'render_dashboard']
        );

        add_submenu_page(
            'seo-world',
            __('Modules — SEO World AI', 'seo-world'),
            __('Modules Manager', 'seo-world'),
            'manage_options',
            'seo-world-modules',
            [__CLASS__, 'render_modules']
        );

        add_submenu_page(
            'seo-world',
            __('AI Engine Settings — SEO World AI', 'seo-world'),
            __('AI Engine & Settings', 'seo-world'),
            'manage_options',
            'seo-world-settings',
            [__CLASS__, 'render_settings']
        );

        add_submenu_page(
            'seo-world',
            __('Bulk SEO Editor — SEO World AI', 'seo-world'),
            __('Bulk SEO Editor', 'seo-world'),
            'manage_options',
            'seo-world-bulk',
            [__CLASS__, 'render_bulk_editor']
        );

        add_submenu_page(
            'seo-world',
            __('Image Alt Text — SEO World AI', 'seo-world'),
            __('Image Alt Text', 'seo-world'),
            'manage_options',
            'seo-world-alt-text',
            [__CLASS__, 'render_alt_text']
        );

        add_submenu_page(
            'seo-world',
            __('XML Sitemaps — SEO World AI', 'seo-world'),
            __('XML Sitemaps', 'seo-world'),
            'manage_options',
            'seo-world-sitemaps',
            [__CLASS__, 'render_sitemaps']
        );

        add_submenu_page(
            'seo-world',
            __('Redirections & 404 — SEO World AI', 'seo-world'),
            __('Redirections & 404', 'seo-world'),
            'manage_options',
            'seo-world-redirects',
            [__CLASS__, 'render_redirects']
        );

        add_submenu_page(
            'seo-world',
            __('Instant Indexing — SEO World AI', 'seo-world'),
            __('Instant Indexing', 'seo-world'),
            'manage_options',
            'seo-world-indexing',
            [__CLASS__, 'render_indexing']
        );

        add_submenu_page(
            'seo-world',
            __('Tools — SEO World AI', 'seo-world'),
            __('Tools & Robots.txt', 'seo-world'),
            'manage_options',
            'seo-world-tools',
            [__CLASS__, 'render_tools']
        );

        add_submenu_page(
            'seo-world',
            __('Migration Wizard — SEO World AI', 'seo-world'),
            __('Migration Wizard', 'seo-world'),
            'manage_options',
            'seo-world-migration',
            [__CLASS__, 'render_migration']
        );

        add_submenu_page(
            'seo-world',
            __('Analytics & Webmaster — SEO World AI', 'seo-world'),
            __('Analytics & Webmaster', 'seo-world'),
            'manage_options',
            'seo-world-analytics',
            [__CLASS__, 'render_analytics']
        );
    }

    public static function render_dashboard() {
        $stats = TokenTracker::get_summary();
        $modules = ModuleManager::instance()->get_modules();
        $active_modules = Options::get_modules();
        include SEO_WORLD_PATH . 'templates/dashboard.php';
    }

    public static function render_modules() {
        $modules = ModuleManager::instance()->get_modules();
        $active_modules = Options::get_modules();
        include SEO_WORLD_PATH . 'templates/modules.php';
    }

    public static function render_settings() {
        include SEO_WORLD_PATH . 'templates/settings.php';
    }

    public static function render_bulk_editor() {
        BulkEditor::render_page();
    }

    public static function render_alt_text() {
        include SEO_WORLD_PATH . 'templates/alt-text.php';
    }

    public static function render_sitemaps() {
        include SEO_WORLD_PATH . 'templates/sitemaps.php';
    }

    public static function render_redirects() {
        include SEO_WORLD_PATH . 'templates/redirects.php';
    }

    public static function render_indexing() {
        include SEO_WORLD_PATH . 'templates/instant-indexing.php';
    }

    public static function render_tools() {
        include SEO_WORLD_PATH . 'templates/tools.php';
    }

    public static function render_migration() {
        include SEO_WORLD_PATH . 'templates/migration.php';
    }

    public static function render_analytics() {
        include SEO_WORLD_PATH . 'templates/analytics.php';
    }

    public static function save_settings() {
        if (!isset($_POST['seo_world_save_settings_nonce']) || !wp_verify_nonce($_POST['seo_world_save_settings_nonce'], 'seo_world_save_settings')) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        // WordPress slashes all request data: unslash before sanitizing so apostrophes,
        // backslashes and robots.txt paths are stored exactly as typed.
        $post_data = wp_unslash($_POST['seo_world'] ?? []);
        $post_data = is_array($post_data) ? $post_data : [];
        $current = Options::get();
        $secret_keys = Options::get_secret_keys();

        foreach ($post_data as $key => $val) {
            if (is_array($val)) {
                $current[$key] = array_map('sanitize_text_field', $val);
                continue;
            }

            $clean = sanitize_text_field($val);

            // Secret fields are never echoed back to the form, so an empty
            // submission means "keep the stored value".
            if (in_array($key, $secret_keys, true) && $clean === '') {
                continue;
            }

            $current[$key] = $clean;
        }

        // Checkbox states (when saving from settings form)
        if (isset($_POST['seo_world_settings_submitted'])) {
            $current['backup_enabled']  = !empty($post_data['backup_enabled']) ? 1 : 0;
            $current['backup_same_key'] = !empty($post_data['backup_same_key']) ? 1 : 0;
            // Unchecked checkboxes are not submitted, so this must be written explicitly.
            $current['delete_data_on_uninstall'] = !empty($post_data['delete_data_on_uninstall']) ? 1 : 0;
            $current['breadcrumbs_enabled']      = !empty($post_data['breadcrumbs_enabled']) ? 1 : 0;
            $current['breadcrumbs_show_on_front'] = !empty($post_data['breadcrumbs_show_on_front']) ? 1 : 0;
        }

        // Sync legacy ai_provider with primary_provider and sync provider keys
        if (!empty($current['primary_provider'])) {
            $current['ai_provider'] = $current['primary_provider'];
            $p_prov = $current['primary_provider'];
            if (!empty($current['primary_api_key'])) {
                $current[$p_prov . '_api_key'] = $current['primary_api_key'];
            }
            if (!empty($current['primary_base_url'])) {
                $current[$p_prov . '_base_url'] = $current['primary_base_url'];
            }
            if (!empty($current['primary_model'])) {
                $current[$p_prov . '_model'] = $current['primary_model'];
            }
        }

        // Special fields
        if (isset($_POST['seo_world_google_json'])) {
            $google_json = sanitize_textarea_field(wp_unslash($_POST['seo_world_google_json']));
            if ($google_json !== '') {
                $current['google_indexing_json'] = $google_json;
            }
        }
        if (isset($_POST['seo_world_custom_robots'])) {
            $current['custom_robots_txt'] = sanitize_textarea_field(wp_unslash($_POST['seo_world_custom_robots']));
        }
        if (isset($_POST['seo_world_social_profiles_text'])) {
            $lines = preg_split('/\r\n|\r|\n/', (string) wp_unslash($_POST['seo_world_social_profiles_text']));
            $lines = array_values(array_filter(array_map('trim', $lines)));
            $current['organization_social_profiles'] = array_map('esc_url_raw', $lines);
        }

        // Written through Options::set() so secret fields are re-encrypted at rest.
        Options::set($current);

        // Redirect back with success message
        wp_safe_redirect(add_query_arg(['page' => sanitize_key(wp_unslash($_GET['page'] ?? 'seo-world-settings')), 'updated' => 'true'], admin_url('admin.php')));
        exit;
    }
}
