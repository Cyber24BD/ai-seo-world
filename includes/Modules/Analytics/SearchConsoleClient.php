<?php
namespace SeoWorld\Modules\Analytics;

use SeoWorld\Core\Crypto;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Google Search Console (GSC) API Client
 * Retrieves live search performance (clicks, impressions, CTR, position, top ranking keywords).
 */
class SearchConsoleClient {
    const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    const GSC_API_BASE    = 'https://www.googleapis.com/webmasters/v3/sites/';
    const TRANSIENT_KEY   = 'seo_world_gsc_performance';

    /**
     * Get search console performance data (cached for 6 hours).
     *
     * @param bool $force_refresh
     * @return array
     */
    public static function get_performance_data(bool $force_refresh = false): array {
        if (!$force_refresh) {
            $cached = get_transient(self::TRANSIENT_KEY);
            if (!empty($cached) && is_array($cached)) {
                return $cached;
            }
        }

        $json_creds = Options::get('google_indexing_json', '');
        if (empty($json_creds)) {
            return self::get_demo_data(__('Google Service Account not configured. Showing sample demonstration metrics.', 'seo-world'));
        }

        $creds = json_decode($json_creds, true);
        if (!$creds || empty($creds['client_email']) || empty($creds['private_key'])) {
            return self::get_demo_data(__('Invalid Google Service Account JSON. Showing sample demonstration metrics.', 'seo-world'));
        }

        try {
            $token = self::get_access_token($creds);
            $site_url = urlencode(trailingslashit(home_url()));
            $api_url = self::GSC_API_BASE . $site_url . '/searchAnalytics/query';

            $start_date = date('Y-m-d', strtotime('-29 days'));
            $end_date   = date('Y-m-d', strtotime('-1 day'));

            $response = wp_remote_post($api_url, [
                'timeout' => 20,
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
                'body' => wp_json_encode([
                    'startDate'  => $start_date,
                    'endDate'    => $end_date,
                    'dimensions' => ['query'],
                    'rowLimit'   => 20,
                ]),
            ]);

            if (is_wp_error($response)) {
                return self::get_demo_data($response->get_error_message());
            }

            $code = wp_remote_retrieve_response_code($response);
            $body = json_decode(wp_remote_retrieve_body($response), true);

            if ($code !== 200 || !empty($body['error'])) {
                $err = $body['error']['message'] ?? sprintf(__('GSC API returned HTTP %d', 'seo-world'), $code);
                return self::get_demo_data($err);
            }

            $rows = $body['rows'] ?? [];
            $total_clicks = 0;
            $total_impressions = 0;
            $weighted_ctr = 0;
            $weighted_pos = 0;
            $top_queries = [];

            foreach ($rows as $row) {
                $q          = $row['keys'][0] ?? 'unknown';
                $clicks     = (int) ($row['clicks'] ?? 0);
                $impressions= (int) ($row['impressions'] ?? 0);
                $ctr        = round(($row['ctr'] ?? 0) * 100, 1);
                $pos        = round($row['position'] ?? 0, 1);

                $total_clicks += $clicks;
                $total_impressions += $impressions;

                $top_queries[] = [
                    'query'       => $q,
                    'clicks'      => $clicks,
                    'impressions' => $impressions,
                    'ctr'         => $ctr,
                    'position'    => $pos,
                ];
            }

            $avg_ctr = $total_impressions > 0 ? round(($total_clicks / $total_impressions) * 100, 2) : 0;
            $avg_pos = count($top_queries) > 0 ? round(array_sum(array_column($top_queries, 'position')) / count($top_queries), 1) : 0;

            $result = [
                'connected'         => true,
                'is_demo'           => false,
                'date_range'        => sprintf('%s to %s (Last 28 Days)', $start_date, $end_date),
                'total_clicks'      => $total_clicks,
                'total_impressions' => $total_impressions,
                'avg_ctr'           => $avg_ctr,
                'avg_position'      => $avg_pos,
                'top_queries'       => $top_queries,
                'last_updated'      => current_time('mysql'),
            ];

            set_transient(self::TRANSIENT_KEY, $result, 6 * HOUR_IN_SECONDS);
            return $result;

        } catch (\Exception $e) {
            return self::get_demo_data($e->getMessage());
        }
    }

