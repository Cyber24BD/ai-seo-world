<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;

global $wpdb;

$table_redirects = $wpdb->prefix . 'seo_world_redirects';
$table_404       = $wpdb->prefix . 'seo_world_404_logs';

$redirects = [];
if ($wpdb->get_var("SHOW TABLES LIKE '$table_redirects'") === $table_redirects) {
    $redirects = $wpdb->get_results("SELECT * FROM $table_redirects ORDER BY id DESC LIMIT 100", ARRAY_A);
}

$logs_404 = [];
if ($wpdb->get_var("SHOW TABLES LIKE '$table_404'") === $table_404) {
    $logs_404 = $wpdb->get_results("SELECT * FROM $table_404 ORDER BY hits DESC, last_occurred DESC LIMIT 100", ARRAY_A);
}
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Redirections & 404 Monitor', 'seo-world'); ?></h1>
            <p><?php _e('Manage 301/302 redirects, preserve link equity, and fix broken URLs detected by the 404 monitor.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- Sub Navigation Tabs (Monochrome) -->
    <div class="sw-tabs-nav" style="margin-bottom: 24px;">
        <button type="button" class="sw-tab-btn active" data-tab="tab-redirects">
            <?php echo Icons::get('git-fork', 15); ?>
            <span><?php _e('Active Redirects', 'seo-world'); ?> (<?php echo count($redirects); ?>)</span>
        </button>
        <button type="button" class="sw-tab-btn" data-tab="tab-404">
            <?php echo Icons::get('alert-triangle', 15); ?>
            <span><?php _e('404 Error Log', 'seo-world'); ?> (<?php echo count($logs_404); ?>)</span>
        </button>
    </div>

    <!-- TAB 1: Redirects -->
    <div class="sw-tab-content active" id="tab-redirects">
        <!-- Add New Redirect Card (16px radius) -->
        <div class="sw-card-panel" style="margin-bottom: 24px;">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('git-fork', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Add URL Redirect Rule', 'seo-world'); ?></h2>
                        <p><?php _e('Specify the original path and the destination destination URL.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <form id="sw-form-add-redirect" style="display:flex; gap:16px; align-items:flex-end; flex-wrap:wrap;">
                    <div style="flex: 2; min-width: 220px;">
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;"><?php _e('Source URL / Path', 'seo-world'); ?></label>
                        <input type="text" id="sw_new_source" style="width:100%;" placeholder="/old-slug/" required />
                    </div>
                    <div style="flex: 2; min-width: 220px;">
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;"><?php _e('Target Destination URL', 'seo-world'); ?></label>
                        <input type="text" id="sw_new_target" style="width:100%;" placeholder="https://example.com/new-slug/" required />
                    </div>
                    <div style="width: 140px;">
                        <label style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;"><?php _e('HTTP Code', 'seo-world'); ?></label>
                        <select id="sw_new_code" style="width:100%;">
                            <option value="301"><?php _e('301 Permanent', 'seo-world'); ?></option>
                            <option value="302"><?php _e('302 Temporary', 'seo-world'); ?></option>
                            <option value="307"><?php _e('307 Temporary', 'seo-world'); ?></option>
                            <option value="410"><?php _e('410 Deleted', 'seo-world'); ?></option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="sw-btn-primary">
                            <?php echo Icons::get('check', 15); ?>
                            <span><?php _e('Add Redirect', 'seo-world'); ?></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Clean Table of Redirects (16px radius) -->
        <div class="sw-card-panel">
            <div class="sw-table-wrapper">
                <table class="sw-clean-table" id="sw-table-redirects">
                    <thead>
                        <tr>
                            <th width="35%"><?php _e('Source Path', 'seo-world'); ?></th>
                            <th width="35%"><?php _e('Target Destination', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('HTTP Code', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Total Hits', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Action', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($redirects)): ?>
                            <tr><td colspan="5" style="text-align:center; padding:32px; color:#71717a;"><?php _e('No active redirects configured yet.', 'seo-world'); ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($redirects as $r): ?>
                                <tr id="row-redirect-<?php echo esc_attr($r['id']); ?>">
                                    <td><code><?php echo esc_html($r['source_url']); ?></code></td>
                                    <td><a href="<?php echo esc_url($r['target_url']); ?>" target="_blank" style="color:#09090b; font-weight:500;"><?php echo esc_html($r['target_url']); ?></a></td>
                                    <td><span class="sw-code-badge"><?php echo esc_html($r['redirect_code']); ?></span></td>
                                    <td><strong><?php echo number_format($r['hits']); ?></strong></td>
                                    <td>
                                        <button type="button" class="sw-btn-icon-danger sw-btn-delete-redirect" data-id="<?php echo esc_attr($r['id']); ?>" title="<?php esc_attr_e('Delete', 'seo-world'); ?>">
                                            <?php echo Icons::get('trash', 15); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: 404 Monitor Table (16px radius) -->
    <div class="sw-tab-content" id="tab-404">
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('alert-triangle', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Logged 404 Not Found Errors', 'seo-world'); ?></h2>
                        <p><?php _e('Detects 404 broken links accessed by visitors or search spiders.', 'seo-world'); ?></p>
                    </div>
                </div>
                <button type="button" class="sw-btn-secondary" id="sw-btn-clear-404">
                    <?php echo Icons::get('trash', 14); ?>
                    <span><?php _e('Clear 404 Logs', 'seo-world'); ?></span>
                </button>
            </div>

            <div class="sw-table-wrapper">
                <table class="sw-clean-table" id="sw-table-404">
                    <thead>
                        <tr>
                            <th width="40%"><?php _e('404 URL Requested', 'seo-world'); ?></th>
                            <th width="30%"><?php _e('Referrer', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Hits', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Last Seen', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Fix', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs_404)): ?>
                            <tr><td colspan="5" style="text-align:center; padding:32px; color:#71717a;"><?php _e('Zero 404 errors recorded! Site links are healthy.', 'seo-world'); ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($logs_404 as $log): ?>
                                <tr>
                                    <td><code><?php echo esc_html($log['url']); ?></code></td>
                                    <td><?php echo !empty($log['referrer']) ? esc_html($log['referrer']) : '<span style="color:#a1a1aa;">Direct / Crawler</span>'; ?></td>
                                    <td><strong style="color:#b91c1c;"><?php echo number_format($log['hits']); ?></strong></td>
                                    <td><span style="color:#71717a;"><?php echo esc_html(human_time_diff(strtotime($log['last_occurred']), current_time('timestamp'))) . ' ago'; ?></span></td>
                                    <td>
                                        <button type="button" class="sw-btn-secondary sw-btn-redirect-404" data-url="<?php echo esc_attr($log['url']); ?>" style="padding:4px 10px; font-size:12px;">
                                            <?php echo Icons::get('git-fork', 13); ?>
                                            <span><?php _e('Redirect', 'seo-world'); ?></span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
