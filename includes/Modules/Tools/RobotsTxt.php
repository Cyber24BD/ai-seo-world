<?php
namespace SeoWorld\Modules\Tools;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages virtual and physical robots.txt generation.
 */
class RobotsTxt {
    public static function init() {
        add_filter('robots_txt', [__CLASS__, 'filter_robots_txt'], 10, 2);
    }

    public static function filter_robots_txt($output, $public) {
        $custom_robots = Options::get('custom_robots_txt', '');

        if (!empty($custom_robots)) {
            $output = $custom_robots;
        } else {
            // Default intelligent robots.txt
            $output  = "User-agent: *\n";
            $output .= "Disallow: /wp-admin/\n";
            $output .= "Allow: /wp-admin/admin-ajax.php\n";
        }

        // Auto append XML Sitemap
        if (Options::get('sitemap_enabled', 1)) {
            $sitemap_url = home_url('/sitemap_index.xml');
            if (strpos($output, 'sitemap_index.xml') === false) {
                $output .= "\nSitemap: " . esc_url($sitemap_url) . "\n";
            }
        }

        return $output;
    }
}
