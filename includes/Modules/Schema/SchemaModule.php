<?php
namespace SeoWorld\Modules\Schema;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

class SchemaModule implements ModuleInterface {
    public function get_id(): string {
        return 'schema';
    }

    public function get_title(): string {
        return __('Automated Rich Schema (JSON-LD)', 'seo-world');
    }

    public function get_description(): string {
        return __('Google-valid JSON-LD graph with 23 selectable rich types — Article, Product, LocalBusiness, Event, Course, JobPosting, Recipe, HowTo, VideoObject and more — plus WebSite, Organization, BreadcrumbList, CollectionPage and AI-extracted FAQs.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-media-code';
    }

    public function get_category(): string {
        return __('Core SEO', 'seo-world');
    }

    public function init(): void {
        add_action('wp_head', [SchemaGenerator::class, 'render'], 20);
        add_shortcode('seo_world_breadcrumbs', [Breadcrumbs::class, 'render_shortcode']);

        if (!function_exists('register_block_type')) {
            return;
        }

        wp_register_script(
            'seo-world-breadcrumbs-block',
            SEO_WORLD_URL . 'assets/js/breadcrumbs-block.js',
            ['wp-blocks', 'wp-element'],
            SEO_WORLD_VERSION,
            true
        );

        register_block_type('seo-world/breadcrumbs', [
            'api_version'     => 2,
            'render_callback' => [Breadcrumbs::class, 'render_block'],
            'editor_script'   => 'seo-world-breadcrumbs-block',
        ]);
    }
}
