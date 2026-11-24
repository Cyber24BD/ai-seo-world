<?php
namespace SeoWorld\Admin;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Adds SEO World AI status node to the WordPress Admin Bar.
 */
class AdminBar {
    public static function init() {
        add_action('admin_bar_menu', [__CLASS__, 'add_admin_bar_node'], 99);
        add_action('wp_head', [__CLASS__, 'output_admin_bar_css']);
        add_action('admin_head', [__CLASS__, 'output_admin_bar_css']);
    }

    public static function add_admin_bar_node(\WP_Admin_Bar $wp_admin_bar) {
        if (!current_user_can('edit_posts')) {
            return;
        }

        $post_id = 0;
        if (is_singular()) {
            $post_id = get_the_ID();
        } elseif (is_admin()) {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if ($screen && $screen->base === 'post') {
                $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
            }
        }

        if ($post_id > 0) {
            $score = (int) get_post_meta($post_id, '_seo_world_score', true);
            $kw = get_post_meta($post_id, '_seo_world_focus_keyword', true);

            $badge_style = 'color:#ffffff; font-weight:700; border-radius:4px; padding:1px 6px; font-size:11px; margin-left:6px;';
            if ($score >= 80) {
                $badge_style .= 'background:#16a34a;';
            } elseif ($score >= 50) {
                $badge_style .= 'background:#d97706;';
            } else {
                $badge_style .= 'background:#dc2626;';
            }

            $score_text = $score > 0 ? $score : '--';
            $title_html = '<span>SEO World:</span> <span style="' . esc_attr($badge_style) . '">' . esc_html($score_text) . '/100</span>';

            $wp_admin_bar->add_node([
                'id'    => 'seo_world_score_bar',
                'title' => $title_html,
                'href'  => is_admin() ? '#seo-world-app' : get_edit_post_link($post_id),
                'meta'  => ['title' => __('SEO World AI Score', 'seo-world')]
            ]);

            if (!empty($kw)) {
                $wp_admin_bar->add_node([
                    'id'     => 'seo_world_kw_info',
                    'parent' => 'seo_world_score_bar',
                    'title'  => sprintf(__('Focus Keyword: <strong>%s</strong>', 'seo-world'), esc_html($kw)),
                    'href'   => get_edit_post_link($post_id),
                ]);
            }

            $wp_admin_bar->add_node([
                'id'     => 'seo_world_sitemap_link',
                'parent' => 'seo_world_score_bar',
                'title'  => __('View XML Sitemap', 'seo-world'),
                'href'   => home_url('/sitemap_index.xml'),
                'meta'   => ['target' => '_blank']
            ]);
        } else {
            // General admin bar node
            $wp_admin_bar->add_node([
                'id'    => 'seo_world_score_bar',
                'title' => '<span style="font-weight:700;">SEO World <span style="background:#09090b; color:#fff; border-radius:3px; padding:1px 4px; font-size:10px;">AI</span></span>',
                'href'  => admin_url('admin.php?page=seo-world'),
            ]);

            $wp_admin_bar->add_node([
                'id'     => 'seo_world_menu_dash',
                'parent' => 'seo_world_score_bar',
                'title'  => __('Dashboard', 'seo-world'),
                'href'   => admin_url('admin.php?page=seo-world'),
            ]);

            $wp_admin_bar->add_node([
                'id'     => 'seo_world_menu_settings',
                'parent' => 'seo_world_score_bar',
                'title'  => __('AI Engine Settings', 'seo-world'),
                'href'   => admin_url('admin.php?page=seo-world-settings'),
            ]);

            $wp_admin_bar->add_node([
                'id'     => 'seo_world_menu_sitemap',
                'parent' => 'seo_world_score_bar',
                'title'  => __('XML Sitemap', 'seo-world'),
                'href'   => home_url('/sitemap_index.xml'),
                'meta'   => ['target' => '_blank']
            ]);
        }
    }

    public static function output_admin_bar_css() {
        if (!is_user_logged_in() || !current_user_can('edit_posts')) {
            return;
        }
        echo '<style>#wp-admin-bar-seo_world_score_bar > .ab-item { display: flex !important; align-items: center; }</style>';
    }
}
