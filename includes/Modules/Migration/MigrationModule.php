<?php
namespace SeoWorld\Modules\Migration;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * MigrationModule
 * Modular 1-click SEO migration system for importing legacy SEO plugin data.
 */
class MigrationModule implements ModuleInterface {
    public function get_id(): string {
        return 'migration';
    }

    public function get_title(): string {
        return __('SEO Migration Wizard', 'seo-world');
    }

    public function get_description(): string {
        return __('1-Click migration engine to import titles, descriptions, multi-focus keywords, redirects, and webmaster verification codes from Yoast SEO or Rank Math.', 'seo-world');
    }

    public function get_icon(): string {
        return 'refresh';
    }

    public function get_category(): string {
        return __('Advanced Tools', 'seo-world');
    }

    public function init(): void {
        // Module initialized
    }
}
