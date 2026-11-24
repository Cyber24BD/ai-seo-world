<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;

$icon_map = [
    'meta'              => 'search',
    'content_analyzer'  => 'gauge',
    'schema'            => 'code',
    'sitemap'           => 'sitemap',
    'redirection'       => 'git-fork',
    'internal_linking'  => 'link',
    'instant_indexing'  => 'zap',
    'tools'             => 'wrench',
    'migration'         => 'refresh',
    'analytics'         => 'activity',
];
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('SEO Modules Manager', 'seo-world'); ?></h1>
            <p><?php _e('Modular architecture. Enable or disable individual SEO engines with zero performance overhead.', 'seo-world'); ?></p>
        </div>
    </div>

    <div class="sw-modules-grid" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
        <?php foreach ($modules as $id => $module): 
            $is_active = !empty($active_modules[$id]);
            $icon_name = $icon_map[$id] ?? 'sparkles';
        ?>
            <div class="sw-module-card <?php echo $is_active ? 'active' : 'inactive'; ?>" id="card-module-<?php echo esc_attr($id); ?>" style="padding: 24px; border-radius: 14px;">
                <div class="sw-module-top">
                    <div class="sw-module-icon-badge" style="width: 40px; height: 40px;">
                        <?php echo Icons::get($icon_name, 20); ?>
                    </div>
                    <label class="sw-switch">
                        <input type="checkbox" class="sw-module-toggle" data-module="<?php echo esc_attr($id); ?>" <?php checked($is_active); ?> />
                        <span class="sw-slider"></span>
                    </label>
                </div>
                <h3 style="font-size: 16px;"><?php echo esc_html($module->get_title()); ?></h3>
                <p style="font-size: 13.5px; line-height: 1.55;"><?php echo esc_html($module->get_description()); ?></p>
                <div class="sw-module-footer">
                    <span class="sw-tag-pill"><?php echo esc_html($module->get_category()); ?></span>
                    <span class="sw-badge-status <?php echo $is_active ? 'on' : 'off'; ?>" style="font-weight: 700;">
                        <?php echo $is_active ? __('● Enabled', 'seo-world') : __('○ Disabled', 'seo-world'); ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
