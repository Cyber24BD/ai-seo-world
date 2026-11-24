<?php
namespace SeoWorld\Modules\Meta;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles generating and outputting all SEO HTML meta tags into <head>.
 */
class FrontendTags {
    /**
     * Initialize frontend hooks.
     */
    public static function init() {
        // Output title tag via WordPress standard wp_head
        add_filter('pre_get_document_title', [__CLASS__, 'filter_title'], 15);
        add_action('wp_head', [__CLASS__, 'output_meta_tags'], 1);
    }

    /**
     * Filter the document <title> tag.
     *
     * @param string $title
     * @return string
     */
    public static function filter_title($title) {
        if (is_singular()) {
            global $post;
            if ($post) {
                $custom_title = get_post_meta($post->ID, '_seo_world_title', true);
                if (!empty($custom_title)) {
                    return esc_html($custom_title);
                }
            }
        } elseif (is_front_page() || is_home()) {
            $hp_title = Options::get('homepage_title');
            if (!empty($hp_title)) {
                return esc_html($hp_title);
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term && !empty($term->term_id)) {
                $term_title = get_term_meta($term->term_id, '_seo_world_title', true);
                if (!empty($term_title)) {
                    return esc_html($term_title);
                }
            }
        }

        return $title;
    }

    /**
     * Outputs meta descriptions, robots, canonical, OpenGraph, and Twitter tags.
     */
    public static function output_meta_tags() {
        echo "\n<!-- SEO World AI — Next-Gen WordPress SEO Plugin -->\n";

        self::render_meta_description();
        self::render_robots();
        self::render_canonical();

        if (Options::get('og_enabled', 1)) {
            self::render_opengraph();
            self::render_twitter();
        }

        self::render_webmaster_verification();

        echo "<!-- / SEO World AI -->\n\n";
    }

    /**
     * Render Search Engine & Webmaster Verification tags.
     */
    private static function render_webmaster_verification() {
        if (!is_front_page() && !is_home()) {
            return;
        }

        $opts = Options::get();
        $google    = trim($opts['google_verification'] ?? '');
        $bing      = trim($opts['bing_verification'] ?? '');
        $baidu     = trim($opts['baidu_verification'] ?? '');
        $yandex    = trim($opts['yandex_verification'] ?? '');
        $pinterest = trim($opts['pinterest_verification'] ?? '');

        if (!empty($google)) {
            echo '<meta name="google-site-verification" content="' . esc_attr($google) . '" />' . "\n";
        }
        if (!empty($bing)) {
            echo '<meta name="msvalidate.01" content="' . esc_attr($bing) . '" />' . "\n";
        }
        if (!empty($baidu)) {
            echo '<meta name="baidu-site-verification" content="' . esc_attr($baidu) . '" />' . "\n";
        }
        if (!empty($yandex)) {
            echo '<meta name="yandex-verification" content="' . esc_attr($yandex) . '" />' . "\n";
        }
        if (!empty($pinterest)) {
            echo '<meta name="p:domain_verify" content="' . esc_attr($pinterest) . '" />' . "\n";
        }
    }

