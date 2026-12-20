<?php
namespace SeoWorld\Modules\Sitemap;

use SeoWorld\Modules\ModuleInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class SitemapModule implements ModuleInterface {
    public function get_id(): string {
        return 'sitemap';
    }

    public function get_title(): string {
        return __('Ultra-Fast XML Sitemaps', 'seo-world');
    }

    public function get_description(): string {
        return __('Automated XML Sitemaps index for posts, pages, categories, and images with modern XSL viewer for search engines.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-networking';
    }

    public function get_category(): string {
        return __('Core SEO', 'seo-world');
    }

    public function init(): void {
        add_action('init', [__CLASS__, 'register_rewrites']);
        add_filter('query_vars', [__CLASS__, 'register_query_vars']);
        add_action('template_redirect', [__CLASS__, 'handle_request'], 1);
    }

    public static function register_rewrites() {
        add_rewrite_rule('^sitemap_index\.xml$', 'index.php?seo_world_sitemap_index=1', 'top');
        add_rewrite_rule('^([a-zA-Z0-9_-]+)-sitemap\.xml$', 'index.php?seo_world_sitemap_type=$matches[1]', 'top');
        add_rewrite_rule('^([a-zA-Z0-9_-]+)-sitemap-(\d+)\.xml$', 'index.php?seo_world_sitemap_type=$matches[1]&seo_world_sitemap_page=$matches[2]', 'top');
        add_rewrite_rule('^seo-world-sitemap\.xsl$', 'index.php?seo_world_sitemap_xsl=1', 'top');
    }

    public static function register_query_vars($vars) {
        $vars[] = 'seo_world_sitemap_index';
        $vars[] = 'seo_world_sitemap_type';
        $vars[] = 'seo_world_sitemap_page';
        $vars[] = 'seo_world_sitemap_xsl';
        return $vars;
    }

    public static function handle_request() {
        if (get_query_var('seo_world_sitemap_xsl')) {
            XslStylesheet::output();
        }

        if (get_query_var('seo_world_sitemap_index')) {
            SitemapGenerator::render_index();
        }

        $type = get_query_var('seo_world_sitemap_type');
        if (!empty($type)) {
            $taxonomies = Options::get('sitemap_taxonomies', ['category']);
            if (in_array($type, $taxonomies, true)) {
                SitemapGenerator::render_taxonomy($type);
            } elseif (post_type_exists($type)) {
                SitemapGenerator::render_post_type($type, (int) get_query_var('seo_world_sitemap_page', 1));
            } else {
                // Unknown post type: answer with a real 404 instead of an empty 200.
                global $wp_query;
                $wp_query->set_404();
                status_header(404);
            }
        }
    }
}
