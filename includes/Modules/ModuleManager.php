<?php
namespace SeoWorld\Modules;

use SeoWorld\Core\Options;
use SeoWorld\Modules\Meta\MetaModule;
use SeoWorld\Modules\ContentAnalysis\ContentAnalysisModule;
use SeoWorld\Modules\Schema\SchemaModule;
use SeoWorld\Modules\Sitemap\SitemapModule;
use SeoWorld\Modules\Redirection\RedirectionModule;
use SeoWorld\Modules\InternalLinking\InternalLinkingModule;
use SeoWorld\Modules\InstantIndexing\InstantIndexingModule;
use SeoWorld\Modules\Tools\ToolsModule;
use SeoWorld\Modules\Migration\MigrationModule;
use SeoWorld\Modules\Analytics\AnalyticsModule;

if (!defined('ABSPATH')) {
    exit;
}

class ModuleManager {
    /**
     * Registered modules list.
     * @var ModuleInterface[]
     */
    private $modules = [];

    /**
     * Singleton instance.
     * @var ModuleManager|null
     */
    private static $instance = null;

    public static function instance(): ModuleManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->register_default_modules();
    }

    /**
     * Register core plugin modules.
     */
    private function register_default_modules() {
        $defaults = [
            new MetaModule(),
            new ContentAnalysisModule(),
            new SchemaModule(),
            new SitemapModule(),
            new RedirectionModule(),
            new InternalLinkingModule(),
            new InstantIndexingModule(),
            new ToolsModule(),
            new MigrationModule(),
            new AnalyticsModule(),
        ];

        foreach ($defaults as $module) {
            $this->modules[$module->get_id()] = $module;
        }

        // Allow third party extensions / add-ons
        $this->modules = apply_filters('seo_world_registered_modules', $this->modules);
    }

    /**
     * Bootstrap active modules.
     */
    public function init_active_modules() {
        foreach ($this->modules as $id => $module) {
            if (Options::is_module_active($id)) {
                $module->init();
            }
        }
    }

    /**
     * Get all registered modules.
     *
     * @return ModuleInterface[]
     */
    public function get_modules(): array {
        return $this->modules;
    }

    /**
     * Get specific module instance.
     *
     * @param string $id
     * @return ModuleInterface|null
     */
    public function get_module(string $id): ?ModuleInterface {
        return $this->modules[$id] ?? null;
    }
}
