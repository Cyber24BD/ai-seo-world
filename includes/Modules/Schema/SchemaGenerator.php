<?php
namespace SeoWorld\Modules\Schema;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Builds and outputs Schema.org JSON-LD Structured Data Graph.
 */
class SchemaGenerator {

    /**
     * Render the JSON-LD script tag in <head>.
     */
    public static function render() {
        $graph = [];

        // 1. WebSite Schema
        $graph[] = self::get_website_schema();

        // 2. Organization Schema
        $org = self::get_organization_schema();
        if ($org) {
            $graph[] = $org;
        }

        // 3. BreadcrumbList Schema (singular content and archives)
        if ((is_singular() && !is_front_page()) || is_category() || is_tag() || is_tax() || is_post_type_archive()) {
            $graph[] = self::get_breadcrumb_schema();
        }

        // 4. Singular Content (Article, Product, LocalBusiness, etc.)
        if (is_singular()) {
            global $post;
            if ($post) {
                $singular_schema = self::get_singular_schema($post);
                if (!empty($singular_schema)) {
                    $graph = array_merge($graph, $singular_schema);
                }
            }
        }

        // 5. Collection page schema for archives
        if (!is_singular() && (is_category() || is_tag() || is_tax() || is_post_type_archive())) {
            $collection = self::get_collection_schema();
            if ($collection) {
                $graph[] = $collection;
            }
        }

        if (empty($graph)) {
            return;
        }

        $schema_data = [
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        ];

        echo "\n<!-- SEO World AI JSON-LD Schema -->\n";
        echo '<script type="application/ld+json">' . wp_json_encode($schema_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "</script>\n";
        echo "<!-- / SEO World AI Schema -->\n\n";
    }

    /**
     * Build the full JSON-LD graph for a specific post, for admin preview.
     *
     * @param int $post_id
     * @return array
     */
    public static function get_preview_graph(int $post_id): array {
        $post = get_post($post_id);

        if (!$post) {
            return [];
        }

        $graph = [];
        $graph[] = self::get_website_schema();

        $org = self::get_organization_schema();
        if ($org) {
            $graph[] = $org;
        }

        // Temporarily set the global post so breadcrumb helpers resolve correctly.
        $previous = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
        $GLOBALS['post'] = $post;
        setup_postdata($post);

        $graph[] = self::get_breadcrumb_schema($post);
        $graph   = array_merge($graph, self::get_singular_schema($post));

        $GLOBALS['post'] = $previous;
        if ($previous instanceof \WP_Post) {
            setup_postdata($previous);
        } else {
            wp_reset_postdata();
        }

        return $graph;
    }

    /**
     * Build the schema entities for a single post.
     *
     * Dispatches to the type-specific builder and appends any auxiliary
     * entities that type depends on (FAQPage, AggregateRating, Review, ...).
     *
     * @param \WP_Post $post
     * @return array
     */
    private static function get_singular_schema($post): array {
        $schemas = [];

        $schema_type = get_post_meta($post->ID, '_seo_world_schema_type', true);
        if (empty($schema_type) || !SchemaTypes::is_supported($schema_type)) {
            $schema_type = Options::get('schema_type_default', 'Article');
        }
        if (!SchemaTypes::is_supported($schema_type)) {
            $schema_type = 'Article';
        }

        $values = SchemaFields::get_values($post->ID);

        // Only expose fields declared for the selected type, so values saved
        // under a previously selected type cannot leak into this output.
        $values = array_intersect_key($values, array_flip(SchemaTypes::get_fields($schema_type)));

        // Build the primary entity for the selected type.
        $primary = self::build_primary_entity($post, $schema_type, $values);
        if ($primary) {
            $schemas[] = $primary;
        }

        // Auxiliary entities that complement the primary type.
        foreach (self::build_auxiliary_entities($post, $schema_type, $values) as $entity) {
            $schemas[] = $entity;
        }

        return $schemas;
    }

    /**
     * Dispatch to the builder for the given schema type.
     *
     * @param \WP_Post $post
     * @param string $schema_type
     * @param array $values
     * @return array|null
     */
    private static function build_primary_entity($post, string $schema_type, array $values): ?array {
        switch ($schema_type) {
            case 'Article':
            case 'NewsArticle':
            case 'BlogPosting':
            case 'TechArticle':
            case 'ScholarlyArticle':
            case 'Report':
                return SchemaBuilders::build_article($post, $schema_type, $values);

            case 'FAQPage':
            case 'QAPage':
                return SchemaBuilders::build_faq_page($post, $schema_type);

            case 'HowTo':
                return SchemaBuilders::build_how_to($post, $values);

            case 'Product':
            case 'ProductGroup':
                return SchemaBuilders::build_product($post, $schema_type, $values);

            case 'Service':
                return SchemaBuilders::build_service($post, $values);

            case 'SoftwareApplication':
            case 'WebApplication':
            case 'MobileApplication':
                return SchemaBuilders::build_software_app($post, $schema_type, $values);

            case 'LocalBusiness':
            case 'Restaurant':
                return SchemaBuilders::build_local_business($post, $schema_type, $values);

            case 'Event':
                return SchemaBuilders::build_event($post, $values);

            case 'Course':
                return SchemaBuilders::build_course($post, $values);

            case 'JobPosting':
                return SchemaBuilders::build_job_posting($post, $values);

            case 'Recipe':
                return SchemaBuilders::build_recipe($post, $values);

            case 'VideoObject':
                return SchemaBuilders::build_video_object($post, $values);

            case 'ImageObject':
                return SchemaBuilders::build_image_object($post, $values);
        }

        return null;
    }

    /**
     * Build entities that sit alongside the primary one.
     *
     * AggregateRating and Review are nested inside their parent entity by
     * SchemaBuilders, so only the standalone FAQPage is appended here.
     *
     * @param \WP_Post $post
     * @param string $schema_type
     * @param array $values
     * @return array
     */
    private static function build_auxiliary_entities($post, string $schema_type, array $values): array {
        $entities = [];

        // FAQPage is emitted alongside content types when FAQs were generated.
        if ($schema_type !== 'FAQPage' && $schema_type !== 'QAPage') {
            $faq = SchemaBuilders::build_faq_entity($post);
            if ($faq) {
                $entities[] = $faq;
            }
        }

        return $entities;
    }

    /**
     * WebSite schema with SearchAction.
     */
    private static function get_website_schema(): array {
        return [
            '@type'           => 'WebSite',
            '@id'             => home_url('/#website'),
            'url'             => home_url('/'),
            'name'            => get_bloginfo('name'),
            'description'     => get_bloginfo('description'),
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => home_url('/?s={search_term_string}'),
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Organization schema, including rich properties when configured.
     */
    private static function get_organization_schema(): ?array {
        $name = Options::get('organization_name', get_bloginfo('name'));
        $type = Options::get('organization_type', 'Organization');
        $logo = Options::get('organization_logo', '');

        $allowed_types = [
            'Organization',
            'Corporation',
            'NGO',
            'EducationalOrganization',
            'GovernmentOrganization',
            'MedicalOrganization',
            'OnlineBusiness',
        ];

        if (!in_array($type, $allowed_types, true)) {
            $type = 'Organization';
        }

        if (empty($name)) {
            return null;
        }

        $data = [
            '@type' => $type,
            '@id'   => home_url('/#organization'),
            'name'  => $name,
            'url'   => home_url('/'),
        ];

        if (!empty($logo)) {
            $data['logo'] = [
                '@type' => 'ImageObject',
                'url'   => esc_url($logo),
            ];
        }

        $social = Options::get('organization_social_profiles', []);
        if (is_array($social) && !empty($social)) {
            $data['sameAs'] = array_values(array_filter($social));
        }

        $contact = Options::get('organization_contact_phone', '');
        if (!empty($contact)) {
            $data['contactPoint'] = [
                '@type'        => 'ContactPoint',
                'telephone'    => $contact,
                'contactType'  => 'customer service',
            ];
        }

        return $data;
    }

    /**
     * Shared breadcrumb trail used by both the JSON-LD BreadcrumbList and the
     * visible breadcrumb renderer.
     *
     * @param \WP_Post|null $post Explicit post (preview/bulk); otherwise resolved from the main query.
     * @return array<int, array{name:string,url:string}>
     */
    public static function get_breadcrumb_items($post = null): array {
        $items = [];
        $home_label = trim((string) Options::get('breadcrumbs_home_label', 'Home'));
        if ($home_label === '') {
            $home_label = __('Home', 'seo-world');
        }
        $items[] = ['name' => $home_label, 'url' => home_url('/')];

        if ($post instanceof \WP_Post) {
            $resolved_post = $post;
        } else {
            $resolved_post = null;
            if (!is_front_page() && is_singular()) {
                $queried = get_queried_object();
                if ($queried instanceof \WP_Post) {
                    $resolved_post = $queried;
                } else {
                    global $post;
                    if ($post instanceof \WP_Post) {
                        $resolved_post = $post;
                    }
                }
            }
        }

        if ($resolved_post instanceof \WP_Post) {
            $primary = self::get_primary_taxonomy($resolved_post);

            if ($primary) {
                $ancestors = array_reverse(get_ancestors($primary->term_id, $primary->taxonomy, 'taxonomy'));
                foreach ($ancestors as $ancestor_id) {
                    $ancestor = get_term($ancestor_id, $primary->taxonomy);
                    if ($ancestor && !is_wp_error($ancestor)) {
                        $ancestor_link = get_term_link($ancestor);
                        if (!is_wp_error($ancestor_link)) {
                            $items[] = ['name' => $ancestor->name, 'url' => $ancestor_link];
                        }
                    }
                }

                $primary_link = get_term_link($primary);
                if (!is_wp_error($primary_link)) {
                    $items[] = ['name' => $primary->name, 'url' => $primary_link];
                }
            }

            $items[] = [
                'name' => wp_strip_all_tags(get_the_title($resolved_post->ID)),
                'url'  => get_permalink($resolved_post->ID),
            ];
            return $items;
        }

        if (is_front_page()) {
            return $items;
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $ancestors = array_reverse(get_ancestors($term->term_id, $term->taxonomy, 'taxonomy'));
                foreach ($ancestors as $ancestor_id) {
                    $ancestor = get_term($ancestor_id, $term->taxonomy);
                    if ($ancestor && !is_wp_error($ancestor)) {
                        $ancestor_link = get_term_link($ancestor);
                        if (!is_wp_error($ancestor_link)) {
                            $items[] = ['name' => $ancestor->name, 'url' => $ancestor_link];
                        }
                    }
                }
                $term_link = get_term_link($term);
                if (!is_wp_error($term_link)) {
                    $items[] = ['name' => $term->name, 'url' => $term_link];
                }
            }
            return $items;
        }

        if (is_post_type_archive()) {
            $post_type = get_query_var('post_type');
            if (is_array($post_type)) {
                $post_type = reset($post_type);
            }
            if ($post_type) {
                $link = get_post_type_archive_link($post_type);
                if ($link && !is_wp_error($link)) {
                    $items[] = ['name' => post_type_archive_title('', false), 'url' => $link];
                }
            }
        }

        return $items;
    }

    /**
     * BreadcrumbList schema built from the shared breadcrumb trail.
     *
     * @param \WP_Post|null $post
     */
    private static function get_breadcrumb_schema($post = null): array {
        $items = self::get_breadcrumb_items($post);

        if (empty($items)) {
            $items = [['name' => __('Home', 'seo-world'), 'url' => home_url('/')]];
        }

        $list = [];
        $pos  = 1;
        foreach ($items as $item) {
            $list[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => wp_strip_all_tags((string) $item['name']),
                'item'     => $item['url'],
            ];
        }

        $last   = end($items);
        $id_url = !empty($last['url']) ? $last['url'] : home_url('/');

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => $id_url . '#breadcrumb',
            'itemListElement' => $list,
        ];
    }

    /**
     * CollectionPage schema for category, tag and post type archives.
     */
    private static function get_collection_schema(): ?array {
        $term = get_queried_object();

        if ($term && isset($term->term_id)) {
            $name = $term->name;
            $desc = $term->description;
            $url  = get_term_link($term);
        } elseif (is_post_type_archive()) {
            $post_type = get_query_var('post_type');
            if (is_array($post_type)) {
                $post_type = reset($post_type);
            }
            $name = post_type_archive_title('', false);
            $desc = get_the_archive_description();
            $url  = $post_type ? get_post_type_archive_link($post_type) : '';
        } else {
            return null;
        }

        if (empty($name) || is_wp_error($url)) {
            return null;
        }

        $entity = [
            '@type' => 'CollectionPage',
            '@id'   => $url . '#collection',
            'name'  => $name,
            'url'   => $url,
        ];

        if (!empty($desc)) {
            $entity['description'] = wp_strip_all_tags($desc);
        }

        return $entity;
    }

    /**
     * Find the most appropriate taxonomy term for breadcrumb building.
     *
     * @param \WP_Post $post
     * @return \WP_Term|null
     */
    private static function get_primary_taxonomy($post): ?\WP_Term {
        $taxonomies = get_object_taxonomies($post->post_type, 'objects');

        // Prefer hierarchical taxonomies (category), then post tags.
        $ordered = [];
        foreach ($taxonomies as $taxonomy) {
            if ($taxonomy->public && !in_array($taxonomy->name, ['post_format'], true)) {
                $ordered[] = $taxonomy->name;
            }
        }

        usort($ordered, function ($a, $b) {
            $tax_a = get_taxonomy($a);
            $tax_b = get_taxonomy($b);
            $hier_a = !empty($tax_a->hierarchical) ? 0 : 1;
            $hier_b = !empty($tax_b->hierarchical) ? 0 : 1;
            return $hier_a <=> $hier_b;
        });

        foreach ($ordered as $taxonomy) {
            $terms = get_the_terms($post, $taxonomy);
            if (!empty($terms) && !is_wp_error($terms)) {
                return $terms[0];
            }
        }

        return null;
    }
}
