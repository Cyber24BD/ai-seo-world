<?php
namespace SeoWorld\Modules\Schema;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Schema Field Store
 *
 * Reads and writes the custom field values that each schema type needs
 * (price, rating, address, ingredients, steps, and so on) as post meta.
 *
 * Meta keys are namespaced as _seo_world_schema_<field> so they never
 * collide with other plugins or themes.
 */
class SchemaFields {

    /**
     * Prefix for all schema field meta keys.
     */
    const META_PREFIX = '_seo_world_schema_';

    /**
     * Definition of every field the plugin understands.
     *
     * 'type' drives both validation and the input widget rendered in the
     * metabox. 'label' is the admin-facing name.
     *
     * @return array
     */
    public static function get_definitions(): array {
        return [
            'name'          => ['type' => 'text',     'label' => __('Name', 'seo-world')],
            'headline'      => ['type' => 'text',     'label' => __('Headline', 'seo-world')],
            'title'         => ['type' => 'text',     'label' => __('Job Title', 'seo-world')],
            'description'   => ['type' => 'textarea', 'label' => __('Description', 'seo-world')],
            'image'         => ['type' => 'url',      'label' => __('Image URL', 'seo-world')],
            'brand'         => ['type' => 'text',     'label' => __('Brand', 'seo-world')],
            'sku'           => ['type' => 'text',     'label' => __('SKU / MPN', 'seo-world')],
            'gtin'          => ['type' => 'text',     'label' => __('GTIN / EAN', 'seo-world')],

            'price'         => ['type' => 'text',     'label' => __('Price', 'seo-world')],
            'price_currency'=> ['type' => 'text',     'label' => __('Currency Code', 'seo-world')],
            'price_valid_until' => ['type' => 'date',  'label' => __('Price Valid Until', 'seo-world')],
            'availability'  => ['type' => 'select',   'label' => __('Availability', 'seo-world'), 'options' => [
                'InStock'      => __('In Stock', 'seo-world'),
                'OutOfStock'   => __('Out of Stock', 'seo-world'),
                'PreOrder'     => __('Pre-order', 'seo-world'),
                'BackOrder'    => __('Back-order', 'seo-world'),
                'Discontinued' => __('Discontinued', 'seo-world'),
                'SoldOut'      => __('Sold Out', 'seo-world'),
            ]],

            'rating_value'  => ['type' => 'text',     'label' => __('Rating Value', 'seo-world')],
            'rating_count'  => ['type' => 'text',     'label' => __('Rating Count', 'seo-world')],
            'review_author' => ['type' => 'text',     'label' => __('Review Author', 'seo-world')],
            'review_body'   => ['type' => 'textarea', 'label' => __('Review Text', 'seo-world')],

            'telephone'     => ['type' => 'text',     'label' => __('Telephone', 'seo-world')],
            'price_range'   => ['type' => 'text',     'label' => __('Price Range', 'seo-world')],
            'street_address'=> ['type' => 'text',     'label' => __('Street Address', 'seo-world')],
            'address_locality' => ['type' => 'text',  'label' => __('City', 'seo-world')],
            'address_region'   => ['type' => 'text',  'label' => __('State / Region', 'seo-world')],
            'address_postal'   => ['type' => 'text',  'label' => __('Postal Code', 'seo-world')],
            'address_country'  => ['type' => 'text',  'label' => __('Country Code', 'seo-world')],
            'geo_latitude'     => ['type' => 'text',  'label' => __('Latitude', 'seo-world')],
            'geo_longitude'    => ['type' => 'text',  'label' => __('Longitude', 'seo-world')],
            'area_served'      => ['type' => 'text',  'label' => __('Area Served', 'seo-world')],
            'serves_cuisine'   => ['type' => 'text',  'label' => __('Cuisine / Service Type', 'seo-world')],
            'opening_hours'    => ['type' => 'textarea', 'label' => __('Opening Hours', 'seo-world'), 'placeholder' => "Mo-Fr 09:00-17:00\nSa 10:00-14:00"],

            'start_date'     => ['type' => 'datetime', 'label' => __('Start Date & Time', 'seo-world')],
            'end_date'       => ['type' => 'datetime', 'label' => __('End Date & Time', 'seo-world')],
            'event_status'   => ['type' => 'select',   'label' => __('Event Status', 'seo-world'), 'options' => [
                'EventScheduled' => __('Scheduled', 'seo-world'),
                'EventCancelled' => __('Cancelled', 'seo-world'),
                'EventPostponed' => __('Postponed', 'seo-world'),
                'EventSoldOut'   => __('Sold Out', 'seo-world'),
            ]],
            'event_attendance_mode' => ['type' => 'select', 'label' => __('Attendance Mode', 'seo-world'), 'options' => [
                'OfflineEventAttendanceMode' => __('Offline Event', 'seo-world'),
                'OnlineEventAttendanceMode'  => __('Online Event', 'seo-world'),
                'MixedEventAttendanceMode'   => __('Mixed Event', 'seo-world'),
            ]],
            'performer'      => ['type' => 'text',     'label' => __('Performer / Speaker', 'seo-world')],
            'location_name'  => ['type' => 'text',     'label' => __('Venue Name', 'seo-world')],

            'provider'       => ['type' => 'text',     'label' => __('Provider / Organization', 'seo-world')],
            'operating_system' => ['type' => 'text',   'label' => __('Operating System', 'seo-world')],
            'application_category' => ['type' => 'text', 'label' => __('Application Category', 'seo-world')],
            'course_code'    => ['type' => 'text',     'label' => __('Course Code', 'seo-world')],
            'credential'     => ['type' => 'text',     'label' => __('Credential Awarded', 'seo-world')],
            'course_instance' => ['type' => 'textarea', 'label' => __('Course Instances', 'seo-world'), 'placeholder' => "Spring 2026 | Online | https://example.com/course/spring"],

            'hiring_organization' => ['type' => 'text', 'label' => __('Hiring Organization', 'seo-world')],
            'employment_type' => ['type' => 'select',  'label' => __('Employment Type', 'seo-world'), 'options' => [
                'FULL_TIME'  => __('Full-time', 'seo-world'),
                'PART_TIME'  => __('Part-time', 'seo-world'),
                'CONTRACTOR' => __('Contractor', 'seo-world'),
                'TEMPORARY'  => __('Temporary', 'seo-world'),
                'INTERN'     => __('Internship', 'seo-world'),
                'OTHER'      => __('Other', 'seo-world'),
            ]],
            'date_posted'   => ['type' => 'datetime', 'label' => __('Date Posted', 'seo-world')],
            'valid_through' => ['type' => 'date',     'label' => __('Valid Through', 'seo-world')],
            'job_location'  => ['type' => 'text',     'label' => __('Job Location', 'seo-world')],
            'base_salary'   => ['type' => 'text',     'label' => __('Base Salary', 'seo-world')],
            'salary_currency' => ['type' => 'text',   'label' => __('Salary Currency', 'seo-world')],
            'salary_period' => ['type' => 'select',   'label' => __('Salary Period', 'seo-world'), 'options' => [
                'YEAR'  => __('Per Year', 'seo-world'),
                'MONTH' => __('Per Month', 'seo-world'),
                'WEEK'  => __('Per Week', 'seo-world'),
                'DAY'   => __('Per Day', 'seo-world'),
                'HOUR'  => __('Per Hour', 'seo-world'),
            ]],

            'prep_time'      => ['type' => 'text',     'label' => __('Prep Time (ISO 8601)', 'seo-world'), 'placeholder' => 'PT20M'],
            'cook_time'      => ['type' => 'text',     'label' => __('Cook Time (ISO 8601)', 'seo-world'), 'placeholder' => 'PT45M'],
            'total_time'     => ['type' => 'text',     'label' => __('Total Time (ISO 8601)', 'seo-world'), 'placeholder' => 'PT1H5M'],
            'recipe_yield'   => ['type' => 'text',     'label' => __('Yield', 'seo-world')],
            'recipe_category' => ['type' => 'text',    'label' => __('Recipe Category', 'seo-world')],
            'recipe_cuisine' => ['type' => 'text',     'label' => __('Recipe Cuisine', 'seo-world')],
            'recipe_ingredient' => ['type' => 'textarea', 'label' => __('Ingredients (one per line)', 'seo-world')],
            'recipe_instructions' => ['type' => 'textarea', 'label' => __('Instructions (one step per line)', 'seo-world')],
            'calories'       => ['type' => 'text',     'label' => __('Calories', 'seo-world')],

            'upload_date'    => ['type' => 'datetime', 'label' => __('Upload Date', 'seo-world')],
            'duration'       => ['type' => 'text',     'label' => __('Duration (ISO 8601)', 'seo-world'), 'placeholder' => 'PT3M20S'],
            'embed_url'      => ['type' => 'url',      'label' => __('Video Embed URL', 'seo-world')],

            'steps'          => ['type' => 'textarea', 'label' => __('Steps (one per line)', 'seo-world'), 'placeholder' => "Install the plugin\nActivate your license\nRun the first scan"],
        ];
    }

