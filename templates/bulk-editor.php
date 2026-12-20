<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Admin\Icons;

$posts  = isset($posts) && is_array($posts) ? $posts : [];
$query  = isset($query) ? $query : null;
$paged  = isset($paged) ? (int) $paged : 1;
$search = isset($search) ? (string) $search : '';
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('Bulk SEO Editor', 'seo-world'); ?></h1>
            <p><?php _e('Edit SEO titles, meta descriptions and focus keywords for up to 50 posts per page, or generate them in bulk with AI.', 'seo-world'); ?></p>
        </div>
    </div>

    <div id="sw-bulk-notice" class="sw-bulk-notice" role="status" aria-live="polite"></div>

    <div class="sw-card-panel">
        <div class="sw-card-panel-header">
            <div class="sw-panel-title-group">
                <div class="sw-panel-icon-circle">
                    <?php echo Icons::get('layers', 18); ?>
                </div>
                <div>
                    <h2><?php _e('Posts & Pages', 'seo-world'); ?></h2>
                    <p><?php printf(esc_html__('Showing page %1$d of %2$d.', 'seo-world'), $paged, max(1, (int) ($query ? $query->max_num_pages : 1))); ?></p>
                </div>
            </div>

            <div class="sw-bulk-toolbar">
                <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="sw-bulk-search">
                    <input type="hidden" name="page" value="seo-world-bulk" />
                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Search posts...', 'seo-world'); ?>" />
                    <button type="submit" class="button"><?php _e('Search', 'seo-world'); ?></button>
                </form>

                <div class="sw-bulk-actions">
                    <button type="button" class="button button-primary sw-btn-primary" id="sw-bulk-save">
                        <?php _e('Save Selected', 'seo-world'); ?>
                    </button>
                    <select id="sw-bulk-generate-fields" aria-label="<?php esc_attr_e('Fields to generate', 'seo-world'); ?>">
                        <option value="both"><?php _e('Titles + Descriptions', 'seo-world'); ?></option>
                        <option value="titles"><?php _e('Titles Only', 'seo-world'); ?></option>
                        <option value="descriptions"><?php _e('Descriptions Only', 'seo-world'); ?></option>
                    </select>
                    <button type="button" class="button sw-btn-secondary" id="sw-bulk-generate">
                        <?php _e('Generate with AI', 'seo-world'); ?>
                    </button>
                </div>
            </div>
        </div>

        <div class="sw-card-panel-body" style="padding:0;">
            <div class="sw-table-wrapper">
                <table class="sw-clean-table sw-bulk-table">
                    <thead>
                        <tr>
                            <th style="width:28px;"><input type="checkbox" id="sw-bulk-select-all" aria-label="<?php esc_attr_e('Select all posts', 'seo-world'); ?>" /></th>
                            <th style="min-width:180px;"><?php _e('Post', 'seo-world'); ?></th>
                            <th style="min-width:190px;"><?php _e('SEO Title', 'seo-world'); ?></th>
                            <th style="min-width:220px;"><?php _e('Meta Description', 'seo-world'); ?></th>
                            <th style="min-width:140px;"><?php _e('Focus Keyword', 'seo-world'); ?></th>
                            <th style="width:90px;"><?php _e('Score', 'seo-world'); ?></th>
                            <th style="width:110px;"><?php _e('Status', 'seo-world'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($posts)): ?>
                            <tr>
                                <td colspan="7" style="padding:24px; text-align:center; color:#71717a;">
                                    <?php _e('No posts found.', 'seo-world'); ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($posts as $post): ?>
                                <?php
                                $post_id  = (int) $post->ID;
                                $title    = (string) get_post_meta($post_id, '_seo_world_title', true);
                                $desc     = (string) get_post_meta($post_id, '_seo_world_description', true);
                                $keyword  = (string) get_post_meta($post_id, '_seo_world_focus_keyword', true);
                                $score    = (int) get_post_meta($post_id, '_seo_world_score', true);
                                $badge    = $score >= 80 ? 'sw-score-good' : ($score >= 50 ? 'sw-score-ok' : 'sw-score-bad');
                                $status   = $score >= 80 ? __('Optimized', 'seo-world') : ($score >= 50 ? __('Needs Work', 'seo-world') : ($score > 0 ? __('Poor', 'seo-world') : __('Not Analyzed', 'seo-world')));
                                ?>
                                <tr data-post-id="<?php echo esc_attr($post_id); ?>">
                                    <td>
                                        <input type="checkbox" class="sw-bulk-check" value="<?php echo esc_attr($post_id); ?>" aria-label="<?php echo esc_attr(sprintf(__('Select %s', 'seo-world'), $post->post_title)); ?>" />
                                    </td>
                                    <td>
                                        <a href="<?php echo esc_url(get_edit_post_link($post_id)); ?>"><strong><?php echo esc_html(get_the_title($post_id)); ?></strong></a>
                                        <div class="sw-bulk-meta">
                                            #<?php echo esc_html($post_id); ?> &middot; <?php echo esc_html(get_post_type_object($post->post_type)->labels->singular_name ?? $post->post_type); ?> &middot; <?php echo esc_html($post->post_status); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="sw-bulk-input sw-bulk-title" data-post-id="<?php echo esc_attr($post_id); ?>" maxlength="120" value="<?php echo esc_attr($title); ?>" />
                                    </td>
                                    <td>
                                        <textarea rows="2" class="sw-bulk-input sw-bulk-description" data-post-id="<?php echo esc_attr($post_id); ?>" maxlength="320"><?php echo esc_textarea($desc); ?></textarea>
                                    </td>
                                    <td>
                                        <input type="text" class="sw-bulk-input sw-bulk-keyword" data-post-id="<?php echo esc_attr($post_id); ?>" maxlength="120" value="<?php echo esc_attr($keyword); ?>" />
                                    </td>
                                    <td>
                                        <span class="sw-admin-score-badge sw-bulk-score <?php echo esc_attr($badge); ?>"><strong><?php echo $score > 0 ? esc_html($score) : '--'; ?></strong>/100</span>
                                    </td>
                                    <td>
                                        <span class="sw-bulk-row-status"><?php echo esc_html($status); ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($query && $query->max_num_pages > 1): ?>
        <?php
        $base_args = ['page' => 'seo-world-bulk'];
        if ($search !== '') {
            $base_args['s'] = rawurlencode($search);
        }
        $pagination = paginate_links([
            'base'      => add_query_arg($base_args, admin_url('admin.php')) . '&paged=%#%',
            'format'    => '',
            'current'   => $paged,
            'total'     => (int) $query->max_num_pages,
            'prev_text' => '&laquo;',
            'next_text' => '&raquo;',
        ]);
        ?>
        <?php if ($pagination): ?>
            <div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post($pagination); ?></div></div>
        <?php endif; ?>
    <?php endif; ?>
</div>
