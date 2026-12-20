<?php
namespace SeoWorld\Modules\Schema;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Visible breadcrumbs rendered from the same trail used by BreadcrumbList JSON-LD.
 */
class Breadcrumbs {

    /**
     * Shortcode callback for [seo_world_breadcrumbs].
     *
     * @param array $atts
     * @return string
     */
    public static function render_shortcode($atts = []): string {
        return self::get_html();
    }

    /**
     * Dynamic block render callback for seo-world/breadcrumbs.
     *
     * @param array $attributes
     * @param string $content
     * @return string
     */
    public static function render_block($attributes = [], $content = ''): string {
        return self::get_html();
    }

    /**
     * Build accessible breadcrumb markup, or an empty string when disabled.
     *
     * @return string
     */
    public static function get_html(): string {
        if (!Options::get('breadcrumbs_enabled', 1)) {
            return '';
        }

        if (is_front_page() && !Options::get('breadcrumbs_show_on_front', 0)) {
            return '';
        }

        $items = SchemaGenerator::get_breadcrumb_items();
        if (count($items) < 2 && !is_front_page()) {
            return '';
        }
        if (empty($items)) {
            return '';
        }

        $separator = (string) Options::get('breadcrumbs_separator', '/');
        if ($separator === '') {
            $separator = '/';
        }

        wp_enqueue_style(
            'seo-world-breadcrumbs',
            SEO_WORLD_URL . 'assets/css/breadcrumbs.css',
            [],
            SEO_WORLD_VERSION
        );

        $last_index = count($items) - 1;
        $html = '<nav class="seo-world-breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'seo-world') . '">';
        $html .= '<ol class="seo-world-breadcrumbs__list">';

        foreach ($items as $index => $item) {
            $name = wp_strip_all_tags((string) $item['name']);
            $url  = (string) $item['url'];
            $is_last = ($index === $last_index);

            if ($is_last) {
                $html .= '<li class="seo-world-breadcrumbs__item seo-world-breadcrumbs__item--current" aria-current="page">';
                $html .= esc_html($name);
                $html .= '</li>';
            } else {
                $html .= '<li class="seo-world-breadcrumbs__item">';
                $html .= '<a class="seo-world-breadcrumbs__link" href="' . esc_url($url) . '">' . esc_html($name) . '</a>';
                $html .= '<span class="seo-world-breadcrumbs__sep" aria-hidden="true">' . esc_html($separator) . '</span>';
                $html .= '</li>';
            }
        }

        $html .= '</ol></nav>';

        return $html;
    }
}