    /**
     * Get the meta key for a field.
     *
     * @param string $field
     * @return string
     */
    public static function get_meta_key(string $field): string {
        return self::META_PREFIX . $field;
    }

    /**
     * Read every stored field value for a post.
     *
     * @param int $post_id
     * @return array
     */
    public static function get_values(int $post_id): array {
        $values = [];

        foreach (array_keys(self::get_definitions()) as $field) {
            $value = get_post_meta($post_id, self::get_meta_key($field), true);
            if ($value !== '' && $value !== null) {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    /**
     * Read a single field value.
     *
     * @param int $post_id
     * @param string $field
     * @param mixed $default
     * @return mixed
     */
    public static function get_value(int $post_id, string $field, $default = '') {
        $value = get_post_meta($post_id, self::get_meta_key($field), true);
        return ($value === '' || $value === null) ? $default : $value;
    }

    /**
     * Sanitize and persist a set of field values.
     *
     * @param int $post_id
     * @param array $values
     * @return void
     */
    public static function save_values(int $post_id, array $values): void {
        $definitions = self::get_definitions();

        foreach ($values as $field => $value) {
            if (!isset($definitions[$field]) || !is_scalar($value)) {
                continue;
            }

            $sanitized = self::sanitize_value($value, $definitions[$field]);

            if ($sanitized === '') {
                delete_post_meta($post_id, self::get_meta_key($field));
            } else {
                update_post_meta($post_id, self::get_meta_key($field), $sanitized);
            }
        }
    }

    /**
     * Sanitize a single value against its definition.
     *
     * @param mixed $value
     * @param array $definition
     * @return string
     */
    public static function sanitize_value($value, array $definition): string {
        $type = $definition['type'] ?? 'text';

        switch ($type) {
            case 'url':
                return esc_url_raw(trim((string) $value));

            case 'textarea':
                return sanitize_textarea_field((string) $value);

            case 'select':
                $value    = sanitize_text_field((string) $value);
                $options  = $definition['options'] ?? [];
                return isset($options[$value]) ? $value : '';

            default:
                return sanitize_text_field((string) $value);
        }
    }

    /**
     * Get the fields that apply to a given schema type.
     *
     * @param string $type
     * @return array Field definitions keyed by field name.
     */
    public static function get_fields_for_type(string $type): array {
        $definitions = self::get_definitions();
        $fields     = [];

        foreach (SchemaTypes::get_fields($type) as $field) {
            if (isset($definitions[$field])) {
                $fields[$field] = $definitions[$field];
            }
        }

        return $fields;
    }

    /**
     * All meta keys used by the schema field store.
     *
     * Used to register them with the REST API so the Gutenberg sidebar
     * can read and write them.
     *
     * @return array
     */
    public static function get_meta_keys(): array {
        return array_map(
            function ($field) {
                return self::get_meta_key($field);
            },
            array_keys(self::get_definitions())
        );
    }
}
