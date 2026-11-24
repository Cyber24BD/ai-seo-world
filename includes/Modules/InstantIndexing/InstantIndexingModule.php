<?php
namespace SeoWorld\Modules\InstantIndexing;

use SeoWorld\Modules\ModuleInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class InstantIndexingModule implements ModuleInterface {
    public function get_id(): string {
        return 'instant_indexing';
    }

    public function get_title(): string {
        return __('Instant Indexing (IndexNow & Google)', 'seo-world');
    }

    public function get_description(): string {
        return __('Directly ping Google Indexing API and IndexNow (Bing, Yandex) immediately whenever a post or page is published or updated.', 'seo-world');
    }

    public function get_icon(): string {
        return 'dashicons-cloud-upload';
    }

    public function get_category(): string {
        return __('Advanced', 'seo-world');
    }

    public function init(): void {
        // Automatically ping on publish
        add_action('transition_post_status', [__CLASS__, 'on_post_publish'], 10, 3);

        // Serve dynamic IndexNow verification text file
        add_action('init', [__CLASS__, 'serve_indexnow_key_file']);
    }

    public static function on_post_publish($new_status, $old_status, $post) {
        if ($new_status !== 'publish' || $old_status === 'publish') {
            return;
        }

        $allowed_pts = Options::get('sitemap_post_types', ['post', 'page']);
        if (!in_array($post->post_type, $allowed_pts, true)) {
            return;
        }

        $url = get_permalink($post->ID);

        // Submit to IndexNow
        if (Options::get('indexnow_enabled', 1)) {
            IndexNowClient::submit($url);
        }

        // Submit to Google if JSON configured
        if (!empty(Options::get('google_indexing_json'))) {
            GoogleIndexingClient::submit($url, 'URL_UPDATED');
        }
    }

    public static function serve_indexnow_key_file() {
        $key = Options::get('indexnow_api_key');
        if (empty($key)) {
            return;
        }

        $req_uri = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if ($req_uri === "{$key}.txt") {
            header('Content-Type: text/plain; charset=utf-8');
            echo esc_html($key);
            exit;
        }
    }
}
