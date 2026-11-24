<?php
namespace SeoWorld\Modules\Redirection;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

class RedirectionModule implements ModuleInterface {
    public function get_id(): string {
        return 'redirection';
    }

    public function get_title(): string {
        return __('Redirections & 404 Monitor', 'seo-world');
    }

    public function get_description(): string {
        return __('Create 301, 302, 307, and 410 redirects with regex support, track 404 errors automatically, and prevent broken links.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-randomize';
    }

    public function get_category(): string {
        return __('Advanced', 'seo-world');
    }

    public function init(): void {
        RedirectEngine::init();
        Monitor404::init();
    }
}
