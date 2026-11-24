<?php
namespace SeoWorld\Modules\ContentAnalysis;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Advanced Multi-Focus Keyword & Search Intent Scoring Engine
 * Evaluates Primary Keyword, up to 4 Secondary Keywords, and Search Intent Alignment.
 */
class Analyzer {
    /**
     * Analyze post content, primary keyword, secondary keywords, and intent.
     *
     * @param string $primary_kw
     * @param array|string $secondary_kws
     * @param string $title
     * @param string $description
     * @param string $content
     * @param string $slug
     * @return array
     */
    public static function analyze($primary_kw, $secondary_kws, $title, $description, $content, $slug = '') {
        $primary_kw = trim(mb_strtolower($primary_kw));
        
        if (is_string($secondary_kws)) {
            $secondary_kws = array_filter(array_map('trim', explode(',', mb_strtolower($secondary_kws))));
        }
        $secondary_kws = array_slice((array)$secondary_kws, 0, 4);

        $clean_content = wp_strip_all_tags($content);
        $word_count = str_word_count($clean_content);

        $checks = [];
        $score = 0;

        // 1. Primary Keyword in Title (15 pts)
        $kw_in_title = (!empty($primary_kw) && !empty($title) && mb_stripos($title, $primary_kw) !== false);
        $score += $kw_in_title ? 15 : 0;
        $checks['kw_in_title'] = [
            'label'   => __('Primary Keyword in SEO Title', 'seo-world'),
            'passed'  => $kw_in_title,
            'message' => $kw_in_title ? __('Primary keyword appears in the SEO title.', 'seo-world') : __('Add your primary keyword to the SEO Title.', 'seo-world'),
            'points'  => 15
        ];

        // 2. Primary Keyword in Meta Description (10 pts)
        $kw_in_desc = (!empty($primary_kw) && !empty($description) && mb_stripos($description, $primary_kw) !== false);
        $score += $kw_in_desc ? 10 : 0;
        $checks['kw_in_desc'] = [
            'label'   => __('Primary Keyword in Meta Description', 'seo-world'),
            'passed'  => $kw_in_desc,
            'message' => $kw_in_desc ? __('Primary keyword appears in the meta description.', 'seo-world') : __('Include your primary keyword in the meta description.', 'seo-world'),
            'points'  => 10
        ];

        // 3. Primary Keyword in URL Slug (10 pts)
        $kw_in_slug = false;
        if (!empty($primary_kw) && !empty($slug)) {
            $kw_slug_part = sanitize_title($primary_kw);
            $kw_in_slug = (mb_stripos($slug, $kw_slug_part) !== false);
        }
        $score += $kw_in_slug ? 10 : 0;
        $checks['kw_in_slug'] = [
            'label'   => __('Primary Keyword in URL Permalink', 'seo-world'),
            'passed'  => $kw_in_slug,
            'message' => $kw_in_slug ? __('Primary keyword is present in the permalink slug.', 'seo-world') : __('Include the primary keyword in the URL slug.', 'seo-world'),
            'points'  => 10
        ];

        // 4. Primary Keyword in First 10% of Content (15 pts)
        $kw_in_intro = false;
        if (!empty($primary_kw) && !empty($clean_content)) {
            $intro_len = max(200, (int) (mb_strlen($clean_content) * 0.1));
            $intro = mb_substr($clean_content, 0, $intro_len);
            $kw_in_intro = (mb_stripos($intro, $primary_kw) !== false);
        }
        $score += $kw_in_intro ? 15 : 0;
        $checks['kw_in_intro'] = [
            'label'   => __('Primary Keyword in Introduction (First 10%)', 'seo-world'),
            'passed'  => $kw_in_intro,
            'message' => $kw_in_intro ? __('Primary keyword appears early in the introduction.', 'seo-world') : __('Place your target keyword in the first paragraph.', 'seo-world'),
            'points'  => 15
        ];

        // 5. Keyword Density (10 pts)
        $kw_count = 0;
        $density = 0;
        if (!empty($primary_kw) && $word_count > 0) {
            $kw_count = substr_count(mb_strtolower($clean_content), $primary_kw);
            $density = round(($kw_count / $word_count) * 100, 2);
        }
        $density_passed = ($density >= 0.7 && $density <= 2.8);
        $score += $density_passed ? 10 : ($density > 0 ? 5 : 0);
        $checks['kw_density'] = [
            'label'   => __('Primary Keyword Density', 'seo-world'),
            'passed'  => $density_passed,
            'message' => sprintf(__('Primary keyword appears %d times (%s%% density). Optimal: 0.8%% - 2.5%%.', 'seo-world'), $kw_count, $density),
            'density' => $density,
            'points'  => 10
        ];

        // 6. Content Word Count (15 pts)
        $len_passed = ($word_count >= 600);
        $score += ($word_count >= 600) ? 15 : (($word_count >= 300) ? 8 : 2);
        $checks['content_length'] = [
            'label'   => __('Content Depth & Word Count', 'seo-world'),
            'passed'  => $len_passed,
            'message' => sprintf(__('Draft contains %d words. Recommended for competitive ranking: 600+ words.', 'seo-world'), $word_count),
            'words'   => $word_count,
            'points'  => 15
        ];

        // 7. Subheadings Structure (H2, H3) (10 pts)
        $headings_count = preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>/i', $content, $h_matches);
        $headings_passed = ($headings_count >= 2);
        $score += $headings_passed ? 10 : ($headings_count > 0 ? 5 : 0);
        $checks['subheadings'] = [
            'label'   => __('Subheadings Structure (H2, H3)', 'seo-world'),
            'passed'  => $headings_passed,
            'message' => sprintf(__('Found %d subheadings. Clear subheadings improve scannability and semantic crawl.', 'seo-world'), $headings_count),
            'points'  => 10
        ];

        // 8. Secondary Keywords Analysis (10 pts)
        $secondary_results = [];
        $sec_passed_count = 0;
        foreach ($secondary_kws as $sec_kw) {
            $sec_kw = trim(mb_strtolower($sec_kw));
            if (empty($sec_kw)) continue;

            $in_content = (mb_stripos($clean_content, $sec_kw) !== false);
            $in_heading = false;
            if (!empty($h_matches[1])) {
                foreach ($h_matches[1] as $heading_text) {
                    if (mb_stripos(wp_strip_all_tags($heading_text), $sec_kw) !== false) {
                        $in_heading = true;
                        break;
                    }
                }
            }

            if ($in_content) {
                $sec_passed_count++;
            }

            $secondary_results[] = [
                'keyword'    => $sec_kw,
                'in_content' => $in_content,
                'in_heading' => $in_heading,
            ];
        }

        $sec_score = 0;
        if (!empty($secondary_kws)) {
            $sec_percent = $sec_passed_count / count($secondary_kws);
            $sec_score = round($sec_percent * 10);
            $score += $sec_score;
            $checks['secondary_keywords'] = [
                'label'   => __('Secondary Keywords Integration', 'seo-world'),
                'passed'  => ($sec_passed_count === count($secondary_kws)),
                'message' => sprintf(__('%d of %d secondary keywords integrated into content.', 'seo-world'), $sec_passed_count, count($secondary_kws)),
                'points'  => 10,
                'details' => $secondary_results
            ];
        } else {
            // If no secondary keywords provided, give credit to content length & structure
            $score += 5;
        }

        // 9. Links (5 pts)
        $has_internal = false;
        $has_external = false;
        if (preg_match_all('/<a\s+[^>]*href=["\']([^"\']+)["\']/i', $content, $a_matches)) {
            $site_host = wp_parse_url(home_url(), PHP_URL_HOST);
            foreach ($a_matches[1] as $href) {
                $link_host = wp_parse_url($href, PHP_URL_HOST);
                if (empty($link_host) || $link_host === $site_host) {
                    $has_internal = true;
                } else {
                    $has_external = true;
                }
            }
        }
        $links_passed = ($has_internal && $has_external);
        $score += $links_passed ? 5 : (($has_internal || $has_external) ? 3 : 0);
        $checks['links'] = [
            'label'   => __('Internal & External Reference Links', 'seo-world'),
            'passed'  => $links_passed,
            'message' => $links_passed ? __('Contains both internal links and authoritative external citations.', 'seo-world') : __('Add both internal links and outbound reference links.', 'seo-world'),
            'points'  => 5
        ];

        // Search Intent Detection
        $intent_data = self::detect_search_intent($primary_kw, $title, $clean_content);

        $final_score = min(100, max(0, $score));

        return [
            'score'              => $final_score,
            'word_count'         => $word_count,
            'checks'             => $checks,
            'secondary_results'  => $secondary_results,
            'search_intent'      => $intent_data['intent'],
            'intent_confidence'  => $intent_data['confidence'],
            'intent_advice'      => $intent_data['advice'],
        ];
    }

