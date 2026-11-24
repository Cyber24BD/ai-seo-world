<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\Admin\Icons;
use SeoWorld\Modules\Analytics\SearchConsoleClient;

$opts = Options::get();
$gsc_data = SearchConsoleClient::get_performance_data(false);
$is_demo = !empty($gsc_data['is_demo']);

$ga4_id      = $opts['ga4_measurement_id'] ?? '';
$gtm_id      = $opts['gtm_container_id'] ?? '';
$ga4_exclude = !empty($opts['ga4_exclude_admins']);
$ga4_anon    = !empty($opts['ga4_anonymize_ip']);

$google_ver  = $opts['google_verification'] ?? '';
$bing_ver    = $opts['bing_verification'] ?? '';
$bing_key    = $opts['bing_api_key'] ?? '';
$clarity_id  = $opts['clarity_project_id'] ?? '';

$baidu_ver   = $opts['baidu_verification'] ?? '';
$yandex_ver  = $opts['yandex_verification'] ?? '';
$pin_ver     = $opts['pinterest_verification'] ?? '';
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Analytics & Search Console Connectors', 'seo-world'); ?></h1>
            <p><?php _e('Direct integration with Google Analytics 4 (GA4), Google Search Console API, Bing Webmaster Tools, and Microsoft Clarity.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- HERO CARD (20px radius, black-gray gradient) -->
    <div class="sw-hero-card">
        <div class="sw-hero-content">
            <div class="sw-hero-badge">
                <span class="sw-live-dot" style="background:#22c55e;"></span>
                <span><?php _e('Search Intelligence & Traffic Telemetry', 'seo-world'); ?></span>
            </div>
            <h2 style="font-size: 26px; font-weight: 700; margin: 0 0 10px 0; letter-spacing: -0.02em; color:#fff;">
                <?php _e('Live Search Performance & Visitor Insights', 'seo-world'); ?>
            </h2>
            <p style="color: #a1a1aa; font-size: 14px; line-height: 1.6; margin: 0 0 20px 0;">
                <?php _e('Track impressions, organic clicks, average ranking position, and top queries directly from Google Search Console. Inject GA4 and Microsoft Clarity heatmaps with zero code.', 'seo-world'); ?>
            </p>
        </div>
    </div>

    <!-- LIVE SEARCH CONSOLE PERFORMANCE PANEL (16px radius) -->
    <div class="sw-card-panel" style="margin-bottom: 28px;">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('activity', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Google Search Console — Performance Overview', 'seo-world'); ?></h2>
                    <p><?php echo esc_html($gsc_data['date_range'] ?? __('Last 28 Days', 'seo-world')); ?></p>
                </div>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <?php if ($is_demo): ?>
                    <span style="background:#f4f4f5; color:#71717a; border:1px solid #e4e4e7; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                        <?php _e('Demonstration Mode', 'seo-world'); ?>
                    </span>
                <?php else: ?>
                    <span style="background:#09090b; color:#fff; border:1px solid #27272a; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                        <span class="sw-live-dot" style="background:#22c55e; display:inline-block; margin-right:5px;"></span>
                        <?php _e('Live API Connected', 'seo-world'); ?>
                    </span>
                <?php endif; ?>
                <button type="button" class="sw-btn-secondary" id="sw-btn-refresh-gsc" style="padding:6px 12px; font-size:12px;">
                    <?php echo Icons::get('refresh', 13); ?>
                    <span><?php _e('Refresh Data', 'seo-world'); ?></span>
                </button>
            </div>
        </div>

        <div class="sw-card-panel-body">
            <!-- 4-Metric Grid (12px radius cards) -->
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
                <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:18px;">
                    <span style="display:block; font-size:12px; font-weight:600; color:#71717a; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:6px;"><?php _e('Total Clicks', 'seo-world'); ?></span>
                    <span style="display:block; font-size:26px; font-weight:800; color:#09090b; letter-spacing:-0.03em;"><?php echo esc_html(number_format_i18n($gsc_data['total_clicks'] ?? 0)); ?></span>
                    <span style="display:block; font-size:12px; color:#22c55e; margin-top:4px;">&uarr; <?php _e('Organic Search Visits', 'seo-world'); ?></span>
                </div>

                <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:18px;">
                    <span style="display:block; font-size:12px; font-weight:600; color:#71717a; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:6px;"><?php _e('Total Impressions', 'seo-world'); ?></span>
                    <span style="display:block; font-size:26px; font-weight:800; color:#09090b; letter-spacing:-0.03em;"><?php echo esc_html(number_format_i18n($gsc_data['total_impressions'] ?? 0)); ?></span>
                    <span style="display:block; font-size:12px; color:#71717a; margin-top:4px;"><?php _e('SERP Visibility Count', 'seo-world'); ?></span>
                </div>

                <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:18px;">
                    <span style="display:block; font-size:12px; font-weight:600; color:#71717a; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:6px;"><?php _e('Average CTR', 'seo-world'); ?></span>
                    <span style="display:block; font-size:26px; font-weight:800; color:#09090b; letter-spacing:-0.03em;"><?php echo esc_html($gsc_data['avg_ctr'] ?? 0); ?>%</span>
                    <span style="display:block; font-size:12px; color:#22c55e; margin-top:4px;"><?php _e('Click-Through Rate', 'seo-world'); ?></span>
                </div>

                <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:18px;">
                    <span style="display:block; font-size:12px; font-weight:600; color:#71717a; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:6px;"><?php _e('Average Position', 'seo-world'); ?></span>
                    <span style="display:block; font-size:26px; font-weight:800; color:#09090b; letter-spacing:-0.03em;"><?php echo esc_html($gsc_data['avg_position'] ?? 0); ?></span>
                    <span style="display:block; font-size:12px; color:#71717a; margin-top:4px;"><?php _e('Global SERP Rank', 'seo-world'); ?></span>
                </div>
            </div>

            <!-- Top Ranking Search Queries Table (16px card) -->
            <h3 style="font-size:15px; font-weight:700; color:#09090b; margin:0 0 12px 0;"><?php _e('Top Ranking Organic Search Queries', 'seo-world'); ?></h3>
            <div style="background:#fff; border:1px solid #e4e4e7; border-radius:12px; overflow:hidden;">
                <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
                    <thead>
                        <tr style="background:#fafafa; border-bottom:1px solid #e4e4e7; color:#52525b; font-weight:600;">
                            <th style="padding:12px 16px;"><?php _e('Top Search Queries', 'seo-world'); ?></th>
                            <th style="padding:12px 16px; text-align:right;"><?php _e('Clicks', 'seo-world'); ?></th>
                            <th style="padding:12px 16px; text-align:right;"><?php _e('Impressions', 'seo-world'); ?></th>
                            <th style="padding:12px 16px; text-align:right;"><?php _e('CTR', 'seo-world'); ?></th>
                            <th style="padding:12px 16px; text-align:right;"><?php _e('Avg Position', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($gsc_data['top_queries'])): ?>
                            <?php foreach ($gsc_data['top_queries'] as $row): ?>
                                <tr style="border-bottom:1px solid #f4f4f5;">
                                    <td style="padding:12px 16px; font-weight:600; color:#09090b;"><?php echo esc_html($row['query']); ?></td>
                                    <td style="padding:12px 16px; text-align:right; font-weight:700; color:#09090b;"><?php echo esc_html(number_format_i18n($row['clicks'])); ?></td>
                                    <td style="padding:12px 16px; text-align:right; color:#71717a;"><?php echo esc_html(number_format_i18n($row['impressions'])); ?></td>
                                    <td style="padding:12px 16px; text-align:right; color:#22c55e; font-weight:600;"><?php echo esc_html($row['ctr']); ?>%</td>
                                    <td style="padding:12px 16px; text-align:right;">
                                        <span style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:5px; padding:3px 8px; font-size:12px; font-weight:700;">
                                            <?php echo esc_html($row['position']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="padding:24px; text-align:center; color:#71717a;"><?php _e('No search queries recorded yet.', 'seo-world'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- CONFIGURATION FORM -->
    <form method="post" action="">
        <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px;">

            <!-- 1. GOOGLE ANALYTICS 4 & TAG MANAGER (16px card) -->
            <div class="sw-card-panel">
                <div class="sw-card-panel-header">
                    <div class="sw-panel-title-group">
                        <div class="sw-panel-icon-circle">
                            <?php echo Icons::get('activity', 18); ?>
                        </div>
                        <div>
                            <h2>Google Analytics 4 (GA4)</h2>
                            <p><?php _e('Automated frontend tracking code injection.', 'seo-world'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="sw-card-panel-body">
                    <div class="sw-form-row">
                        <label><?php _e('GA4 Measurement ID', 'seo-world'); ?></label>
                        <div class="sw-form-field">
                            <input type="text" name="seo_world[ga4_measurement_id]" value="<?php echo esc_attr($ga4_id); ?>" placeholder="G-XXXXXXXXXX" class="regular-text" style="font-family:monospace;" />
                            <p class="description"><?php _e('Your Google Analytics 4 stream measurement ID starting with G-.', 'seo-world'); ?></p>
                        </div>
                    </div>

                    <div class="sw-form-row">
                        <label><?php _e('Google Tag Manager (GTM)', 'seo-world'); ?></label>
                        <div class="sw-form-field">
                            <input type="text" name="seo_world[gtm_container_id]" value="<?php echo esc_attr($gtm_id); ?>" placeholder="GTM-XXXXXXX" class="regular-text" style="font-family:monospace;" />
                            <p class="description"><?php _e('Optional. If set, GTM container is used instead of gtag.js.', 'seo-world'); ?></p>
                        </div>
                    </div>

                    <div style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:10px; padding:12px; margin-top:14px;">
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                            <input type="checkbox" name="seo_world[ga4_exclude_admins]" value="1" <?php checked($ga4_exclude); ?> />
                            <span><strong><?php _e('Exclude Administrators & Editors', 'seo-world'); ?></strong> (prevents test visits from skewing stats)</span>
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; font-size:13px; cursor:pointer;">
                            <input type="checkbox" name="seo_world[ga4_anonymize_ip]" value="1" <?php checked($ga4_anon); ?> />
                            <span><strong><?php _e('Anonymize IP Addresses', 'seo-world'); ?></strong> (GDPR compliance)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- 2. BING WEBMASTER & MICROSOFT CLARITY (16px card) -->
            <div class="sw-card-panel">
                <div class="sw-card-panel-header">
                    <div class="sw-panel-title-group">
                        <div class="sw-panel-icon-circle">
                            <?php echo Icons::get('wrench', 18); ?>
                        </div>
                        <div>
                            <h2>Bing Webmaster & Clarity</h2>
                            <p><?php _e('Microsoft search connectivity & heatmap replays.', 'seo-world'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="sw-card-panel-body">
                    <div class="sw-form-row">
                        <label><?php _e('Bing Site Verification', 'seo-world'); ?></label>
                        <div class="sw-form-field">
                            <input type="text" name="seo_world[bing_verification]" value="<?php echo esc_attr($bing_ver); ?>" placeholder="32-character authentication code" class="regular-text" style="font-family:monospace;" />
                            <p class="description"><?php _e('Injected as &lt;meta name="msvalidate.01" content="..." /&gt; on homepage.', 'seo-world'); ?></p>
                        </div>
                    </div>

                    <div class="sw-form-row">
                        <label><?php _e('Bing Webmaster API Key', 'seo-world'); ?></label>
                        <div class="sw-form-field">
                            <div style="display:flex; gap:8px;">
                                <input type="password" id="sw_bing_api_key_input" name="seo_world[bing_api_key]" value="<?php echo esc_attr($bing_key); ?>" placeholder="Bing Webmaster API Key" class="regular-text" style="font-family:monospace;" />
                                <button type="button" class="sw-btn-secondary" id="sw-btn-test-bing" style="padding:6px 12px; font-size:12px;">
                                    <?php echo Icons::get('refresh', 13); ?>
                                    <span><?php _e('Test', 'seo-world'); ?></span>
                                </button>
                            </div>
                            <span id="sw-bing-test-result" style="display:block; font-size:12px; margin-top:4px;"></span>
                        </div>
                    </div>

                    <div class="sw-form-row">
                        <label><?php _e('Microsoft Clarity Project ID', 'seo-world'); ?></label>
                        <div class="sw-form-field">
                            <input type="text" name="seo_world[clarity_project_id]" value="<?php echo esc_attr($clarity_id); ?>" placeholder="e.g. j7x9abcd12" class="regular-text" style="font-family:monospace;" />
                            <p class="description"><?php _e('Free visitor session recordings and click heatmaps from clarity.ms.', 'seo-world'); ?></p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 3. GOOGLE SEARCH CONSOLE & WEBMASTER VERIFICATIONS (16px card) -->
        <div class="sw-card-panel" style="margin-bottom: 24px;">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('shield-check', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Webmaster Site Verification Tags', 'seo-world'); ?></h2>
                        <p><?php _e('Meta tags automatically injected into the homepage &lt;head&gt; for search engine verification.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#09090b; margin-bottom:6px;"><?php _e('Google Search Console Verification Tag', 'seo-world'); ?></label>
                        <input type="text" name="seo_world[google_verification]" value="<?php echo esc_attr($google_ver); ?>" placeholder="google-site-verification token or meta tag" class="large-text" style="font-family:monospace; font-size:13px;" />
                        <p class="description"><?php _e('Enter the content string or full meta tag.', 'seo-world'); ?></p>
                    </div>

                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#09090b; margin-bottom:6px;"><?php _e('Baidu Search Verification Tag', 'seo-world'); ?></label>
                        <input type="text" name="seo_world[baidu_verification]" value="<?php echo esc_attr($baidu_ver); ?>" placeholder="baidu-site-verification code" class="large-text" style="font-family:monospace; font-size:13px;" />
                        <p class="description"><?php _e('Injected as &lt;meta name="baidu-site-verification" content="..." /&gt;.', 'seo-world'); ?></p>
                    </div>

                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#09090b; margin-bottom:6px;"><?php _e('Yandex Webmaster Verification Tag', 'seo-world'); ?></label>
                        <input type="text" name="seo_world[yandex_verification]" value="<?php echo esc_attr($yandex_ver); ?>" placeholder="yandex-verification code" class="large-text" style="font-family:monospace; font-size:13px;" />
                        <p class="description"><?php _e('Injected as &lt;meta name="yandex-verification" content="..." /&gt;.', 'seo-world'); ?></p>
                    </div>

                    <div>
                        <label style="display:block; font-size:13px; font-weight:600; color:#09090b; margin-bottom:6px;"><?php _e('Pinterest Domain Verification Tag', 'seo-world'); ?></label>
                        <input type="text" name="seo_world[pinterest_verification]" value="<?php echo esc_attr($pin_ver); ?>" placeholder="p:domain_verify code" class="large-text" style="font-family:monospace; font-size:13px;" />
                        <p class="description"><?php _e('Injected as &lt;meta name="p:domain_verify" content="..." /&gt;.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <p class="submit">
            <button type="submit" class="sw-btn-primary" style="padding:12px 28px;">
                <?php echo Icons::get('check', 16); ?>
                <span><?php _e('Save Analytics & Connector Settings', 'seo-world'); ?></span>
            </button>
        </p>
    </form>
</div>