    /**
     * Fetch daily query metrics for a set of tracked keywords.
     *
     * Unlike get_performance_data(), this never fabricates demo rows: callers
     * persist the result, so failures must be explicit.
     *
     * @param string[] $keywords
     * @return array{success:bool,is_demo:bool,message:string,keywords:array}
     */
    public static function get_keyword_metrics(array $keywords, int $days = 28): array {
        $tracked = [];
        foreach ($keywords as $keyword) {
            $normalized = strtolower(trim((string) $keyword));
            if ($normalized !== '') {
                $tracked[$normalized] = true;
            }
        }

        $empty = ['success' => false, 'is_demo' => true, 'message' => '', 'keywords' => []];

        if (empty($tracked)) {
            return $empty;
        }

        $json_creds = Options::get('google_indexing_json', '');
        if (empty($json_creds)) {
            $empty['message'] = __('Google Service Account not configured.', 'seo-world');
            return $empty;
        }

        $creds = json_decode($json_creds, true);
        if (!$creds || empty($creds['client_email']) || empty($creds['private_key'])) {
            $empty['message'] = __('Invalid Google Service Account JSON.', 'seo-world');
            return $empty;
        }

        try {
            $token = self::get_access_token($creds);
            $site_url = urlencode(trailingslashit(home_url()));
            $api_url = self::GSC_API_BASE . $site_url . '/searchAnalytics/query';

            $start_date = date('Y-m-d', strtotime('-' . max(1, $days) . ' days'));
            $end_date   = date('Y-m-d', strtotime('-1 day'));

            $response = wp_remote_post($api_url, [
                'timeout' => 30,
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
                'body' => wp_json_encode([
                    'startDate'  => $start_date,
                    'endDate'    => $end_date,
                    'dimensions' => ['query', 'date'],
                    'rowLimit'   => 25000,
                ]),
            ]);

            if (is_wp_error($response)) {
                $empty['message'] = $response->get_error_message();
                return $empty;
            }

            $code = wp_remote_retrieve_response_code($response);
            $body = json_decode(wp_remote_retrieve_body($response), true);

            if ($code !== 200 || !empty($body['error'])) {
                $empty['message'] = $body['error']['message'] ?? sprintf(__('GSC API returned HTTP %d', 'seo-world'), $code);
                return $empty;
            }

            $result = [];
            foreach (($body['rows'] ?? []) as $row) {
                $query = strtolower(trim((string) ($row['keys'][0] ?? '')));
                $date  = (string) ($row['keys'][1] ?? '');

                if (!isset($tracked[$query]) || $date === '') {
                    continue;
                }

                $metric = [
                    'date'        => $date,
                    'clicks'      => (int) ($row['clicks'] ?? 0),
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'ctr'         => round(($row['ctr'] ?? 0) * 100, 2),
                    'position'    => round((float) ($row['position'] ?? 0), 2),
                ];

                $result[$query]['history'][] = $metric;
                if (!isset($result[$query]['latest']) || $date > $result[$query]['latest']['date']) {
                    $result[$query]['latest'] = $metric;
                }
            }

            return [
                'success'  => true,
                'is_demo'  => false,
                'message'  => __('Google Search Console keyword metrics fetched.', 'seo-world'),
                'keywords' => $result,
            ];
        } catch (\Exception $e) {
            $empty['message'] = $e->getMessage();
            return $empty;
        }
    }

    /**
     * Fallback demonstration metrics with clean indicator.
     */
    private static function get_demo_data(string $message): array {
        return [
            'connected'         => false,
            'is_demo'           => true,
            'status_message'    => $message,
            'date_range'        => __('Last 28 Days (Sample Demonstration)', 'seo-world'),
            'total_clicks'      => 4820,
            'total_impressions' => 124500,
            'avg_ctr'           => 3.87,
            'avg_position'      => 14.2,
            'top_queries'       => [
                ['query' => 'best ai seo plugin wordpress', 'clicks' => 842, 'impressions' => 18400, 'ctr' => 4.6, 'position' => 3.2],
                ['query' => 'yoast alternative 2026', 'clicks' => 610, 'impressions' => 14200, 'ctr' => 4.3, 'position' => 4.8],
                ['query' => 'rank math vs seo world', 'clicks' => 520, 'impressions' => 11900, 'ctr' => 4.4, 'position' => 2.9],
                ['query' => 'wordpress instant indexing', 'clicks' => 480, 'impressions' => 9600, 'ctr' => 5.0, 'position' => 5.1],
                ['query' => 'automated meta tags generator', 'clicks' => 390, 'impressions' => 8800, 'ctr' => 4.4, 'position' => 6.4],
                ['query' => 'deepseek seo prompts', 'clicks' => 340, 'impressions' => 7400, 'ctr' => 4.6, 'position' => 7.0],
            ],
            'last_updated'      => current_time('mysql'),
        ];
    }

    /**
     * Generate OAuth2 Access Token via JWT.
     */
    private static function get_access_token(array $creds): string {
        $now = time();
        $header = Crypto::base64url_encode(wp_json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = Crypto::base64url_encode(wp_json_encode([
            'iss'   => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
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
