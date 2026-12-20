<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\Admin\Icons;

$opts = Options::get();
$indexnow_key = $opts['indexnow_api_key'];
$key_file_url = home_url("/{$indexnow_key}.txt");
$google_json  = $opts['google_indexing_json'];
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Instant Indexing Console', 'seo-world'); ?></h1>
            <p><?php _e('Send instant crawl and index signals directly to Google, Bing, Yandex, and Naver.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- Manual Submission Console (16px radius) -->
    <div class="sw-card-panel" style="margin-bottom: 24px;">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('send', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Instant URL Submission Console', 'seo-world'); ?></h2>
                    <p><?php _e('Submit one or multiple URLs (one per line) for immediate search crawler indexing.', 'seo-world'); ?></p>
                </div>
            </div>
        </div>

        <div class="sw-card-panel-body">
            <form id="sw-form-instant-indexing">
                <div style="margin-bottom: 18px;">
                    <label for="sw_index_urls" style="display:block; font-size:13.5px; font-weight:600; margin-bottom:6px; color:#09090b;"><?php _e('Target URLs to Submit', 'seo-world'); ?></label>
                    <textarea id="sw_index_urls" rows="5" class="large-text" placeholder="<?php echo esc_attr(home_url('/sample-post-slug/')); ?>" required style="font-family:monospace; font-size:13px;"></textarea>
                </div>

                <div class="sw-form-row" style="margin-bottom:20px;">
                    <label><?php _e('Search Engine Protocol', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <label style="margin-right:20px; font-size:13.5px; color:#18181b;">
                            <input type="radio" name="sw_index_engine" value="indexnow" checked />
                            <strong>IndexNow API</strong> (Bing, Yandex, Seznam, Naver)
                        </label>
                        <label style="font-size:13.5px; color:#18181b;">
                            <input type="radio" name="sw_index_engine" value="google" />
                            <strong>Google Indexing API</strong> (Service Account JSON)
                        </label>
                    </div>
                </div>

                <button type="submit" class="sw-btn-primary" id="sw-btn-submit-indexing">
                    <?php echo Icons::get('zap', 15); ?>
                    <span><?php _e('Transmit URLs to Search Bots', 'seo-world'); ?></span>
                </button>

                <div id="sw-indexing-result" style="display:none; margin-top: 18px;"></div>
            </form>
        </div>
    </div>

    <!-- API Credentials Card (16px radius) -->
    <form method="post" action="" class="sw-settings-form">
        <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>

        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('shield-check', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Verification Keys & Protocol Credentials', 'seo-world'); ?></h2>
                        <p><?php _e('Authentication keys required by IndexNow and Google Cloud Indexing API.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label for="indexnow_api_key"><?php _e('IndexNow API Key', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="password" name="seo_world[indexnow_api_key]" id="indexnow_api_key" value="" placeholder="<?php echo esc_attr($indexnow_key !== '' ? __('•••••••• (saved — leave blank to keep)', 'seo-world') : __('Generated automatically on activation', 'seo-world')); ?>" data-has-key="<?php echo $indexnow_key !== '' ? '1' : '0'; ?>" class="regular-text" autocomplete="off" />
                        <p class="description">
                            <?php _e('Verification file served at:', 'seo-world'); ?> 
                            <a href="<?php echo esc_url($key_file_url); ?>" target="_blank" style="color:#09090b; font-weight:600;"><code><?php echo esc_html($key_file_url); ?></code></a>
                        </p>
                    </div>
                </div>

                <div class="sw-form-row" style="margin-bottom:0;">
                    <label for="seo_world_google_json"><?php _e('Google Service Account JSON', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <textarea name="seo_world_google_json" id="seo_world_google_json" rows="6" class="large-text" placeholder='<?php echo $google_json !== '' ? esc_attr__('A service account JSON is saved. Paste a new one to replace it, or leave blank to keep the saved value.', 'seo-world') : '{"type": "service_account", "project_id": "...", ...}'; ?>' style="font-family:monospace; font-size:12px;"></textarea>
                        <p class="description"><?php _e('Paste the private JSON key from your Google Cloud Console with Indexing API enabled. Stored encrypted; leave blank to keep the saved value.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <p class="submit" style="margin-top: 10px;">
            <button type="submit" class="sw-btn-primary" style="padding: 11px 24px;">
                <?php echo Icons::get('check', 16); ?>
                <span><?php _e('Save Indexing Credentials', 'seo-world'); ?></span>
            </button>
        </p>
    </form>
</div>
