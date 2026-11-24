<?php
namespace SeoWorld\Modules\Schema;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Schema Type Builders
 *
 * One builder per Schema.org type. Each returns a complete entity array
 * ready to be placed inside the JSON-LD @graph.
 */
class SchemaBuilders {

    /**
     * Resolve the display title for a post, preferring the SEO title.
     *
     * @param \WP_Post $post
     * @return string
     */
    public static function get_title($post): string {
        $title = get_post_meta($post->ID, '_seo_world_title', true);
        if (empty($title)) {
            $title = get_the_title($post->ID);
        }
        return trim(wp_strip_all_tags($title));
    }

    /**
     * Resolve the description for a post, preferring the SEO description.
     *
     * @param \WP_Post $post
     * @return string
     */
    public static function get_description($post): string {
        $desc = get_post_meta($post->ID, '_seo_world_description', true);

        if (empty($desc) && !empty($post->post_excerpt)) {
            $desc = wp_strip_all_tags($post->post_excerpt);
        } elseif (empty($desc) && !empty($post->post_content)) {
            $desc = wp_trim_words(wp_strip_all_tags($post->post_content), 30, '...');
        }

        return trim((string) $desc);
    }

    /**
     * Resolve the primary image URL for a post.
     *
     * @param \WP_Post $post
     * @return string
     */
    public static function get_image($post): string {
        if (has_post_thumbnail($post->ID)) {
            return (string) get_the_post_thumbnail_url($post->ID, 'full');
        }

        $og = get_post_meta($post->ID, '_seo_world_og_image', true);
        if (!empty($og)) {
            return (string) $og;
        }

        $default = \SeoWorld\Core\Options::get('default_share_image', '');
        return !empty($default) ? (string) $default : '';
    }

    /**
     * Build the author entity reference.
     *
     * @param \WP_Post $post
     * @return array
     */
    public static function get_author($post): array {
        $author_id = (int) $post->post_author;

        return [
            '@type' => 'Person',
            '@id'   => get_author_posts_url($author_id) . '#person',
            'name'  => get_the_author_meta('display_name', $author_id),
            'url'   => get_author_posts_url($author_id),
        ];
    }

    /**
     * Build the publisher reference.
     *
     * @return array
     */
    public static function get_publisher(): array {
        return ['@id' => home_url('/#organization')];
    }

    /**
     * Editorial content types.
     *
     * @param \WP_Post $post
     * @param string $type
     * @param array $values
     * @return array
     */
    public static function build_article($post, string $type, array $values = []): array {
        $entity = [
            '@type'            => $type,
            '@id'              => get_permalink($post->ID) . '#' . strtolower($type),
            'isPartOf'         => ['@id' => home_url('/#website')],
            'mainEntityOfPage' => ['@id' => get_permalink($post->ID)],
            'headline'         => !empty($values['headline']) ? $values['headline'] : self::get_title($post),
            'description'      => !empty($values['description']) ? $values['description'] : self::get_description($post),
            'datePublished'    => get_the_date('c', $post->ID),
            'dateModified'     => get_the_modified_date('c', $post->ID),
            'author'           => self::get_author($post),
            'publisher'        => self::get_publisher(),
            'inLanguage'       => get_bloginfo('language'),
        ];

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = [
                '@type' => 'ImageObject',
                'url'   => $image,
            ];
        }

        if ($type === 'BlogPosting') {
            $entity['wordCount'] = max(0, str_word_count(wp_strip_all_tags($post->post_content)));
        }

        if ($type === 'NewsArticle') {
            $entity['articleSection'] = self::get_primary_section($post);
        }

