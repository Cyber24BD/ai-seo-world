<?php
namespace SeoWorld\Admin;

use SeoWorld\Modules\Schema\SchemaTypes;

if (!defined('ABSPATH')) {
    exit;
}

class Assets {
    public static function init() {
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('enqueue_block_editor_assets', [__CLASS__, 'enqueue_block_editor_assets']);
    }

    /**
     * Schema type choices shared with both editor scripts.
     *
     * @return array
     */
    private static function get_schema_type_options(): array {
        $options = [];

        foreach (SchemaTypes::get_all() as $id => $spec) {
            $options[] = [
                'value' => $id,
                'label' => $spec['label'],
            ];
        }

        return $options;
    }

    /**
     * Enqueue the shared media alt-text script and its REST configuration.
     */
    private static function enqueue_alt_text_script() {
        wp_enqueue_script(
            'seo-world-alt-text',
            SEO_WORLD_URL . 'assets/js/media-alt-text.js',
            ['jquery'],
            SEO_WORLD_VERSION,
            true
        );

        wp_localize_script('seo-world-alt-text', 'seoWorldAltData', [
            'restUrl' => esc_url_raw(rest_url('seo-world/v1/')),
            'nonce'   => wp_create_nonce('wp_rest'),
            'i18n'    => [
                'generating' => __('Generating...', 'seo-world'),
                'generated'  => __('Generated and saved.', 'seo-world'),
                'saving'     => __('Saving...', 'seo-world'),
                'saved'      => __('Saved.', 'seo-world'),
                'failed'     => __('Action failed. Check API key settings.', 'seo-world'),
            ],
        ]);
    }

    public static function enqueue_assets($hook) {
        $screen = get_current_screen();
        $is_post_edit = $screen && in_array($screen->base, ['post', 'post-new'], true);
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

        // 1. Post & Page Editor Screen (Gutenberg & Classic)
        if ($is_post_edit || in_array($hook, ['post.php', 'post-new.php'], true)) {
            wp_enqueue_media();

            wp_enqueue_style(
                'seo-world-metabox',
                SEO_WORLD_URL . 'assets/css/metabox.css',
                [],
                SEO_WORLD_VERSION
            );

            wp_enqueue_script(
                'seo-world-metabox',
                SEO_WORLD_URL . 'assets/js/editor-metabox.js',
                ['jquery'],
                SEO_WORLD_VERSION,
                true
            );

            global $post;
            $post_id = $post ? $post->ID : (isset($_GET['post']) ? (int) $_GET['post'] : 0);

            wp_localize_script('seo-world-metabox', 'seoWorldData', [
                'restUrl'  => esc_url_raw(rest_url('seo-world/v1/')),
                'nonce'    => wp_create_nonce('wp_rest'),
                'postId'   => $post_id,
                'homeUrl'  => home_url('/'),
                'siteName' => get_bloginfo('name'),
                'schemaTypes' => self::get_schema_type_options(),
                'i18n'     => [
                    'generating'  => __('Generating with AI...', 'seo-world'),
                    'analyzing'   => __('Analyzing content...', 'seo-world'),
                    'failed'      => __('Action failed. Check API key settings.', 'seo-world'),
                    'useThis'     => __('Use This', 'seo-world'),
                    'close'       => __('Close', 'seo-world'),
                    'scoreGood'   => __('Great SEO', 'seo-world'),
                    'scoreOk'     => __('Needs Work', 'seo-world'),
                    'scoreBad'    => __('Poor SEO', 'seo-world'),
                ]
            ]);

            self::enqueue_alt_text_script();
        }

        // 1b. Media Library screens (alt text field in the attachment details panel)
        if (in_array($hook, ['upload.php', 'media.php'], true)) {
            self::enqueue_alt_text_script();
        }

        // 2. SEO World Admin Dashboard pages
        if (strpos($hook, 'seo-world') !== false) {
            wp_enqueue_style(
                'seo-world-admin',
                SEO_WORLD_URL . 'assets/css/admin-dashboard.css',
                [],
                SEO_WORLD_VERSION
            );

            wp_enqueue_script(
                'seo-world-admin',
                SEO_WORLD_URL . 'assets/js/admin-dashboard.js',
                ['jquery'],
                SEO_WORLD_VERSION,
                true
            );

            wp_localize_script('seo-world-admin', 'seoWorldAdminData', [
                'restUrl' => esc_url_raw(rest_url('seo-world/v1/')),
                'nonce'   => wp_create_nonce('wp_rest'),
                'i18n'    => [
                    'testing'      => __('Testing Connection...', 'seo-world'),
                    'connected'    => __('Connected Successfully!', 'seo-world'),
                    'failed'       => __('Connection Failed.', 'seo-world'),
                    'confirmClear' => __('Are you sure you want to clear all 404 logs?', 'seo-world'),
                ]
            ]);

            if ($page === 'seo-world-bulk') {
                wp_enqueue_script(
                    'seo-world-bulk',
                    SEO_WORLD_URL . 'assets/js/bulk-editor.js',
                    ['jquery'],
                    SEO_WORLD_VERSION,
                    true
                );

                wp_localize_script('seo-world-bulk', 'seoWorldBulkData', [
                    'restUrl' => esc_url_raw(rest_url('seo-world/v1/')),
                    'nonce'   => wp_create_nonce('wp_rest'),
                    'i18n'    => [
                        'selectOne'       => __('Select at least one post.', 'seo-world'),
                        'saving'          => __('Saving...', 'seo-world'),
                        'saved'           => __('Saved', 'seo-world'),
                        'failedStatus'    => __('Failed', 'seo-world'),
                        'saveSummary'     => __('Saved %1$d, failed %2$d.', 'seo-world'),
                        'generating'      => __('Generating with AI... This can take a few moments.', 'seo-world'),
                        'generated'       => __('Generated', 'seo-world'),
                        'generateSummary' => __('Generated %1$d, failed %2$d.', 'seo-world'),
                        'failed'          => __('Action failed. Check API key settings.', 'seo-world'),
                    ],
                ]);
            }

            if ($page === 'seo-world-alt-text') {
                self::enqueue_alt_text_script();
            }
        }
    }

    /**
     * Enqueue dedicated Gutenberg Block Editor native sidebar script.
     */
    public static function enqueue_block_editor_assets() {
        wp_enqueue_script(
            'seo-world-gutenberg-sidebar',
            SEO_WORLD_URL . 'assets/js/gutenberg-sidebar.js',
            ['wp-plugins', 'wp-editor', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-compose', 'jquery'],
            SEO_WORLD_VERSION,
            true
        );

        global $post;
        $post_id = $post ? $post->ID : (isset($_GET['post']) ? (int) $_GET['post'] : 0);

        wp_localize_script('seo-world-gutenberg-sidebar', 'seoWorldData', [
            'restUrl'  => esc_url_raw(rest_url('seo-world/v1/')),
            'nonce'    => wp_create_nonce('wp_rest'),
            'postId'   => $post_id,
            'homeUrl'  => home_url('/'),
            'siteName' => get_bloginfo('name'),
            'schemaTypes' => self::get_schema_type_options(),
        ]);
    }
}
