<?php
namespace SeoWorld\Modules\Meta;

use SeoWorld\Core\Options;
use SeoWorld\Admin\Icons;
use SeoWorld\Modules\Schema\SchemaFields;
use SeoWorld\Modules\Schema\SchemaTypes;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders and handles the SEO World AI Meta Box in post/page editors.
 */
class MetaBox {
    const NONCE_ACTION = 'seo_world_save_metabox';
    const NONCE_NAME = 'seo_world_metabox_nonce';

    public static function init() {
        add_action('add_meta_boxes', [__CLASS__, 'register_metabox'], 10, 2);
        add_action('save_post', [__CLASS__, 'save_meta'], 10, 2);
    }

    public static function register_metabox($post_type = '', $post = null) {
        $allowed_post_types = array_unique(array_merge(['post', 'page'], get_post_types(['public' => true])));

        if (empty($post_type)) {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            $post_type = $screen ? $screen->post_type : (isset($_GET['post_type']) ? sanitize_text_field($_GET['post_type']) : 'post');
        }

        if (!in_array($post_type, $allowed_post_types, true)) {
            return;
        }

        add_meta_box(
            'seo_world_metabox',
            __('SEO World AI — Content Optimizer & Meta Suite', 'seo-world'),
            [__CLASS__, 'render_metabox'],
            $post_type,
            'normal',
            'high',
            [
                '__block_editor_compatible_meta_box' => true,
                '__back_compat_meta_box' => false,
            ]
        );
    }

