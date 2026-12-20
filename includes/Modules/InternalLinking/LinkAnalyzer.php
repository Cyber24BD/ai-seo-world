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
    const CANDIDATE_POOL = 100;
    const MAX_SUGGESTIONS = 25;

    /**
     * Get candidate posts and request AI recommendations.
     *
     * Candidates are drawn from a bounded pool of recent published posts and
     * ranked by relevance to the current title/content before the top matches
     * are sent to the model, keeping token usage predictable on large sites.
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

        $posts = get_posts([
            'post_type'               => ['post', 'page'],
            'post_status'             => 'publish',
            'posts_per_page'          => self::CANDIDATE_POOL,
            'exclude'                 => [$post_id],
            'orderby'                 => 'date',
            'order'                   => 'DESC',
            'no_found_rows'           => true,
            'update_post_term_cache'  => false,
            'update_post_meta_cache'  => true,
            'suppress_filters'        => true,
        ]);

        if (empty($posts)) {
            return [
                'recommendations' => [],
                'message'         => __('Not enough published posts to suggest internal links.', 'seo-world'),
            ];
        }

        $focus_keyword = (string) get_post_meta($post_id, '_seo_world_focus_keyword', true);
        $source_terms = self::extract_terms($title . ' ' . $focus_keyword . ' ' . wp_strip_all_tags($content));
        $now = time();

        $scored = [];
        foreach ($posts as $p) {
            $keyword = (string) get_post_meta($p->ID, '_seo_world_focus_keyword', true);
            $candidate_text = $p->post_title . ' ' . $keyword . ' ' . substr($p->post_content, 0, 8000);
            $candidate_terms = self::extract_terms($candidate_text);

            $overlap = 0;
            if (!empty($source_terms) && !empty($candidate_terms)) {
                $overlap = count(array_intersect_key($source_terms, $candidate_terms));
            }

            $score = $overlap;

            // Strong boost when the target focus keyword is explicitly mentioned.
            if ($keyword !== '') {
                $kw = strtolower(trim($keyword));
                if (stripos($title . ' ' . wp_strip_all_tags($content), $kw) !== false) {
                    $score += 8;
                }
                if (stripos($p->post_title, $kw) !== false || stripos($focus_keyword, $kw) !== false) {
                    $score += 4;
                }
            }

            // Mild recency preference so ties favour fresh content.
            $age_days = max(0, ($now - (int) strtotime($p->post_date_gmt . ' UTC')) / DAY_IN_SECONDS);
            $score += max(0, 2 - ($age_days / 180));

            $scored[] = [
                'score' => $score,
                'date'  => (int) strtotime($p->post_date_gmt . ' UTC'),
                'post'  => $p,
                'keyword' => $keyword,
            ];
        }

        usort($scored, function ($a, $b) {
            if ($a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }
            return $b['date'] <=> $a['date'];
        });

        $candidates = [];
        foreach (array_slice($scored, 0, self::MAX_SUGGESTIONS) as $item) {
            $p = $item['post'];
            $candidates[] = [
                'id'      => $p->ID,
                'title'   => $p->post_title,
                'url'     => get_permalink($p->ID),
                'keyword' => $item['keyword'],
            ];
        }

        return AiManager::instance()->suggest_internal_links($title, $content, $candidates);
    }

    /**
     * Tokenise text into lowercase meaningful terms (set keyed by term).
     *
     * @param string $text
     * @return array<string,int>
     */
    private static function extract_terms($text) {
        $text = strtolower(wp_strip_all_tags((string) $text));
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $text, $matches);

        $stopwords = [
            'the', 'and', 'for', 'with', 'from', 'that', 'this', 'your', 'you', 'are',
            'was', 'were', 'have', 'has', 'had', 'not', 'but', 'can', 'will', 'all',
            'any', 'our', 'out', 'into', 'about', 'how', 'what', 'why', 'when', 'where',
            'who', 'which', 'their', 'there', 'they', 'them', 'more', 'most', 'than',
            'then', 'also', 'been', 'being', 'its', 'it\'s', 'use', 'using', 'used',
            'one', 'two', 'new', 'best', 'guide', 'post', 'page',
        ];

        $terms = [];
        foreach ($matches[0] as $term) {
            if (in_array($term, $stopwords, true)) {
                continue;
            }
            $terms[$term] = 1;
        }
        return $terms;
    }
}
