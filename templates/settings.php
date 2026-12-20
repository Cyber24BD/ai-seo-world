<?php
if (!defined('ABSPATH')) {
    exit;
}
use SeoWorld\Core\Options;
use SeoWorld\AI\AiManager;
use SeoWorld\Admin\Icons;

$opts = Options::get();
$ai_manager = AiManager::instance();
$providers = $ai_manager->get_providers();
$is_updated = isset($_GET['updated']) && $_GET['updated'] === 'true';

// Built-in popular models map for instant rendering before dynamic fetch
$provider_defaults = [
    'openrouter' => [
        ['id' => 'deepseek/deepseek-chat', 'name' => 'DeepSeek V3 (deepseek/deepseek-chat)'],
        ['id' => 'deepseek/deepseek-r1', 'name' => 'DeepSeek R1 (deepseek/deepseek-r1)'],
        ['id' => 'anthropic/claude-3.5-sonnet', 'name' => 'Claude 3.5 Sonnet (anthropic/claude-3.5-sonnet)'],
        ['id' => 'openai/gpt-4o-mini', 'name' => 'GPT-4o Mini (openai/gpt-4o-mini)'],
        ['id' => 'openai/gpt-4o', 'name' => 'GPT-4o (openai/gpt-4o)'],
        ['id' => 'google/gemini-2.0-flash-exp:free', 'name' => 'Gemini 2.0 Flash Free (google/gemini-2.0-flash-exp:free)'],
        ['id' => 'meta-llama/llama-3.3-70b-instruct', 'name' => 'Llama 3.3 70B (meta-llama/llama-3.3-70b-instruct)'],
    ],
    'openai' => [
        ['id' => 'gpt-4o-mini', 'name' => 'GPT-4o Mini (Fast & Cost Efficient)'],
        ['id' => 'gpt-4o', 'name' => 'GPT-4o (High Intelligence Flagship)'],
        ['id' => 'o1-mini', 'name' => 'o1-mini (Reasoning & Math)'],
        ['id' => 'o1-preview', 'name' => 'o1-preview (Deep Reasoning)'],
        ['id' => 'gpt-4-turbo', 'name' => 'GPT-4 Turbo'],
    ],
    'anthropic' => [
        ['id' => 'claude-3-5-haiku-20241022', 'name' => 'Claude 3.5 Haiku (Fast & Precise)'],
        ['id' => 'claude-3-5-sonnet-20241022', 'name' => 'Claude 3.5 Sonnet (State of the Art)'],
        ['id' => 'claude-3-opus-20240229', 'name' => 'Claude 3 Opus (Complex Analysis)'],
    ],
    'gemini' => [
        ['id' => 'gemini-1.5-flash', 'name' => 'Gemini 1.5 Flash (Ultra Fast & Lightweight)'],
        ['id' => 'gemini-1.5-pro', 'name' => 'Gemini 1.5 Pro (Long Context & Multimodal)'],
        ['id' => 'gemini-2.0-flash-exp', 'name' => 'Gemini 2.0 Flash Experimental'],
    ],
    'deepseek' => [
        ['id' => 'deepseek-chat', 'name' => 'DeepSeek Chat (V3 - Fast & Highly Capable)'],
        ['id' => 'deepseek-reasoner', 'name' => 'DeepSeek Reasoner (R1 - Deep Thinking)'],
    ],
];

// Primary Slot Credentials
$primary_provider = $opts['primary_provider'] ?? ($opts['ai_provider'] ?? 'openrouter');
$primary_key = $opts['primary_api_key'] ?? '';
if (empty($primary_key)) {
    $primary_key = $opts[$primary_provider . '_api_key'] ?? '';
}
$primary_base = $opts['primary_base_url'] ?? '';
if (empty($primary_base)) {
    $primary_base = $opts[$primary_provider . '_base_url'] ?? '';
}
$primary_model = $opts['primary_model'] ?? '';
if (empty($primary_model)) {
    $primary_model = $opts[$primary_provider . '_model'] ?? 'deepseek/deepseek-chat';
}

