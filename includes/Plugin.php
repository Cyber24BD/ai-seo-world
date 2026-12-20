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

        // Keep the options cache in sync when the option is written outside Options::set().
        add_action('update_option_' . Options::OPTION_KEY, ['\SeoWorld\Core\Options', 'flush_cache']);
        add_action('add_option_' . Options::OPTION_KEY, ['\SeoWorld\Core\Options', 'flush_cache']);

        // 1. Initialize AI Engine
        AiManager::instance();

        // 2. Initialize Module System & load active modules
        ModuleManager::instance()->init_active_modules();

        // Daily maintenance: prune retained AI logs to keep the table bounded.
        add_action('seo_world_daily_maintenance', ['\SeoWorld\AI\TokenTracker', 'prune']);

        // Flush queued rewrite rules late on init, after modules registered theirs.
        add_action('init', ['\SeoWorld\Core\Activator', 'maybe_flush_rewrites'], 99);

        // 3. Initialize REST API Endpoints
        RestController::init();

        // 4. Initialize Admin Screens & Assets
        if (is_admin()) {
            AdminMenu::init();
            Assets::init();
            \SeoWorld\Admin\BulkEditor::init();
        }

        // 4b. Attachment alt-text field (media modal / attachment edit).
        \SeoWorld\Modules\Media\AltTextManager::init();

        // 5. Initialize Top Admin Bar (Admin & Frontend for logged-in editors)
        \SeoWorld\Admin\AdminBar::init();

        // 6. WP-CLI commands (loaded only in a WP-CLI context).
        if (defined('WP_CLI') && WP_CLI) {
            \SeoWorld\Cli\CliCommand::register();
        }
    }
}
