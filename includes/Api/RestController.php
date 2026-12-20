<?php
namespace SeoWorld\Api;

use SeoWorld\AI\AiManager;
use SeoWorld\Admin\BulkEditor;
use SeoWorld\Core\Options;
use SeoWorld\Modules\Analytics\KeywordTracker;
use SeoWorld\Modules\ContentAnalysis\Analyzer;
use SeoWorld\Modules\InternalLinking\LinkAnalyzer;
use SeoWorld\Modules\InstantIndexing\IndexNowClient;
use SeoWorld\Modules\InstantIndexing\GoogleIndexingClient;
use SeoWorld\Modules\Media\AltTextManager;

if (!defined('ABSPATH')) {
    exit;
}

class RestController {
    const NAMESPACE = 'seo-world/v1';

    public static function init() {
        add_action('rest_api_init', [__CLASS__, 'register_routes']);
    }

    public static function register_routes() {
        // --- AI Routes (Requires edit_posts) ---
        register_rest_route(self::NAMESPACE, '/ai/generate-titles', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_generate_titles'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ai/generate-descriptions', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_generate_descriptions'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ai/generate-faqs', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_generate_faqs'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ai/optimize-content', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_optimize_content'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ai/extract-keywords', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_extract_keywords'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/ai/suggest-links', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_suggest_links'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        // --- Bulk SEO Editor Routes (Requires edit_posts + per-post edit_post) ---
        register_rest_route(self::NAMESPACE, '/bulk/save', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_bulk_save'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/bulk/generate', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_bulk_generate'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        // --- Image Alt Text Routes (Requires edit_posts + per-attachment edit_post) ---
        register_rest_route(self::NAMESPACE, '/alt-text/generate', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_generate_alt_text'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/alt-text/save', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_save_alt_text'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        // Real-time score calculator
        register_rest_route(self::NAMESPACE, '/analyze', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_analyze'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        // --- Admin & Settings Routes (Requires manage_options) ---
        register_rest_route(self::NAMESPACE, '/settings/test-connection', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_test_connection'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/settings/fetch-models', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_fetch_models'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/modules/toggle', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_module_toggle'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_get_redirects'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/save', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_save_redirect'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/delete', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_delete_redirect'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/export', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_export_redirects'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/import', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_import_redirects'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/bulk', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_bulk_redirects'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/404-logs', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_get_404_logs'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/404-logs/clear', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_clear_404_logs'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/instant-indexing/submit', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_instant_indexing_submit'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        // --- Schema & Migration Routes ---
        register_rest_route(self::NAMESPACE, '/schema/preview', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_schema_preview'],
            'permission_callback' => [__CLASS__, 'check_edit_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/migration/status', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_migration_status'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/migration/batch', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_migration_batch'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/migration/deactivate', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_migration_deactivate'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        // --- Analytics & Search Console Routes (Requires manage_options) ---
        register_rest_route(self::NAMESPACE, '/analytics/stats', [
            'methods'             => 'GET',
            'callback'            => [__CLASS__, 'handle_analytics_stats'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/analytics/refresh', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_analytics_refresh'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/analytics/test-bing', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_test_bing'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        // --- Keyword Research & Rank Tracker Routes (Requires manage_options) ---
        register_rest_route(self::NAMESPACE, '/ai/keyword-research', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_keyword_research'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/keywords/add', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_add_keyword'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/keywords/delete', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_delete_keyword'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/keywords/refresh', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_refresh_keywords'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);

        register_rest_route(self::NAMESPACE, '/keywords/import-gsc', [
            'methods'             => 'POST',
            'callback'            => [__CLASS__, 'handle_import_gsc_keywords'],
            'permission_callback' => [__CLASS__, 'check_admin_permission'],
        ]);
    }

    public static function check_edit_permission() {
        return current_user_can('edit_posts');
    }

    /**
     * Turn an exception into a client-safe message.
     *
     * Provider errors can carry upstream quota details, endpoint URLs and
     * occasionally key fragments, so the raw text is logged and never returned.
     * Spend-limit messages are written by us and are safe to show.
     *
     * @param \Exception $e
     * @return string
     */
    private static function ai_error_message(\Exception $e): string {
        if ($e instanceof \SeoWorld\AI\SpendLimitException) {
            return $e->getMessage();
        }

        error_log('[SEO World AI] ' . $e->getMessage());

        return __('The AI provider could not complete this request. Check your API credentials and error log, then try again.', 'seo-world');
    }

    /**
     * Standard failure envelope for an AI route.
     *
     * @param \Exception $e
     * @return \WP_REST_Response
     */
    private static function ai_error_response(\Exception $e) {
        return rest_ensure_response([
            'success' => false,
            'message' => self::ai_error_message($e),
        ]);
    }

    public static function check_admin_permission() {
        return current_user_can('manage_options');
    }

    public static function handle_generate_titles(\WP_REST_Request $request) {
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = sanitize_textarea_field($request->get_param('content') ?? '');
        $keyword    = sanitize_text_field($request->get_param('keyword') ?? '');

        try {
            $result = AiManager::instance()->generate_meta_titles($post_title, $content, $keyword);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_generate_descriptions(\WP_REST_Request $request) {
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = sanitize_textarea_field($request->get_param('content') ?? '');
        $keyword    = sanitize_text_field($request->get_param('keyword') ?? '');

        try {
            $result = AiManager::instance()->generate_meta_descriptions($post_title, $content, $keyword);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_generate_faqs(\WP_REST_Request $request) {
        $post_id    = (int) $request->get_param('post_id');
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = sanitize_textarea_field($request->get_param('content') ?? '');

        // edit_posts is not enough to write meta onto a specific post: a Contributor
        // must not be able to attach FAQ schema to another author's post.
        if ($post_id > 0 && !current_user_can('edit_post', $post_id)) {
            return new \WP_Error(
                'rest_forbidden',
                __('Sorry, you are not allowed to edit this post.', 'seo-world'),
                ['status' => rest_authorization_required_code()]
            );
        }

        try {
            $result = AiManager::instance()->generate_faqs($post_title, $content);
            if ($post_id > 0 && !empty($result['data']['faqs'])) {
                update_post_meta($post_id, '_seo_world_faqs', $result['data']['faqs']);
            }
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_optimize_content(\WP_REST_Request $request) {
        $title    = sanitize_text_field($request->get_param('title') ?? '');
        $content  = sanitize_textarea_field($request->get_param('content') ?? '');
        $keyword  = sanitize_text_field($request->get_param('keyword') ?? '');
        $sec_kws  = sanitize_text_field($request->get_param('secondary_keywords') ?? '');
        $desc     = sanitize_text_field($request->get_param('description') ?? '');
        $slug     = sanitize_text_field($request->get_param('slug') ?? '');

        // 1. Run algorithmic analysis first
        $analysis = Analyzer::analyze($keyword, $sec_kws, $title, $desc, $content, $slug);

        try {
            // 2. Run AI optimizer
            $ai_result = AiManager::instance()->optimize_content($title, $content, $keyword, $analysis);
            return rest_ensure_response([
                'success'     => true,
                'analysis'    => $analysis,
                'ai_feedback' => $ai_result['data'],
            ]);
        } catch (\Exception $e) {
            // Still return algorithmic analysis if AI throws
            return rest_ensure_response([
                'success'     => true,
                'analysis'    => $analysis,
                'ai_error'    => self::ai_error_message($e),
            ]);
        }
    }

    public static function handle_extract_keywords(\WP_REST_Request $request) {
        $title   = sanitize_text_field($request->get_param('title') ?? '');
        $content = sanitize_textarea_field($request->get_param('content') ?? '');

        try {
            $result = AiManager::instance()->extract_keywords($title, $content);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_suggest_links(\WP_REST_Request $request) {
        $post_id = (int) $request->get_param('post_id');
        $content = sanitize_textarea_field($request->get_param('content') ?? '');
        $title   = sanitize_text_field($request->get_param('title') ?? '');

        try {
            $result = LinkAnalyzer::get_suggestions($post_id, $content, $title);
            return rest_ensure_response(['success' => true, 'data' => $result['data'] ?? $result]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    /**
     * Save bulk-edited metadata for up to 50 posts, reporting per-post failures.
     */
    public static function handle_bulk_save(\WP_REST_Request $request) {
        $items = $request->get_param('items');
        if (!is_array($items) || empty($items)) {
            return new \WP_Error('invalid_items', __('Select at least one post.', 'seo-world'), ['status' => 400]);
        }

        if (count($items) > 50) {
            $items = array_slice($items, 0, 50);
        }

        $updated = [];
        $failed  = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $post_id = (int) ($item['post_id'] ?? 0);
            $post    = $post_id > 0 ? get_post($post_id) : null;

            if (!$post || !in_array($post->post_type, BulkEditor::get_post_types(), true)) {
                $failed[] = ['post_id' => $post_id, 'message' => __('Post not found.', 'seo-world')];
                continue;
            }

            if (!current_user_can('edit_post', $post_id)) {
                $failed[] = ['post_id' => $post_id, 'message' => __('Sorry, you are not allowed to edit this post.', 'seo-world')];
                continue;
            }

            $fields = [];
            foreach (['title', 'description', 'focus_keyword'] as $field) {
                if (array_key_exists($field, $item)) {
                    $fields[$field] = sanitize_text_field((string) $item[$field]);
                }
            }

            $score       = BulkEditor::save_post_meta($post_id, $fields);
            $updated[]   = ['post_id' => $post_id, 'score' => $score];
        }

        return rest_ensure_response([
            'success' => true,
            'updated' => $updated,
            'failed'  => $failed,
        ]);
    }

    /**
     * Generate titles and/or descriptions with AI for up to 50 posts.
     * Each post is processed independently so one failure does not abort the batch.
     */
    public static function handle_bulk_generate(\WP_REST_Request $request) {
        $ids = [];
        foreach ((array) $request->get_param('ids') as $raw_id) {
            if (is_scalar($raw_id)) {
                $id = (int) $raw_id;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }
        $ids = array_values(array_unique($ids));

        if (empty($ids)) {
            return new \WP_Error('invalid_ids', __('Select at least one post.', 'seo-world'), ['status' => 400]);
        }

        if (count($ids) > 50) {
            $ids = array_slice($ids, 0, 50);
        }

        $fields = sanitize_key($request->get_param('fields') ?? 'both');
        if (!in_array($fields, ['both', 'titles', 'descriptions'], true)) {
            $fields = 'both';
        }

        $want_titles = $fields === 'both' || $fields === 'titles';
        $want_descs  = $fields === 'both' || $fields === 'descriptions';

        $updated = [];
        $failed  = [];

        foreach ($ids as $post_id) {
            $post = get_post($post_id);
            if (!$post || !in_array($post->post_type, BulkEditor::get_post_types(), true)) {
                $failed[] = ['post_id' => $post_id, 'message' => __('Post not found.', 'seo-world')];
                continue;
            }

            if (!current_user_can('edit_post', $post_id)) {
                $failed[] = ['post_id' => $post_id, 'message' => __('Sorry, you are not allowed to edit this post.', 'seo-world')];
                continue;
            }

            $post_title = wp_strip_all_tags(get_the_title($post_id));
            $keyword    = (string) get_post_meta($post_id, '_seo_world_focus_keyword', true);
            $content    = wp_strip_all_tags((string) $post->post_content);
            if (function_exists('mb_substr')) {
                $content = mb_substr($content, 0, 3000);
            } else {
                $content = substr($content, 0, 3000);
            }

            $saved  = [];
            $errors = [];

            if ($want_titles) {
                try {
                    $res   = AiManager::instance()->generate_meta_titles($post_title, $content, $keyword);
                    $title = self::extract_first_item($res, 'titles', 'title');
                    if ($title === '') {
                        throw new \RuntimeException(__('The AI provider returned an empty title.', 'seo-world'));
                    }
                    update_post_meta($post_id, '_seo_world_title', $title);
                    $saved['title'] = $title;
                } catch (\Exception $e) {
                    $errors[] = self::ai_error_message($e);
                }
            }

            if ($want_descs) {
                try {
                    $res  = AiManager::instance()->generate_meta_descriptions($post_title, $content, $keyword);
                    $desc = self::extract_first_item($res, 'descriptions', 'description');
                    if ($desc === '') {
                        throw new \RuntimeException(__('The AI provider returned an empty description.', 'seo-world'));
                    }
                    update_post_meta($post_id, '_seo_world_description', $desc);
                    $saved['description'] = $desc;
                } catch (\Exception $e) {
                    $errors[] = self::ai_error_message($e);
                }
            }

            if (!empty($saved)) {
                $score     = BulkEditor::recalculate_score($post_id);
                $updated[] = array_merge(['post_id' => $post_id, 'score' => $score], $saved);
            } else {
                $failed[] = [
                    'post_id' => $post_id,
                    'message' => !empty($errors) ? $errors[0] : __('Generation failed.', 'seo-world'),
                ];
            }
        }

        return rest_ensure_response([
            'success' => true,
            'updated' => $updated,
            'failed'  => $failed,
        ]);
    }

    /**
     * Extract and sanitize the first generated string from an AI JSON response.
     *
     * @param array  $result
     * @param string $list_key e.g. titles|descriptions
     * @param string $item_key e.g. title|description
     * @return string
     */
    private static function extract_first_item(array $result, string $list_key, string $item_key): string {
        $data = $result['data'] ?? null;
        if (!is_array($data)) {
            return '';
        }

        if (isset($data[$list_key]) && is_array($data[$list_key])) {
            foreach ($data[$list_key] as $item) {
                if (is_array($item) && isset($item[$item_key]) && is_string($item[$item_key]) && trim($item[$item_key]) !== '') {
                    return sanitize_text_field($item[$item_key]);
                }
                if (is_string($item) && trim($item) !== '') {
                    return sanitize_text_field($item);
                }
            }
        }

        if (isset($data[$item_key]) && is_string($data[$item_key]) && trim($data[$item_key]) !== '') {
            return sanitize_text_field($data[$item_key]);
        }

        return '';
    }

    /**
     * Generate and save alt text for one attachment.
     */
    public static function handle_generate_alt_text(\WP_REST_Request $request) {
        $attachment_id = (int) $request->get_param('attachment_id');
        $keyword       = sanitize_text_field($request->get_param('keyword') ?? '');
        $attachment    = $attachment_id > 0 ? get_post($attachment_id) : null;

        if (!$attachment || $attachment->post_type !== 'attachment') {
            return new \WP_Error('invalid_attachment', __('Attachment not found.', 'seo-world'), ['status' => 404]);
        }

        if (!current_user_can('edit_post', $attachment_id)) {
            return new \WP_Error(
                'rest_forbidden',
                __('Sorry, you are not allowed to edit this attachment.', 'seo-world'),
                ['status' => rest_authorization_required_code()]
            );
        }

        try {
            $alt = AltTextManager::generate($attachment_id, $keyword);
            return rest_ensure_response(['success' => true, 'alt_text' => $alt]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    /**
     * Save manually edited alt text for one attachment.
     */
    public static function handle_save_alt_text(\WP_REST_Request $request) {
        $attachment_id = (int) $request->get_param('attachment_id');
        $alt_text      = sanitize_text_field($request->get_param('alt_text') ?? '');
        $attachment    = $attachment_id > 0 ? get_post($attachment_id) : null;

        if (!$attachment || $attachment->post_type !== 'attachment') {
            return new \WP_Error('invalid_attachment', __('Attachment not found.', 'seo-world'), ['status' => 404]);
        }

        if (!current_user_can('edit_post', $attachment_id)) {
            return new \WP_Error(
                'rest_forbidden',
                __('Sorry, you are not allowed to edit this attachment.', 'seo-world'),
                ['status' => rest_authorization_required_code()]
            );
        }

        $alt = AltTextManager::save_alt_text($attachment_id, $alt_text);

        return rest_ensure_response(['success' => true, 'alt_text' => $alt]);
    }

    public static function handle_analyze(\WP_REST_Request $request) {
        $keyword  = sanitize_text_field($request->get_param('keyword') ?? '');
        $sec_kws  = sanitize_text_field($request->get_param('secondary_keywords') ?? '');
        $title    = sanitize_text_field($request->get_param('title') ?? '');
        $desc     = sanitize_text_field($request->get_param('description') ?? '');
        $content  = sanitize_textarea_field($request->get_param('content') ?? '');
        $slug     = sanitize_text_field($request->get_param('slug') ?? '');

        $result = Analyzer::analyze($keyword, $sec_kws, $title, $desc, $content, $slug);
        return rest_ensure_response(['success' => true, 'data' => $result]);
    }

    /**
     * Resolve a provider's stored API key or base URL when the request omits it.
     *
     * Settings fields are masked, so the dashboard may send an empty `api_key`.
     * Resolution order prefers the slot's stored credential, then the
     * provider-specific legacy option.
     *
     * @return array{0: string, 1: string}
     */
    private static function resolve_provider_credentials(string $provider_id, string $api_key, string $base_url, string $slot = ''): array {
        $primary_provider = (string) Options::get('primary_provider', Options::get('ai_provider', ''));
        $backup_provider  = (string) Options::get('backup_provider', '');
        $backup_same_key  = (bool) Options::get('backup_same_key', 1);

        if ($api_key === '') {
            $candidates = [];
            if ($slot === 'backup' && $backup_provider === $provider_id) {
                // Mirror AiManager::get_backup_config(): with key reuse enabled
                // the backup slot uses primary credentials; otherwise its own.
                $candidates[] = $backup_same_key ? 'primary_api_key' : 'backup_api_key';
            } elseif ($slot === 'primary' && $primary_provider === $provider_id) {
                $candidates[] = 'primary_api_key';
            }
            $candidates[] = $provider_id . '_api_key';
            if ($slot === '' && $primary_provider === $provider_id) {
                $candidates[] = 'primary_api_key';
            }
            if ($slot === '' && $backup_provider === $provider_id) {
                $candidates[] = 'backup_api_key';
            }

            foreach (array_unique($candidates) as $key) {
                $stored = Options::get($key, '');
                if (is_string($stored) && $stored !== '') {
                    $api_key = $stored;
                    break;
                }
            }
        }

        if ($base_url === '') {
            $base_candidates = [];
            if ($slot === 'backup' && $backup_provider === $provider_id) {
                $base_candidates[] = 'backup_base_url';
                if ($backup_same_key) {
                    $base_candidates[] = 'primary_base_url';
                }
            } elseif ($slot === 'primary' && $primary_provider === $provider_id) {
                $base_candidates[] = 'primary_base_url';
            }
            $base_candidates[] = $provider_id . '_base_url';
            if ($slot === '' && $primary_provider === $provider_id) {
                $base_candidates[] = 'primary_base_url';
            }
            if ($slot === '' && $backup_provider === $provider_id) {
                $base_candidates[] = 'backup_base_url';
            }

            foreach (array_unique($base_candidates) as $key) {
                $stored = Options::get($key, '');
                if (is_string($stored) && $stored !== '') {
                    $base_url = $stored;
                    break;
                }
            }
        }

        return [$api_key, $base_url];
    }

    public static function handle_test_connection(\WP_REST_Request $request) {
        $provider_id = sanitize_text_field($request->get_param('provider') ?? '');
        $api_key     = sanitize_text_field($request->get_param('api_key') ?? '');
        $base_url    = sanitize_text_field($request->get_param('base_url') ?? '');
        $model       = sanitize_text_field($request->get_param('model') ?? '');
        $slot        = sanitize_key($request->get_param('slot') ?? '');

        list($api_key, $base_url) = self::resolve_provider_credentials($provider_id, $api_key, $base_url, $slot);

        try {
            $provider = AiManager::instance()->get_provider($provider_id);
            if (!$provider) {
                return rest_ensure_response(['success' => false, 'message' => __('Provider not found.', 'seo-world')]);
            }
            $test = $provider->test_connection($api_key, $base_url, $model);
            return rest_ensure_response($test);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_fetch_models(\WP_REST_Request $request) {
        $provider_id = sanitize_text_field($request->get_param('provider') ?? '');
        $api_key     = sanitize_text_field($request->get_param('api_key') ?? '');
        $base_url    = sanitize_text_field($request->get_param('base_url') ?? '');
        $slot        = sanitize_key($request->get_param('slot') ?? '');

        list($api_key, $base_url) = self::resolve_provider_credentials($provider_id, $api_key, $base_url, $slot);

        try {
            $provider = AiManager::instance()->get_provider($provider_id);
            if (!$provider) {
                return rest_ensure_response(['success' => false, 'message' => __('Provider not found.', 'seo-world')]);
            }
            $res = $provider->fetch_remote_models($api_key, $base_url);
            return rest_ensure_response($res);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_module_toggle(\WP_REST_Request $request) {
        $module_id = sanitize_text_field($request->get_param('module_id') ?? '');
        $status    = (bool) $request->get_param('status');

        $updated = Options::set_module_status($module_id, $status);

        // The sitemap module owns rewrite rules; refresh them on the next request.
        if ($module_id === 'sitemap') {
            update_option(\SeoWorld\Core\Activator::FLUSH_OPTION, 1, false);
        }

        return rest_ensure_response(['success' => $updated, 'module_id' => $module_id, 'status' => $status]);
    }

    public static function handle_get_redirects() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';
        $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 100", ARRAY_A);
        return rest_ensure_response(['success' => true, 'data' => $rows]);
    }

    public static function handle_save_redirect(\WP_REST_Request $request) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        $source = sanitize_text_field($request->get_param('source_url') ?? '');
        $target = sanitize_text_field($request->get_param('target_url') ?? '');
        $code   = (int) ($request->get_param('redirect_code') ?? 301);
        $regex  = (int) ($request->get_param('is_regex') ?? 0);

        if (empty($source) || empty($target)) {
            return new \WP_Error('invalid_data', __('Source and Target URLs are required.', 'seo-world'), ['status' => 400]);
        }

        $source = '/' . ltrim($source, '/');

        $wpdb->insert(
            $table,
            [
                'source_url'    => $source,
                'target_url'    => $target,
                'redirect_code' => $code,
                'is_regex'      => $regex,
                'created_at'    => current_time('mysql'),
            ],
            ['%s', '%s', '%d', '%d', '%s']
        );

        return rest_ensure_response(['success' => true, 'id' => $wpdb->insert_id]);
    }

    public static function handle_delete_redirect(\WP_REST_Request $request) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';
        $id = (int) $request->get_param('id');

        $deleted = $wpdb->delete($table, ['id' => $id], ['%d']);
        return rest_ensure_response(['success' => (bool) $deleted]);
    }

    public static function handle_export_redirects() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        $rows = $wpdb->get_results(
            "SELECT source_url, target_url, redirect_code, is_regex, status FROM $table ORDER BY id ASC",
            ARRAY_A
        );
        $rows = is_array($rows) ? $rows : [];

        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            return new \WP_Error('export_failed', __('Could not create the CSV export.', 'seo-world'), ['status' => 500]);
        }

        fputcsv($handle, ['source_url', 'target_url', 'redirect_code', 'is_regex', 'status'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['source_url'],
                $row['target_url'],
                (int) $row['redirect_code'],
                (int) $row['is_regex'],
                $row['status'],
            ], ',', '"', '');
        }

        rewind($handle);
        $csv = "\xEF\xBB\xBF" . (string) stream_get_contents($handle);
        fclose($handle);

        return rest_ensure_response([
            'success'  => true,
            'filename' => 'seo-world-redirects-' . date('Ymd') . '.csv',
            'csv'      => $csv,
        ]);
    }

    public static function handle_import_redirects(\WP_REST_Request $request) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        $csv  = (string) $request->get_param('csv');
        $mode = sanitize_key($request->get_param('mode') ?? 'skip');
        $mode = in_array($mode, ['skip', 'update'], true) ? $mode : 'skip';

        if (trim($csv) === '') {
            return new \WP_Error('invalid_csv', __('No CSV data received.', 'seo-world'), ['status' => 400]);
        }

        if (strlen($csv) > 5 * 1024 * 1024) {
            return new \WP_Error('csv_too_large', __('The CSV file is larger than the 5 MB import limit.', 'seo-world'), ['status' => 400]);
        }

        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $lines = preg_split('/\r\n|\r|\n/', trim($csv));

        if (count($lines) < 2) {
            return new \WP_Error('invalid_csv', __('The CSV must contain a header row and at least one redirect.', 'seo-world'), ['status' => 400]);
        }

        $header = str_getcsv((string) array_shift($lines), ',', '"', '');
        $map = [];
        foreach ($header as $index => $name) {
            $name = strtolower(trim((string) $name));
            if ($name !== '') {
                $map[$name] = $index;
            }
        }

        if (!isset($map['source_url'], $map['target_url'])) {
            return new \WP_Error('invalid_header', __('The CSV must contain source_url and target_url columns.', 'seo-world'), ['status' => 400]);
        }

        if (count($lines) > 5000) {
            return new \WP_Error('too_many_rows', __('A single import is limited to 5,000 rows. Split the file and import it in batches.', 'seo-world'), ['status' => 400]);
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, ',', '"', '');
            $row_number = $index + 2;

            $source = sanitize_text_field((string) ($cells[$map['source_url']] ?? ''));
            $target = sanitize_text_field((string) ($cells[$map['target_url']] ?? ''));

            if ($source === '' || $target === '') {
                $errors[] = sprintf(__('Row %d: source and target are required.', 'seo-world'), $row_number);
                continue;
            }

            $source = '/' . ltrim($source, '/');

            $code = 301;
            if (isset($map['redirect_code'])) {
                $candidate = (int) ($cells[$map['redirect_code']] ?? 0);
                if (in_array($candidate, [301, 302, 307, 410, 451], true)) {
                    $code = $candidate;
                }
            }

            $regex = 0;
            if (isset($map['is_regex'])) {
                $regex = !empty($cells[$map['is_regex']]) ? 1 : 0;
            }

            $status = 'active';
            if (isset($map['status'])) {
                $candidate_status = strtolower(trim((string) $cells[$map['status']]));
                if (in_array($candidate_status, ['active', 'disabled'], true)) {
                    $status = $candidate_status;
                }
            }

            $slash_variant = rtrim($source, '/') . '/';
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table WHERE source_url = %s OR source_url = %s LIMIT 1",
                $source,
                $slash_variant
            ));

            if ($existing) {
                if ($mode === 'skip') {
                    $skipped++;
                    continue;
                }

                $result = $wpdb->update(
                    $table,
                    [
                        'target_url'    => $target,
                        'redirect_code' => $code,
                        'is_regex'      => $regex,
                        'status'        => $status,
                    ],
                    ['id' => (int) $existing],
                    ['%s', '%d', '%d', '%s'],
                    ['%d']
                );

                if ($result === false) {
                    $errors[] = sprintf(__('Row %d: could not update the existing redirect.', 'seo-world'), $row_number);
                } else {
                    $updated++;
                }
                continue;
            }

            $inserted = $wpdb->insert(
                $table,
                [
                    'source_url'    => $source,
                    'target_url'    => $target,
                    'redirect_code' => $code,
                    'is_regex'      => $regex,
                    'status'        => $status,
                    'created_at'    => current_time('mysql'),
                ],
                ['%s', '%s', '%d', '%d', '%s', '%s']
            );

            if ($inserted === false) {
                $errors[] = sprintf(__('Row %d: database insert failed.', 'seo-world'), $row_number);
            } else {
                $imported++;
            }
        }

        return rest_ensure_response([
            'success'  => true,
            'imported' => $imported,
            'updated'  => $updated,
            'skipped'  => $skipped,
            'errors'   => $errors,
        ]);
    }

    public static function handle_bulk_redirects(\WP_REST_Request $request) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        $action = sanitize_key($request->get_param('action') ?? '');

        $ids = [];
        foreach ((array) $request->get_param('ids') as $raw_id) {
            if (is_scalar($raw_id)) {
                $ids[] = (int) $raw_id;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));

        if (!in_array($action, ['delete', 'enable', 'disable'], true)) {
            return new \WP_Error('invalid_action', __('Invalid bulk action.', 'seo-world'), ['status' => 400]);
        }

        if (empty($ids)) {
            return new \WP_Error('invalid_ids', __('Select at least one redirect.', 'seo-world'), ['status' => 400]);
        }

        if (count($ids) > 500) {
            $ids = array_slice($ids, 0, 500);
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        if ($action === 'delete') {
            $affected = $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", $ids));
        } else {
            $status = $action === 'enable' ? 'active' : 'disabled';
            $args = array_merge([$status], $ids);
            $affected = $wpdb->query($wpdb->prepare("UPDATE $table SET status = %s WHERE id IN ($placeholders)", $args));
        }

        return rest_ensure_response([
            'success'  => $affected !== false,
            'affected' => (int) $affected,
        ]);
    }

    public static function handle_get_404_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';
        $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY hits DESC, last_occurred DESC LIMIT 100", ARRAY_A);
        return rest_ensure_response(['success' => true, 'data' => $rows]);
    }

    public static function handle_clear_404_logs() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_404_logs';
        $wpdb->query("TRUNCATE TABLE $table");
        return rest_ensure_response(['success' => true]);
    }

    public static function handle_instant_indexing_submit(\WP_REST_Request $request) {
        $urls = (array) ($request->get_param('urls') ?? []);
        $engine = sanitize_text_field($request->get_param('engine') ?? 'indexnow');

        if (empty($urls)) {
            return new \WP_Error('invalid_urls', __('No URLs specified for indexing.', 'seo-world'), ['status' => 400]);
        }

        if ($engine === 'google') {
            $results = [];
            foreach ($urls as $url) {
                $results[] = GoogleIndexingClient::submit($url, 'URL_UPDATED');
            }
            return rest_ensure_response(['success' => true, 'results' => $results]);
        } else {
            $res = IndexNowClient::submit($urls);
            return rest_ensure_response($res);
        }
    }

    public static function handle_schema_preview(\WP_REST_Request $request) {
        $post_id = (int) $request->get_param('post_id');

        if ($post_id <= 0 || !get_post($post_id)) {
            return new \WP_Error('invalid_post', __('A valid post ID is required.', 'seo-world'), ['status' => 400]);
        }

        $graph = \SeoWorld\Modules\Schema\SchemaGenerator::get_preview_graph($post_id);

        return rest_ensure_response([
            'success' => true,
            'data'    => [
                '@context' => 'https://schema.org',
                '@graph'   => $graph,
            ],
        ]);
    }

    public static function handle_migration_status() {
        $summary = \SeoWorld\Modules\Migration\MigrationEngine::instance()->get_detection_summary();
        return rest_ensure_response(['success' => true, 'data' => $summary]);
    }

    public static function handle_migration_batch(\WP_REST_Request $request) {
        $source    = sanitize_text_field($request->get_param('source') ?? 'yoast');
        $step      = sanitize_text_field($request->get_param('step') ?? 'posts');
        $offset    = (int) ($request->get_param('offset') ?? 0);
        $limit     = (int) ($request->get_param('limit') ?? 50);
        $safe_mode = (bool) ($request->get_param('safe_mode') ?? true);

        $res = \SeoWorld\Modules\Migration\MigrationEngine::instance()->run_batch($source, $step, $offset, $limit, $safe_mode);
        return rest_ensure_response($res);
    }

    public static function handle_migration_deactivate(\WP_REST_Request $request) {
        $source = sanitize_text_field($request->get_param('source') ?? '');
        $done   = \SeoWorld\Modules\Migration\MigrationEngine::instance()->deactivate_legacy($source);
        return rest_ensure_response(['success' => $done]);
    }

    public static function handle_analytics_stats() {
        $data = \SeoWorld\Modules\Analytics\SearchConsoleClient::get_performance_data(false);
        return rest_ensure_response(['success' => true, 'data' => $data]);
    }

    public static function handle_analytics_refresh() {
        $data = \SeoWorld\Modules\Analytics\SearchConsoleClient::get_performance_data(true);
        return rest_ensure_response(['success' => true, 'data' => $data]);
    }

    public static function handle_test_bing(\WP_REST_Request $request) {
        $key = sanitize_text_field($request->get_param('api_key') ?? '');
        if ($key === '') {
            $stored = Options::get('bing_api_key', '');
            $key = is_string($stored) ? $stored : '';
        }
        $res = \SeoWorld\Modules\Analytics\BingConnector::test_api_key($key);
        return rest_ensure_response($res);
    }

    public static function handle_keyword_research(\WP_REST_Request $request) {
        $seed   = sanitize_text_field($request->get_param('seed_keyword') ?? '');
        $locale = sanitize_text_field($request->get_param('locale') ?? Options::get('ai_language', 'en'));
        $force  = (bool) $request->get_param('force_refresh');

        if ($seed === '') {
            return new \WP_Error('invalid_seed', __('A seed keyword is required.', 'seo-world'), ['status' => 400]);
        }

        $cache_key = 'seo_world_keyword_research_' . md5(strtolower($seed) . '|' . $locale);

        if (!$force) {
            $cached = get_transient($cache_key);
            if (!empty($cached) && is_array($cached)) {
                return rest_ensure_response(['success' => true, 'cached' => true, 'data' => $cached]);
            }
        }

        try {
            $result = AiManager::instance()->research_keywords($seed, $locale);
            set_transient($cache_key, $result['data'], 7 * DAY_IN_SECONDS);
            return rest_ensure_response(['success' => true, 'cached' => false, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return self::ai_error_response($e);
        }
    }

    public static function handle_add_keyword(\WP_REST_Request $request) {
        $keyword = sanitize_text_field($request->get_param('keyword') ?? '');
        $source  = sanitize_key($request->get_param('source') ?? 'manual');

        return rest_ensure_response(KeywordTracker::add_keyword($keyword, $source));
    }

    public static function handle_delete_keyword(\WP_REST_Request $request) {
        $id = (int) $request->get_param('id');

        if ($id <= 0) {
            return new \WP_Error('invalid_id', __('A valid keyword ID is required.', 'seo-world'), ['status' => 400]);
        }

        return rest_ensure_response(['success' => KeywordTracker::delete_keyword($id)]);
    }

    public static function handle_refresh_keywords() {
        return rest_ensure_response(KeywordTracker::refresh_all());
    }

    public static function handle_import_gsc_keywords() {
        return rest_ensure_response(KeywordTracker::import_top_gsc_queries());
    }
}