    public static function render_metabox($post) {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        // Retrieve existing values
        $title          = get_post_meta($post->ID, '_seo_world_title', true);
        $description    = get_post_meta($post->ID, '_seo_world_description', true);
        $focus_keyword  = get_post_meta($post->ID, '_seo_world_focus_keyword', true);
        $secondary_kws  = get_post_meta($post->ID, '_seo_world_secondary_keywords', true);
        $search_intent  = get_post_meta($post->ID, '_seo_world_search_intent', true);
        $canonical      = get_post_meta($post->ID, '_seo_world_canonical', true);
        $noindex        = get_post_meta($post->ID, '_seo_world_noindex', true);
        $nofollow       = get_post_meta($post->ID, '_seo_world_nofollow', true);
        $schema_type    = get_post_meta($post->ID, '_seo_world_schema_type', true);
        if (empty($schema_type) || !SchemaTypes::is_supported($schema_type)) {
            $schema_type = Options::get('schema_type_default', 'Article');
        }
        if (!SchemaTypes::is_supported($schema_type)) {
            $schema_type = 'Article';
        }
        $og_title       = get_post_meta($post->ID, '_seo_world_og_title', true);
        $og_desc        = get_post_meta($post->ID, '_seo_world_og_desc', true);
        $og_image       = get_post_meta($post->ID, '_seo_world_og_image', true);
        $score          = (int) get_post_meta($post->ID, '_seo_world_score', true);

        // Fallbacks for display
        $display_title = !empty($title) ? $title : get_the_title($post->ID);
        $display_desc  = !empty($description) ? $description : wp_trim_words(wp_strip_all_tags($post->post_content), 25, '...');
        $permalink     = get_permalink($post->ID);
        $site_name     = get_bloginfo('name');
        ?>
        <div class="sw-metabox-wrapper" id="seo-world-app" data-post-id="<?php echo esc_attr($post->ID); ?>">
            <!-- Top Header Bar with Live 0-100 Score -->
            <div class="sw-mb-header">
                <div class="sw-brand-tag">
                    <span class="sw-logo-badge">SEO World <strong>AI</strong></span>
                </div>
                <div class="sw-score-widget">
                    <div class="sw-score-circle" id="sw-overall-score" data-score="<?php echo esc_attr($score); ?>">
                        <span class="sw-score-number"><?php echo esc_html($score > 0 ? $score : '--'); ?></span>
                        <span class="sw-score-total">/100</span>
                    </div>
                    <div class="sw-score-text">
                        <span class="sw-score-label" id="sw-score-status"><?php echo $score >= 80 ? __('Great SEO', 'seo-world') : ($score >= 50 ? __('Needs Work', 'seo-world') : __('Poor SEO', 'seo-world')); ?></span>
                        <span class="sw-score-sub"><?php _e('Real-time Algorithmic & AI Engine', 'seo-world'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation (Monochrome) -->
            <div class="sw-tabs-nav">
                <button type="button" class="sw-tab-btn active" data-tab="general">
                    <?php echo Icons::get('search', 15); ?>
                    <span><?php _e('General & SERP', 'seo-world'); ?></span>
                </button>
                <button type="button" class="sw-tab-btn" data-tab="ai-optimizer">
                    <?php echo Icons::get('sparkles', 15); ?>
                    <span><?php _e('AI Optimizer & Fixes', 'seo-world'); ?></span>
                </button>
                <button type="button" class="sw-tab-btn" data-tab="social">
                    <?php echo Icons::get('link', 15); ?>
                    <span><?php _e('Social Preview', 'seo-world'); ?></span>
                </button>
                <button type="button" class="sw-tab-btn" data-tab="schema">
                    <?php echo Icons::get('code', 15); ?>
                    <span><?php _e('AI Schema', 'seo-world'); ?></span>
                </button>
                <button type="button" class="sw-tab-btn" data-tab="advanced">
                    <?php echo Icons::get('settings', 15); ?>
                    <span><?php _e('Advanced', 'seo-world'); ?></span>
                </button>
            </div>

            <!-- TAB 1: General & SERP -->
            <div class="sw-tab-content active" id="sw-tab-general">
                <!-- Multi-Focus Keyword Suite & Search Intent -->
                <div class="sw-form-group">
                    <div class="sw-label-bar">
                        <label for="sw_focus_keyword">
                            <?php _e('Primary Focus Keyword', 'seo-world'); ?>
                            <span class="sw-badge-ai"><?php _e('Target 1', 'seo-world'); ?></span>
                        </label>
                        <div class="sw-intent-badge-wrap" id="sw-intent-container" style="<?php echo empty($search_intent) ? 'display:none;' : ''; ?>">
                            <span style="font-size:11px; text-transform:uppercase; color:#71717a; font-weight:600; margin-right:4px;"><?php _e('Search Intent:', 'seo-world'); ?></span>
                            <span class="sw-tag-pill" id="sw-intent-badge" style="background:#09090b; color:#ffffff; font-weight:700;"><?php echo esc_html($search_intent ?: 'Informational'); ?></span>
                        </div>
                    </div>
                    <div class="sw-input-with-action">
                        <input type="text" id="sw_focus_keyword" name="_seo_world_focus_keyword" value="<?php echo esc_attr($focus_keyword); ?>" placeholder="<?php esc_attr_e('e.g. best wordpress seo plugin', 'seo-world'); ?>" />
                        <button type="button" class="sw-btn sw-btn-secondary" id="sw-btn-ai-keywords">
                            <?php echo Icons::get('sparkles', 14); ?>
                            <span><?php _e('Extract 5 AI Keywords & Intent', 'seo-world'); ?></span>
                        </button>
                    </div>
                    <p class="sw-help-text"><?php _e('Primary search query you want this page to rank #1 on Google.', 'seo-world'); ?></p>
                </div>

                <!-- Secondary Keywords (Up to 4) -->
                <div class="sw-form-group" style="background:#fafafa; border:1px solid #e4e4e7; border-radius:10px; padding:14px;">
                    <label for="sw_secondary_keywords" style="display:flex; justify-content:space-between; align-items:center;">
                        <span><?php _e('Secondary Keywords (Up to 4 LSI & Topical Terms)', 'seo-world'); ?></span>
                        <span style="font-size:11px; color:#71717a;"><?php _e('Comma separated', 'seo-world'); ?></span>
                    </label>
                    <input type="text" id="sw_secondary_keywords" name="_seo_world_secondary_keywords" value="<?php echo esc_attr($secondary_kws); ?>" placeholder="keyword 2, keyword 3, keyword 4, keyword 5" style="width:100%;" />
                    <div id="sw-secondary-kws-pills" style="display:flex; flex-wrap:wrap; gap:6px; margin-top:8px;"></div>
                </div>

                <!-- Google SERP Live Simulation -->
                <div class="sw-serp-preview-box">
                    <div class="sw-serp-header">
                        <span class="sw-serp-label"><?php _e('Google Search Snippet Preview', 'seo-world'); ?></span>
                        <div class="sw-serp-toggle">
                            <button type="button" class="sw-serp-mode active" data-mode="desktop"><?php _e('Desktop', 'seo-world'); ?></button>
                            <button type="button" class="sw-serp-mode" data-mode="mobile"><?php _e('Mobile', 'seo-world'); ?></button>
                        </div>
                    </div>
                    <div class="sw-serp-snippet desktop" id="sw-serp-snippet">
                        <div class="sw-serp-source">
                            <span class="sw-serp-favicon"><img src="<?php echo esc_url(get_site_icon_url(16, includes_url('images/w-logo-blue.png'))); ?>" alt="icon" /></span>
                            <div class="sw-serp-breadcrumb">
                                <span class="sw-serp-sitename"><?php echo esc_html($site_name); ?></span>
                                <span class="sw-serp-url" id="sw-serp-url-display"><?php echo esc_url($permalink); ?></span>
                            </div>
                        </div>
                        <h4 class="sw-serp-title" id="sw-serp-title-display"><?php echo esc_html($display_title); ?></h4>
                        <p class="sw-serp-desc" id="sw-serp-desc-display"><?php echo esc_html($display_desc); ?></p>
                    </div>
                </div>

                <!-- SEO Meta Title -->
                <div class="sw-form-group">
                    <div class="sw-label-bar">
                        <label for="sw_title"><?php _e('SEO Meta Title', 'seo-world'); ?></label>
                        <span class="sw-char-counter" id="sw-title-count"><strong id="sw-title-num"><?php echo strlen($title); ?></strong> / 60 chars</span>
                    </div>
                    <div class="sw-input-with-action">
                        <input type="text" id="sw_title" name="_seo_world_title" value="<?php echo esc_attr($title); ?>" placeholder="<?php esc_attr_e('Enter custom SEO title or click Generate AI', 'seo-world'); ?>" />
                        <button type="button" class="sw-btn sw-btn-ai" id="sw-btn-ai-title">
                            <?php echo Icons::get('sparkles', 14); ?>
                            <span><?php _e('AI Generate Titles', 'seo-world'); ?></span>
                        </button>
                    </div>
                    <div class="sw-progress-bar"><div class="sw-progress-fill" id="sw-title-progress"></div></div>
                </div>

                <!-- SEO Meta Description -->
                <div class="sw-form-group">
                    <div class="sw-label-bar">
                        <label for="sw_description"><?php _e('SEO Meta Description', 'seo-world'); ?></label>
                        <span class="sw-char-counter" id="sw-desc-count"><strong id="sw-desc-num"><?php echo strlen($description); ?></strong> / 160 chars</span>
                    </div>
                    <div class="sw-input-with-action">
                        <textarea id="sw_description" name="_seo_world_description" rows="3" placeholder="<?php esc_attr_e('Enter compelling meta description or let AI craft a high-CTR snippet...', 'seo-world'); ?>"><?php echo esc_textarea($description); ?></textarea>
                        <button type="button" class="sw-btn sw-btn-ai" id="sw-btn-ai-desc">
                            <?php echo Icons::get('sparkles', 14); ?>
                            <span><?php _e('AI Generate Description', 'seo-world'); ?></span>
                        </button>
                    </div>
                    <div class="sw-progress-bar"><div class="sw-progress-fill" id="sw-desc-progress"></div></div>
                </div>

                <!-- Live Checklist Section -->
                <div class="sw-checklist-box">
                    <h4 class="sw-check-title">
                        <?php echo Icons::get('shield-check', 16); ?>
                        <span><?php _e('Algorithmic SEO Diagnostics', 'seo-world'); ?></span>
                    </h4>
                    <ul class="sw-checklist" id="sw-checklist-items">
                        <li id="check-kw-title" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Focus Keyword in SEO Title', 'seo-world'); ?></li>
                        <li id="check-kw-desc" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Focus Keyword in Meta Description', 'seo-world'); ?></li>
                        <li id="check-kw-intro" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Focus Keyword in First 10% of Content', 'seo-world'); ?></li>
                        <li id="check-kw-density" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Optimal Keyword Density (0.8% - 2.5%)', 'seo-world'); ?></li>
                        <li id="check-content-len" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Content Length >= 600 words', 'seo-world'); ?></li>
                        <li id="check-headings" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('H2 / H3 Subheadings Present', 'seo-world'); ?></li>
                        <li id="check-links" class="sw-check-item"><span class="sw-check-icon"></span> <?php _e('Internal & External Links Found', 'seo-world'); ?></li>
                    </ul>
                </div>
            </div>

            <!-- TAB 2: AI Optimizer & Fixes -->
            <div class="sw-tab-content" id="sw-tab-ai-optimizer">
                <div class="sw-ai-hero-card">
                    <div class="sw-ai-hero-info">
                        <h3><?php _e('AI One-Click Content Auditor & Fixer', 'seo-world'); ?></h3>
                        <p><?php _e('Our multi-provider LLM analyzes your current draft to find missing semantic entities, generates a high-converting intro rewrite, and crafts exact fixes.', 'seo-world'); ?></p>
                    </div>
                    <button type="button" class="sw-btn-cta" id="sw-btn-run-optimizer">
                        <?php echo Icons::get('sparkles', 15); ?>
                        <span><?php _e('Analyze & Fix with AI', 'seo-world'); ?></span>
                    </button>
                </div>
                <div id="sw-ai-optimization-results" class="sw-ai-results-area" style="display:none;"></div>
            </div>

            <!-- TAB 3: Social Preview (Facebook & Twitter) -->
            <div class="sw-tab-content" id="sw-tab-social">
                <div class="sw-form-group">
                    <label for="sw_og_title"><?php _e('Social Share Title', 'seo-world'); ?></label>
                    <input type="text" id="sw_og_title" name="_seo_world_og_title" value="<?php echo esc_attr($og_title); ?>" placeholder="<?php esc_attr_e('Defaults to SEO Meta Title', 'seo-world'); ?>" />
                </div>
                <div class="sw-form-group">
                    <label for="sw_og_desc"><?php _e('Social Share Description', 'seo-world'); ?></label>
                    <textarea id="sw_og_desc" name="_seo_world_og_desc" rows="2" placeholder="<?php esc_attr_e('Defaults to SEO Meta Description', 'seo-world'); ?>"><?php echo esc_textarea($og_desc); ?></textarea>
                </div>
                <div class="sw-form-group">
                    <label for="sw_og_image"><?php _e('Social Share Image (Facebook / Twitter 1200x630)', 'seo-world'); ?></label>
                    <div class="sw-input-with-action">
                        <input type="text" id="sw_og_image" name="_seo_world_og_image" value="<?php echo esc_url($og_image); ?>" placeholder="https://..." />
                        <button type="button" class="sw-btn sw-btn-secondary" id="sw-btn-upload-og-img"><?php _e('Choose Image', 'seo-world'); ?></button>
                    </div>
                </div>
            </div>

            <!-- TAB 4: AI Schema -->
            <div class="sw-tab-content" id="sw-tab-schema">
                <div class="sw-form-group">
                    <label for="sw_schema_type"><?php _e('Schema.org Structured Type', 'seo-world'); ?></label>
                    <select id="sw_schema_type" name="_seo_world_schema_type">
                        <?php foreach (SchemaTypes::get_grouped() as $group_label => $types): ?>
                            <optgroup label="<?php echo esc_attr($group_label); ?>">
                                <?php foreach ($types as $type_id => $type_spec): ?>
                                    <option value="<?php echo esc_attr($type_id); ?>" <?php selected($schema_type, $type_id); ?>>
                                        <?php echo esc_html($type_spec['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <p class="sw-help-text"><?php _e('Choose the structured data type that best describes this page. Google uses it to power rich results and knowledge panels.', 'seo-world'); ?></p>
                </div>

                <?php $schema_values = SchemaFields::get_values($post->ID); ?>
                <div id="sw-schema-fields" class="sw-schema-fields">
                    <?php foreach (SchemaTypes::get_all() as $type_id => $type_spec):
                        $type_fields = SchemaFields::get_fields_for_type($type_id);
                        if (empty($type_fields)) {
                            continue;
                        }
                        ?>
                        <div class="sw-schema-type-fields" data-schema-type="<?php echo esc_attr($type_id); ?>" style="display:none;">
                            <h4 class="sw-schema-fields-title"><?php echo esc_html($type_spec['label']); ?> <?php _e('Details', 'seo-world'); ?></h4>
                            <?php foreach ($type_fields as $field_key => $field_def):
                                $field_value = isset($schema_values[$field_key]) ? $schema_values[$field_key] : '';
                                self::render_schema_field_input($type_id, $field_key, $field_def, $field_value);
                            endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="sw-schema-preview-section" style="margin-top:20px; border-top:1px solid #e4e4e7; padding-top:20px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                        <div>
                            <h4 style="margin:0 0 4px 0; font-size:15px; font-weight:700;"><?php _e('JSON-LD Preview', 'seo-world'); ?></h4>
                            <p class="sw-help-text" style="margin:0;"><?php _e('Inspect the exact structured data this page outputs. Save the post first to include the latest field values.', 'seo-world'); ?></p>
                        </div>
                        <button type="button" class="sw-btn sw-btn-secondary" id="sw-btn-preview-schema">
                            <?php echo Icons::get('code', 14); ?>
                            <span><?php _e('Preview Schema', 'seo-world'); ?></span>
                        </button>
                    </div>
                    <pre id="sw-schema-preview-output" style="display:none; margin-top:14px; max-height:360px; overflow:auto; background:#09090b; color:#e4e4e7; padding:16px; border-radius:8px; font-size:12px; line-height:1.5;"></pre>
                </div>

                <div class="sw-schema-faq-section" style="margin-top:20px; border-top:1px solid #e4e4e7; padding-top:20px;">
                    <h4 style="margin:0 0 6px 0; font-size:15px; font-weight:700;"><?php _e('AI Automated FAQ Schema Generator', 'seo-world'); ?></h4>
                    <p class="sw-help-text" style="margin-bottom:12px;"><?php _e('Extract user search questions from your content and output Google-valid FAQPage JSON-LD schema.', 'seo-world'); ?></p>
                    <button type="button" class="sw-btn sw-btn-ai" id="sw-btn-generate-faq-schema">
                        <?php echo Icons::get('code', 14); ?>
                        <span><?php _e('Generate AI FAQs & Schema', 'seo-world'); ?></span>
                    </button>
                    <div id="sw-faq-schema-preview" class="sw-faq-items-list" style="margin-top:15px;"></div>
                </div>
            </div>

            <!-- TAB 5: Advanced -->
            <div class="sw-tab-content" id="sw-tab-advanced">
                <div class="sw-form-group">
                    <label for="sw_canonical"><?php _e('Canonical URL', 'seo-world'); ?></label>
                    <input type="url" id="sw_canonical" name="_seo_world_canonical" value="<?php echo esc_url($canonical); ?>" placeholder="<?php echo esc_url($permalink); ?>" />
                    <p class="sw-help-text"><?php _e('Leave blank to use the default permalink.', 'seo-world'); ?></p>
                </div>
                <div class="sw-form-group">
                    <label style="margin-bottom:10px;"><?php _e('Robots Meta Directives', 'seo-world'); ?></label>
                    <label style="display:block; margin-bottom:8px; font-size:13.5px; color:#18181b;">
                        <input type="checkbox" name="_seo_world_noindex" value="1" <?php checked($noindex, 1); ?> />
                        <strong><?php _e('Noindex', 'seo-world'); ?></strong> &mdash; <?php _e('Do not show this post in Google search results.', 'seo-world'); ?>
                    </label>
                    <label style="display:block; font-size:13.5px; color:#18181b;">
                        <input type="checkbox" name="_seo_world_nofollow" value="1" <?php checked($nofollow, 1); ?> />
                        <strong><?php _e('Nofollow', 'seo-world'); ?></strong> &mdash; <?php _e('Do not follow links in this post.', 'seo-world'); ?>
                    </label>
                </div>
            </div>

            <!-- Modal for AI Title / Desc Picker -->
            <div id="sw-ai-modal" class="sw-modal-overlay" style="display:none;">
                <div class="sw-modal-dialog">
                    <div class="sw-modal-header">
                        <h3 id="sw-modal-title"><?php _e('AI Suggestions', 'seo-world'); ?></h3>
                        <button type="button" class="sw-modal-close" id="sw-modal-close-btn">&times;</button>
                    </div>
                    <div class="sw-modal-body" id="sw-modal-body">
                        <div class="sw-spinner-box"><?php _e('AI is thinking...', 'seo-world'); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render a single schema field input.
     *
     * Field names are scoped by schema type so the many groups that share
     * keys such as "name" cannot overwrite each other on submit.
     *
     * @param string $type_id
     * @param string $field_key
     * @param array $definition
     * @param mixed $value
     * @return void
     */
    private static function render_schema_field_input(string $type_id, string $field_key, array $definition, $value): void {
        $type        = $definition['type'] ?? 'text';
        $input_name  = '_seo_world_schema_fields[' . $type_id . '][' . $field_key . ']';
        $placeholder = $definition['placeholder'] ?? '';
        $input_id    = 'sw_schema_' . $type_id . '_' . $field_key;
        ?>
        <div class="sw-schema-field">
            <label for="<?php echo esc_attr($input_id); ?>"><?php echo esc_html($definition['label']); ?></label>
            <?php if ($type === 'textarea'): ?>
                <textarea id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($input_name); ?>" rows="3" placeholder="<?php echo esc_attr($placeholder); ?>"><?php echo esc_textarea((string) $value); ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($input_name); ?>">
                    <option value=""><?php _e('— Select —', 'seo-world'); ?></option>
                    <?php foreach (($definition['options'] ?? []) as $option_value => $option_label): ?>
                        <option value="<?php echo esc_attr($option_value); ?>" <?php selected((string) $value, (string) $option_value); ?>>
                            <?php echo esc_html($option_label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'datetime'): ?>
                <input type="datetime-local" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr(self::to_datetime_local((string) $value)); ?>" />
            <?php elseif ($type === 'date'): ?>
                <input type="date" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr((string) $value); ?>" />
            <?php else: ?>
                <input type="<?php echo $type === 'url' ? 'url' : 'text'; ?>" id="<?php echo esc_attr($input_id); ?>" name="<?php echo esc_attr($input_name); ?>" value="<?php echo $type === 'url' ? esc_url((string) $value) : esc_attr((string) $value); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" />
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Convert a stored datetime into the value format expected by datetime-local inputs.
     *
     * @param string $value
     * @return string
     */
    private static function to_datetime_local(string $value): string {
        if ($value === '') {
            return '';
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return $value;
        }

        return date('Y-m-d\TH:i', $timestamp);
    }

    public static function save_meta($post_id, $post) {
        // Verify nonce
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce($_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            return;
        }

        // Avoid autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = [
            '_seo_world_title'              => 'sanitize_text_field',
            '_seo_world_description'        => 'sanitize_textarea_field',
            '_seo_world_focus_keyword'      => 'sanitize_text_field',
            '_seo_world_secondary_keywords' => 'sanitize_text_field',
            '_seo_world_search_intent'      => 'sanitize_text_field',
            '_seo_world_canonical'          => 'esc_url_raw',
            '_seo_world_schema_type'        => 'sanitize_text_field',
            '_seo_world_og_title'           => 'sanitize_text_field',
            '_seo_world_og_desc'            => 'sanitize_textarea_field',
            '_seo_world_og_image'           => 'esc_url_raw',
        ];

        foreach ($fields as $field => $sanitizer) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, $field, call_user_func($sanitizer, $_POST[$field]));
            }
        }

        // Checkboxes
        update_post_meta($post_id, '_seo_world_noindex', isset($_POST['_seo_world_noindex']) ? 1 : 0);
        update_post_meta($post_id, '_seo_world_nofollow', isset($_POST['_seo_world_nofollow']) ? 1 : 0);

        // Rich schema field values (price, address, ingredients, steps, ...)
        // Only persist the group belonging to the selected schema type.
        if (isset($_POST['_seo_world_schema_fields']) && is_array($_POST['_seo_world_schema_fields'])) {
            $schema_groups = wp_unslash($_POST['_seo_world_schema_fields']);
            $selected_type = isset($_POST['_seo_world_schema_type'])
                ? sanitize_text_field(wp_unslash($_POST['_seo_world_schema_type']))
                : '';

            if ($selected_type !== '' && isset($schema_groups[$selected_type]) && is_array($schema_groups[$selected_type])) {
                SchemaFields::save_values($post_id, $schema_groups[$selected_type]);
            }
        }
    }
}
