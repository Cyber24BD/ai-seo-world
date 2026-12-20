<?php
namespace SeoWorld\Modules\Media;

use SeoWorld\AI\AiManager;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AI image alt text generation, media field UI and missing-alt audit.
 */
class AltTextManager {

    public static function init() {
        add_filter('attachment_fields_to_edit', [__CLASS__, 'add_media_field'], 10, 2);
    }

    /**
     * Add an AI alt-text control to the media modal and classic attachment edit screen.
     *
     * @param array    $form_fields
     * @param \WP_Post $post
     * @return array
     */
    public static function add_media_field($form_fields, $post) {
        if (!$post instanceof \WP_Post || $post->post_type !== 'attachment') {
            return $form_fields;
        }

        $alt = (string) get_post_meta($post->ID, '_wp_attachment_image_alt', true);

        $html  = '<div class="sw-alt-field" data-attachment-id="' . esc_attr($post->ID) . '">';
        $html .= '<input type="text" class="sw-alt-text-input" value="' . esc_attr($alt) . '" placeholder="' . esc_attr__('Describe the image...', 'seo-world') . '" /> ';
        $html .= '<button type="button" class="button sw-alt-generate-btn">' . esc_html__('Generate with AI', 'seo-world') . '</button> ';
        $html .= '<button type="button" class="button sw-alt-save-btn">' . esc_html__('Save Alt Text', 'seo-world') . '</button>';
        $html .= '<span class="sw-alt-status" role="status" aria-live="polite"></span>';
        $html .= '</div>';

        $form_fields['seo_world_alt_text'] = [
            'label' => __('AI Alt Text', 'seo-world'),
            'input' => 'html',
            'html'  => $html,
            'helps' => __('Generate a descriptive alt text with AI, or edit and save it here.', 'seo-world'),
        ];

        return $form_fields;
    }

    /**
     * Attachment IDs missing a non-empty alt text, newest first, capped.
     *
     * @param int $limit 0 uses the alt_text_audit_limit option.
     * @return int[]
     */
    public static function get_missing_alt_ids(int $limit = 0): array {
        global $wpdb;

        if ($limit <= 0) {
            $limit = (int) Options::get('alt_text_audit_limit', 100);
        }
        $limit = max(1, min(500, $limit));

        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             WHERE p.post_type = 'attachment' AND p.post_status = 'inherit'
               AND NOT EXISTS (
                   SELECT 1 FROM {$wpdb->postmeta} pm
                   WHERE pm.post_id = p.ID
                     AND pm.meta_key = '_wp_attachment_image_alt'
                     AND pm.meta_value <> ''
               )
             ORDER BY p.ID DESC
             LIMIT %d",
            $limit
        ));

        return array_map('intval', is_array($ids) ? $ids : []);
    }

    /**
     * Generate alt text for an attachment with AI and save it.
     *
     * @param int    $attachment_id
     * @param string $keyword Optional keyword override.
     * @return string Saved alt text.
     * @throws \InvalidArgumentException|\RuntimeException|\Exception
     */
    public static function generate(int $attachment_id, string $keyword = ''): string {
        $attachment = get_post($attachment_id);
        if (!$attachment || $attachment->post_type !== 'attachment') {
            throw new \InvalidArgumentException(__('Attachment not found.', 'seo-world'));
        }

        $meta    = self::get_context($attachment);
        $keyword = $keyword !== '' ? $keyword : $meta['keyword'];

        $result = AiManager::instance()->generate_alt_text($meta['title'], $meta['context'], $keyword);

        $alt = '';
        if (!empty($result['data']) && is_array($result['data'])) {
            $data = $result['data'];
            if (isset($data['alt_text']) && is_string($data['alt_text'])) {
                $alt = $data['alt_text'];
            } elseif (isset($data['alt']) && is_string($data['alt'])) {
                $alt = $data['alt'];
            } elseif (isset($data[0]['alt_text']) && is_string($data[0]['alt_text'])) {
                $alt = $data[0]['alt_text'];
            }
        }

        if (trim($alt) === '') {
            throw new \RuntimeException(__('The AI provider returned an empty alt text.', 'seo-world'));
        }

        $alt = self::sanitize_alt_text($alt);
        if ($alt === '') {
            throw new \RuntimeException(__('The AI provider returned an empty alt text.', 'seo-world'));
        }

        update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
        return $alt;
    }

    /**
     * Sanitize and save (or clear) an attachment's alt text.
     *
     * @param int    $attachment_id
     * @param string $alt_text
     * @return string Sanitized alt text.
     */
    public static function save_alt_text(int $attachment_id, string $alt_text): string {
        $alt = self::sanitize_alt_text($alt_text);
        if ($alt === '') {
            delete_post_meta($attachment_id, '_wp_attachment_image_alt');
        } else {
            update_post_meta($attachment_id, '_wp_attachment_image_alt', $alt);
        }
        return $alt;
    }

    /**
     * Strip markup and clamp alt text to the configured maximum length.
     *
     * @param string $alt
     * @return string
     */
    public static function sanitize_alt_text(string $alt): string {
        $alt = wp_strip_all_tags($alt);
        $alt = sanitize_text_field($alt);
        $alt = trim($alt, " \t\n\r\0\x0B\"'");

        $max = max(20, (int) Options::get('alt_text_max_length', 125));
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($alt) > $max) {
                $alt = mb_substr($alt, 0, $max);
            }
        } elseif (strlen($alt) > $max) {
            $alt = substr($alt, 0, $max);
        }

        return trim($alt);
    }

    /**
     * Collect bounded title/context/keyword inputs for the AI prompt.
     *
     * @param \WP_Post $attachment
     * @return array{title:string,context:string,keyword:string}
     */
    private static function get_context($attachment): array {
        $title = wp_strip_all_tags((string) $attachment->post_title);
        $file  = get_attached_file($attachment->ID);
        $filename = $file ? basename($file) : '';
        if ($title === '') {
            $title = $filename !== '' ? $filename : __('Attachment', 'seo-world');
        }

        $parts = [];
        if (!empty($attachment->post_excerpt)) {
            $parts[] = wp_strip_all_tags($attachment->post_excerpt);
        }
        if (!empty($attachment->post_content)) {
            $parts[] = wp_strip_all_tags($attachment->post_content);
        }
        if ($filename !== '') {
            $parts[] = 'Filename: ' . $filename;
        }

        $keyword = '';
        if (!empty($attachment->post_parent)) {
            $parent = get_post($attachment->post_parent);
            if ($parent) {
                $parent_title = wp_strip_all_tags(get_the_title($parent));
                if ($parent_title !== '') {
                    $parts[] = 'Used on page: ' . $parent_title;
                }
                $keyword = (string) get_post_meta($parent->ID, '_seo_world_focus_keyword', true);
                $excerpt = wp_trim_words(wp_strip_all_tags((string) $parent->post_content), 40, '');
                if ($excerpt !== '') {
                    $parts[] = 'Page context: ' . $excerpt;
                }
            }
        }

        $context = implode("\n", $parts);
        if (function_exists('mb_substr')) {
            $context = mb_substr($context, 0, 800);
        } else {
            $context = substr($context, 0, 800);
        }

        return [
            'title'   => $title,
            'context' => $context,
            'keyword' => $keyword,
        ];
    }
}
