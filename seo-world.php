<?php
/**
 * Plugin Name:       SEO World AI — Next-Gen AI-Native WordPress SEO Suite
 * Plugin URI:        https://seoworld.ai
 * Description:       Enterprise-grade, AI-native WordPress SEO suite competing with Rank Math and Yoast. Features multi-provider AI (OpenAI, Gemini, Claude, DeepSeek), 0-100 real-time content scoring, automated JSON-LD schema, XML sitemaps, 404/redirect manager, instant indexing, and intelligent internal linking.
 * Version:           1.3.0
 * Author:            SEO World Team
 * Author URI:        https://seoworld.ai
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       seo-world
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

// Block direct file access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('SEO_WORLD_VERSION', '1.3.0');
define('SEO_WORLD_FILE', __FILE__);
define('SEO_WORLD_PATH', plugin_dir_path(__FILE__));
define('SEO_WORLD_URL', plugin_dir_url(__FILE__));
define('SEO_WORLD_BASENAME', plugin_basename(__FILE__));

// Require custom PSR-4 Autoloader
require_once SEO_WORLD_PATH . 'includes/Autoloader.php';

// Register Autoloader for namespace "SeoWorld\\"
\SeoWorld\Autoloader::register();

/**
 * Plugin Activation Callback
 */
function seo_world_activate() {
    \SeoWorld\Core\Activator::activate();
}
register_activation_hook(__FILE__, 'seo_world_activate');

/**
 * Plugin Deactivation Callback
 */
function seo_world_deactivate() {
    \SeoWorld\Core\Deactivator::deactivate();
}
register_deactivation_hook(__FILE__, 'seo_world_deactivate');

/**
 * Initialize the Plugin
 */
function seo_world_init() {
    return \SeoWorld\Plugin::instance();
}

// Bootstrap plugin once plugins are loaded
add_action('plugins_loaded', 'seo_world_init');
