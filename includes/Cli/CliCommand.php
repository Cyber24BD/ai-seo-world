<?php
namespace SeoWorld\Cli;

use SeoWorld\AI\TokenTracker;
use SeoWorld\Core\Crypto;
use SeoWorld\Core\Options;
use SeoWorld\Modules\Analytics\KeywordTracker;
use SeoWorld\Modules\ContentAnalysis\Analyzer;
use SeoWorld\Modules\Media\AltTextManager;
use SeoWorld\Modules\Migration\MigrationEngine;
use SeoWorld\Modules\Redirection\Monitor404;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WP-CLI commands for maintenance and automation.
 *
 * Loaded only when WP_CLI is defined.
 */
class CliCommand {

    /**
     * Register the `wp seo-world` command and its nested subcommands.
     */
    public static function register() {
        if (!class_exists('\WP_CLI')) {
            return;
        }

        \WP_CLI::add_command('seo-world', __CLASS__);
    }

    /**
     * Print plugin status, AI usage totals and active modules.
     *
     * ## EXAMPLES
     *
     *     wp seo-world status
     */
    public function status($args, $assoc_args) {
        $modules = Options::get_modules();
        $active  = array_keys(array_filter($modules));
        $summary = TokenTracker::get_summary();
        $backup  = (int) Options::get('backup_enabled', 0)
            ? trim((string) Options::get('backup_provider', '') . ' / ' . (string) Options::get('backup_model', ''))
            : __('disabled', 'seo-world');

        $rows = [
            [
                'label' => __('Plugin version', 'seo-world'),
                'value' => SEO_WORLD_VERSION,
            ],
            [
                'label' => __('Primary AI', 'seo-world'),
                'value' => trim((string) Options::get('primary_provider', '') . ' / ' . (string) Options::get('primary_model', '')),
            ],
            [
                'label' => __('Backup AI', 'seo-world'),
                'value' => $backup,
            ],
            [
                'label' => __('Active modules', 'seo-world'),
                'value' => count($active) . ' (' . implode(', ', $active) . ')',
            ],
            [
                'label' => __('AI calls', 'seo-world'),
                'value' => (string) $summary['total_calls'],
            ],
            [
                'label' => __('AI cost (USD)', 'seo-world'),
                'value' => number_format((float) $summary['total_cost'], 4),
            ],
            [
                'label' => __('Key encryption', 'seo-world'),
                'value' => Crypto::is_available() ? __('available', 'seo-world') : __('unavailable', 'seo-world'),
            ],
        ];

        \WP_CLI\Utils\format_items('table', $rows, ['label', 'value']);
    }

    /**
     * Run the content analyzer on a post and print its score and checks.
     *
     * ## OPTIONS
     *
     * <id>
     * : Post ID to analyze.
     *
     * ## EXAMPLES
     *
     *     wp seo-world analyze 123
     */
    public function analyze($args, $assoc_args) {
        $post_id = isset($args[0]) ? (int) $args[0] : 0;
        $post    = $post_id > 0 ? get_post($post_id) : null;

        if (!$post) {
            \WP_CLI::error(sprintf(__('Post not found: %s', 'seo-world'), isset($args[0]) ? (string) $args[0] : '0'));
        }

        $keyword   = (string) get_post_meta($post->ID, '_seo_world_focus_keyword', true);
        $secondary = (string) get_post_meta($post->ID, '_seo_world_secondary_keywords', true);
        $title     = (string) get_post_meta($post->ID, '_seo_world_title', true);
        $desc      = (string) get_post_meta($post->ID, '_seo_world_description', true);

        if ($title === '') {
            $title = get_the_title($post);
        }

        $result = Analyzer::analyze($keyword, $secondary, $title, $desc, $post->post_content, $post->post_name);

        \WP_CLI::log(sprintf(
            /* translators: 1: SEO score, 2: word count, 3: search intent */
            __('Score: %1$d/100 | Words: %2$d | Intent: %3$s', 'seo-world'),
            (int) $result['score'],
            (int) $result['word_count'],
            (string) $result['search_intent']
        ));

        $rows = [];
        $checks = isset($result['checks']) && is_array($result['checks']) ? $result['checks'] : [];
        foreach ($checks as $check) {
            $rows[] = [
                'status'  => !empty($check['passed']) ? 'PASS' : 'FAIL',
                'check'   => wp_strip_all_tags((string) ($check['label'] ?? '')),
                'points'  => (string) (int) ($check['points'] ?? 0),
                'message' => wp_strip_all_tags((string) ($check['message'] ?? '')),
            ];
        }

        if (!empty($rows)) {
            \WP_CLI\Utils\format_items('table', $rows, ['status', 'check', 'points', 'message']);
        }
    }

