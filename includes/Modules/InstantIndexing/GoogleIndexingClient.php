<?php
namespace SeoWorld\Modules\InstantIndexing;

use SeoWorld\Core\Crypto;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles Google Indexing API submission via Service Account JSON.
 */
class GoogleIndexingClient {
    const API_ENDPOINT = 'https://indexing.googleapis.com/v3/urlNotifications:publish';
    const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    /**
     * Submit URL to Google Indexing API.
     *
     * @param string $url
     * @param string $action 'URL_UPDATED' or 'URL_DELETED'
     * @return array
     */
    public static function submit(string $url, string $action = 'URL_UPDATED'): array {
        $json_creds = Options::get('google_indexing_json', '');
        if (empty($json_creds)) {
            return ['success' => false, 'message' => __('Google Service Account JSON key is missing.', 'seo-world')];
        }

        $creds = json_decode($json_creds, true);
        if (!$creds || empty($creds['client_email']) || empty($creds['private_key'])) {
            return ['success' => false, 'message' => __('Invalid Google Service Account JSON credentials.', 'seo-world')];
        }

        try {
            $access_token = self::get_access_token($creds);
            $response = wp_remote_post(self::API_ENDPOINT, [
                'timeout' => 25,
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type'  => 'application/json',
                ],
                'body'    => wp_json_encode([
                    'url'  => esc_url_raw($url),
                    'type' => $action,
                ]),
            ]);

            if (is_wp_error($response)) {
                return ['success' => false, 'message' => $response->get_error_message()];
            }

            $code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if ($code === 200) {
                return [
                    'success' => true,
                    'message' => sprintf(__('URL successfully submitted to Google Indexing API! Notification time: %s', 'seo-world'), $data['urlNotificationMetadata']['latestUpdate']['notifyTime'] ?? current_time('mysql'))
                ];
            }

            return [
                'success' => false,
                'message' => $data['error']['message'] ?? sprintf(__('Google API error (Status %d)', 'seo-world'), $code)
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate OAuth2 Access Token via JWT.
     */
    private static function get_access_token(array $creds): string {
        $now = time();
        $header = Crypto::base64url_encode(wp_json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = Crypto::base64url_encode(wp_json_encode([
            'iss'   => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/indexing',
            'aud'   => self::OAUTH_TOKEN_URL,
            'exp'   => $now + 3600,
            'iat'   => $now,
        ]));

        $header_claim = $header . '.' . $claim;
        $signature = '';

        if (!openssl_sign($header_claim, $signature, $creds['private_key'], 'SHA256')) {
            throw new \Exception(__('Failed to sign JWT with provided Google private key.', 'seo-world'));
        }

        $jwt = $header_claim . '.' . Crypto::base64url_encode($signature);

        $response = wp_remote_post(self::OAUTH_TOKEN_URL, [
            'timeout' => 20,
            'body'    => [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]
        ]);

        if (is_wp_error($response)) {
            throw new \Exception($response->get_error_message());
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (empty($body['access_token'])) {
            throw new \Exception(__('Google OAuth token request failed: ', 'seo-world') . ($body['error_description'] ?? 'Unknown error'));
        }

        return $body['access_token'];
    }
}
