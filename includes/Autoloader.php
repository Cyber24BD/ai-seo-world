<?php
namespace SeoWorld;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * PSR-4 compliant autoloader for SeoWorld namespace.
 */
class Autoloader {
    /**
     * Register autoloader function.
     */
    public static function register() {
        spl_autoload_register([__CLASS__, 'autoload']);
    }

    /**
     * Autoload callback.
     *
     * @param string $class Fully qualified class name.
     */
    public static function autoload($class) {
        $prefix = 'SeoWorld\\';
        $base_dir = SEO_WORLD_PATH . 'includes/';

        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }

        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }
}
