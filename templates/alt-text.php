<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;
use SeoWorld\Modules\Media\AltTextManager;

$limit         = max(1, min(500, (int) \SeoWorld\Core\Options::get('alt_text_audit_limit', 100)));
$missing_ids   = AltTextManager::get_missing_alt_ids($limit);
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Image Alt Text', 'seo-world'); ?></h1>
            <p><?php _e('Find images missing alt text and generate accessible, descriptive alt text with AI.', 'seo-world'); ?></p>
        </div>
    </div>

    <div id="sw-alt-notice" class="sw-bulk-notice" role="status" aria-live="polite"></div>

    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('search', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Missing Alt Text', 'seo-world'); ?></h2>
                    <p>
                        <?php
                        printf(
                            esc_html__('%d image(s) listed (newest first, capped at %d).', 'seo-world'),
                            count($missing_ids),
                            $limit
                        );
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="sw-card-panel-body" style="padding:0;">
            <div class="sw-table-wrapper">
                <table class="sw-clean-table">
                    <thead>
                        <tr>
                            <th style="width:72px;"><?php _e('Image', 'seo-world'); ?></th>
                            <th style="min-width:180px;"><?php _e('Attachment', 'seo-world'); ?></th>
                            <th style="min-width:300px;"><?php _e('Alt Text', 'seo-world'); ?></th>
                            <th style="width:220px;"><?php _e('Actions', 'seo-world'); ?></th>
                            <th style="width:160px;"><?php _e('Status', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($missing_ids)): ?>
                            <tr>
                                <td colspan="5" style="padding:24px; text-align:center; color:#71717a;">
                                    <?php _e('Every image has alt text. Nice work!', 'seo-world'); ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($missing_ids as $attachment_id): ?>
                                <?php
                                $attachment = get_post($attachment_id);
                                if (!$attachment) {
                                    continue;
                                }
                                ?>
                                <tr class="sw-alt-row" data-attachment-id="<?php echo esc_attr($attachment_id); ?>">
                                    <td>
                                        <?php echo wp_get_attachment_image($attachment_id, 'thumbnail', true, ['style' => 'width:56px;height:56px;object-fit:cover;border-radius:4px;']); ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url(get_edit_post_link($attachment_id)); ?>"><strong><?php echo esc_html(get_the_title($attachment_id)); ?></strong></a>
                                        <div class="sw-bulk-meta">#<?php echo esc_html($attachment_id); ?> &middot; <?php echo esc_html(get_post_mime_type($attachment_id)); ?></div>
                                    </td>
                                    <td>
                                        <input type="text" class="sw-alt-text-input" value="" maxlength="300" placeholder="<?php esc_attr_e('Describe the image...', 'seo-world'); ?>" />
                                    </td>
                                    <td>
                                        <button type="button" class="button sw-alt-generate-btn"><?php _e('Generate with AI', 'seo-world'); ?></button>
                                        <button type="button" class="button sw-alt-save-btn"><?php _e('Save', 'seo-world'); ?></button>
                                    </td>
                                    <td>
                                        <span class="sw-alt-status" role="status" aria-live="polite"></span>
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
