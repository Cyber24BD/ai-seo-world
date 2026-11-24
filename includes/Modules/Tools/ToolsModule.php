<?php
namespace SeoWorld\Modules\Tools;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

class ToolsModule implements ModuleInterface {
    public function get_id(): string {
        return 'tools';
    }

    public function get_title(): string {
        return __('Webmaster & File Tools', 'seo-world');
    }

    public function get_description(): string {
        return __('Edit virtual robots.txt, manage .htaccess directives, and perform site-wide SEO audits.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-admin-tools';
    }

    public function get_category(): string {
        return __('Advanced', 'seo-world');
    }

    public function init(): void {
        RobotsTxt::init();
    }
}