    /**
     * List attachments that are missing alt text.
     *
     * ## OPTIONS
     *
     * [--limit=<number>]
     * : Maximum rows to show. Defaults to the alt_text_audit_limit option.
     *
     * ## EXAMPLES
     *
     *     wp seo-world audit-alt --limit=50
     */
    public function audit_alt($args, $assoc_args) {
        $limit = isset($assoc_args['limit']) ? (int) $assoc_args['limit'] : 0;
        $ids   = AltTextManager::get_missing_alt_ids($limit);

        if (empty($ids)) {
            \WP_CLI::success(__('All attachments have alt text.', 'seo-world'));
            return;
        }

        $rows = [];
        foreach ($ids as $id) {
            $file = get_attached_file($id);
            $rows[] = [
                'ID'    => (string) $id,
                'title' => wp_strip_all_tags(get_the_title($id)),
                'file'  => $file ? basename($file) : '',
            ];
        }

        \WP_CLI\Utils\format_items('table', $rows, ['ID', 'title', 'file']);
        \WP_CLI::log(sprintf(
            /* translators: %d: number of attachments missing alt text */
            __('%d attachment(s) missing alt text.', 'seo-world'),
            count($ids)
        ));
    }

    /**
     * List the site's sitemap URLs.
     *
     * ## EXAMPLES
     *
     *     wp seo-world sitemap
     */
    public function sitemap($args, $assoc_args) {
        if (!Options::get('sitemap_enabled', 1)) {
            \WP_CLI::warning(__('Sitemaps are disabled in settings.', 'seo-world'));
        }

        $per_page = max(1, (int) Options::get('sitemap_items_per_page', 1000));
        $rows     = [
            [
                'type'  => 'index',
                'url'   => home_url('/sitemap_index.xml'),
                'items' => '',
            ],
        ];

        $post_types = (array) Options::get('sitemap_post_types', ['post', 'page']);
        foreach ($post_types as $post_type) {
            if (!post_type_exists($post_type)) {
                continue;
            }
            $counts = wp_count_posts($post_type);
            $total  = isset($counts->publish) ? (int) $counts->publish : 0;
            $pages  = max(1, (int) ceil($total / $per_page));
            for ($page = 1; $page <= $pages; $page++) {
                $suffix = $page > 1 ? '-' . $page : '';
                $rows[] = [
                    'type'  => $post_type,
                    'url'   => home_url("/{$post_type}-sitemap{$suffix}.xml"),
                    'items' => (string) $total,
                ];
            }
        }

        $taxonomies = (array) Options::get('sitemap_taxonomies', ['category']);
        foreach ($taxonomies as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $count = wp_count_terms(['taxonomy' => $taxonomy, 'hide_empty' => true]);
            $rows[] = [
                'type'  => $taxonomy,
                'url'   => home_url("/{$taxonomy}-sitemap.xml"),
                'items' => is_wp_error($count) ? '' : (string) (int) $count,
            ];
        }

        \WP_CLI\Utils\format_items('table', $rows, ['type', 'url', 'items']);
    }