        return $entity;
    }

    /**
     * Primary category name for the post, if any.
     *
     * @param \WP_Post $post
     * @return string
     */
    public static function get_primary_section($post): string {
        $terms = get_the_terms($post, 'category');
        if (!empty($terms) && !is_wp_error($terms)) {
            return $terms[0]->name;
        }
        return '';
    }

    /**
     * FAQPage and QAPage.
     *
     * @param \WP_Post $post
     * @param string $type
     * @return array
     */
    public static function build_faq_page($post, string $type): array {
        $entity = [
            '@type'      => $type,
            '@id'        => get_permalink($post->ID) . '#' . strtolower($type),
            'isPartOf'   => ['@id' => home_url('/#website')],
        ];

        $title = self::get_title($post);
        if (!empty($title)) {
            $entity['name'] = $title;
        }

        $desc = self::get_description($post);
        if (!empty($desc)) {
            $entity['description'] = $desc;
        }

        $faqs = self::get_faqs($post);
        if (!empty($faqs)) {
            $entity['mainEntity'] = $faqs;
        }

        return $entity;
    }

    /**
     * Read stored FAQ pairs and convert them into Question entities.
     *
     * @param \WP_Post $post
     * @return array
     */
    public static function get_faqs($post): array {
        $stored = get_post_meta($post->ID, '_seo_world_faqs', true);

        if (empty($stored) || !is_array($stored)) {
            return [];
        }

        $questions = [];

        foreach ($stored as $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }

            $questions[] = [
                '@type'          => 'Question',
                'name'           => wp_strip_all_tags($faq['question']),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => wp_strip_all_tags($faq['answer']),
                ],
            ];
        }

        return $questions;
    }

    /**
     * Standalone FAQPage entity, emitted alongside other content types.
     *
     * @param \WP_Post $post
     * @return array|null
     */
    public static function build_faq_entity($post): ?array {
        $faqs = self::get_faqs($post);

        if (empty($faqs)) {
            return null;
        }

        return [
            '@type'      => 'FAQPage',
            '@id'        => get_permalink($post->ID) . '#faq',
            'mainEntity' => $faqs,
        ];
    }

    /**
     * HowTo schema with steps.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_how_to($post, array $values): array {
        $entity = [
            '@type'    => 'HowTo',
            '@id'      => get_permalink($post->ID) . '#howto',
            'name'     => !empty($values['name']) ? $values['name'] : self::get_title($post),
            'description' => !empty($values['description']) ? $values['description'] : self::get_description($post),
            'isPartOf' => ['@id' => home_url('/#website')],
        ];

        $steps = self::parse_lines($values['steps'] ?? '');

        if (!empty($steps)) {
            $step_entities = [];
            foreach (array_values($steps) as $index => $step_text) {
                $step_entities[] = [
                    '@type'    => 'HowToStep',
                    'position' => $index + 1,
                    'name'     => self::truncate($step_text, 60),
                    'text'     => $step_text,
                ];
            }
            $entity['step'] = $step_entities;
        }

        if (!empty($values['total_time'])) {
            $entity['totalTime'] = $values['total_time'];
        }

        $image = self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        return $entity;
    }

    /**
     * Product and ProductGroup.
     *
     * @param \WP_Post $post
     * @param string $type
     * @param array $values
     * @return array
     */
    public static function build_product($post, string $type, array $values): array {
        $entity = [
            '@type' => $type,
            '@id'   => get_permalink($post->ID) . '#' . strtolower($type),
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
            'description' => !empty($values['description']) ? $values['description'] : self::get_description($post),
            'isPartOf' => ['@id' => home_url('/#website')],
        ];

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        if (!empty($values['brand'])) {
            $entity['brand'] = ['@type' => 'Brand', 'name' => $values['brand']];
        }

        if (!empty($values['sku'])) {
            $entity['sku'] = $values['sku'];
        }

        if (!empty($values['gtin'])) {
            $entity['gtin'] = $values['gtin'];
        }

        // Offers
        if (!empty($values['price'])) {
            $offer = [
                '@type'         => 'Offer',
                'price'         => $values['price'],
                'priceCurrency' => !empty($values['price_currency']) ? $values['price_currency'] : 'USD',
                'availability'  => !empty($values['availability']) ? 'https://schema.org/' . $values['availability'] : 'https://schema.org/InStock',
                'url'           => get_permalink($post->ID),
            ];

            if (!empty($values['price_valid_until'])) {
                $offer['priceValidUntil'] = $values['price_valid_until'];
            }

            $entity['offers'] = $offer;
        }

        self::attach_rating_and_review($entity, $post, $values);

        return $entity;
    }

    /**
     * Service schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_service($post, array $values): array {
        $entity = [
            '@type' => 'Service',
            '@id'   => get_permalink($post->ID) . '#service',
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
            'description' => !empty($values['description']) ? $values['description'] : self::get_description($post),
            'isPartOf' => ['@id' => home_url('/#website')],
        ];

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        if (!empty($values['provider'])) {
            $entity['provider'] = ['@type' => 'Organization', 'name' => $values['provider']];
        }

        if (!empty($values['area_served'])) {
            $entity['areaServed'] = $values['area_served'];
        }

        if (!empty($values['price'])) {
            $offer = [
                '@type'         => 'Offer',
                'price'         => $values['price'],
                'priceCurrency' => !empty($values['price_currency']) ? $values['price_currency'] : 'USD',
            ];
            $entity['offers'] = $offer;
        }

        return $entity;
    }

    /**
     * SoftwareApplication family.
     *
     * @param \WP_Post $post
     * @param string $type
     * @param array $values
     * @return array
     */
    public static function build_software_app($post, string $type, array $values): array {
        $entity = [
            '@type'      => $type,
            '@id'        => get_permalink($post->ID) . '#' . strtolower($type),
            'name'       => !empty($values['name']) ? $values['name'] : self::get_title($post),
            'description'=> !empty($values['description']) ? $values['description'] : self::get_description($post),
        ];

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        if (!empty($values['operating_system'])) {
            $entity['operatingSystem'] = $values['operating_system'];
        }

        if (!empty($values['application_category'])) {
            $entity['applicationCategory'] = $values['application_category'];
        }

        if (!empty($values['price'])) {
            $entity['offers'] = [
                '@type'         => 'Offer',
                'price'         => $values['price'],
                'priceCurrency' => !empty($values['price_currency']) ? $values['price_currency'] : 'USD',
            ];
        }

        self::attach_rating_and_review($entity, $post, $values);

        return $entity;
    }

    /**
     * LocalBusiness and Restaurant.
     *
     * @param \WP_Post $post
     * @param string $type
     * @param array $values
     * @return array
     */
    public static function build_local_business($post, string $type, array $values): array {
        $entity = [
            '@type' => $type,
            '@id'   => get_permalink($post->ID) . '#' . strtolower($type),
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
        ];

        $description = !empty($values['description']) ? $values['description'] : self::get_description($post);
        if (!empty($description)) {
            $entity['description'] = $description;
        }

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        $entity['url'] = get_permalink($post->ID);

        // Postal address
        $address = self::build_postal_address($values);
        if (!empty($address)) {
            $entity['address'] = $address;
        }

        if (!empty($values['telephone'])) {
            $entity['telephone'] = $values['telephone'];
        }

        if (!empty($values['price_range'])) {
            $entity['priceRange'] = $values['price_range'];
        }

        // Opening hours: one specification per line.
        $hours = self::parse_lines($values['opening_hours'] ?? '');
        if (!empty($hours)) {
            $entity['openingHours'] = array_values($hours);
        }

        // Geo coordinates
        if (!empty($values['geo_latitude']) && !empty($values['geo_longitude'])) {
            $entity['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => $values['geo_latitude'],
                'longitude' => $values['geo_longitude'],
            ];
        }

        if ($type === 'Restaurant' && !empty($values['serves_cuisine'])) {
            $entity['servesCuisine'] = $values['serves_cuisine'];
        } elseif (!empty($values['serves_cuisine'])) {
            $entity['areaServed'] = $values['serves_cuisine'];
        }

        self::attach_rating_and_review($entity, $post, $values);

        return $entity;
    }

    /**
     * Build a PostalAddress entity from the address fields.
     *
     * @param array $values
     * @return array
     */
    public static function build_postal_address(array $values): array {
        $address = [];

        $map = [
            'street_address'   => 'streetAddress',
            'address_locality' => 'addressLocality',
            'address_region'   => 'addressRegion',
            'address_postal'   => 'postalCode',
            'address_country'  => 'addressCountry',
        ];

        foreach ($map as $field => $property) {
            if (!empty($values[$field])) {
                $address[$property] = $values[$field];
            }
        }

        if (empty($address)) {
            return [];
        }

        return array_merge(['@type' => 'PostalAddress'], $address);
    }

    /**
     * Event schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_event($post, array $values): array {
        $entity = [
            '@type' => 'Event',
            '@id'   => get_permalink($post->ID) . '#event',
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
        ];

        $description = !empty($values['description']) ? $values['description'] : self::get_description($post);
        if (!empty($description)) {
            $entity['description'] = $description;
        }

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        if (!empty($values['start_date'])) {
            $entity['startDate'] = self::format_datetime($values['start_date']);
        }

        if (!empty($values['end_date'])) {
            $entity['endDate'] = self::format_datetime($values['end_date']);
        }

        $entity['eventStatus'] = 'https://schema.org/' . (!empty($values['event_status']) ? $values['event_status'] : 'EventScheduled');
        $entity['eventAttendanceMode'] = 'https://schema.org/' . (!empty($values['event_attendance_mode']) ? $values['event_attendance_mode'] : 'OfflineEventAttendanceMode');

        // Location
        $location = [];
        if (!empty($values['location_name'])) {
            $location['name'] = $values['location_name'];
        }

        $address = self::build_postal_address($values);
        if (!empty($address)) {
            $location['address'] = $address;
        }

        if (!empty($location)) {
            $entity['location'] = array_merge(['@type' => 'Place'], $location);
        }

        if (!empty($values['performer'])) {
            $entity['performer'] = ['@type' => 'Person', 'name' => $values['performer']];
        }

        if (!empty($values['price'])) {
            $entity['offers'] = [
                '@type'         => 'Offer',
                'price'         => $values['price'],
                'priceCurrency' => !empty($values['price_currency']) ? $values['price_currency'] : 'USD',
                'url'           => get_permalink($post->ID),
            ];
        }

        return $entity;
    }

    /**
     * Course schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_course($post, array $values): array {
        $entity = [
            '@type' => 'Course',
            '@id'   => get_permalink($post->ID) . '#course',
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
        ];

        $description = !empty($values['description']) ? $values['description'] : self::get_description($post);
        if (!empty($description)) {
            $entity['description'] = $description;
        }

        if (!empty($values['provider'])) {
            $entity['provider'] = [
                '@type' => 'Organization',
                'name'  => $values['provider'],
                'url'   => home_url('/'),
            ];
        }

        if (!empty($values['course_code'])) {
            $entity['courseCode'] = $values['course_code'];
        }

        if (!empty($values['credential'])) {
            $entity['educationalCredentialAwarded'] = $values['credential'];
        }

        $instances = self::parse_lines($values['course_instance'] ?? '');
        if (!empty($instances)) {
            $entities = [];
            foreach ($instances as $line) {
                $parts = array_map('trim', explode('|', $line));
                $instance = ['@type' => 'CourseInstance'];

                if (!empty($parts[0])) {
                    $instance['name'] = $parts[0];
                }
                if (!empty($parts[1])) {
                    $instance['courseMode'] = $parts[1];
                }
                if (!empty($parts[2]) && filter_var($parts[2], FILTER_VALIDATE_URL)) {
                    $instance['url'] = $parts[2];
                }

                $entities[] = $instance;
            }
            $entity['hasCourseInstance'] = $entities;
        }

        if (!empty($values['price'])) {
            $entity['offers'] = [
                '@type'         => 'Offer',
                'price'         => $values['price'],
                'priceCurrency' => !empty($values['price_currency']) ? $values['price_currency'] : 'USD',
            ];
        }

        return $entity;
    }

    /**
     * JobPosting schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_job_posting($post, array $values): array {
        $entity = [
            '@type'       => 'JobPosting',
            '@id'         => get_permalink($post->ID) . '#jobposting',
            'title'       => !empty($values['title']) ? $values['title'] : self::get_title($post),
            'description' => !empty($values['description']) ? $values['description'] : self::get_description($post),
        ];

        if (!empty($values['date_posted'])) {
            $entity['datePosted'] = self::format_datetime($values['date_posted']);
        } else {
            $entity['datePosted'] = get_the_date('c', $post->ID);
        }

        if (!empty($values['valid_through'])) {
            $entity['validThrough'] = $values['valid_through'];
        }

        if (!empty($values['employment_type'])) {
            $entity['employmentType'] = $values['employment_type'];
        }

        if (!empty($values['hiring_organization'])) {
            $entity['hiringOrganization'] = [
                '@type' => 'Organization',
                'name'  => $values['hiring_organization'],
                'sameAs' => home_url('/'),
            ];
        }

        if (!empty($values['job_location'])) {
            $entity['jobLocation'] = [
                '@type'   => 'Place',
                'address' => [
                    '@type'           => 'PostalAddress',
                    'addressLocality' => $values['job_location'],
                ],
            ];
        }

        if (!empty($values['base_salary'])) {
            $entity['baseSalary'] = [
                '@type'    => 'MonetaryAmount',
                'currency' => !empty($values['salary_currency']) ? $values['salary_currency'] : 'USD',
                'value'    => [
                    '@type'    => 'QuantitativeValue',
                    'value'    => $values['base_salary'],
                    'unitText' => !empty($values['salary_period']) ? $values['salary_period'] : 'YEAR',
                ],
            ];
        }

        return $entity;
    }

    /**
     * Recipe schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_recipe($post, array $values): array {
        $entity = [
            '@type' => 'Recipe',
            '@id'   => get_permalink($post->ID) . '#recipe',
            'name'  => !empty($values['name']) ? $values['name'] : self::get_title($post),
        ];

        $description = !empty($values['description']) ? $values['description'] : self::get_description($post);
        if (!empty($description)) {
            $entity['description'] = $description;
        }

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['image'] = $image;
        }

        $entity['author'] = self::get_author($post);

        if (!empty($values['prep_time'])) {
            $entity['prepTime'] = $values['prep_time'];
        }
        if (!empty($values['cook_time'])) {
            $entity['cookTime'] = $values['cook_time'];
        }
        if (!empty($values['total_time'])) {
            $entity['totalTime'] = $values['total_time'];
        }
        if (!empty($values['recipe_yield'])) {
            $entity['recipeYield'] = $values['recipe_yield'];
        }
        if (!empty($values['recipe_category'])) {
            $entity['recipeCategory'] = $values['recipe_category'];
        }
        if (!empty($values['recipe_cuisine'])) {
            $entity['recipeCuisine'] = $values['recipe_cuisine'];
        }

        $ingredients = self::parse_lines($values['recipe_ingredient'] ?? '');
        if (!empty($ingredients)) {
            $entity['recipeIngredient'] = array_values($ingredients);
        }

        $instructions = self::parse_lines($values['recipe_instructions'] ?? '');
        if (!empty($instructions)) {
            $steps = [];
            foreach (array_values($instructions) as $index => $text) {
                $steps[] = [
                    '@type'    => 'HowToStep',
                    'position' => $index + 1,
                    'text'     => $text,
                ];
            }
            $entity['recipeInstructions'] = $steps;
        }

        if (!empty($values['calories'])) {
            $entity['nutrition'] = [
                '@type'    => 'NutritionInformation',
                'calories' => $values['calories'],
            ];
        }

        self::attach_rating_and_review($entity, $post, $values);

        return $entity;
    }

    /**
     * VideoObject schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_video_object($post, array $values): array {
        $entity = [
            '@type'        => 'VideoObject',
            '@id'          => get_permalink($post->ID) . '#video',
            'name'         => !empty($values['name']) ? $values['name'] : self::get_title($post),
            'description'  => !empty($values['description']) ? $values['description'] : self::get_description($post),
        ];

        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);
        if (!empty($image)) {
            $entity['thumbnailUrl'] = $image;
        }

        if (!empty($values['upload_date'])) {
            $entity['uploadDate'] = self::format_datetime($values['upload_date']);
        } else {
            $entity['uploadDate'] = get_the_date('c', $post->ID);
        }

        if (!empty($values['duration'])) {
            $entity['duration'] = $values['duration'];
        }

        if (!empty($values['embed_url'])) {
            $entity['embedUrl'] = $values['embed_url'];
        }

        return $entity;
    }

    /**
     * ImageObject schema.
     *
     * @param \WP_Post $post
     * @param array $values
     * @return array
     */
    public static function build_image_object($post, array $values): array {
        $image = !empty($values['image']) ? $values['image'] : self::get_image($post);

        // Without a real image URL the entity would point at the page itself,
        // which is not an image. Skip it rather than emit misleading data.
        if (empty($image)) {
            return [];
        }

        $entity = [
            '@type'      => 'ImageObject',
            '@id'        => get_permalink($post->ID) . '#image',
            'url'        => $image,
            'contentUrl' => $image,
        ];

        $name = !empty($values['name']) ? $values['name'] : self::get_title($post);
        if (!empty($name)) {
            $entity['name'] = $name;
            $entity['caption'] = $name;
        }

        $description = !empty($values['description']) ? $values['description'] : self::get_description($post);
        if (!empty($description)) {
            $entity['description'] = $description;
        }

        return $entity;
    }

    /**
     * Nest an AggregateRating and/or Review inside a parent entity.
     *
     * Google expects these properties on the item they describe rather
     * than as separate graph nodes.
     *
     * @param array $entity
     * @param \WP_Post $post
     * @param array $values
     * @return void
     */
    public static function attach_rating_and_review(array &$entity, $post, array $values): void {
        if (!empty($values['rating_value'])) {
            $entity['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => $values['rating_value'],
                'ratingCount' => !empty($values['rating_count']) ? $values['rating_count'] : 1,
                'bestRating'  => '5',
                'worstRating' => '1',
            ];
        }

        if (!empty($values['review_body']) && !empty($values['rating_value'])) {
            $entity['review'] = [
                '@type'        => 'Review',
                'author'       => [
                    '@type' => 'Person',
                    'name'  => !empty($values['review_author']) ? $values['review_author'] : __('Customer', 'seo-world'),
                ],
                'reviewRating' => [
                    '@type'       => 'Rating',
                    'ratingValue' => $values['rating_value'],
                    'bestRating'  => '5',
                ],
                'reviewBody'   => $values['review_body'],
            ];
        }
    }

    /**
     * Split a textarea value into non-empty trimmed lines.
     *
     * @param string $value
     * @return array
     */
    public static function parse_lines(string $value): array {
        if (trim($value) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $value);
        $lines = array_map('trim', $lines);

        return array_values(array_filter($lines, function ($line) {
            return $line !== '';
        }));
    }

    /**
     * Normalize a datetime value into ISO 8601.
     *
     * @param string $value
     * @return string
     */
    public static function format_datetime(string $value): string {
        $timestamp = strtotime($value);
        if (!$timestamp) {
            return $value;
        }
        return date('c', $timestamp);
    }

    /**
     * Truncate a string to a maximum length.
     *
     * @param string $text
     * @param int $length
     * @return string
     */
    public static function truncate(string $text, int $length): string {
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length - 1) . '…';
    }
}
