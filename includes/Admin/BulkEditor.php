<?php
namespace SeoWorld\Admin;

use SeoWorld\Modules\ContentAnalysis\Analyzer;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bulk SEO metadata editor: list-table columns, admin screen query and shared save helpers.
 */
class BulkEditor {
    /**
     * Whether this request added the fallback score column (ContentAnalysis module inactive).
     * @var bool
     */
    private static $own_score_column = false;

    public static function init() {
        foreach (self::get_post_types() as $post_type) {
            add_filter("manage_{$post_type}_posts_columns", [__CLASS__, 'add_columns'], 20);
            add_action("manage_{$post_type}_posts_custom_column", [__CLASS__, 'render_column'], 10, 2);
        }
    }

    /**
     * Post types supported by the bulk editor.
     *
     * @return string[]
     */
    public static function get_post_types(): array {
        return ['post', 'page'];
    }

    public static function add_columns($columns) {
        $columns['seo_world_title']         = __('SEO Title', 'seo-world');
        $columns['seo_world_description']   = __('Meta Description', 'seo-world');
        $columns['seo_world_focus_keyword'] = __('Focus Keyword', 'seo-world');

        if (!isset($columns['seo_world_score'])) {
            $columns['seo_world_score'] = __('SEO Score', 'seo-world');
            self::$own_score_column = true;
        }

        return $columns;
    }

    public static function render_column($column, $post_id) {
        if ($column === 'seo_world_title') {
            $value = (string) get_post_meta($post_id, '_seo_world_title', true);
            echo $value !== '' ? esc_html($value) : '&mdash;';
            return;
        }

        if ($column === 'seo_world_description') {
            $value = (string) get_post_meta($post_id, '_seo_world_description', true);
            echo $value !== '' ? esc_html(wp_trim_words($value, 12)) : '&mdash;';
            return;
        }

        if ($column === 'seo_world_focus_keyword') {
            $value = (string) get_post_meta($post_id, '_seo_world_focus_keyword', true);
            echo $value !== '' ? esc_html($value) : '&mdash;';
            return;
        }

        if ($column === 'seo_world_score' && self::$own_score_column) {
            $score = (int) get_post_meta($post_id, '_seo_world_score', true);
            $class = $score >= 80 ? 'sw-score-good' : ($score >= 50 ? 'sw-score-ok' : 'sw-score-bad');
            echo '<div class="sw-admin-score-badge ' . esc_attr($class) . '"><strong>' . ($score > 0 ? esc_html($score) : '--') . '</strong>/100</div>';
        }
    }

    /**
     * Query the current page of posts and render the bulk editor template.
     */
    public static function render_page() {
        $paged  = max(1, (int) ($_GET['paged'] ?? 1));
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

        $query_args = [
            'post_type'           => self::get_post_types(),
            'post_status'         => ['publish', 'draft', 'pending', 'private', 'future'],
            'posts_per_page'      => 50,
            'paged'               => $paged,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
        ];
        if ($search !== '') {
            $query_args['s'] = $search;
        }

        $query = new \WP_Query($query_args);
        $posts = $query->posts;

        if (!empty($posts)) {
            update_meta_cache('post', wp_list_pluck($posts, 'ID'));
        }

        include SEO_WORLD_PATH . 'templates/bulk-editor.php';
    }

    /**
     * Sanitize and save bulk-editable metadata for one post, then refresh its score.
     *
     * @param int   $post_id
     * @param array $fields Keys: title, description, focus_keyword.
     * @return int Updated score.
     */
    public static function save_post_meta(int $post_id, array $fields): int {
        $allowed = [
            'title'         => '_seo_world_title',
            'description'   => '_seo_world_description',
            'focus_keyword' => '_seo_world_focus_keyword',
        ];

        foreach ($allowed as $field => $meta_key) {
            if (!array_key_exists($field, $fields)) {
                continue;
            }
            $value = sanitize_text_field((string) $fields[$field]);
            update_post_meta($post_id, $meta_key, $value);
        }

        return self::recalculate_score($post_id);
    }

    /**
     * Re-run the algorithmic analyzer and save the updated score.
     *
     * @param int $post_id
     * @return int
     */
    public static function recalculate_score(int $post_id): int {
        $post = get_post($post_id);
        if (!$post) {
            return 0;
        }

        $kw      = (string) get_post_meta($post_id, '_seo_world_focus_keyword', true);
        $sec_kws = (string) get_post_meta($post_id, '_seo_world_secondary_keywords', true);
        $title   = (string) get_post_meta($post_id, '_seo_world_title', true);
        if ($title === '') {
            $title = $post->post_title;
        }
        $desc = (string) get_post_meta($post_id, '_seo_world_description', true);

        $result = Analyzer::analyze($kw, $sec_kws, $title, $desc, $post->post_content, $post->post_name);
        $score  = (int) ($result['score'] ?? 0);

        update_post_meta($post_id, '_seo_world_score', $score);
        if (!empty($result['search_intent'])) {
            update_post_meta($post_id, '_seo_world_search_intent', $result['search_intent']);
        }

        return $score;
    }
}