    /**
     * Show AI usage totals, breakdowns and recent calls.
     *
     * ## OPTIONS
     *
     * [--recent=<number>]
     * : Number of recent calls to show (1-100). Default: 10.
     *
     * ## EXAMPLES
     *
     *     wp seo-world ai-usage --recent=20
     */
    public function ai_usage($args, $assoc_args) {
        $summary = TokenTracker::get_summary(true);
        $recent  = isset($assoc_args['recent']) ? max(1, min(100, (int) $assoc_args['recent'])) : 10;

        \WP_CLI::log(sprintf(
            /* translators: 1: AI call count, 2: total tokens, 3: estimated USD cost */
            __('Calls: %1$d | Tokens: %2$d | Cost: $%3$s', 'seo-world'),
            (int) $summary['total_calls'],
            (int) $summary['total_tokens'],
            number_format((float) $summary['total_cost'], 4)
        ));

        if (!empty($summary['by_provider'])) {
            \WP_CLI::log(__('By provider:', 'seo-world'));
            \WP_CLI\Utils\format_items('table', $summary['by_provider'], ['provider', 'calls', 'tokens', 'cost']);
        }

        if (!empty($summary['by_action'])) {
            \WP_CLI::log(__('By action:', 'seo-world'));
            \WP_CLI\Utils\format_items('table', $summary['by_action'], ['action', 'calls', 'tokens', 'cost']);
        }

        $rows = TokenTracker::get_recent($recent);
        if (empty($rows)) {
            \WP_CLI::log(__('No AI calls logged yet.', 'seo-world'));
            return;
        }

        \WP_CLI::log(sprintf(__('Recent calls (last %d):', 'seo-world'), $recent));
        \WP_CLI\Utils\format_items('table', $rows, ['created_at', 'provider', 'model', 'action', 'prompt_tokens', 'completion_tokens', 'cost_estimate']);
    }

    /**
     * Run all maintenance pruning tasks.
     *
     * ## EXAMPLES
     *
     *     wp seo-world prune
     */
    public function prune($args, $assoc_args) {
        $ai       = TokenTracker::prune();
        $logs     = Monitor404::prune_logs();
        $redirect = self::run_redirects_prune([]);

        KeywordTracker::prune_history();

        \WP_CLI::success(sprintf(
            /* translators: 1: expired AI rows, 2: trimmed AI rows, 3: expired 404 rows, 4: trimmed 404 rows, 5: redirects removed */
            __('Pruned: AI logs %1$d expired / %2$d trimmed, 404 logs %3$d expired / %4$d trimmed, redirects %5$d, keyword history trimmed to retention.', 'seo-world'),
            (int) ($ai['expired'] ?? 0),
            (int) ($ai['trimmed'] ?? 0),
            (int) ($logs['expired'] ?? 0),
            (int) ($logs['trimmed'] ?? 0),
            (int) $redirect
        ));
    }

    /**
     * Delete inactive (and optionally stale) redirects.
     *
     * @param array $assoc_args
     * @return int Number of deleted rows.
     */
    private static function run_redirects_prune(array $assoc_args): int {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_redirects';

        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return 0;
        }

        $deleted = 0;
        $days = isset($assoc_args['days']) ? max(0, (int) $assoc_args['days']) : 0;
        if ($days > 0) {
            $cutoff = date('Y-m-d H:i:s', strtotime(current_time('mysql')) - ($days * DAY_IN_SECONDS));
            $rows = $wpdb->query($wpdb->prepare(
                "DELETE FROM $table WHERE last_accessed IS NOT NULL AND last_accessed < %s",
                $cutoff
            ));
            $deleted += $rows === false ? 0 : (int) $rows;
        }

        $rows = $wpdb->query("DELETE FROM $table WHERE status = 'inactive'");
        $deleted += $rows === false ? 0 : (int) $rows;

