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
}
