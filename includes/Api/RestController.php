<?php
namespace SeoWorld\Api;

use SeoWorld\AI\AiManager;
use SeoWorld\Core\Options;
use SeoWorld\Modules\ContentAnalysis\Analyzer;
use SeoWorld\Modules\InternalLinking\LinkAnalyzer;
use SeoWorld\Modules\InstantIndexing\IndexNowClient;
use SeoWorld\Modules\InstantIndexing\GoogleIndexingClient;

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
    }

    public static function check_edit_permission() {
        return current_user_can('edit_posts');
    }

    public static function check_admin_permission() {
        return current_user_can('manage_options');
    }

    public static function handle_generate_titles(\WP_REST_Request $request) {
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = wp_kses_post($request->get_param('content') ?? '');
        $keyword    = sanitize_text_field($request->get_param('keyword') ?? '');

        try {
            $result = AiManager::instance()->generate_meta_titles($post_title, $content, $keyword);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_generate_descriptions(\WP_REST_Request $request) {
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = wp_kses_post($request->get_param('content') ?? '');
        $keyword    = sanitize_text_field($request->get_param('keyword') ?? '');

        try {
            $result = AiManager::instance()->generate_meta_descriptions($post_title, $content, $keyword);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_generate_faqs(\WP_REST_Request $request) {
        $post_id    = (int) $request->get_param('post_id');
        $post_title = sanitize_text_field($request->get_param('post_title') ?? '');
        $content    = wp_kses_post($request->get_param('content') ?? '');

        try {
            $result = AiManager::instance()->generate_faqs($post_title, $content);
            if ($post_id > 0 && !empty($result['data']['faqs'])) {
                update_post_meta($post_id, '_seo_world_faqs', $result['data']['faqs']);
            }
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_optimize_content(\WP_REST_Request $request) {
        $title    = sanitize_text_field($request->get_param('title') ?? '');
        $content  = wp_kses_post($request->get_param('content') ?? '');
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
                'ai_error'    => $e->getMessage(),
            ]);
        }
    }

    public static function handle_extract_keywords(\WP_REST_Request $request) {
        $title   = sanitize_text_field($request->get_param('title') ?? '');
        $content = wp_kses_post($request->get_param('content') ?? '');

        try {
            $result = AiManager::instance()->extract_keywords($title, $content);
            return rest_ensure_response(['success' => true, 'data' => $result['data']]);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_suggest_links(\WP_REST_Request $request) {
        $post_id = (int) $request->get_param('post_id');
        $content = wp_kses_post($request->get_param('content') ?? '');
        $title   = sanitize_text_field($request->get_param('title') ?? '');

        try {
            $result = LinkAnalyzer::get_suggestions($post_id, $content, $title);
            return rest_ensure_response(['success' => true, 'data' => $result['data'] ?? $result]);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_analyze(\WP_REST_Request $request) {
        $keyword  = sanitize_text_field($request->get_param('keyword') ?? '');
        $sec_kws  = sanitize_text_field($request->get_param('secondary_keywords') ?? '');
        $title    = sanitize_text_field($request->get_param('title') ?? '');
        $desc     = sanitize_text_field($request->get_param('description') ?? '');
        $content  = wp_kses_post($request->get_param('content') ?? '');
        $slug     = sanitize_text_field($request->get_param('slug') ?? '');

        $result = Analyzer::analyze($keyword, $sec_kws, $title, $desc, $content, $slug);
        return rest_ensure_response(['success' => true, 'data' => $result]);
    }

    public static function handle_test_connection(\WP_REST_Request $request) {
        $provider_id = sanitize_text_field($request->get_param('provider') ?? '');
        $api_key     = sanitize_text_field($request->get_param('api_key') ?? '');
        $base_url    = sanitize_text_field($request->get_param('base_url') ?? '');
        $model       = sanitize_text_field($request->get_param('model') ?? '');

        try {
            $provider = AiManager::instance()->get_provider($provider_id);
            if (!$provider) {
                return rest_ensure_response(['success' => false, 'message' => __('Provider not found.', 'seo-world')]);
            }
            $test = $provider->test_connection($api_key, $base_url, $model);
            return rest_ensure_response($test);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_fetch_models(\WP_REST_Request $request) {
        $provider_id = sanitize_text_field($request->get_param('provider') ?? '');
        $api_key     = sanitize_text_field($request->get_param('api_key') ?? '');
        $base_url    = sanitize_text_field($request->get_param('base_url') ?? '');

        try {
            $provider = AiManager::instance()->get_provider($provider_id);
            if (!$provider) {
                return rest_ensure_response(['success' => false, 'message' => __('Provider not found.', 'seo-world')]);
            }
            $res = $provider->fetch_remote_models($api_key, $base_url);
            return rest_ensure_response($res);
        } catch (\Exception $e) {
            return rest_ensure_response(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public static function handle_module_toggle(\WP_REST_Request $request) {
        $module_id = sanitize_text_field($request->get_param('module_id') ?? '');
        $status    = (bool) $request->get_param('status');

        $updated = Options::set_module_status($module_id, $status);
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
        $res = \SeoWorld\Modules\Analytics\BingConnector::test_api_key($key);
        return rest_ensure_response($res);
    }
}
