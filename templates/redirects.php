<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;

global $wpdb;

$table_redirects = $wpdb->prefix . 'seo_world_redirects';
$table_404       = $wpdb->prefix . 'seo_world_404_logs';

$redirects = [];
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_redirects)) === $table_redirects) {
    $redirects = $wpdb->get_results("SELECT * FROM $table_redirects ORDER BY id DESC LIMIT 100", ARRAY_A);
}

$logs_404 = [];
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_404)) === $table_404) {
    $logs_404 = $wpdb->get_results("SELECT * FROM $table_404 ORDER BY hits DESC, last_occurred DESC LIMIT 100", ARRAY_A);
}

$log_404_enabled      = (int) \SeoWorld\Core\Options::get('log_404_enabled', 1);
$log_404_limit        = (int) \SeoWorld\Core\Options::get('log_404_limit', 500);
$log_404_retention    = (int) \SeoWorld\Core\Options::get('log_404_retention_days', 90);
$log_404_anonymize    = (int) \SeoWorld\Core\Options::get('log_404_anonymize_ip', 1);
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Redirections & 404 Monitor', 'seo-world'); ?></h1>
            <p><?php _e('Manage 301/302 redirects, preserve link equity, and fix broken URLs detected by the 404 monitor.', 'seo-world'); ?></p>
        </div>
    </div>

    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'true'): ?>
        <div class="notice notice-success is-dismissible" style="border-left-color: #09090b; background: #f4f4f5; border-radius: 6px; padding: 12px 16px; margin-bottom: 24px;">
            <p style="font-weight: 600; color: #09090b;"><?php _e('✓ Configuration successfully saved.', 'seo-world'); ?></p>
        </div>
    <?php endif; ?>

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
        <button type="button" class="sw-tab-btn" data-tab="tab-import-export">
            <?php echo Icons::get('download', 15); ?>
            <span><?php _e('Import / Export', 'seo-world'); ?></span>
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
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:16px 20px; border-bottom:1px solid #e4e4e7;">
                <label style="display:flex; align-items:center; gap:6px; font-size:13px; font-weight:600; cursor:pointer;">
                    <input type="checkbox" id="sw-redirect-select-all" />
                    <span><?php _e('Select All', 'seo-world'); ?></span>
                </label>
                <span id="sw-redirect-selected-count" style="font-size:12px; color:#71717a;"><?php _e('0 selected', 'seo-world'); ?></span>
                <div style="display:flex; gap:8px; margin-left:auto; flex-wrap:wrap;">
                    <button type="button" class="sw-btn-secondary" id="sw-btn-bulk-enable" style="padding:6px 12px; font-size:12px;">
                        <?php echo Icons::get('check', 13); ?>
                        <span><?php _e('Enable', 'seo-world'); ?></span>
                    </button>
                    <button type="button" class="sw-btn-secondary" id="sw-btn-bulk-disable" style="padding:6px 12px; font-size:12px;">
                        <?php echo Icons::get('eye-off', 13); ?>
                        <span><?php _e('Disable', 'seo-world'); ?></span>
                    </button>
                    <button type="button" class="sw-btn-secondary" id="sw-btn-bulk-delete" style="padding:6px 12px; font-size:12px; color:#b91c1c;">
                        <?php echo Icons::get('trash', 13); ?>
                        <span><?php _e('Delete', 'seo-world'); ?></span>
                    </button>
                </div>
            </div>

            <div class="sw-table-wrapper">
                <table class="sw-clean-table" id="sw-table-redirects">
                    <thead>
                        <tr>
                            <th width="4%"></th>
                            <th width="31%"><?php _e('Source Path', 'seo-world'); ?></th>
                            <th width="29%"><?php _e('Target Destination', 'seo-world'); ?></th>
                            <th width="8%"><?php _e('HTTP Code', 'seo-world'); ?></th>
                            <th width="8%"><?php _e('Total Hits', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Status', 'seo-world'); ?></th>
                            <th width="10%"><?php _e('Action', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($redirects)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:32px; color:#71717a;"><?php _e('No active redirects configured yet.', 'seo-world'); ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($redirects as $r): ?>
                                <?php $is_active = ($r['status'] ?? 'active') === 'active'; ?>
                                <tr id="row-redirect-<?php echo esc_attr($r['id']); ?>">
                                    <td><input type="checkbox" class="sw-redirect-checkbox" value="<?php echo esc_attr($r['id']); ?>" /></td>
                                    <td><code><?php echo esc_html($r['source_url']); ?></code></td>
                                    <td><a href="<?php echo esc_url($r['target_url']); ?>" target="_blank" style="color:#09090b; font-weight:500;"><?php echo esc_html($r['target_url']); ?></a></td>
                                    <td><span class="sw-code-badge"><?php echo esc_html($r['redirect_code']); ?></span></td>
                                    <td><strong><?php echo number_format($r['hits']); ?></strong></td>
                                    <td><span class="sw-badge-status <?php echo $is_active ? 'on' : 'off'; ?>"><?php echo $is_active ? esc_html__('Active', 'seo-world') : esc_html__('Disabled', 'seo-world'); ?></span></td>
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

        <!-- 404 Logging Rules -->
        <form method="post" action="" class="sw-card-panel" style="margin-top:20px;">
            <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('shield-check', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('404 Logging Rules', 'seo-world'); ?></h2>
                        <p><?php _e('Crawlers, exploit probes and static assets are ignored. Logs are pruned daily by a WP-Cron event.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-form-row">
                <label for="log_404_enabled"><?php _e('Enable 404 Logging', 'seo-world'); ?></label>
                <div class="sw-form-field">
                    <input type="hidden" name="seo_world[log_404_enabled]" value="0" />
                    <input type="checkbox" id="log_404_enabled" name="seo_world[log_404_enabled]" value="1" <?php checked($log_404_enabled, 1); ?> />
                    <p class="description"><?php _e('When off, no requests are recorded at all (auto-redirection still applies).', 'seo-world'); ?></p>
                </div>
            </div>

            <div class="sw-form-row">
                <label for="log_404_anonymize_ip"><?php _e('Anonymize IP Addresses', 'seo-world'); ?></label>
                <div class="sw-form-field">
                    <input type="hidden" name="seo_world[log_404_anonymize_ip]" value="0" />
                    <input type="checkbox" id="log_404_anonymize_ip" name="seo_world[log_404_anonymize_ip]" value="1" <?php checked($log_404_anonymize, 1); ?> />
                    <p class="description"><?php _e('Masks the last IPv4 octet / IPv6 group before storing (recommended for GDPR).', 'seo-world'); ?></p>
                </div>
            </div>

            <div class="sw-form-row">
                <label for="log_404_limit"><?php _e('Maximum Logged Rows', 'seo-world'); ?></label>
                <div class="sw-form-field">
                    <input type="number" min="50" max="100000" step="50" id="log_404_limit" name="seo_world[log_404_limit]" value="<?php echo esc_attr($log_404_limit); ?>" class="small-text" />
                    <p class="description"><?php _e('Oldest entries are deleted once the log grows past this size.', 'seo-world'); ?></p>
                </div>
            </div>

            <div class="sw-form-row">
                <label for="log_404_retention_days"><?php _e('Retention Period', 'seo-world'); ?></label>
                <div class="sw-form-field">
                    <input type="number" min="1" max="3650" step="1" id="log_404_retention_days" name="seo_world[log_404_retention_days]" value="<?php echo esc_attr($log_404_retention); ?>" class="small-text" />
                    <span style="margin-left:8px; color:#71717a; font-size:13px;"><?php _e('days', 'seo-world'); ?></span>
                    <p class="description"><?php _e('Entries not seen within this period are removed by the daily maintenance run.', 'seo-world'); ?></p>
                </div>
            </div>

            <p style="margin:18px 0 0;">
                <button type="submit" class="sw-btn-primary">
                    <?php echo Icons::get('check', 14); ?>
                    <span><?php _e('Save 404 Rules', 'seo-world'); ?></span>
                </button>
            </p>
        </form>
    </div>

    <!-- TAB 3: Import / Export -->
    <div class="sw-tab-content" id="tab-import-export">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px;">
            <div class="sw-card-panel">
                <div class="sw-card-panel-header">
                    <div class="sw-panel-title-group">
                        <div class="sw-panel-icon-circle">
                            <?php echo Icons::get('download', 18); ?>
                        </div>
                        <div>
                            <h2><?php _e('Export Redirects', 'seo-world'); ?></h2>
                            <p><?php _e('Download every redirect rule as a CSV file, not just the rows visible on screen.', 'seo-world'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="sw-card-panel-body">
                    <p style="font-size:13px; color:#52525b; margin:0 0 16px 0;">
                        <?php _e('Columns: source_url, target_url, redirect_code, is_regex, status. The file can be edited and re-imported.', 'seo-world'); ?>
                    </p>
                    <button type="button" class="sw-btn-black" id="sw-btn-export-redirects">
                        <?php echo Icons::get('download', 15); ?>
                        <span><?php _e('Download CSV', 'seo-world'); ?></span>
                    </button>
                </div>
            </div>

            <div class="sw-card-panel">
                <div class="sw-card-panel-header">
                    <div class="sw-panel-title-group">
                        <div class="sw-panel-icon-circle">
                            <?php echo Icons::get('upload', 18); ?>
                        </div>
                        <div>
                            <h2><?php _e('Import Redirects from CSV', 'seo-world'); ?></h2>
                            <p><?php _e('Bulk-add rules from a CSV file. Requires source_url and target_url columns.', 'seo-world'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="sw-card-panel-body">
                    <div class="sw-form-row" style="display:block;">
                        <label for="sw_redirect_csv_file" style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;"><?php _e('CSV File', 'seo-world'); ?></label>
                        <input type="file" id="sw_redirect_csv_file" accept=".csv,text/csv" />
                        <p class="description"><?php _e('Optional columns: redirect_code (301, 302, 307, 410, 451), is_regex (0/1), status (active/disabled). Maximum 5,000 rows per file.', 'seo-world'); ?></p>
                    </div>

                    <div class="sw-form-row" style="display:block;">
                        <label for="sw_redirect_import_mode" style="display:block; font-size:13px; font-weight:600; margin-bottom:6px;"><?php _e('When a Source Path Already Exists', 'seo-world'); ?></label>
                        <select id="sw_redirect_import_mode">
                            <option value="skip"><?php _e('Skip existing redirects', 'seo-world'); ?></option>
                            <option value="update"><?php _e('Update target, code and status', 'seo-world'); ?></option>
                        </select>
                    </div>

                    <div style="margin-top:16px;">
                        <button type="button" class="sw-btn-primary" id="sw-btn-import-redirects">
                            <?php echo Icons::get('upload', 15); ?>
                            <span><?php _e('Import CSV', 'seo-world'); ?></span>
                        </button>
                    </div>

                    <div id="sw-redirect-import-result" style="margin-top:16px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
