<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\Admin\Icons;

$opts = Options::get();
$sitemap_index_url = home_url('/sitemap_index.xml');
$post_types = get_post_types(['public' => true], 'objects');
$taxonomies = get_taxonomies(['public' => true], 'objects');
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('XML Sitemaps Engine', 'seo-world'); ?></h1>
            <p><?php _e('Dynamic XML sitemaps to accelerate Google indexation and crawl efficiency.', 'seo-world'); ?></p>
        </div>
    </div>

    <!-- Active Sitemap Index Card (16px radius) -->
    <div class="sw-card-panel" style="margin-bottom: 24px;">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('sitemap', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Active XML Sitemap Index', 'seo-world'); ?></h2>
                    <p><?php _e('Google & Bing compliant sitemap generated on-the-fly.', 'seo-world'); ?></p>
                </div>
            </div>
            <a href="<?php echo esc_url($sitemap_index_url); ?>" target="_blank" class="sw-btn-black">
                <span><?php _e('View Sitemap', 'seo-world'); ?></span>
                <?php echo Icons::get('arrow-up-right', 13); ?>
            </a>
        </div>
        <div class="sw-card-panel-body" style="background:#fafafa;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <span style="font-size:12px; font-weight:600; text-transform:uppercase; color:#71717a;"><?php _e('Root Endpoint', 'seo-world'); ?></span>
                    <p style="margin:4px 0 0 0; font-size:15px; font-family:monospace; font-weight:600; color:#09090b;"><?php echo esc_html($sitemap_index_url); ?></p>
                </div>
                <span class="sw-tag-pill" style="background:#ffffff; color:#09090b; border-color:#d4d4d8; font-weight:600;"><?php _e('Dynamic & XSL Styled', 'seo-world'); ?></span>
            </div>
        </div>
    </div>

    <!-- Sitemaps Settings (16px radius) -->
    <form method="post" action="" class="sw-settings-form">
        <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>

        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('settings', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Sitemap Contents & Taxonomies', 'seo-world'); ?></h2>
                        <p><?php _e('Select which post types and taxonomies to include in your sitemap index.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label><?php _e('Include Post Types', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <?php 
                        $selected_pts = $opts['sitemap_post_types'] ?? ['post', 'page'];
                        foreach ($post_types as $pt_name => $pt_obj): 
                        ?>
                            <label style="display:block; margin-bottom:8px; font-size:13.5px; color:#18181b;">
                                <input type="checkbox" name="seo_world[sitemap_post_types][]" value="<?php echo esc_attr($pt_name); ?>" <?php checked(in_array($pt_name, $selected_pts, true)); ?> />
                                <strong><?php echo esc_html($pt_obj->labels->name); ?></strong> (<code><?php echo esc_html($pt_name); ?>-sitemap.xml</code>)
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label><?php _e('Include Taxonomies', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <?php 
                        $selected_taxes = $opts['sitemap_taxonomies'] ?? ['category'];
                        foreach ($taxonomies as $tax_name => $tax_obj): 
                        ?>
                            <label style="display:block; margin-bottom:8px; font-size:13.5px; color:#18181b;">
                                <input type="checkbox" name="seo_world[sitemap_taxonomies][]" value="<?php echo esc_attr($tax_name); ?>" <?php checked(in_array($tax_name, $selected_taxes, true)); ?> />
                                <strong><?php echo esc_html($tax_obj->labels->name); ?></strong> (<code><?php echo esc_html($tax_name); ?>-sitemap.xml</code>)
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="sitemap_items_per_page"><?php _e('Entries Per Sitemap', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[sitemap_items_per_page]" id="sitemap_items_per_page" value="<?php echo esc_attr($opts['sitemap_items_per_page']); ?>" style="width: 120px;" min="100" max="50000" />
                        <p class="description"><?php _e('Default is 1,000 entries. Automatically chunks if content exceeds this count.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row" style="margin-bottom:0;">
                    <label><?php _e('Google Images', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <label style="font-size:13.5px; color:#18181b;">
                            <input type="checkbox" name="seo_world[sitemap_include_images]" value="1" <?php checked($opts['sitemap_include_images'], 1); ?> />
                            <?php _e('Include featured images inside sitemaps for Google Image Search discovery.', 'seo-world'); ?>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <p class="submit" style="margin-top: 10px;">
            <button type="submit" class="sw-btn-primary" style="padding: 11px 24px;">
                <?php echo Icons::get('check', 16); ?>
                <span><?php _e('Save Sitemap Settings', 'seo-world'); ?></span>
            </button>
        </p>
    </form>
</div>
