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
    }
}
