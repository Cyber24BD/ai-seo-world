<?php
namespace SeoWorld\Modules\InstantIndexing;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles IndexNow API submissions for Bing, Yandex, Naver, and Seznam.
 */
class IndexNowClient {
    const API_ENDPOINT = 'https://api.indexnow.org/indexnow';

    /**
     * Submit single or multiple URLs to IndexNow.
     *
     * @param string|array $urls
     * @return array
     */
    public static function submit($urls): array {
        $api_key = Options::get('indexnow_api_key');
        if (empty($api_key)) {
            return ['success' => false, 'message' => __('IndexNow API Key is missing.', 'seo-world')];
        }

        if (!is_array($urls)) {
            $urls = [$urls];
        }

        $host = wp_parse_url(home_url(), PHP_URL_HOST);
        $key_location = home_url("/{$api_key}.txt");

        $payload = [
            'host'        => $host,
            'key'         => $api_key,
            'keyLocation' => $key_location,
            'urlList'     => array_values(array_unique($urls)),
        ];

        $response = wp_remote_post(self::API_ENDPOINT, [
            'timeout' => 20,
            'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
            'body'    => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code === 200 || $code === 202) {
            return [
                'success' => true,
                'message' => sprintf(__('Successfully submitted %d URL(s) to IndexNow engines (Bing, Yandex, Naver).', 'seo-world'), count($urls))
            ];
        }

        return [
            'success' => false,
            'message' => sprintf(__('IndexNow API responded with HTTP status %d.', 'seo-world'), $code)
        ];
    }
}
