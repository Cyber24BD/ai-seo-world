<?php
namespace SeoWorld\Modules\Meta;

use SeoWorld\Modules\ModuleInterface;
use SeoWorld\Modules\Schema\SchemaFields;

if (!defined('ABSPATH')) {
    exit;
}

class MetaModule implements ModuleInterface {
    public function get_id(): string {
        return 'meta';
    }

    public function get_title(): string {
        return __('Meta Titles & Descriptions', 'seo-world');
    }

    public function get_description(): string {
        return __('Full control over SEO titles, meta descriptions, robots meta tags, OpenGraph and Twitter cards with real-time Google SERP preview.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-admin-site-alt3';
    }

    public function get_category(): string {
        return __('Core SEO', 'seo-world');
    }

    public function init(): void {
        FrontendTags::init();
        MetaBox::init();
        add_action('init', [__CLASS__, 'register_meta_fields']);
    }

    /**
     * Register post meta fields with REST API support so Gutenberg can read and write directly.
     */
    public static function register_meta_fields() {
        $meta_keys = [
            '_seo_world_title'              => 'string',
            '_seo_world_description'        => 'string',
            '_seo_world_focus_keyword'      => 'string',
            '_seo_world_secondary_keywords' => 'string',
            '_seo_world_search_intent'      => 'string',
            '_seo_world_canonical'          => 'string',
            '_seo_world_schema_type'        => 'string',
            '_seo_world_og_title'           => 'string',
            '_seo_world_og_desc'            => 'string',
            '_seo_world_og_image'           => 'string',
            '_seo_world_score'              => 'integer',
            '_seo_world_noindex'            => 'integer',
            '_seo_world_nofollow'           => 'integer',
        ];

        // Rich schema field values (price, address, ingredients, steps, ...).
        foreach (SchemaFields::get_meta_keys() as $schema_key) {
            $meta_keys[$schema_key] = 'string';
        }

        $post_types = array_unique(array_merge(['post', 'page'], get_post_types(['public' => true])));

        foreach ($post_types as $pt) {
            foreach ($meta_keys as $key => $type) {
                register_post_meta($pt, $key, [
                    'show_in_rest'  => true,
                    'single'        => true,
                    'type'          => $type,
                    'auth_callback' => function() {
                        return current_user_can('edit_posts');
                    }
                ]);
            }
        }
    }
}
