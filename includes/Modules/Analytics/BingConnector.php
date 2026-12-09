<?php
namespace SeoWorld\Modules\Analytics;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bing Webmaster Tools & Microsoft Clarity Connector
 * Handles Microsoft Clarity heatmaps/session recordings and Bing Webmaster API connectivity.
 */
class BingConnector {
    public static function init() {
        add_action('wp_head', [__CLASS__, 'render_clarity_script'], 3);
    }

    /**
     * Injects Microsoft Clarity analytics script.
     */
    public static function render_clarity_script() {
        $opts = Options::get();
        if (empty($opts['clarity_enabled'])) {
            return;
        }

        $project_id = trim($opts['clarity_project_id'] ?? '');
        if (empty($project_id)) {
            return;
        }

        $id_clean = esc_attr($project_id);
        ?>
<!-- SEO World AI — Microsoft Clarity Heatmaps -->
<script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "<?php echo $id_clean; ?>");
</script>
<!-- / Microsoft Clarity -->
        <?php
    }

    /**
     * Test Bing Webmaster API Key.
     *
     * @param string $api_key
     * @return array
     */
    public static function test_api_key(string $api_key): array {
        if (empty($api_key)) {
            return ['success' => false, 'message' => __('Please enter a Bing Webmaster API Key.', 'seo-world')];
        }

        $site_url = urlencode(trailingslashit(home_url()));
        $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/GetCrawlStats?siteUrl=' . $site_url . '&apikey=' . urlencode($api_key);

        $response = wp_remote_get($endpoint, ['timeout' => 15]);
        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($code === 200) {
            return [
                'success' => true,
                'message' => __('Successfully connected to Bing Webmaster Tools API!', 'seo-world'),
            ];
        }

        return [
            'success' => false,
            'message' => sprintf(__('Bing API returned HTTP %d. Ensure the site is verified in Bing Webmaster Tools.', 'seo-world'), $code),
        ];
    }

    /**
     * Fetch query-level traffic statistics from Bing Webmaster Tools.
     *
     * The API accepts no date range and returns every weekly bucket it has on
     * each call; callers are responsible for filtering to a recent window.
     *
     * @return array{success:bool,message:string,rows:array}
     */
    public static function get_query_stats(): array {
        $api_key = trim((string) Options::get('bing_api_key', ''));

        if ($api_key === '') {
            return [
                'success' => false,
                'message' => __('Bing Webmaster API Key is not configured.', 'seo-world'),
                'rows'    => [],
            ];
        }

        $site_url = urlencode(trailingslashit(home_url()));
        $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/GetQueryStats?siteUrl=' . $site_url . '&apikey=' . urlencode($api_key);

        $response = wp_remote_get($endpoint, ['timeout' => 20]);
        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message(), 'rows' => []];
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code !== 200) {
            $message = $body['error']['message'] ?? sprintf(__('Bing API returned HTTP %d. Ensure the site is verified in Bing Webmaster Tools.', 'seo-world'), $code);
            return ['success' => false, 'message' => $message, 'rows' => []];
        }

        $rows = [];
        foreach (($body['d'] ?? []) as $row) {
            $query = trim((string) ($row['Query'] ?? ''));
            if ($query === '') {
                continue;
            }

            $position = $row['AvgImpressionPosition'] ?? ($row['AvgClickPosition'] ?? 0);

            $rows[] = [
                'query'       => $query,
                'date'        => self::parse_date((string) ($row['Date'] ?? '')),
                'clicks'      => (int) ($row['Clicks'] ?? 0),
                'impressions' => (int) ($row['Impressions'] ?? 0),
                'position'    => round((float) $position, 2),
            ];
        }

        return [
            'success' => true,
            'message' => __('Bing query statistics fetched.', 'seo-world'),
            'rows'    => $rows,
        ];
    }

    /**
     * Convert a Bing "\/Date(1399100400000)\/" value to Y-m-d.
     */
    private static function parse_date(string $value): string {
        if (preg_match('/\/Date\((\d+)\)\//', $value, $matches)) {
            return gmdate('Y-m-d', (int) floor(((int) $matches[1]) / 1000));
        }

        return '';
    }
}
