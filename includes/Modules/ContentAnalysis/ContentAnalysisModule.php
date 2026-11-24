<?php
namespace SeoWorld\Modules\ContentAnalysis;

use SeoWorld\Modules\ModuleInterface;

if (!defined('ABSPATH')) {
    exit;
}

class ContentAnalysisModule implements ModuleInterface {
    public function get_id(): string {
        return 'content_analyzer';
    }

    public function get_title(): string {
        return __('Content AI Analyzer & Real-time Scoring', 'seo-world');
    }

    public function get_description(): string {
        return __('Live 0-100 SEO score gauge, keyword density metrics, readability checks, and AI auto-fixes directly in the post editor.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-chart-pie';
    }

    public function get_category(): string {
        return __('AI Intelligence', 'seo-world');
    }

    public function init(): void {
        // Save score on post save
        add_action('save_post', [__CLASS__, 'calculate_and_save_score'], 20, 2);

        // Add SEO Score column to admin post & page tables
        add_filter('manage_posts_columns', [__CLASS__, 'add_score_column']);
        add_action('manage_posts_custom_column', [__CLASS__, 'render_score_column'], 10, 2);
        add_filter('manage_pages_columns', [__CLASS__, 'add_score_column']);
        add_action('manage_pages_custom_column', [__CLASS__, 'render_score_column'], 10, 2);
    }

    /**
     * Compute and save score when post is saved.
     */
    public static function calculate_and_save_score($post_id, $post) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        $kw        = get_post_meta($post_id, '_seo_world_focus_keyword', true);
        $sec_kws   = get_post_meta($post_id, '_seo_world_secondary_keywords', true);
        $title     = get_post_meta($post_id, '_seo_world_title', true);
        if (empty($title)) {
            $title = $post->post_title;
        }
        $desc = get_post_meta($post_id, '_seo_world_description', true);

        $result = Analyzer::analyze($kw, $sec_kws, $title, $desc, $post->post_content, $post->post_name);
        update_post_meta($post_id, '_seo_world_score', $result['score']);
        if (!empty($result['search_intent'])) {
            update_post_meta($post_id, '_seo_world_search_intent', $result['search_intent']);
        }
    }

    /**
     * Add SEO Score column header.
     */
    public static function add_score_column($columns) {
        $columns['seo_world_score'] = __('SEO Score', 'seo-world');
        return $columns;
    }

    /**
     * Render SEO Score badge in admin post table.
     */
    public static function render_score_column($column, $post_id) {
        if ($column === 'seo_world_score') {
            $score = (int) get_post_meta($post_id, '_seo_world_score', true);
            $kw = get_post_meta($post_id, '_seo_world_focus_keyword', true);

            $badge_class = 'sw-score-bad';
            if ($score >= 80) {
                $badge_class = 'sw-score-good';
            } elseif ($score >= 50) {
                $badge_class = 'sw-score-ok';
            }

            echo '<div class="sw-admin-score-badge ' . esc_attr($badge_class) . '">';
            echo '<strong>' . ($score > 0 ? esc_html($score) : '--') . '</strong>/100';
            if (!empty($kw)) {
                echo '<span class="sw-admin-col-kw" title="' . esc_attr($kw) . '">' . esc_html(wp_trim_words($kw, 3)) . '</span>';
            }
            echo '</div>';
        }
    }
}