        return $deleted;
    }

    /**
     * Migrate data from a legacy SEO plugin.
     *
     * ## OPTIONS
     *
     * <source>
     * : Legacy plugin to import from: yoast or rankmath.
     *
     * [--limit=<number>]
     * : Posts processed per batch (1-200). Default: 50.
     *
     * [--live]
     * : Disable safe mode and overwrite existing SEO World data.
     *
     * ## EXAMPLES
     *
     *     wp seo-world migrate yoast
     *     wp seo-world migrate rankmath --limit=100 --live
     */
    public function migrate($args, $assoc_args) {
        $source = isset($args[0]) ? sanitize_key((string) $args[0]) : '';
        $engine = MigrationEngine::instance();
        $importers = array_keys($engine->get_importers());

        if ($source === '' || !$engine->get_importer($source)) {
            \WP_CLI::error(sprintf(
                __('Unknown migration source "%1$s". Available: %2$s', 'seo-world'),
                $source,
                implode(', ', $importers)
            ));
        }

        $limit     = isset($assoc_args['limit']) ? max(1, min(200, (int) $assoc_args['limit'])) : 50;
        $safe_mode = empty($assoc_args['live']);
        $migrated  = 0;
        $skipped   = 0;
        $offset    = 0;

        while (true) {
            $res = $engine->run_batch($source, 'posts', $offset, $limit, $safe_mode);
            if (empty($res['success'])) {
                \WP_CLI::error((string) ($res['message'] ?? __('Migration failed.', 'seo-world')));
            }

            $migrated += (int) ($res['migrated'] ?? 0);
            $skipped  += (int) ($res['skipped'] ?? 0);

            if (!empty($res['done'])) {
                break;
            }

            $next = isset($res['next_offset']) ? (int) $res['next_offset'] : $offset + $limit;
            if ($next <= $offset) {
                break;
            }
            $offset = $next;
            \WP_CLI::log(sprintf(__('Processed posts; continuing at offset %d...', 'seo-world'), $offset));
        }

        foreach (['redirects', 'settings'] as $step) {
            $res = $engine->run_batch($source, $step, 0, $limit, $safe_mode);
            if (empty($res['success'])) {
                \WP_CLI::warning((string) ($res['message'] ?? __('Migration step failed.', 'seo-world')));
                continue;
            }
            $migrated += (int) ($res['migrated'] ?? 0);
            $skipped  += (int) ($res['skipped'] ?? 0);
        }

        \WP_CLI::success(sprintf(
            /* translators: 1: migration source, 2: migrated count, 3: skipped count, 4: safe mode status */
            __('Migration from %1$s complete: %2$d migrated, %3$d skipped (safe mode: %4$s).', 'seo-world'),
            $source,
            $migrated,
            $skipped,
            $safe_mode ? __('on', 'seo-world') : __('off', 'seo-world')
        ));
    }

    /**
     * Prune inactive redirects (and optionally rules not accessed recently).
     *
     * ## OPTIONS
     *
     * [--days=<number>]
     * : Also delete redirects not accessed in the last N days (0 disables).
     *
     * @subcommand redirects prune
     *
     * ## EXAMPLES
     *
     *     wp seo-world redirects prune
     *     wp seo-world redirects prune --days=180
     */
    public function redirects_prune($args, $assoc_args) {
        $deleted = self::run_redirects_prune($assoc_args);
        \WP_CLI::success(sprintf(__('Pruned %d redirect(s).', 'seo-world'), $deleted));
    }

    /**
     * Prune expired 404 log rows and trim the log to its row cap.
     *
     * @subcommand 404 prune
     *
     * ## EXAMPLES
     *
     *     wp seo-world 404 prune
     */
    public function not_found_prune($args, $assoc_args) {
        $result = Monitor404::prune_logs();
        \WP_CLI::success(sprintf(
            /* translators: 1: expired rows, 2: trimmed rows */
            __('404 log pruned: %1$d expired, %2$d trimmed.', 'seo-world'),
            (int) ($result['expired'] ?? 0),
            (int) ($result['trimmed'] ?? 0)
        ));
    }

    /**
     * Refresh metrics for all tracked keywords.
     *
     * @subcommand keywords refresh
     *
     * ## EXAMPLES
     *
     *     wp seo-world keywords refresh
     */
    public function keywords_refresh($args, $assoc_args) {
        $result = KeywordTracker::refresh_all();

        if (!empty($result['messages']) && is_array($result['messages'])) {
            foreach ($result['messages'] as $message) {
                \WP_CLI::log(wp_strip_all_tags((string) $message));
            }
        }

        if (empty($result['success'])) {
            \WP_CLI::error(__('Keyword refresh failed.', 'seo-world'));
        }

        \WP_CLI::success(sprintf(
            /* translators: %d: number of keywords updated */
            __('Updated %d keyword(s).', 'seo-world'),
            (int) ($result['updated'] ?? 0)
        ));
    }
}
