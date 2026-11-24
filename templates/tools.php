<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\Modules\Tools\Htaccess;
use SeoWorld\Admin\Icons;

$opts = Options::get();
$custom_robots = $opts['custom_robots_txt'] ?? '';
$robots_live_url = home_url('/robots.txt');
$htaccess_content = Htaccess::get_content();
$htaccess_writable = Htaccess::is_writable();
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Webmaster Tools & Directive Editors', 'seo-world'); ?></h1>
            <p><?php _e('Manage virtual robots.txt directives and inspect server rewrite rules.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- 1-Click Migration Wizard Shortcut (16px radius) -->
    <div class="sw-card-panel" style="margin-bottom: 24px; background: linear-gradient(180deg, #ffffff 0%, #fafafa 100%);">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('refresh', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Import & SEO Migration Wizard', 'seo-world'); ?></h2>
                    <p><?php _e('Transfer all metadata, focus keywords, 301 redirects, and webmaster verification from Yoast SEO or Rank Math.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url(admin_url('admin.php?page=seo-world-migration')); ?>" class="sw-btn-primary">
                <span><?php _e('Launch Migration Wizard', 'seo-world'); ?></span>
                <?php echo Icons::get('arrow-right', 14); ?>
            </a>
        </div>
    </div>

    <form method="post" action="" class="sw-settings-form">
        <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>

        <!-- Robots.txt Editor (16px radius) -->
        <div class="sw-card-panel" style="margin-bottom: 24px;">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('wrench', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Robots.txt Directive Editor', 'seo-world'); ?></h2>
                        <p><?php _e('Crawl instructions for Googlebot, Bingbot, and other spiders.', 'seo-world'); ?></p>
                    </div>
                </div>
                <a href="<?php echo esc_url($robots_live_url); ?>" target="_blank" class="sw-btn-secondary">
                    <span><?php _e('View Live robots.txt', 'seo-world'); ?></span>
                    <?php echo Icons::get('arrow-up-right', 13); ?>
                </a>
            </div>

            <div class="sw-card-panel-body">
                <textarea name="seo_world_custom_robots" rows="8" class="large-text" placeholder="User-agent: *&#10;Disallow: /wp-admin/&#10;Allow: /wp-admin/admin-ajax.php" style="font-family:monospace; font-size:13px;"><?php echo esc_textarea($custom_robots); ?></textarea>
                <p class="description" style="margin-top:8px;"><?php _e('Leave empty to use SEO World AI’s intelligent defaults. The XML sitemap URL is appended automatically.', 'seo-world'); ?></p>
            </div>
        </div>

        <!-- .htaccess Viewer (16px radius) -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('terminal', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('.htaccess File Inspector', 'seo-world'); ?></h2>
                        <p><?php _e('View server rewrite rules and Apache directives.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <?php if (!$htaccess_writable): ?>
                    <div style="background:#fef2f2; border:1px solid #fee2e2; border-radius:6px; padding:10px 14px; margin-bottom:14px; font-size:13px; color:#991b1b;">
                        <?php _e('Notice: Your .htaccess file is read-only or not writable by the web server.', 'seo-world'); ?>
                    </div>
                <?php endif; ?>
                <textarea readonly rows="8" class="large-text" style="background:#f4f4f5; color:#18181b; font-family:monospace; font-size:12.5px;"><?php echo esc_textarea($htaccess_content); ?></textarea>
            </div>
        </div>

        <p class="submit" style="margin-top: 10px;">
            <button type="submit" class="sw-btn-primary" style="padding: 11px 24px;">
                <?php echo Icons::get('check', 16); ?>
                <span><?php _e('Save Tools Configuration', 'seo-world'); ?></span>
            </button>
        </p>
    </form>
</div>
