<?php
namespace SeoWorld\Modules\Migration;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interface ImporterInterface
 * Contract for legacy SEO plugin migration adapters.
 */
interface ImporterInterface {
    /**
     * Unique identifier for the legacy plugin (e.g. 'yoast', 'rankmath').
     *
     * @return string
     */
    public function get_id(): string;

    /**
     * Display title for the importer.
     *
     * @return string
     */
    public function get_title(): string;

    /**
     * Scan the WordPress environment and database for legacy data.
     *
     * @return array {
     *     @type bool   $installed
     *     @type bool   $active
     *     @type int    $posts_count
     *     @type int    $redirects_count
     *     @type bool   $has_settings
     * }
     */
    public function detect(): array;

    /**
     * Batch migrate post/page SEO metadata.
     *
     * @param int  $offset
     * @param int  $limit
     * @param bool $safe_mode If true, do not overwrite existing SEO World data.
     * @return array {
     *     @type int      $migrated
     *     @type int      $skipped
     *     @type array    $logs
     *     @type bool     $done
     *     @type int      $next_offset
     * }
     */
    public function migrate_posts(int $offset = 0, int $limit = 50, bool $safe_mode = true): array;

    /**
     * Migrate redirection rules.
     *
     * @param bool $safe_mode
     * @return array {
     *     @type int   $migrated
     *     @type int   $skipped
     *     @type array $logs
     * }
     */
    public function migrate_redirects(bool $safe_mode = true): array;

    /**
     * Migrate global verification codes and webmaster settings.
     *
     * @param bool $safe_mode
     * @return array {
     *     @type int   $migrated
     *     @type array $logs
     * }
     */
    public function migrate_settings(bool $safe_mode = true): array;

    /**
     * Safely deactivate the legacy plugin after migration.
     *
     * @return bool
     */
    public function deactivate_plugin(): bool;
}
