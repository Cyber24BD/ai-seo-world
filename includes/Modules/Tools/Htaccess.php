<?php
namespace SeoWorld\Modules\Tools;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles .htaccess inspection and updates safely.
 */
class Htaccess {
    public static function get_path(): string {
        return get_home_path() . '.htaccess';
    }

    public static function get_content(): string {
        $path = self::get_path();
        if (file_exists($path) && is_readable($path)) {
            return (string) file_get_contents($path);
        }
        return '';
    }

    public static function is_writable(): bool {
        $path = self::get_path();
        return (file_exists($path) && is_writable($path)) || (!file_exists($path) && is_writable(get_home_path()));
    }

    public static function save_content(string $content): bool {
        $path = self::get_path();
        if (self::is_writable()) {
            return (bool) file_put_contents($path, $content);
        }
        return false;
    }
}
