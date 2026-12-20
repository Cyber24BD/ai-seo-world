<?php
namespace SeoWorld\Modules\Sitemap;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class SitemapGenerator {
    /**
     * Render the root sitemap index (sitemap_index.xml).
     */
    public static function render_index() {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(home_url('/seo-world-sitemap.xsl')) . '"?>' . "\n";
        ?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
        $post_types = Options::get('sitemap_post_types', ['post', 'page']);
        $per_page   = max(1, (int) Options::get('sitemap_items_per_page', 1000));
        foreach ($post_types as $pt) {
            if (!post_type_exists($pt)) {
                continue;
            }

            $total = (int) wp_count_posts($pt)->publish;
            $pages = max(1, (int) ceil($total / $per_page));

            for ($page = 1; $page <= $pages; $page++) {
                $latest = get_posts([
                    'post_type'      => $pt,
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    'paged'          => $page,
                    'orderby'        => 'modified',
                    'order'          => 'DESC',
                ]);
                $lastmod = !empty($latest) ? get_the_modified_date('c', $latest[0]->ID) : current_time('c');

                $suffix = $page > 1 ? '-' . $page : '';
                $loc = home_url("/{$pt}-sitemap{$suffix}.xml");
                echo "    <sitemap>\n";
                echo "        <loc>" . esc_url($loc) . "</loc>\n";
                echo "        <lastmod>" . esc_html($lastmod) . "</lastmod>\n";
                echo "    </sitemap>\n";
            }
        }

        $taxonomies = Options::get('sitemap_taxonomies', ['category']);
        foreach ($taxonomies as $tax) {
            $loc = home_url("/{$tax}-sitemap.xml");
            echo "    <sitemap>\n";
            echo "        <loc>" . esc_url($loc) . "</loc>\n";
            echo "        <lastmod>" . esc_html(current_time('c')) . "</lastmod>\n";
            echo "    </sitemap>\n";
        }
?>
</sitemapindex>
<?php
        exit;
    }

    /**
     * Render a post type sitemap (e.g. post-sitemap.xml, post-sitemap-2.xml).
     *
     * @param string $post_type
     * @param int    $page 1-based page number.
     */
    public static function render_post_type($post_type, $page = 1) {
        $page = max(1, (int) $page);

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(home_url('/seo-world-sitemap.xsl')) . '"?>' . "\n";
        ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php
        $limit = max(1, (int) Options::get('sitemap_items_per_page', 1000));
        $include_images = (bool) Options::get('sitemap_include_images', 1);
        $posts = get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'paged'          => $page,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => '_seo_world_noindex',
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => '_seo_world_noindex',
                    'value'   => '1',
                    'compare' => '!=',
                ],
            ],
        ]);

        foreach ($posts as $post) {
            $permalink = get_permalink($post->ID);
            $lastmod   = get_the_modified_date('c', $post->ID);
            echo "    <url>\n";
            echo "        <loc>" . esc_url($permalink) . "</loc>\n";
            echo "        <lastmod>" . esc_html($lastmod) . "</lastmod>\n";
            echo "        <changefreq>weekly</changefreq>\n";
            echo "        <priority>" . ($post_type === 'page' ? '0.8' : '0.6') . "</priority>\n";

            // Include featured image if option enabled
            if ($include_images && has_post_thumbnail($post->ID)) {
                $img_url = get_the_post_thumbnail_url($post->ID, 'full');
                $img_title = get_the_title($post->ID);
                echo "        <image:image>\n";
                echo "            <image:loc>" . esc_url($img_url) . "</image:loc>\n";
                echo "            <image:title>" . esc_html($img_title) . "</image:title>\n";
                echo "        </image:image>\n";
            }

            echo "    </url>\n";
        }
?>
</urlset>
<?php
        exit;
    }

    /**
     * Render a taxonomy sitemap (e.g. category-sitemap.xml).
     */
    public static function render_taxonomy($taxonomy) {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?xml-stylesheet type="text/xsl" href="' . esc_url(home_url('/seo-world-sitemap.xsl')) . '"?>' . "\n";
        ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
        $terms = get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => true,
        ]);

        if (!is_wp_error($terms) && !empty($terms)) {
            foreach ($terms as $term) {
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    echo "    <url>\n";
                    echo "        <loc>" . esc_url($link) . "</loc>\n";
                    echo "        <changefreq>monthly</changefreq>\n";
                    echo "        <priority>0.5</priority>\n";
                    echo "    </url>\n";
                }
            }
        }
?>
</urlset>
<?php
        exit;
    }
}
