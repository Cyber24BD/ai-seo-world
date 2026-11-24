<?php
namespace SeoWorld\Modules\Analytics;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * GA4 & Google Tag Manager Frontend Tracker
 * Injects optimized, asynchronous tracking tags with admin exclusion and privacy controls.
 */
class Ga4Tracker {
    public static function init() {
        add_action('wp_head', [__CLASS__, 'render_tracking_code'], 2);
    }

    public static function render_tracking_code() {
        $opts = Options::get();
        if (empty($opts['ga4_enabled'])) {
            return;
        }

        $ga4_id  = trim($opts['ga4_measurement_id'] ?? '');
        $gtm_id  = trim($opts['gtm_container_id'] ?? '');
        $exclude = !empty($opts['ga4_exclude_admins']);
        $anonymize = !empty($opts['ga4_anonymize_ip']);

        // Check user exclusion for admins & editors
        if ($exclude && is_user_logged_in() && current_user_can('edit_posts')) {
            echo "\n<!-- SEO World AI: GA4 / GTM tracking excluded for logged-in staff -->\n";
            return;
        }

        // 1. Google Tag Manager Container (Priority if set)
        if (!empty($gtm_id)) {
            $gtm_clean = esc_attr($gtm_id);
            ?>
<!-- SEO World AI — Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?php echo $gtm_clean; ?>');</script>
<!-- / Google Tag Manager -->
            <?php
            return;
        }

        // 2. Google Analytics 4 gtag.js
        if (!empty($ga4_id)) {
            $ga4_clean = esc_attr($ga4_id);
            $config_args = [];
            if ($anonymize) {
                $config_args['anonymize_ip'] = true;
            }
            $config_json = !empty($config_args) ? ', ' . wp_json_encode($config_args) : '';
            ?>
<!-- SEO World AI — Google Analytics 4 (GA4) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $ga4_clean; ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '<?php echo $ga4_clean; ?>'<?php echo $config_json; ?>);
</script>
<!-- / Google Analytics 4 -->
            <?php
        }
    }
}
