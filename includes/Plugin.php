<?php
namespace SeoWorld;

use SeoWorld\Core\Options;
use SeoWorld\AI\AiManager;
use SeoWorld\Modules\ModuleManager;
use SeoWorld\Api\RestController;
use SeoWorld\Admin\AdminMenu;
use SeoWorld\Admin\Assets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main SEO World AI Plugin Container.
 */
class Plugin {
    /**
     * Singleton instance.
     * @var Plugin|null
     */
    private static $instance = null;

    /**
     * @return Plugin
     */
    public static function instance(): Plugin {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     */
    public function __construct() {
        $this->bootstrap();
    }

    /**
     * Bootstrap all components.
     */
    private function bootstrap() {
        // 0. Apply pending DB/setting migrations after a plugin update.
        //    No-op once `seo_world_db_version` matches SEO_WORLD_VERSION.
        \SeoWorld\Core\Activator::maybe_upgrade();

        // 1. Initialize AI Engine
        AiManager::instance();

        // 2. Initialize Module System & load active modules
        ModuleManager::instance()->init_active_modules();

        // 3. Initialize REST API Endpoints
        RestController::init();

        // 4. Initialize Admin Screens & Assets
        if (is_admin()) {
            AdminMenu::init();
            Assets::init();
        }

        // 5. Initialize Top Admin Bar (Admin & Frontend for logged-in editors)
        \SeoWorld\Admin\AdminBar::init();
    }
}
