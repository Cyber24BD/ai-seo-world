<?php
namespace SeoWorld\Modules\Schema;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Schema Type Catalog
 *
 * Single source of truth for every Schema.org type the plugin can emit.
 * Both the generator and the admin UI read from here so the metabox
 * dropdown and the rendered JSON-LD can never drift apart.
 *
 * The 'fields' list references real field keys from SchemaFields so the
 * metabox only renders inputs the builder actually consumes.
 */
class SchemaTypes {

    /**
     * Editorial content types.
     *
     * @return array
     */
    public static function get_content_types(): array {
        return [
            'Article' => [
                'label'  => __('Article (Default)', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description', 'image'],
                'icon'   => 'file-text',
            ],
            'NewsArticle' => [
                'label'  => __('News Article', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description', 'image'],
                'icon'   => 'file-text',
            ],
            'BlogPosting' => [
                'label'  => __('Blog Posting', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description', 'image'],
                'icon'   => 'file-text',
            ],
            'TechArticle' => [
                'label'  => __('Tech Article', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description', 'image'],
                'icon'   => 'terminal',
            ],
            'ScholarlyArticle' => [
                'label'  => __('Scholarly Article', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description'],
                'icon'   => 'file-text',
            ],
            'Report' => [
                'label'  => __('Report', 'seo-world'),
                'group'  => 'content',
                'fields' => ['headline', 'description'],
                'icon'   => 'file-text',
            ],
            'FAQPage' => [
                'label'  => __('FAQ Page', 'seo-world'),
                'group'  => 'content',
                'fields' => [],
                'icon'   => 'format-chat',
            ],
            'QAPage' => [
                'label'  => __('Q&A Page', 'seo-world'),
                'group'  => 'content',
                'fields' => [],
                'icon'   => 'format-chat',
            ],
            'HowTo' => [
                'label'  => __('How-To Guide', 'seo-world'),
                'group'  => 'content',
                'fields' => ['name', 'description', 'steps', 'total_time'],
                'icon'   => 'list-checks',
            ],
        ];
    }

    /**
     * Business and commerce types.
     *
     * @return array
     */
    public static function get_business_types(): array {
        return [
            'Product' => [
                'label'  => __('Product', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'brand', 'sku', 'gtin', 'price', 'price_currency', 'price_valid_until', 'availability', 'rating_value', 'rating_count', 'review_author', 'review_body'],
                'icon'   => 'shopping-bag',
            ],
            'ProductGroup' => [
                'label'  => __('Product Group', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'brand', 'price', 'price_currency', 'availability', 'rating_value', 'rating_count'],
                'icon'   => 'shopping-bag',
            ],
            'Service' => [
                'label'  => __('Service', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'provider', 'area_served', 'price', 'price_currency'],
                'icon'   => 'briefcase',
            ],
            'SoftwareApplication' => [
                'label'  => __('Software Application', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'operating_system', 'application_category', 'price', 'price_currency', 'rating_value', 'rating_count', 'review_author', 'review_body'],
                'icon'   => 'cpu',
            ],
            'WebApplication' => [
                'label'  => __('Web Application', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'operating_system', 'application_category', 'price', 'price_currency', 'rating_value', 'rating_count'],
                'icon'   => 'cpu',
            ],
            'MobileApplication' => [
                'label'  => __('Mobile Application', 'seo-world'),
                'group'  => 'business',
                'fields' => ['name', 'description', 'image', 'operating_system', 'application_category', 'price', 'price_currency', 'rating_value', 'rating_count'],
                'icon'   => 'cpu',
            ],
        ];
    }

    /**
     * Places, events, people-facing richness and media.
     *
     * @return array
     */
    public static function get_entity_types(): array {
        return [
            'LocalBusiness' => [
                'label'  => __('Local Business', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image', 'street_address', 'address_locality', 'address_region', 'address_postal', 'address_country', 'telephone', 'price_range', 'opening_hours', 'geo_latitude', 'geo_longitude', 'rating_value', 'rating_count', 'review_author', 'review_body'],
                'icon'   => 'map-pin',
            ],
            'Restaurant' => [
                'label'  => __('Restaurant', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image', 'street_address', 'address_locality', 'address_region', 'address_postal', 'address_country', 'telephone', 'price_range', 'opening_hours', 'geo_latitude', 'geo_longitude', 'serves_cuisine', 'rating_value', 'rating_count', 'review_author', 'review_body'],
                'icon'   => 'map-pin',
            ],
            'Event' => [
                'label'  => __('Event', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image', 'start_date', 'end_date', 'location_name', 'street_address', 'address_locality', 'address_region', 'address_postal', 'address_country', 'performer', 'event_status', 'event_attendance_mode', 'price', 'price_currency'],
                'icon'   => 'calendar',
            ],
            'Course' => [
                'label'  => __('Course', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'provider', 'course_code', 'credential', 'course_instance', 'price', 'price_currency'],
                'icon'   => 'graduation-cap',
            ],
            'JobPosting' => [
                'label'  => __('Job Posting', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['title', 'description', 'date_posted', 'valid_through', 'hiring_organization', 'job_location', 'employment_type', 'base_salary', 'salary_currency', 'salary_period'],
                'icon'   => 'briefcase',
            ],
            'Recipe' => [
                'label'  => __('Recipe', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image', 'prep_time', 'cook_time', 'total_time', 'recipe_yield', 'recipe_category', 'recipe_cuisine', 'recipe_ingredient', 'recipe_instructions', 'calories', 'rating_value', 'rating_count'],
                'icon'   => 'chef-hat',
            ],
            'VideoObject' => [
                'label'  => __('Video', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image', 'upload_date', 'duration', 'embed_url'],
                'icon'   => 'video',
            ],
            'ImageObject' => [
                'label'  => __('Image', 'seo-world'),
                'group'  => 'entity',
                'fields' => ['name', 'description', 'image'],
                'icon'   => 'image',
            ],
        ];
    }

    /**
     * Every supported type, flattened into one id => spec map.
     *
     * @return array
     */
    public static function get_all(): array {
        return array_merge(
            self::get_content_types(),
            self::get_business_types(),
            self::get_entity_types()
        );
    }

    /**
     * All type IDs as a flat list.
     *
     * @return array
     */
    public static function get_ids(): array {
        return array_keys(self::get_all());
    }

    /**
     * Check whether a given type ID is supported.
     *
     * @param string $type
     * @return bool
     */
    public static function is_supported(string $type): bool {
        return array_key_exists($type, self::get_all());
    }

    /**
     * Get the spec for a single type, with a safe fallback.
     *
     * @param string $type
     * @return array
     */
    public static function get_spec(string $type): array {
        $all = self::get_all();

        if (isset($all[$type])) {
            return $all[$type];
        }

        return [
            'label'  => $type,
            'group'  => 'content',
            'fields' => ['headline', 'description', 'image'],
            'icon'   => 'file-text',
        ];
    }

    /**
     * Get the human label for a type.
     *
     * @param string $type
     * @return string
     */
    public static function get_label(string $type): string {
        $spec = self::get_spec($type);
        return $spec['label'];
    }

    /**
     * Get the field list for a type.
     *
     * @param string $type
     * @return array
     */
    public static function get_fields(string $type): array {
        $spec = self::get_spec($type);
        return $spec['fields'] ?? [];
    }

    /**
     * Grouped types for rendering <optgroup> blocks.
     *
     * @return array
     */
    public static function get_grouped(): array {
        return [
            __('Editorial Content', 'seo-world')     => self::get_content_types(),
            __('Business & Commerce', 'seo-world')   => self::get_business_types(),
            __('Entities & Rich Media', 'seo-world') => self::get_entity_types(),
        ];
    }
}
