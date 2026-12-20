<?php
namespace SeoWorld\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Options Manager
 * Handles default settings, reading, updating, and sanitizing configuration.
 */
class Options {
    const OPTION_KEY = 'seo_world_options';
    const MODULES_KEY = 'seo_world_modules';

    /**
     * Get default settings for the plugin.
     *
     * @return array
     */
    public static function get_defaults() {
        return [
            // Dual-Slot Primary & Backup Failover AI Architecture
            'primary_provider'         => 'openrouter',
            'primary_model'            => 'deepseek/deepseek-chat',
            'primary_api_key'          => '',
            'primary_base_url'         => '',
            'backup_enabled'           => 0,
            'backup_provider'          => 'openai',
            'backup_model'             => 'gpt-4o-mini',
            'backup_api_key'           => '',
            'backup_base_url'          => '',
            'backup_same_key'          => 1, // If true and backup uses same provider as primary, reuses primary key

            // Legacy Provider Credentials (for direct access & backward compatibility)
            'ai_provider'              => 'openrouter', // openai, openrouter, gemini, anthropic, deepseek
            'openai_api_key'           => '',
            'openai_model'             => 'gpt-4o-mini',
            'openai_base_url'          => '',
            'openrouter_api_key'       => '',
            'openrouter_model'         => 'deepseek/deepseek-chat',
            'openrouter_custom_model'  => '',
            'openrouter_base_url'      => 'https://openrouter.ai/api/v1',
            'gemini_api_key'           => '',
            'gemini_model'             => 'gemini-1.5-flash',
            'anthropic_api_key'        => '',
            'anthropic_model'          => 'claude-3-5-haiku-20241022',
            'deepseek_api_key'         => '',
            'deepseek_model'           => 'deepseek-chat',
            'deepseek_base_url'        => '',
            'ai_temperature'           => 0.7,
            'ai_language'              => 'en',
            'ai_tone'                  => 'professional', // professional, persuasive, conversational, technical

            // General SEO Defaults
            'title_separator'      => '—',
            'homepage_title'       => get_bloginfo('name') . ' — ' . get_bloginfo('description'),
            'homepage_desc'        => get_bloginfo('description'),
            'strip_category_base'  => 0,
            'redirect_attachment'  => 1,
            'noindex_subpages'     => 0,
            'noindex_author'       => 0,
            'noindex_date_archive' => 1,
            'noindex_search_pages' => 1,

            // Social & OpenGraph
            'og_enabled'           => 1,
            'twitter_card_type'    => 'summary_large_image',
            'default_share_image'  => '',
            'fb_app_id'            => '',
            'twitter_site'         => '',

            // Sitemaps
            'sitemap_enabled'      => 1,
            'sitemap_items_per_page' => 1000,
            'sitemap_include_images' => 1,
            'sitemap_post_types'   => ['post', 'page'],
            'sitemap_taxonomies'   => ['category', 'post_tag'],
            'ping_search_engines'  => 1,

            // Schema
            'schema_type_default'  => 'Article',
            'organization_name'    => get_bloginfo('name'),
            'organization_logo'    => '',
            'organization_type'    => 'Organization', // Organization, Corporation, NGO, EducationalOrganization, ...
            'organization_social_profiles' => [],
            'organization_contact_phone'   => '',

            // Instant Indexing
            'indexnow_enabled'     => 1,
            'indexnow_api_key'     => '',
            'google_indexing_json' => '',

            // Redirections & 404
            'redirect_404_to'      => 'none', // none, homepage, custom
            'redirect_404_custom'  => '',
            'log_404_enabled'      => 1,
            'log_404_limit'        => 500,
            'log_404_retention_days' => 90,
            'log_404_anonymize_ip' => 1,

            // Internal Linking
            'internal_link_min_words' => 300,
            'internal_link_max_suggestions' => 5,

            // Analytics & Webmaster Connectors
            'ga4_enabled'              => 1,
            'ga4_measurement_id'       => '',
            'ga4_exclude_admins'       => 1,
            'ga4_anonymize_ip'         => 1,
            'gtm_container_id'         => '',
            'google_verification'      => '',
            'bing_verification'        => '',
            'bing_api_key'             => '',
            'clarity_enabled'          => 1,
            'clarity_project_id'       => '',
            'baidu_verification'       => '',
            'yandex_verification'      => '',
            'pinterest_verification'   => '',

            // Keyword Rank Tracker
            'keyword_tracker_retention_days' => 180,

            // AI Spend Guard — protects the provider account from runaway usage
            'ai_rate_limit_per_hour'   => 20,   // max AI requests per user per hour (0 = unlimited)
            'ai_daily_cost_limit'      => 5.00, // max estimated USD spend per day (0 = unlimited)

            // Uninstall behaviour — opt-in only, data is kept by default
            'delete_data_on_uninstall' => 0,
        ];
    }

    /**
     * Default module status (all active out of the box).
     *
     * @return array
     */
    public static function get_default_modules() {
        return [
            'meta'              => true, // Titles, Meta descriptions, OpenGraph, Twitter
            'content_analyzer'  => true, // Real-time 0-100 Score, checks, AI fix
            'schema'            => true, // JSON-LD schema (FAQ, Article, HowTo)
            'sitemap'           => true, // Dynamic XML Sitemaps + XSL
            'redirection'       => true, // 301/302 Redirects & 404 Monitor
            'internal_linking'  => true, // AI Topic clustering & link recommendations
            'instant_indexing'  => true, // IndexNow & Google Indexing
            'tools'             => true, // Robots.txt, .htaccess
            'migration'         => true, // 1-Click Migration Wizard for Yoast & Rank Math
            'analytics'         => true, // GA4, Google Search Console, Bing & Clarity
        ];
    }

    /**
     * Cached merged options array. Populated on first read and invalidated by set().
     *
     * @var array|null
     */
    private static $cache = null;

    /**
     * Retrieve all options or a specific option by key.
     *
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public static function get($key = null, $default = null) {
        if (self::$cache === null) {
            $options = get_option(self::OPTION_KEY, []);
            self::$cache = wp_parse_args($options, self::get_defaults());
        }

        if ($key === null) {
            return self::$cache;
        }

        return isset(self::$cache[$key]) ? self::$cache[$key] : $default;
    }

    /**
     * Drop the cached options array.
     */
    public static function flush_cache() {
        self::$cache = null;
    }

    /**
     * Update an individual option or all options.
     *
     * @param string|array $key
     * @param mixed $value
     * @return bool
     */
    public static function set($key, $value = null) {
        $options = get_option(self::OPTION_KEY, []);

        if (is_array($key)) {
            $options = array_merge($options, $key);
        } else {
            $options[$key] = $value;
        }

        self::flush_cache();

        return update_option(self::OPTION_KEY, $options);
    }

    /**
     * Get module active states.
     *
     * @return array
     */
    public static function get_modules() {
        $modules = get_option(self::MODULES_KEY, []);
        $defaults = self::get_default_modules();
        return wp_parse_args($modules, $defaults);
    }

    /**
     * Check if a specific module is active.
     *
     * @param string $module_id
     * @return bool
     */
    public static function is_module_active($module_id) {
        $modules = self::get_modules();
        return !empty($modules[$module_id]);
    }

    /**
     * Set module status.
     *
     * @param string $module_id
     * @param bool $status
     * @return bool
     */
    public static function set_module_status($module_id, $status) {
        $modules = self::get_modules();
        $modules[$module_id] = (bool) $status;
        return update_option(self::MODULES_KEY, $modules);
    }
}