    /**
     * Algorithmic & NLP search intent classification.
     */
    public static function detect_search_intent(string $keyword, string $title, string $content): array {
        $combined = mb_strtolower($keyword . ' ' . $title);

        $transactional_cues = ['buy', 'order', 'discount', 'coupon', 'pricing', 'price', 'cheap', 'purchase', 'deal', 'hire', 'service'];
        $commercial_cues    = ['best', 'top', 'vs', 'review', 'comparison', 'alternative', 'rated', 'brands', 'guide'];
        $informational_cues = ['how to', 'what is', 'why', 'guide', 'tutorial', 'steps', 'tips', 'learn', 'examples', 'definition', 'ideas'];
        $navigational_cues  = ['login', 'sign in', 'portal', 'official site', 'download', 'account'];

        $scores = [
            'Transactional' => 0,
            'Commercial'    => 0,
            'Informational' => 0,
            'Navigational'  => 0,
        ];

        foreach ($transactional_cues as $cue) {
            if (mb_strpos($combined, $cue) !== false) $scores['Transactional'] += 3;
            if (mb_strpos($content, $cue) !== false) $scores['Transactional'] += 1;
        }

        foreach ($commercial_cues as $cue) {
            if (mb_strpos($combined, $cue) !== false) $scores['Commercial'] += 3;
            if (mb_strpos($content, $cue) !== false) $scores['Commercial'] += 1;
        }

        foreach ($informational_cues as $cue) {
            if (mb_strpos($combined, $cue) !== false) $scores['Informational'] += 3;
            if (mb_strpos($content, $cue) !== false) $scores['Informational'] += 1;
        }

        foreach ($navigational_cues as $cue) {
            if (mb_strpos($combined, $cue) !== false) $scores['Navigational'] += 3;
        }

        arsort($scores);
        $top_intent = key($scores);
        $highest = current($scores);

        if ($highest === 0) {
            $top_intent = 'Informational';
        }

        $advice = [
            'Informational' => __('Searchers want in-depth answers, clear steps, and structured explanations. Use FAQ schema and bullet points.', 'seo-world'),
            'Commercial'    => __('Searchers are evaluating options before buying. Include comparison tables, pros & cons, and ratings.', 'seo-world'),
            'Transactional' => __('Searchers are ready to purchase. Emphasize clear Calls-to-Action (CTAs), guarantees, and pricing clarity.', 'seo-world'),
            'Navigational'  => __('Searchers are looking for a specific brand or destination page.', 'seo-world'),
        ];

        return [
            'intent'     => $top_intent,
            'confidence' => min(98, 60 + ($highest * 5)),
            'advice'     => $advice[$top_intent] ?? '',
        ];
    }
}