    /**
     * Render <meta name="description"> tag.
     */
    private static function render_meta_description() {
        $desc = '';

        if (is_singular()) {
            global $post;
            if ($post) {
                $desc = get_post_meta($post->ID, '_seo_world_description', true);
                if (empty($desc) && !empty($post->post_excerpt)) {
                    $desc = wp_strip_all_tags($post->post_excerpt);
                } elseif (empty($desc) && !empty($post->post_content)) {
                    $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 25, '...');
                }
            }
        } elseif (is_front_page() || is_home()) {
            $desc = Options::get('homepage_desc');
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term) {
                $term_desc = get_term_meta($term->term_id, '_seo_world_description', true);
                $desc = !empty($term_desc) ? $term_desc : category_description();
            }
        }

        $desc = trim(wp_strip_all_tags($desc));
        if (!empty($desc)) {
            echo '<meta name="description" content="' . esc_attr($desc) . '" />' . "\n";
        }
    }

    /**
     * Render <meta name="robots"> tag.
     */
    private static function render_robots() {
        $robots = ['index', 'follow', 'max-snippet:-1', 'max-image-preview:large', 'max-video-preview:-1'];

        if (is_singular()) {
            global $post;
            if ($post) {
                $noindex = get_post_meta($post->ID, '_seo_world_noindex', true);
                $nofollow = get_post_meta($post->ID, '_seo_world_nofollow', true);

                if ($noindex) {
                    $robots[0] = 'noindex';
                }
                if ($nofollow) {
                    $robots[1] = 'nofollow';
                }
            }
        } elseif (is_search() && Options::get('noindex_search_pages', 1)) {
            $robots[0] = 'noindex';
        } elseif (is_date() && Options::get('noindex_date_archive', 1)) {
            $robots[0] = 'noindex';
        } elseif (is_author() && Options::get('noindex_author', 0)) {
            $robots[0] = 'noindex';
        } elseif (is_paged() && Options::get('noindex_subpages', 0)) {
            $robots[0] = 'noindex';
        }

        echo '<meta name="robots" content="' . esc_attr(implode(', ', $robots)) . '" />' . "\n";
    }

    /**
     * Render <link rel="canonical"> tag.
     */
    private static function render_canonical() {
        $canonical = '';

        if (is_singular()) {
            global $post;
            if ($post) {
                $custom_canonical = get_post_meta($post->ID, '_seo_world_canonical', true);
                $canonical = !empty($custom_canonical) ? $custom_canonical : get_permalink($post->ID);
            }
        } elseif (is_front_page() || is_home()) {
            $canonical = home_url('/');
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term) {
                $canonical = get_term_link($term);
            }
        }

        if (!empty($canonical) && !is_wp_error($canonical)) {
            echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
        }
    }

    /**
     * Render OpenGraph tags.
     */
    private static function render_opengraph() {
        $og = [
            'og:locale'    => get_locale(),
            'og:site_name' => get_bloginfo('name'),
        ];

        if (is_singular()) {
            global $post;
            if ($post) {
                $og_title = get_post_meta($post->ID, '_seo_world_og_title', true);
                if (empty($og_title)) {
                    $og_title = get_post_meta($post->ID, '_seo_world_title', true);
                }
                if (empty($og_title)) {
                    $og_title = get_the_title($post->ID);
                }

                $og_desc = get_post_meta($post->ID, '_seo_world_og_desc', true);
                if (empty($og_desc)) {
                    $og_desc = get_post_meta($post->ID, '_seo_world_description', true);
                }

                $og_image = get_post_meta($post->ID, '_seo_world_og_image', true);
                if (empty($og_image) && has_post_thumbnail($post->ID)) {
                    $og_image = get_the_post_thumbnail_url($post->ID, 'large');
                }
                if (empty($og_image)) {
                    $og_image = Options::get('default_share_image');
                }

                $og['og:type']        = is_front_page() ? 'website' : 'article';
                $og['og:title']       = $og_title;
                $og['og:description'] = $og_desc;
                $og['og:url']         = get_permalink($post->ID);

                if (!empty($og_image)) {
                    $og['og:image'] = $og_image;
                }
            }
        } elseif (is_front_page() || is_home()) {
            $og['og:type']        = 'website';
            $og['og:title']       = Options::get('homepage_title');
            $og['og:description'] = Options::get('homepage_desc');
            $og['og:url']         = home_url('/');
            $default_img          = Options::get('default_share_image');
            if (!empty($default_img)) {
                $og['og:image']   = $default_img;
            }
        }

        foreach ($og as $property => $content) {
            if (!empty($content)) {
                echo '<meta property="' . esc_attr($property) . '" content="' . esc_attr($content) . '" />' . "\n";
            }
        }
    }

    /**
     * Render Twitter Card tags.
     */
    private static function render_twitter() {
        $card_type = Options::get('twitter_card_type', 'summary_large_image');
        $site = Options::get('twitter_site', '');

        echo '<meta name="twitter:card" content="' . esc_attr($card_type) . '" />' . "\n";
        if (!empty($site)) {
            echo '<meta name="twitter:site" content="' . esc_attr($site) . '" />' . "\n";
        }

        if (is_singular()) {
            global $post;
            if ($post) {
                $tw_title = get_post_meta($post->ID, '_seo_world_twitter_title', true);
                if (empty($tw_title)) {
                    $tw_title = get_post_meta($post->ID, '_seo_world_title', true);
                }
                if (empty($tw_title)) {
                    $tw_title = get_the_title($post->ID);
                }

                $tw_desc = get_post_meta($post->ID, '_seo_world_twitter_desc', true);
                if (empty($tw_desc)) {
                    $tw_desc = get_post_meta($post->ID, '_seo_world_description', true);
                }

                $tw_image = get_post_meta($post->ID, '_seo_world_twitter_image', true);
                if (empty($tw_image)) {
                    $tw_image = get_post_meta($post->ID, '_seo_world_og_image', true);
                }
                if (empty($tw_image) && has_post_thumbnail($post->ID)) {
                    $tw_image = get_the_post_thumbnail_url($post->ID, 'large');
                }

                echo '<meta name="twitter:title" content="' . esc_attr($tw_title) . '" />' . "\n";
                if (!empty($tw_desc)) {
                    echo '<meta name="twitter:description" content="' . esc_attr($tw_desc) . '" />' . "\n";
                }
                if (!empty($tw_image)) {
                    echo '<meta name="twitter:image" content="' . esc_url($tw_image) . '" />' . "\n";
                }
            }
        }
    }
}