// Backup Slot Credentials
$backup_enabled = !empty($opts['backup_enabled']);
$backup_provider = $opts['backup_provider'] ?? 'openai';
$backup_same_key = isset($opts['backup_same_key']) ? (bool) $opts['backup_same_key'] : true;
$backup_key = $opts['backup_api_key'] ?? '';
if (empty($backup_key) && !$backup_same_key) {
    $backup_key = $opts[$backup_provider . '_api_key'] ?? '';
}
$backup_base = $opts['backup_base_url'] ?? '';
if (empty($backup_base) && !$backup_same_key) {
    $backup_base = $opts[$backup_provider . '_base_url'] ?? '';
}
$backup_model = $opts['backup_model'] ?? '';
if (empty($backup_model)) {
    $backup_model = $opts[$backup_provider . '_model'] ?? 'gpt-4o-mini';
}
?>
<div class="wrap sw-admin-wrap">
    <div class="sw-page-title-bar">
        <div>
            <h1><?php _e('AI Engine & SEO Settings', 'seo-world'); ?></h1>
            <p><?php _e('Dual-Slot High-Availability Architecture. Configure active primary model and instant failover backup.', 'seo-world'); ?></p>
        </div>
    </div>

    <?php if ($is_updated): ?>
        <div class="notice notice-success is-dismissible" style="border-left-color: #09090b; background: #f4f4f5; border-radius: 6px; padding: 12px 16px; margin-bottom: 24px;">
            <p style="font-weight: 600; color: #09090b;"><?php _e('✓ Configuration successfully saved.', 'seo-world'); ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="" class="sw-settings-form">
        <?php wp_nonce_field('seo_world_save_settings', 'seo_world_save_settings_nonce'); ?>
        <input type="hidden" name="seo_world_settings_submitted" value="1" />
        <input type="hidden" name="seo_world[ai_provider]" id="sw_ai_provider" value="<?php echo esc_attr($primary_provider); ?>" />

        <!-- SECTION 1: AI Engine Architecture (Dual Slot: Primary + High-Availability Backup) -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('cpu', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('AI Engine Infrastructure (Dual-Slot Architecture)', 'seo-world'); ?></h2>
                        <p><?php _e('Direct BYOK connection. Add a Primary model and an optional Backup model for automatic rate-limit (429) & outage failover.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                
                <!-- SLOT 1: PRIMARY AI ENGINE (ACTIVE BRAIN) -->
                <div class="sw-engine-slot-card sw-engine-slot-primary" id="sw-slot-primary">
                    <div class="sw-engine-slot-header">
                        <div class="sw-slot-header-title">
                            <span class="sw-slot-pill primary"><?php _e('SLOT 1', 'seo-world'); ?></span>
                            <div>
                                <h3 style="margin:0; font-size:15px; font-weight:700; color:#09090b;"><?php _e('Primary AI Engine (Active Brain)', 'seo-world'); ?></h3>
                                <p style="margin:2px 0 0; font-size:12px; color:#71717a;"><?php _e('Executes real-time meta generation, keyword research, FAQ creation, and schema synthesis.', 'seo-world'); ?></p>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="sw-secure-badge" id="secure-badge-primary" style="<?php echo !empty($primary_key) ? 'display:inline-flex;' : 'display:none;'; ?>">
                                <span class="sw-live-dot" style="background:#22c55e;"></span>
                                <span><?php _e('Connection Ready', 'seo-world'); ?></span>
                            </span>
                        </div>
                    </div>

                    <div class="sw-slot-fields">
                        <!-- Provider Selection -->
                        <div class="sw-form-row">
                            <label for="primary_provider"><?php _e('Select Provider', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <select name="seo_world[primary_provider]" id="primary_provider" class="sw-slot-provider-select" data-slot="primary" style="font-weight:600; min-width:280px;">
                                    <option value="openrouter" <?php selected($primary_provider, 'openrouter'); ?>><?php _e('OpenRouter (300+ Models, Recommended)', 'seo-world'); ?></option>
                                    <option value="openai" <?php selected($primary_provider, 'openai'); ?>><?php _e('OpenAI / Compatible Custom Endpoint', 'seo-world'); ?></option>
                                    <option value="anthropic" <?php selected($primary_provider, 'anthropic'); ?>><?php _e('Anthropic Claude', 'seo-world'); ?></option>
                                    <option value="gemini" <?php selected($primary_provider, 'gemini'); ?>><?php _e('Google Gemini', 'seo-world'); ?></option>
                                    <option value="deepseek" <?php selected($primary_provider, 'deepseek'); ?>><?php _e('DeepSeek Official', 'seo-world'); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- API Secret Key -->
                        <div class="sw-form-row">
                            <label for="primary_api_key"><?php _e('API Secret Key', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <div class="sw-password-wrap">
                                    <input type="password" name="seo_world[primary_api_key]" id="primary_api_key" value="" class="regular-text" placeholder="<?php echo esc_attr($primary_key !== '' ? __('•••••••• (saved — leave blank to keep)', 'seo-world') : 'sk-...'); ?>" data-has-key="<?php echo $primary_key !== '' ? '1' : '0'; ?>" data-provider="<?php echo esc_attr($primary_provider); ?>" autocomplete="off" />
                                    <button type="button" class="sw-toggle-pw" title="<?php esc_attr_e('Show/Hide Key', 'seo-world'); ?>" tabindex="-1">
                                        <?php echo Icons::get('eye', 15); ?>
                                    </button>
                                </div>
                                <p class="description"><?php _e('Your credentials are encrypted and stored locally in your WordPress database. Leave blank to keep the saved key.', 'seo-world'); ?></p>
                            </div>
                        </div>

                        <!-- Custom Base URL (Shown for all supported providers) -->
                        <div class="sw-form-row" id="primary_base_url_row" style="<?php echo in_array($primary_provider, ['openrouter', 'openai', 'deepseek', 'anthropic', 'gemini']) ? '' : 'display:none;'; ?>">
                            <label for="primary_base_url"><?php _e('API Base URL', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <input type="text" name="seo_world[primary_base_url]" id="primary_base_url" value="<?php echo esc_attr($primary_base); ?>" class="large-text" placeholder="<?php echo esc_attr($primary_provider === 'anthropic' ? 'https://api.anthropic.com/v1' : ($primary_provider === 'gemini' ? 'https://generativelanguage.googleapis.com/v1beta' : ($primary_provider === 'deepseek' ? 'https://api.deepseek.com' : ($primary_provider === 'openrouter' ? 'https://openrouter.ai/api/v1' : 'https://api.openai.com/v1')))); ?>" style="font-family:monospace; font-size:12.5px;" />
                                <p class="description" id="primary_base_url_desc"><?php _e('Supports official endpoints, Groq (https://api.groq.com/openai/v1), Ollama (http://localhost:11434/v1), Together AI, or custom proxies.', 'seo-world'); ?></p>
                            </div>
                        </div>

                        <!-- Searchable Model Selector with Live Search & Fetch Button -->
                        <div class="sw-form-row">
                            <label for="primary_model"><?php _e('Select Model', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <div class="sw-model-combobox-row">
                                    <input type="hidden" name="seo_world[primary_model]" id="primary_model" value="<?php echo esc_attr($primary_model); ?>" />
                                    
                                    <!-- Searchable Combobox Component -->
                                    <div class="sw-combobox" id="sw-combobox-primary" data-target="#primary_model" data-slot="primary">
                                        <button type="button" class="sw-combobox-trigger">
                                            <span class="sw-combobox-selected-text"><?php echo esc_html($primary_model); ?></span>
                                            <span class="sw-combobox-caret"><?php echo Icons::get('chevron-down', 14); ?></span>
                                        </button>
                                        <div class="sw-combobox-dropdown">
                                            <div class="sw-combobox-search-box">
                                                <span class="dashicons dashicons-search" style="color:#71717a;"></span>
                                                <input type="text" class="sw-combobox-search-input" placeholder="<?php esc_attr_e('Search 300+ models (e.g. sonnet, deepseek, gpt-4o, llama)...', 'seo-world'); ?>" autocomplete="off" />
                                            </div>
                                            <div class="sw-combobox-meta-bar">
                                                <span class="sw-combobox-count-text"><?php _e('Available Models', 'seo-world'); ?></span>
                                                <span class="sw-tag-pill"><?php _e('Type to search', 'seo-world'); ?></span>
                                            </div>
                                            <div class="sw-combobox-list">
                                                <?php 
                                                $initial_models = $provider_defaults[$primary_provider] ?? [];
                                                $found_curr = false;
                                                foreach ($initial_models as $m):
                                                    $is_sel = ($m['id'] === $primary_model);
                                                    if ($is_sel) $found_curr = true;
                                                ?>
                                                    <div class="sw-combobox-option <?php echo $is_sel ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($m['id']); ?>" data-text="<?php echo esc_attr($m['name']); ?>">
                                                        <span class="sw-opt-name"><?php echo esc_html($m['name']); ?></span>
                                                        <span class="sw-opt-id"><?php echo esc_html($m['id']); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                                <?php if (!$found_curr && !empty($primary_model)): ?>
                                                    <div class="sw-combobox-option is-selected" data-value="<?php echo esc_attr($primary_model); ?>" data-text="<?php echo esc_attr($primary_model); ?>">
                                                        <span class="sw-opt-name"><?php echo esc_html($primary_model); ?></span>
                                                        <span class="sw-opt-id"><?php echo esc_html($primary_model); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="sw-combobox-custom-box">
                                                <span class="sw-combobox-custom-label"><?php _e('Or enter custom model ID:', 'seo-world'); ?></span>
                                                <div style="display:flex; gap:6px;">
                                                    <input type="text" class="sw-combobox-custom-input" placeholder="<?php esc_attr_e('e.g. meta-llama/llama-3.3-70b-instruct', 'seo-world'); ?>" />
                                                    <button type="button" class="sw-btn-secondary sw-combobox-custom-apply"><?php _e('Use Model', 'seo-world'); ?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" class="sw-btn-secondary sw-btn-fetch-models" id="sw-btn-fetch-primary" data-slot="primary">
                                        <?php echo Icons::get('download', 14); ?>
                                        <span><?php _e('Fetch Models', 'seo-world'); ?></span>
                                    </button>
                                </div>
                                <div class="sw-fetch-models-status" id="fetch-status-primary"></div>
                            </div>
                        </div>

                        <!-- Verification Row -->
                        <div class="sw-form-row" style="margin-top: 14px; margin-bottom: 0;">
                            <label><?php _e('Connection Test', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <button type="button" class="sw-btn-test-conn" id="sw-btn-test-primary" data-slot="primary">
                                        <?php echo Icons::get('refresh', 13); ?>
                                        <span><?php _e('Test Connection', 'seo-world'); ?></span>
                                    </button>
                                </div>
                                <div class="sw-test-result" id="test-result-primary"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SLOT 2: BACKUP FAILOVER ENGINE (HIGH AVAILABILITY) -->
                <div class="sw-engine-slot-card sw-engine-slot-backup <?php echo $backup_enabled ? 'is-active' : 'is-disabled'; ?>" id="sw-slot-backup">
                    <div class="sw-engine-slot-header">
                        <div class="sw-slot-header-title">
                            <span class="sw-slot-pill backup"><?php _e('SLOT 2', 'seo-world'); ?></span>
                            <div>
                                <h3 style="margin:0; font-size:15px; font-weight:700; color:#09090b;"><?php _e('Backup Failover Engine (High Availability)', 'seo-world'); ?></h3>
                                <p style="margin:2px 0 0; font-size:12px; color:#71717a;"><?php _e('Transparently takes over if Primary returns 429 rate limit, quota exhaustion, timeouts, or 5xx outage.', 'seo-world'); ?></p>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:14px;">
                            <span class="sw-secure-badge" id="secure-badge-backup" style="<?php echo ($backup_enabled && (!empty($backup_key) || ($backup_same_key && !empty($primary_key)))) ? 'display:inline-flex;' : 'display:none;'; ?>">
                                <span class="sw-live-dot" style="background:#22c55e;"></span>
                                <span><?php _e('Backup Ready', 'seo-world'); ?></span>
                            </span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <label class="sw-switch" title="<?php esc_attr_e('Enable / Disable Automatic Failover', 'seo-world'); ?>">
                                    <input type="checkbox" name="seo_world[backup_enabled]" id="backup_enabled" value="1" <?php checked($backup_enabled, true); ?> />
                                    <span class="sw-slider"></span>
                                </label>
                                <span style="font-size:13px; font-weight:600; color:#09090b;"><?php echo $backup_enabled ? __('Enabled', 'seo-world') : __('Disabled', 'seo-world'); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="sw-slot-fields" id="sw-backup-fields" style="<?php echo $backup_enabled ? '' : 'display:none;'; ?>">
                        <!-- Provider Selection (can be same provider as Primary!) -->
                        <div class="sw-form-row">
                            <label for="backup_provider"><?php _e('Backup Provider', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <select name="seo_world[backup_provider]" id="backup_provider" class="sw-slot-provider-select" data-slot="backup" style="font-weight:600; min-width:280px;">
                                    <option value="openrouter" <?php selected($backup_provider, 'openrouter'); ?>><?php _e('OpenRouter (300+ Models)', 'seo-world'); ?></option>
                                    <option value="openai" <?php selected($backup_provider, 'openai'); ?>><?php _e('OpenAI / Compatible Custom Endpoint', 'seo-world'); ?></option>
                                    <option value="anthropic" <?php selected($backup_provider, 'anthropic'); ?>><?php _e('Anthropic Claude', 'seo-world'); ?></option>
                                    <option value="gemini" <?php selected($backup_provider, 'gemini'); ?>><?php _e('Google Gemini', 'seo-world'); ?></option>
                                    <option value="deepseek" <?php selected($backup_provider, 'deepseek'); ?>><?php _e('DeepSeek Official', 'seo-world'); ?></option>
                                </select>
                                <p class="description"><?php _e('Tip: You can select the SAME provider for both Main and Backup (e.g. OpenRouter Claude 3.5 Sonnet as Main and OpenRouter DeepSeek as Backup).', 'seo-world'); ?></p>
                            </div>
                        </div>

                        <!-- Same Key Checkbox (appears when backup provider == primary provider) -->
                        <div class="sw-form-row" id="backup_same_key_row" style="<?php echo ($backup_provider === $primary_provider) ? '' : 'display:none;'; ?>">
                            <label><?php _e('Key Reuse', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <label class="sw-checkbox-label" style="display:inline-flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                                    <input type="checkbox" name="seo_world[backup_same_key]" id="backup_same_key" value="1" <?php checked($backup_same_key, true); ?> />
                                    <span><?php _e('Use same API Key and Base URL as Primary Engine', 'seo-world'); ?></span>
                                </label>
                                <p class="description"><?php _e('Active because Backup uses the same provider as Primary. Routes to a different model on the same account with zero credential re-entry.', 'seo-world'); ?></p>
                            </div>
                        </div>

                        <!-- Separate Backup Credentials (shown if different provider OR unchecked same_key) -->
                        <div id="backup_credentials_wrap" style="<?php echo ($backup_provider === $primary_provider && $backup_same_key) ? 'display:none;' : ''; ?>">
                            <div class="sw-form-row">
                                <label for="backup_api_key"><?php _e('Backup API Key', 'seo-world'); ?></label>
                                <div class="sw-form-field">
                                    <div class="sw-password-wrap">
                                        <input type="password" name="seo_world[backup_api_key]" id="backup_api_key" value="" class="regular-text" placeholder="<?php echo esc_attr($backup_key !== '' ? __('•••••••• (saved — leave blank to keep)', 'seo-world') : 'sk-...'); ?>" data-has-key="<?php echo $backup_key !== '' ? '1' : '0'; ?>" data-provider="<?php echo esc_attr($backup_provider); ?>" autocomplete="off" />
                                        <button type="button" class="sw-toggle-pw" title="<?php esc_attr_e('Show/Hide Key', 'seo-world'); ?>" tabindex="-1">
                                            <?php echo Icons::get('eye', 15); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="sw-form-row" id="backup_base_url_row" style="<?php echo in_array($backup_provider, ['openrouter', 'openai', 'deepseek', 'anthropic', 'gemini']) ? '' : 'display:none;'; ?>">
                                <label for="backup_base_url"><?php _e('Backup Base URL', 'seo-world'); ?></label>
                                <div class="sw-form-field">
                                    <input type="text" name="seo_world[backup_base_url]" id="backup_base_url" value="<?php echo esc_attr($backup_base); ?>" class="large-text" placeholder="<?php echo esc_attr($backup_provider === 'anthropic' ? 'https://api.anthropic.com/v1' : ($backup_provider === 'gemini' ? 'https://generativelanguage.googleapis.com/v1beta' : ($backup_provider === 'deepseek' ? 'https://api.deepseek.com' : ($backup_provider === 'openrouter' ? 'https://openrouter.ai/api/v1' : 'https://api.openai.com/v1')))); ?>" style="font-family:monospace; font-size:12.5px;" />
                                </div>
                            </div>
                        </div>

                        <!-- Backup Searchable Model Selector -->
                        <div class="sw-form-row">
                            <label for="backup_model"><?php _e('Backup Model', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <div class="sw-model-combobox-row">
                                    <input type="hidden" name="seo_world[backup_model]" id="backup_model" value="<?php echo esc_attr($backup_model); ?>" />
                                    
                                    <!-- Searchable Combobox Component for Backup -->
                                    <div class="sw-combobox" id="sw-combobox-backup" data-target="#backup_model" data-slot="backup">
                                        <button type="button" class="sw-combobox-trigger">
                                            <span class="sw-combobox-selected-text"><?php echo esc_html($backup_model); ?></span>
                                            <span class="sw-combobox-caret"><?php echo Icons::get('chevron-down', 14); ?></span>
                                        </button>
                                        <div class="sw-combobox-dropdown">
                                            <div class="sw-combobox-search-box">
                                                <span class="dashicons dashicons-search" style="color:#71717a;"></span>
                                                <input type="text" class="sw-combobox-search-input" placeholder="<?php esc_attr_e('Search backup models (e.g. gpt-4o-mini, haiku, deepseek)...', 'seo-world'); ?>" autocomplete="off" />
                                            </div>
                                            <div class="sw-combobox-meta-bar">
                                                <span class="sw-combobox-count-text"><?php _e('Available Backup Models', 'seo-world'); ?></span>
                                                <span class="sw-tag-pill"><?php _e('Type to search', 'seo-world'); ?></span>
                                            </div>
                                            <div class="sw-combobox-list">
                                                <?php 
                                                $initial_b_models = $provider_defaults[$backup_provider] ?? [];
                                                $found_b_curr = false;
                                                foreach ($initial_b_models as $m):
                                                    $is_sel = ($m['id'] === $backup_model);
                                                    if ($is_sel) $found_b_curr = true;
                                                ?>
                                                    <div class="sw-combobox-option <?php echo $is_sel ? 'is-selected' : ''; ?>" data-value="<?php echo esc_attr($m['id']); ?>" data-text="<?php echo esc_attr($m['name']); ?>">
                                                        <span class="sw-opt-name"><?php echo esc_html($m['name']); ?></span>
                                                        <span class="sw-opt-id"><?php echo esc_html($m['id']); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                                <?php if (!$found_b_curr && !empty($backup_model)): ?>
                                                    <div class="sw-combobox-option is-selected" data-value="<?php echo esc_attr($backup_model); ?>" data-text="<?php echo esc_attr($backup_model); ?>">
                                                        <span class="sw-opt-name"><?php echo esc_html($backup_model); ?></span>
                                                        <span class="sw-opt-id"><?php echo esc_html($backup_model); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="sw-combobox-custom-box">
                                                <span class="sw-combobox-custom-label"><?php _e('Or enter custom model ID:', 'seo-world'); ?></span>
                                                <div style="display:flex; gap:6px;">
                                                    <input type="text" class="sw-combobox-custom-input" placeholder="<?php esc_attr_e('e.g. openai/gpt-4o-mini', 'seo-world'); ?>" />
                                                    <button type="button" class="sw-btn-secondary sw-combobox-custom-apply"><?php _e('Use Model', 'seo-world'); ?></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" class="sw-btn-secondary sw-btn-fetch-models" id="sw-btn-fetch-backup" data-slot="backup">
                                        <?php echo Icons::get('download', 14); ?>
                                        <span><?php _e('Fetch Models', 'seo-world'); ?></span>
                                    </button>
                                </div>
                                <div class="sw-fetch-models-status" id="fetch-status-backup"></div>
                            </div>
                        </div>

                        <!-- Backup Verification Row -->
                        <div class="sw-form-row" style="margin-top: 14px; margin-bottom: 0;">
                            <label><?php _e('Backup Connection', 'seo-world'); ?></label>
                            <div class="sw-form-field">
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <button type="button" class="sw-btn-test-conn" id="sw-btn-test-backup" data-slot="backup">
                                        <?php echo Icons::get('refresh', 13); ?>
                                        <span><?php _e('Test Backup Connection', 'seo-world'); ?></span>
                                    </button>
                                </div>
                                <div class="sw-test-result" id="test-result-backup"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- AI Copywriting Tone -->
                <div class="sw-form-row" style="margin-top:24px; padding-top:16px; border-top:1px solid #f4f4f5;">
                    <label for="sw_ai_tone"><?php _e('AI Copywriting Tone', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <select name="seo_world[ai_tone]" id="sw_ai_tone" style="min-width:280px;">
                            <option value="professional" <?php selected($opts['ai_tone'], 'professional'); ?>><?php _e('Professional & Authoritative (Recommended)', 'seo-world'); ?></option>
                            <option value="persuasive" <?php selected($opts['ai_tone'], 'persuasive'); ?>><?php _e('High-CTR Persuasive', 'seo-world'); ?></option>
                            <option value="conversational" <?php selected($opts['ai_tone'], 'conversational'); ?>><?php _e('Engaging & Conversational', 'seo-world'); ?></option>
                            <option value="technical" <?php selected($opts['ai_tone'], 'technical'); ?>><?php _e('Technical & Deep Analysis', 'seo-world'); ?></option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 2: General Search Defaults (16px radius) -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('search', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('General Search & Snippet Defaults', 'seo-world'); ?></h2>
                        <p><?php _e('Default separators, titles, and social graph fallbacks.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label for="title_separator"><?php _e('Title Separator', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[title_separator]" id="title_separator" value="<?php echo esc_attr($opts['title_separator']); ?>" style="width: 80px; text-align: center; font-weight: 700;" />
                        <p class="description"><?php _e('Symbol displayed between post title and site name (e.g. — or | or •).', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="homepage_title"><?php _e('Homepage SEO Title', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[homepage_title]" id="homepage_title" value="<?php echo esc_attr($opts['homepage_title']); ?>" class="large-text" />
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="homepage_desc"><?php _e('Homepage Meta Description', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <textarea name="seo_world[homepage_desc]" id="homepage_desc" rows="3" class="large-text"><?php echo esc_textarea($opts['homepage_desc']); ?></textarea>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="default_share_image"><?php _e('Default Social Share Image', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[default_share_image]" id="default_share_image" value="<?php echo esc_url($opts['default_share_image']); ?>" class="regular-text" placeholder="https://..." />
                        <p class="description"><?php _e('Fallback image for Facebook OpenGraph and Twitter cards (1200x630 recommended).', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 3: Organization & Schema Defaults -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('code', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Organization & Schema Defaults', 'seo-world'); ?></h2>
                        <p><?php _e('Powers the Organization JSON-LD emitted across the whole site.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label for="organization_name"><?php _e('Organization Name', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[organization_name]" id="organization_name" value="<?php echo esc_attr($opts['organization_name'] ?? ''); ?>" class="regular-text" />
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="organization_type"><?php _e('Organization Type', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <select name="seo_world[organization_type]" id="organization_type">
                            <?php
                            $org_types = ['Organization', 'Corporation', 'NGO', 'EducationalOrganization', 'GovernmentOrganization', 'MedicalOrganization', 'OnlineBusiness'];
                            foreach ($org_types as $org_type):
                                ?>
                                <option value="<?php echo esc_attr($org_type); ?>" <?php selected($opts['organization_type'] ?? 'Organization', $org_type); ?>><?php echo esc_html($org_type); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php _e('Select the schema.org type that best describes your organization.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="organization_logo"><?php _e('Organization Logo URL', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="url" name="seo_world[organization_logo]" id="organization_logo" value="<?php echo esc_url($opts['organization_logo'] ?? ''); ?>" class="regular-text" placeholder="https://..." />
                        <p class="description"><?php _e('Square logo, at least 112x112px. Used by Google Knowledge Panels.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="organization_contact_phone"><?php _e('Contact Phone', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[organization_contact_phone]" id="organization_contact_phone" value="<?php echo esc_attr($opts['organization_contact_phone'] ?? ''); ?>" class="regular-text" placeholder="+1 555 123 4567" />
                    </div>
                </div>

                <div class="sw-form-row" style="margin-bottom:0;">
                    <label for="seo_world_social_profiles_text"><?php _e('Social Profile URLs', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <textarea name="seo_world_social_profiles_text" id="seo_world_social_profiles_text" rows="4" class="large-text" placeholder="https://twitter.com/yourbrand&#10;https://www.linkedin.com/company/yourbrand" style="font-family:monospace; font-size:12.5px;"><?php echo esc_textarea(implode("\n", (array) ($opts['organization_social_profiles'] ?? []))); ?></textarea>
                        <p class="description"><?php _e('One URL per line. Output as schema.org sameAs for entity verification.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 4: AI Spend Guard & Uninstall Behaviour -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('shield-check', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('AI Spend Guard & Data', 'seo-world'); ?></h2>
                        <p><?php _e('Caps what the AI engine can spend, and decides what happens to your data on uninstall.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label for="ai_rate_limit_per_hour"><?php _e('AI Requests per Hour', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[ai_rate_limit_per_hour]" id="ai_rate_limit_per_hour" value="<?php echo esc_attr($opts['ai_rate_limit_per_hour'] ?? 20); ?>" min="0" step="1" class="small-text" />
                        <p class="description"><?php _e('Maximum AI generation requests one user may make per hour. Set to 0 to disable the per-user limit.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="ai_daily_cost_limit"><?php _e('Daily AI Spend Limit (USD)', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[ai_daily_cost_limit]" id="ai_daily_cost_limit" value="<?php echo esc_attr($opts['ai_daily_cost_limit'] ?? '5.00'); ?>" min="0" step="0.01" class="small-text" />
                        <p class="description"><?php _e('Estimated spend ceiling per day across all users, based on logged token usage. Set to 0 to disable the ceiling.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="ai_cache_ttl"><?php _e('AI Response Cache (Seconds)', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[ai_cache_ttl]" id="ai_cache_ttl" value="<?php echo esc_attr($opts['ai_cache_ttl'] ?? 300); ?>" min="0" step="1" class="small-text" />
                        <p class="description"><?php _e('Identical AI requests are served from cache for this many seconds, avoiding duplicate paid calls. Set to 0 to disable caching.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="ai_log_retention_days"><?php _e('AI Log Retention (Days)', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[ai_log_retention_days]" id="ai_log_retention_days" value="<?php echo esc_attr($opts['ai_log_retention_days'] ?? 90); ?>" min="0" step="1" class="small-text" />
                        <p class="description"><?php _e('Delete AI usage records older than this many days (pruned daily). Set to 0 to keep records until the row cap is reached.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="ai_log_max_rows"><?php _e('AI Log Max Rows', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[ai_log_max_rows]" id="ai_log_max_rows" value="<?php echo esc_attr($opts['ai_log_max_rows'] ?? 5000); ?>" min="0" step="1" class="small-text" />
                        <p class="description"><?php _e('Hard cap on stored AI usage records; the oldest rows are removed first. Set to 0 for no row cap.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row" style="margin-bottom:0;">
                    <label><?php _e('Data on Uninstall', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <label class="sw-checkbox-label" style="display:inline-flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="seo_world[delete_data_on_uninstall]" id="delete_data_on_uninstall" value="1" <?php checked(!empty($opts['delete_data_on_uninstall'])); ?> />
                            <span><?php _e('Delete all plugin data when this plugin is uninstalled', 'seo-world'); ?></span>
                        </label>
                        <p class="description"><?php _e('Removes the redirects, 404 log, AI usage log, keyword tracker tables and every SEO meta field. Leave unchecked to keep your data.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION: Breadcrumbs & Image Alt Text -->
        <div class="sw-card-panel">
            <div class="sw-card-panel-header">
                <div class="sw-panel-title-group">
                    <div class="sw-panel-icon-circle">
                        <?php echo Icons::get('link', 18); ?>
                    </div>
                    <div>
                        <h2><?php _e('Breadcrumbs & Image Alt Text', 'seo-world'); ?></h2>
                        <p><?php _e('Visible breadcrumb trail settings and AI alt-text limits.', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>

            <div class="sw-card-panel-body">
                <div class="sw-form-row">
                    <label><?php _e('Visible Breadcrumbs', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <label class="sw-checkbox-label" style="display:inline-flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="seo_world[breadcrumbs_enabled]" id="breadcrumbs_enabled" value="1" <?php checked(!empty($opts['breadcrumbs_enabled'])); ?> />
                            <span><?php _e('Enable the [seo_world_breadcrumbs] shortcode and SEO World Breadcrumbs block', 'seo-world'); ?></span>
                        </label>
                        <p class="description"><?php _e('Breadcrumbs reuse the same taxonomy trail as the BreadcrumbList schema.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="breadcrumbs_separator"><?php _e('Separator', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[breadcrumbs_separator]" id="breadcrumbs_separator" value="<?php echo esc_attr($opts['breadcrumbs_separator'] ?? '/'); ?>" style="width: 80px; text-align: center;" />
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="breadcrumbs_home_label"><?php _e('Home Label', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="text" name="seo_world[breadcrumbs_home_label]" id="breadcrumbs_home_label" value="<?php echo esc_attr($opts['breadcrumbs_home_label'] ?? 'Home'); ?>" class="regular-text" />
                    </div>
                </div>

                <div class="sw-form-row">
                    <label><?php _e('Show on Front Page', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <label class="sw-checkbox-label" style="display:inline-flex; align-items:center; gap:8px; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="seo_world[breadcrumbs_show_on_front]" id="breadcrumbs_show_on_front" value="1" <?php checked(!empty($opts['breadcrumbs_show_on_front'])); ?> />
                            <span><?php _e('Render breadcrumbs on the front page when the shortcode or block is used', 'seo-world'); ?></span>
                        </label>
                    </div>
                </div>

                <div class="sw-form-row">
                    <label for="alt_text_max_length"><?php _e('Alt Text Max Length', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[alt_text_max_length]" id="alt_text_max_length" value="<?php echo esc_attr($opts['alt_text_max_length'] ?? 125); ?>" min="20" max="300" step="1" class="small-text" />
                        <p class="description"><?php _e('Characters (20-300). Generated alt text is trimmed to this length.', 'seo-world'); ?></p>
                    </div>
                </div>

                <div class="sw-form-row" style="margin-bottom:0;">
                    <label for="alt_text_audit_limit"><?php _e('Alt Text Audit Limit', 'seo-world'); ?></label>
                    <div class="sw-form-field">
                        <input type="number" name="seo_world[alt_text_audit_limit]" id="alt_text_audit_limit" value="<?php echo esc_attr($opts['alt_text_audit_limit'] ?? 100); ?>" min="1" max="500" step="1" class="small-text" />
                        <p class="description"><?php _e('Maximum number of images without alt text listed in the audit (1-500).', 'seo-world'); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <p class="submit" style="margin-top: 10px;">
            <button type="submit" class="sw-btn-primary" style="padding: 11px 24px;">
                <?php echo Icons::get('check', 16); ?>
                <span><?php _e('Save All Settings', 'seo-world'); ?></span>
            </button>
        </p>
    </form>
</div>
