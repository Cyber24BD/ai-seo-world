<?php
namespace SeoWorld\Modules\Migration;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * MigrationEngine
 * Orchestrates legacy SEO plugin detection, batch execution, and validation.
 */
class MigrationEngine {
    private static $instance = null;

    /**
     * @var ImporterInterface[]
     */
    private $importers = [];

    public static function instance(): MigrationEngine {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->register_default_importers();
    }

    private function register_default_importers() {
        $this->register_importer(new YoastImporter());
        $this->register_importer(new RankMathImporter());

        $this->importers = apply_filters('seo_world_migration_importers', $this->importers);
    }

    public function register_importer(ImporterInterface $importer) {
        $this->importers[$importer->get_id()] = $importer;
    }

    /**
     * @return ImporterInterface[]
     */
    public function get_importers(): array {
        return $this->importers;
    }

    public function get_importer(string $id): ?ImporterInterface {
        return $this->importers[$id] ?? null;
    }

    /**
     * Get detection status for all registered legacy engines.
     *
     * @return array
     */
    public function get_detection_summary(): array {
        $summary = [];
        foreach ($this->importers as $id => $importer) {
            $summary[$id] = array_merge(
                ['title' => $importer->get_title()],
                $importer->detect()
            );
        }
        return $summary;
    }

    /**
     * Run a migration step in batches.
     *
     * @param string $source     'yoast' | 'rankmath'
     * @param string $step       'posts' | 'redirects' | 'settings'
     * @param int    $offset
     * @param int    $limit
     * @param bool   $safe_mode
     * @return array
     */
    public function run_batch(string $source, string $step, int $offset = 0, int $limit = 50, bool $safe_mode = true): array {
        $importer = $this->get_importer($source);
        if (!$importer) {
            return [
                'success' => false,
                'message' => sprintf(__('Unknown migration source: %s', 'seo-world'), esc_html($source)),
            ];
        }

        switch ($step) {
            case 'posts':
                $res = $importer->migrate_posts($offset, $limit, $safe_mode);
                return array_merge(['success' => true, 'step' => 'posts'], $res);

            case 'redirects':
                $res = $importer->migrate_redirects($safe_mode);
                return array_merge(['success' => true, 'step' => 'redirects', 'done' => true], $res);

            case 'settings':
                $res = $importer->migrate_settings($safe_mode);
                return array_merge(['success' => true, 'step' => 'settings', 'done' => true], $res);

            default:
                return [
                    'success' => false,
                    'message' => sprintf(__('Invalid migration step: %s', 'seo-world'), esc_html($step)),
                ];
        }
    }

    /**
     * Deactivate legacy plugin.
     *
     * @param string $source
     * @return bool
     */
    public function deactivate_legacy(string $source): bool {
        $importer = $this->get_importer($source);
        if (!$importer) {
            return false;
        }
        return $importer->deactivate_plugin();
    }
}
