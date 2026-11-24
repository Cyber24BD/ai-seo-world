<?php
namespace SeoWorld\Modules\InternalLinking;

use SeoWorld\AI\AiManager;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Scans content and provides intelligent AI-backed internal linking suggestions.
 */
class LinkAnalyzer {
    /**
     * Get candidate posts and request AI recommendations.
     *
     * @param int $post_id
     * @param string $content
     * @param string $title
     * @return array
     */
    public static function get_suggestions($post_id, $content, $title = '') {
        if (empty($title)) {
            $title = get_the_title($post_id);
        }

        // Fetch candidate published posts (up to 30 most recent)
        $posts = get_posts([
            'post_type'      => ['post', 'page'],
            'post_status'    => 'publish',
            'posts_per_page' => 25,
            'exclude'        => [$post_id],
            'orderby'        => 'date',
            'order'          => 'DESC',
        ]);

        if (empty($posts)) {
            return [
                'recommendations' => [],
                'message'         => __('Not enough published posts to suggest internal links.', 'seo-world')
            ];
        }

        $candidates = [];
        foreach ($posts as $p) {
            $candidates[] = [
                'id'       => $p->ID,
                'title'    => $p->post_title,
                'url'      => get_permalink($p->ID),
                'keyword'  => get_post_meta($p->ID, '_seo_world_focus_keyword', true),
            ];
        }

        return AiManager::instance()->suggest_internal_links($title, $content, $candidates);
    }
}
