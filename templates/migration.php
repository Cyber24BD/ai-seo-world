<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;
use SeoWorld\Modules\Migration\MigrationEngine;

$engine  = MigrationEngine::instance();
$summary = $engine->get_detection_summary();

$yoast     = $summary['yoast'] ?? ['installed' => false, 'active' => false, 'posts_count' => 0, 'redirects_count' => 0, 'has_settings' => false];
$rankmath  = $summary['rankmath'] ?? ['installed' => false, 'active' => false, 'posts_count' => 0, 'redirects_count' => 0, 'has_settings' => false];
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('1-Click SEO Migration Wizard', 'seo-world'); ?></h1>
            <p><?php _e('Seamlessly transfer metadata, focus keywords, 301 redirects, and webmaster verification from Yoast SEO or Rank Math.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- HERO CARD (20px radius, black-gray gradient) -->
    <div class="sw-hero-card">
        <div class="sw-hero-content">
            <div class="sw-hero-badge">
                <span class="sw-live-dot" style="background:#22c55e;"></span>
                <span><?php _e('Zero Data Loss Guarantee • Non-Destructive', 'seo-world'); ?></span>
            </div>
            <h2 style="font-size: 26px; font-weight: 700; margin: 0 0 10px 0; letter-spacing: -0.02em; color:#fff;">
                <?php _e('Switch to AI-Native SEO Without Losing Rankings', 'seo-world'); ?>
            </h2>
            <p style="color: #a1a1aa; font-size: 14px; line-height: 1.6; margin: 0 0 20px 0;">
                <?php _e('Migrate all historical SEO work directly into SEO World AI. Our batch processing engine safely transfers thousands of posts, complex redirections, and social tags without server timeouts.', 'seo-world'); ?>
            </p>
        </div>
    </div>

    <!-- MIGRATION SOURCES GRID (16px cards) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px;">
        
        <!-- YOAST SEO CARD -->
        <div class="sw-card-panel" id="sw-migration-card-yoast">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('download', 18); ?>
                    </div>
                    <div>
                        <h2>Yoast SEO / Premium</h2>
                        <p><?php _e('Titles, descriptions, focus keywords, redirects & settings.', 'seo-world'); ?></p>
                    </div>
                </div>
                <div>
                    <?php if ($yoast['installed']): ?>
                        <span class="sw-badge-active" style="background:#09090b; color:#fff; border:1px solid #27272a; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                            <span class="sw-live-dot" style="background:#22c55e; display:inline-block; margin-right:5px;"></span>
                            <?php _e('Detected in DB', 'seo-world'); ?>
                        </span>
                    <?php else: ?>
                        <span style="background:#f4f4f5; color:#71717a; border:1px solid #e4e4e7; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                            <?php _e('Not Found', 'seo-world'); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <!-- Stats Row (12px cards) -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px;">
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo esc_html(number_format_i18n($yoast['posts_count'])); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Posts with Meta', 'seo-world'); ?></span>
                    </div>
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo esc_html(number_format_i18n($yoast['redirects_count'])); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Redirects', 'seo-world'); ?></span>
                    </div>
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo $yoast['has_settings'] ? __('Found', 'seo-world') : __('None', 'seo-world'); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Webmaster Keys', 'seo-world'); ?></span>
                    </div>
                </div>

                <!-- Scope Options -->
                <div style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:10px; padding:14px; margin-bottom: 20px;">
                    <strong style="display:block; font-size:13px; margin-bottom:10px; color:#09090b;"><?php _e('Data to Import:', 'seo-world'); ?></strong>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_yoast_scope_posts" checked />
                        <span><?php _e('SEO Titles, Descriptions, Focus Keywords & Social Tags', 'seo-world'); ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_yoast_scope_redirects" checked />
                        <span><?php _e('301/302 Redirect Rules (Yoast Premium & Options)', 'seo-world'); ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_yoast_scope_settings" checked />
                        <span><?php _e('Google, Bing, Yandex, Baidu Verification Keys', 'seo-world'); ?></span>
                    </label>
                    <hr style="border:none; border-top:1px solid #e4e4e7; margin:10px 0;" />
                    <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; color:#52525b; cursor:pointer;">
                        <input type="checkbox" id="sw_yoast_safe_mode" checked />
                        <span><strong><?php _e('Safe Mode:', 'seo-world'); ?></strong> <?php _e('Do not overwrite existing SEO World metadata', 'seo-world'); ?></span>
                    </label>
                </div>

                <button type="button" class="sw-btn-primary sw-start-migration-btn" data-source="yoast" data-total-posts="<?php echo (int) $yoast['posts_count']; ?>" style="width:100%; justify-content:center; padding:12px;">
                    <?php echo Icons::get('refresh', 16); ?>
                    <span><?php _e('Start Yoast SEO Migration', 'seo-world'); ?></span>
                </button>
            </div>
        </div>

        <!-- RANK MATH CARD -->
        <div class="sw-card-panel" id="sw-migration-card-rankmath">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('download', 18); ?>
                    </div>
                    <div>
                        <h2>Rank Math / PRO</h2>
                        <p><?php _e('Titles, multi-keywords, robots, redirects & verification.', 'seo-world'); ?></p>
                    </div>
                </div>
                <div>
                    <?php if ($rankmath['installed']): ?>
                        <span class="sw-badge-active" style="background:#09090b; color:#fff; border:1px solid #27272a; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                            <span class="sw-live-dot" style="background:#22c55e; display:inline-block; margin-right:5px;"></span>
                            <?php _e('Detected in DB', 'seo-world'); ?>
                        </span>
                    <?php else: ?>
                        <span style="background:#f4f4f5; color:#71717a; border:1px solid #e4e4e7; padding:4px 10px; border-radius:5px; font-size:11px; font-weight:600;">
                            <?php _e('Not Found', 'seo-world'); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <!-- Stats Row (12px cards) -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px;">
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo esc_html(number_format_i18n($rankmath['posts_count'])); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Posts with Meta', 'seo-world'); ?></span>
                    </div>
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo esc_html(number_format_i18n($rankmath['redirects_count'])); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Redirects', 'seo-world'); ?></span>
                    </div>
                    <div style="background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:12px; text-align:center;">
                        <span style="display:block; font-size:20px; font-weight:700; color:#09090b;"><?php echo $rankmath['has_settings'] ? __('Found', 'seo-world') : __('None', 'seo-world'); ?></span>
                        <span style="font-size:11.5px; color:#71717a;"><?php _e('Webmaster Keys', 'seo-world'); ?></span>
                    </div>
                </div>

                <!-- Scope Options -->
                <div style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:10px; padding:14px; margin-bottom: 20px;">
                    <strong style="display:block; font-size:13px; margin-bottom:10px; color:#09090b;"><?php _e('Data to Import:', 'seo-world'); ?></strong>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_rankmath_scope_posts" checked />
                        <span><?php _e('Meta Titles, Descriptions & Multi-Focus Keywords (Primary + Secondary)', 'seo-world'); ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_rankmath_scope_redirects" checked />
                        <span><?php _e('301/302 Redirection Table (Active Rules)', 'seo-world'); ?></span>
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px; cursor:pointer;">
                        <input type="checkbox" id="sw_rankmath_scope_settings" checked />
                        <span><?php _e('Webmaster Verification Codes & Search Console Keys', 'seo-world'); ?></span>
                    </label>
                    <hr style="border:none; border-top:1px solid #e4e4e7; margin:10px 0;" />
                    <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; color:#52525b; cursor:pointer;">
                        <input type="checkbox" id="sw_rankmath_safe_mode" checked />
                        <span><strong><?php _e('Safe Mode:', 'seo-world'); ?></strong> <?php _e('Do not overwrite existing SEO World metadata', 'seo-world'); ?></span>
                    </label>
                </div>

                <button type="button" class="sw-btn-primary sw-start-migration-btn" data-source="rankmath" data-total-posts="<?php echo (int) $rankmath['posts_count']; ?>" style="width:100%; justify-content:center; padding:12px;">
                    <?php echo Icons::get('refresh', 16); ?>
                    <span><?php _e('Start Rank Math Migration', 'seo-world'); ?></span>
                </button>
            </div>
        </div>

    </div>

    <!-- LIVE MIGRATION PROGRESS CONSOLE (Hidden by default) -->
    <div id="sw-migration-progress-card" class="sw-card-panel" style="display:none; margin-bottom: 28px;">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('activity', 18); ?>
                </div>
                <div>
                    <h2 id="sw-progress-title"><?php _e('Migration In Progress...', 'seo-world'); ?></h2>
                    <p id="sw-progress-subtitle"><?php _e('Batch processing records safely via REST API...', 'seo-world'); ?></p>
                </div>
            </div>
            <div id="sw-progress-percentage-pill" style="font-size:14px; font-weight:700; color:#09090b; background:#f4f4f5; padding:6px 14px; border-radius:20px; border:1px solid #e4e4e7;">
                0%
            </div>
        </div>

        <div class="sw-card-panel-body">
            <!-- Progress Bar -->
            <div style="background:#f4f4f5; border:1px solid #e4e4e7; border-radius:10px; height:18px; overflow:hidden; margin-bottom:16px; position:relative;">
                <div id="sw-migration-progress-bar" style="background: linear-gradient(90deg, #18181b 0%, #3f3f46 100%); height:100%; width:0%; transition: width 0.3s ease;"></div>
            </div>

            <!-- Terminal Log Container (Monochromatic black box) -->
            <div style="background:#09090b; border:1px solid #27272a; border-radius:12px; padding:16px; margin-bottom:20px; color:#f4f4f5; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size:12.5px; height:240px; overflow-y:auto;" id="sw-migration-log-box">
                <div style="color:#71717a;"><?php _e('[SYSTEM] Initializing migration worker...', 'seo-world'); ?></div>
            </div>

            <!-- Completion Banner (Hidden until done) -->
            <div id="sw-migration-success-box" style="display:none; background:#fafafa; border:1px solid #e4e4e7; border-radius:12px; padding:20px; text-align:center;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:44px; height:44px; background:#09090b; color:#fff; border-radius:50%; margin-bottom:12px;">
                    <?php echo Icons::get('check', 22); ?>
                </div>
                <h3 style="font-size:18px; font-weight:700; color:#09090b; margin:0 0 6px 0;"><?php _e('Migration Completed Successfully!', 'seo-world'); ?></h3>
                <p style="font-size:13.5px; color:#52525b; margin:0 0 18px 0;"><?php _e('All selected metadata, redirects, and verification codes have been imported into SEO World AI.', 'seo-world'); ?></p>
                <div style="display:flex; justify-content:center; gap:12px;">
                    <button type="button" class="sw-btn-secondary" id="sw-btn-deactivate-legacy" style="padding:10px 20px;">
                        <?php echo Icons::get('shield-check', 16); ?>
                        <span id="sw-deactivate-text"><?php _e('Deactivate Legacy Plugin', 'seo-world'); ?></span>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world')); ?>" class="sw-btn-primary" style="padding:10px 20px; text-decoration:none;">
                        <?php echo Icons::get('gauge', 16); ?>
                        <span><?php _e('Go to SEO Dashboard', 'seo-world'); ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
