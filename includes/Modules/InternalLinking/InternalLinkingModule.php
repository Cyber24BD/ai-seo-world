<?php
namespace SeoWorld\Modules\InternalLinking;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

class InternalLinkingModule implements ModuleInterface {
    public function get_id(): string {
        return 'internal_linking';
    }

    public function get_title(): string {
        return __('Smart AI Internal Linking', 'seo-world');
    }

    public function get_description(): string {
        return __('Automated contextual internal linking suggestions with recommended anchor texts to build impenetrable topical authority.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-admin-links';
    }

    public function get_category(): string {
        return __('AI Intelligence', 'seo-world');
    }

    public function init(): void {
        // Hooks can be added here or endpoints invoked on-demand in the editor
    }
}
