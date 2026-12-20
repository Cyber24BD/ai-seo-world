<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\Admin\Icons;

$ai_manager = \SeoWorld\AI\AiManager::instance();
$primary_cfg = $ai_manager->get_primary_config();
$backup_cfg  = $ai_manager->get_backup_config();

$primary_provider = $primary_cfg['provider'];
$primary_model    = $primary_cfg['model'];
$primary_has_key  = !empty($primary_cfg['api_key']);

$backup_enabled   = !empty($backup_cfg['enabled']);
$backup_provider  = $backup_cfg['provider'];
$backup_model     = $backup_cfg['model'];
$backup_has_key   = !empty($backup_cfg['api_key']);

$active_provider  = $primary_provider;
$has_api_key      = $primary_has_key;
$active_model     = $primary_model;
$active_count     = count(array_filter($active_modules));
?>
<div class="wrap sw-admin-wrap">
    <!-- Top Hero Card (20px radius, gradient black-gray) -->
    <div class="sw-hero-card">
        <div class="sw-hero-content">
            <div class="sw-hero-badge">
                <span class="sw-live-dot"></span>
                <span><?php _e('Next-Gen AI SEO Suite', 'seo-world'); ?> &bull; v<?php echo esc_html(SEO_WORLD_VERSION); ?></span>
            </div>
            <h1>SEO World <strong>AI</strong></h1>
            <p><?php _e('Autonomous search engine optimization powered by multi-LLM intelligence. Zero vendor lock-in, real-time 0–100 algorithmic scoring, and instant indexing.', 'seo-world'); ?></p>
            <div class="sw-hero-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-black">
                    <?php echo Icons::get('settings', 16); ?>
                    <span><?php _e('Configure AI Keys', 'seo-world'); ?></span>
                </a>
                <a href="<?php echo esc_url(home_url('/sitemap_index.xml')); ?>" target="_blank" class="sw-btn-ghost">
                    <?php echo Icons::get('sitemap', 16); ?>
                    <span><?php _e('XML Sitemap', 'seo-world'); ?></span>
                    <?php echo Icons::get('arrow-up-right', 13); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-indexing')); ?>" class="sw-btn-ghost">
                    <?php echo Icons::get('zap', 16); ?>
                    <span><?php _e('Instant Indexer', 'seo-world'); ?></span>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-migration')); ?>" class="sw-btn-ghost">
                    <?php echo Icons::get('refresh', 16); ?>
                    <span><?php _e('Migration Wizard', 'seo-world'); ?></span>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-analytics')); ?>" class="sw-btn-ghost">
                    <?php echo Icons::get('activity', 16); ?>
                    <span><?php _e('Analytics & Search Console', 'seo-world'); ?></span>
                </a>
            </div>
        </div>

        <div class="sw-hero-stat-box">
            <div class="sw-stat-box-title">
                <?php echo Icons::get('cpu', 15); ?>
                <span><?php _e('Active AI Intelligence', 'seo-world'); ?></span>
            </div>
            <div class="sw-hero-status-pill <?php echo $has_api_key ? 'connected' : 'warning'; ?>">
                <span class="sw-live-dot" style="<?php echo $has_api_key ? '' : 'background:#eab308; box-shadow:0 0 8px rgba(234,179,8,0.8);'; ?>"></span>
                <span><?php echo esc_html(strtoupper($active_provider)); ?> &bull; <?php echo esc_html($active_model); ?></span>
            </div>
            <p class="sw-hero-stat-desc">
                <?php echo $has_api_key ? __('API connected & ready for real-time post optimization.', 'seo-world') : __('API key not set. Add key to unlock auto titles & fixes.', 'seo-world'); ?>
            </p>
        </div>
    </div>

    <!-- 4-Column Minimalist Metrics Grid (12px radius) -->
    <div class="sw-metrics-grid">
        <div class="sw-metric-card">
            <div>
                <div class="sw-metric-header"><?php _e('Active Modules', 'seo-world'); ?></div>
                <div class="sw-metric-value"><?php echo esc_html($active_count); ?> <span style="font-size:16px; color:#a1a1aa; font-weight:500;">/ <?php echo count($modules); ?></span></div>
                <div class="sw-metric-subtext"><?php _e('All core features online', 'seo-world'); ?></div>
            </div>
            <div class="sw-metric-icon-wrap">
                <?php echo Icons::get('layers', 18); ?>
            </div>
        </div>

        <div class="sw-metric-card">
            <div>
                <div class="sw-metric-header"><?php _e('AI Optimizations', 'seo-world'); ?></div>
                <div class="sw-metric-value"><?php echo number_format($stats['total_calls'] ?? 0); ?></div>
                <div class="sw-metric-subtext"><?php _e('Total AI executions', 'seo-world'); ?></div>
            </div>
            <div class="sw-metric-icon-wrap">
                <?php echo Icons::get('activity', 18); ?>
            </div>
        </div>

        <div class="sw-metric-card">
            <div>
                <div class="sw-metric-header"><?php _e('Tokens Consumed', 'seo-world'); ?></div>
                <div class="sw-metric-value"><?php echo number_format($stats['total_tokens'] ?? 0); ?></div>
                <div class="sw-metric-subtext"><?php _e('Input & output tokens', 'seo-world'); ?></div>
            </div>
            <div class="sw-metric-icon-wrap">
                <?php echo Icons::get('database', 18); ?>
            </div>
        </div>

        <div class="sw-metric-card">
            <div>
                <div class="sw-metric-header"><?php _e('Est. AI Spend', 'seo-world'); ?></div>
                <div class="sw-metric-value">$<?php echo esc_html(number_format((float)($stats['total_cost'] ?? 0), 4)); ?></div>
                <div class="sw-metric-subtext"><?php _e('Direct BYOK provider rate', 'seo-world'); ?></div>
            </div>
            <div class="sw-metric-icon-wrap">
                <?php echo Icons::get('coins', 18); ?>
            </div>
        </div>
    </div>

    <!-- AI Usage Breakdown -->
    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('coins', 18); ?>
                </div>
                <div>
                    <h2><?php _e('AI Usage & Spend Breakdown', 'seo-world'); ?></h2>
                    <p><?php _e('Logged token usage grouped by provider, model and action. Old records are pruned automatically.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-secondary">
                <?php echo Icons::get('shield-check', 14); ?>
                <span><?php _e('Spend & Retention Settings', 'seo-world'); ?></span>
            </a>
        </div>
        <div class="sw-card-panel-body">
            <?php
            $usage_groups = [
                'by_provider' => ['label' => __('By Provider', 'seo-world'), 'key' => 'provider', 'fallback' => __('No provider usage yet.', 'seo-world')],
                'by_model'    => ['label' => __('By Model', 'seo-world'), 'key' => 'model', 'fallback' => __('No model usage yet.', 'seo-world')],
                'by_action'   => ['label' => __('By Action', 'seo-world'), 'key' => 'action', 'fallback' => __('No action usage yet.', 'seo-world')],
            ];
            $stats['by_provider'] = isset($stats['by_provider']) && is_array($stats['by_provider']) ? $stats['by_provider'] : [];
            $stats['by_model']    = isset($stats['by_model']) && is_array($stats['by_model']) ? $stats['by_model'] : [];
            $stats['by_action']   = isset($stats['by_action']) && is_array($stats['by_action']) ? $stats['by_action'] : [];
            ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px;">
                <?php foreach ($usage_groups as $group_key => $group): ?>
                    <div>
                        <h3 style="margin:0 0 10px; font-size:13px; font-weight:700; color:#09090b;"><?php echo esc_html($group['label']); ?></h3>
                        <?php if (empty($stats[$group_key])): ?>
                            <p style="margin:0; font-size:12.5px; color:#71717a;"><?php echo esc_html($group['fallback']); ?></p>
                        <?php else: ?>
                            <table class="sw-clean-table">
                                <thead>
                                    <tr>
                                        <th><?php echo esc_html($group['label']); ?></th>
                                        <th><?php _e('Calls', 'seo-world'); ?></th>
                                        <th><?php _e('Tokens', 'seo-world'); ?></th>
                                        <th><?php _e('Cost', 'seo-world'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($stats[$group_key], 0, 5) as $row): ?>
                                        <tr>
                                            <td><code><?php echo esc_html($row[$group['key']] ?? '—'); ?></code></td>
                                            <td><?php echo esc_html(number_format((int) ($row['calls'] ?? 0))); ?></td>
                                            <td><?php echo esc_html(number_format((int) ($row['tokens'] ?? 0))); ?></td>
                                            <td>$<?php echo esc_html(number_format((float) ($row['cost'] ?? 0), 4)); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Card-Based Table 1: Dual-Slot Infrastructure & Health (16px radius) -->
    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('cpu', 18); ?>
                </div>
                <div>
                    <h2><?php _e('AI Engine Infrastructure & Provider Health', 'seo-world'); ?></h2>
                    <p><?php _e('Live operational health status of your primary intelligence engine and failover backup.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-secondary">
                <?php echo Icons::get('settings', 14); ?>
                <span><?php _e('Manage AI Engines', 'seo-world'); ?></span>
            </a>
        </div>
        <div class="sw-table-wrapper">
            <table class="sw-clean-table">
                <thead>
                    <tr>
                        <th width="22%"><?php _e('Engine Slot / Provider', 'seo-world'); ?></th>
                        <th width="24%"><?php _e('Configured Model', 'seo-world'); ?></th>
                        <th width="26%"><?php _e('Operational Role', 'seo-world'); ?></th>
                        <th width="14%"><?php _e('Health Status', 'seo-world'); ?></th>
                        <th width="14%"><?php _e('Action', 'seo-world'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Primary AI Engine Slot -->
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <strong style="font-size:14px;"><?php echo esc_html(strtoupper($primary_provider)); ?></strong>
                                <span class="sw-tag-pill" style="background:#09090b; color:#ffffff; border-color:#09090b;"><?php _e('Slot 1 &bull; Active', 'seo-world'); ?></span>
                            </div>
                        </td>
                        <td><code><?php echo esc_html($primary_model); ?></code></td>
                        <td><span style="color:#52525b; font-size:12.5px;"><?php _e('Real-time meta generation, content scoring & schema synthesis', 'seo-world'); ?></span></td>
                        <td>
                            <?php if ($primary_has_key): ?>
                                <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#166534;" id="dash-status-primary">
                                    <span class="sw-live-dot" style="width:7px; height:7px; background:#22c55e;"></span>
                                    <span><?php _e('Operational', 'seo-world'); ?></span>
                                </span>
                            <?php else: ?>
                                <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#dc2626;" id="dash-status-primary">
                                    <span class="sw-live-dot" style="width:7px; height:7px; background:#dc2626; box-shadow:0 0 6px #dc2626;"></span>
                                    <span><?php _e('Key Missing', 'seo-world'); ?></span>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($primary_has_key): ?>
                                <button type="button" class="sw-btn-test-conn sw-dash-test-btn" data-slot="primary" data-provider="<?php echo esc_attr($primary_provider); ?>" data-model="<?php echo esc_attr($primary_model); ?>">
                                    <?php echo Icons::get('refresh', 13); ?>
                                    <span><?php _e('Test Ping', 'seo-world'); ?></span>
                                </button>
                                <span class="sw-test-result" id="dash-result-primary"></span>
                            <?php else: ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-secondary" style="min-height:32px; padding:4px 10px; font-size:12px;">
                                    <?php echo Icons::get('settings', 12); ?>
                                    <span><?php _e('Set Key', 'seo-world'); ?></span>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Backup Failover Slot -->
                    <?php if ($backup_enabled): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <strong style="font-size:14px;"><?php echo esc_html(strtoupper($backup_provider)); ?></strong>
                                    <span class="sw-tag-pill" style="background:#f4f4f5; color:#09090b; border-color:#e4e4e7;"><?php _e('Slot 2 &bull; Failover', 'seo-world'); ?></span>
                                </div>
                            </td>
                            <td><code><?php echo esc_html($backup_model); ?></code></td>
                            <td><span style="color:#52525b; font-size:12.5px;"><?php _e('High-availability backup: catches 429 rate limits & provider outages', 'seo-world'); ?></span></td>
                            <td>
                                <?php if ($backup_has_key): ?>
                                    <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#166534;" id="dash-status-backup">
                                        <span class="sw-live-dot" style="width:7px; height:7px; background:#22c55e;"></span>
                                        <span><?php _e('Standby Ready', 'seo-world'); ?></span>
                                    </span>
                                <?php else: ?>
                                    <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#dc2626;" id="dash-status-backup">
                                        <span class="sw-live-dot" style="width:7px; height:7px; background:#dc2626; box-shadow:0 0 6px #dc2626;"></span>
                                        <span><?php _e('Key Missing', 'seo-world'); ?></span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($backup_has_key): ?>
                                    <button type="button" class="sw-btn-test-conn sw-dash-test-btn" data-slot="backup" data-provider="<?php echo esc_attr($backup_provider); ?>" data-model="<?php echo esc_attr($backup_model); ?>">
                                        <?php echo Icons::get('refresh', 13); ?>
                                        <span><?php _e('Test Ping', 'seo-world'); ?></span>
                                    </button>
                                    <span class="sw-test-result" id="dash-result-backup"></span>
                                <?php else: ?>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-secondary" style="min-height:32px; padding:4px 10px; font-size:12px;">
                                        <?php echo Icons::get('settings', 12); ?>
                                        <span><?php _e('Set Key', 'seo-world'); ?></span>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr style="background:#fafafa;">
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <strong style="font-size:13.5px; color:#71717a;"><?php _e('Backup Failover Engine', 'seo-world'); ?></strong>
                                    <span class="sw-tag-pill" style="color:#a1a1aa;"><?php _e('Inactive', 'seo-world'); ?></span>
                                </div>
                            </td>
                            <td><span style="color:#a1a1aa; font-size:12.5px;">&mdash;</span></td>
                            <td><span style="color:#71717a; font-size:12.5px;"><?php _e('Add a backup model to guarantee 99.9% uptime during API rate limits (429) or outages.', 'seo-world'); ?></span></td>
                            <td><span style="color:#a1a1aa; font-size:12px; font-weight:500;">&bull; <?php _e('Standby Disabled', 'seo-world'); ?></span></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-settings')); ?>" class="sw-btn-secondary" style="min-height:32px; padding:4px 10px; font-size:12px;">
                                    <?php echo Icons::get('zap', 12); ?>
                                    <span><?php _e('+ Add Backup', 'seo-world'); ?></span>
                                </a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Card-Based Table 2: Search Engine & Protocol Health (16px radius) -->
    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('shield-check', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Search Engine Crawling & Sitemaps Status', 'seo-world'); ?></h2>
                    <p><?php _e('Real-time protocol endpoints for Google, Bing, and IndexNow.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-sitemaps')); ?>" class="sw-btn-secondary">
                <?php echo Icons::get('sitemap', 14); ?>
                <span><?php _e('Sitemap Settings', 'seo-world'); ?></span>
            </a>
        </div>
        <div class="sw-table-wrapper">
            <table class="sw-clean-table">
                <thead>
                    <tr>
                        <th width="25%"><?php _e('Protocol / Resource', 'seo-world'); ?></th>
                        <th width="35%"><?php _e('Endpoint Location', 'seo-world'); ?></th>
                        <th width="20%"><?php _e('Protocol Status', 'seo-world'); ?></th>
                        <th width="20%"><?php _e('Action', 'seo-world'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong><?php _e('XML Sitemap Index', 'seo-world'); ?></strong></td>
                        <td><code><?php echo esc_html(home_url('/sitemap_index.xml')); ?></code></td>
                        <td>
                            <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#166534;">
                                <span class="sw-live-dot"></span> <?php _e('Dynamic & Active', 'seo-world'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo esc_url(home_url('/sitemap_index.xml')); ?>" target="_blank" class="sw-btn-secondary" style="padding:4px 10px; font-size:12px;">
                                <?php echo Icons::get('arrow-up-right', 13); ?>
                                <span><?php _e('Open Sitemap', 'seo-world'); ?></span>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('IndexNow Protocol', 'seo-world'); ?></strong></td>
                        <td><code><?php echo esc_html(home_url('/' . (Options::get('indexnow_api_key') ?: 'key') . '.txt')); ?></code></td>
                        <td>
                            <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#166534;">
                                <span class="sw-live-dot"></span> <?php _e('Automated Pings On', 'seo-world'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-indexing')); ?>" class="sw-btn-secondary" style="padding:4px 10px; font-size:12px;">
                                <?php echo Icons::get('send', 13); ?>
                                <span><?php _e('Ping Console', 'seo-world'); ?></span>
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td><strong><?php _e('Robots.txt Engine', 'seo-world'); ?></strong></td>
                        <td><code><?php echo esc_html(home_url('/robots.txt')); ?></code></td>
                        <td>
                            <span style="display:inline-flex; align-items:center; gap:6px; font-weight:600; font-size:12px; color:#166534;">
                                <span class="sw-live-dot"></span> <?php _e('Sitemap Embedded', 'seo-world'); ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?php echo esc_url(home_url('/robots.txt')); ?>" target="_blank" class="sw-btn-secondary" style="padding:4px 10px; font-size:12px;">
                                <?php echo Icons::get('file-text', 13); ?>
                                <span><?php _e('View robots.txt', 'seo-world'); ?></span>
                            </a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 3: Installed Modules Cards (12px radius) -->
    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('layers', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Modular SEO Engines', 'seo-world'); ?></h2>
                    <p><?php _e('Toggle components on and off instantly without reloading.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-modules')); ?>" class="sw-btn-secondary">
                <?php echo Icons::get('settings', 14); ?>
                <span><?php _e('Full Modules Grid', 'seo-world'); ?></span>
            </a>
        </div>
        <div class="sw-card-panel-body">
            <div class="sw-modules-grid">
                <?php 
                $icon_map = [
                    'meta'              => 'search',
                    'content_analyzer'  => 'gauge',
                    'schema'            => 'code',
                    'sitemap'           => 'sitemap',
                    'redirection'       => 'git-fork',
                    'internal_linking'  => 'link',
                    'instant_indexing'  => 'zap',
                    'tools'             => 'wrench',
                ];

                foreach ($modules as $id => $module): 
                    $is_active = !empty($active_modules[$id]);
                    $icon_name = $icon_map[$id] ?? 'sparkles';
                ?>
                    <div class="sw-module-card <?php echo $is_active ? 'active' : 'inactive'; ?>">
                        <div class="sw-module-top">
                            <div class="sw-module-icon-badge">
                                <?php echo Icons::get($icon_name, 17); ?>
                            </div>
                            <label class="sw-switch">
                                <input type="checkbox" class="sw-module-toggle" data-module="<?php echo esc_attr($id); ?>" <?php checked($is_active); ?> />
                                <span class="sw-slider"></span>
                            </label>
                        </div>
                        <h3><?php echo esc_html($module->get_title()); ?></h3>
                        <p><?php echo esc_html($module->get_description()); ?></p>
                        <div class="sw-module-footer">
                            <span class="sw-tag-pill"><?php echo esc_html($module->get_category()); ?></span>
                            <span class="sw-badge-status <?php echo $is_active ? 'on' : 'off'; ?>">
                                <?php echo $is_active ? __('Enabled', 'seo-world') : __('Disabled', 'seo-world'); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
