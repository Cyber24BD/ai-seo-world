<?php
namespace SeoWorld\AI;

use SeoWorld\Core\Options;
use SeoWorld\AI\Providers\OpenAiProvider;
use SeoWorld\AI\Providers\GeminiProvider;
use SeoWorld\AI\Providers\AnthropicProvider;
use SeoWorld\AI\Providers\DeepSeekProvider;
use SeoWorld\AI\Providers\OpenRouterProvider;

if (!defined('ABSPATH')) {
    exit;
}

class AiManager {
    /**
     * @var ProviderInterface[]
     */
    private $providers = [];

    /**
     * Singleton instance.
     * @var AiManager|null
     */
    private static $instance = null;

    public static function instance(): AiManager {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->register_providers();
    }

    /**
     * Register available AI providers.
     */
    private function register_providers() {
        $list = [
            new OpenAiProvider(),
            new OpenRouterProvider(),
            new GeminiProvider(),
            new AnthropicProvider(),
            new DeepSeekProvider(),
        ];

        foreach ($list as $provider) {
            $this->providers[$provider->get_id()] = $provider;
        }

        // Allow plugins or addons to register additional custom LLM providers
        $this->providers = apply_filters('seo_world_ai_providers', $this->providers);
    }

    /**
     * Get all registered providers.
     *
     * @return ProviderInterface[]
     */
    public function get_providers(): array {
        return $this->providers;
    }

    /**
     * Get specific provider by ID or the currently active one.
     *
     * @param string|null $id
     * @return ProviderInterface
     * @throws \Exception
     */
    public function get_provider(?string $id = null): ProviderInterface {
        if (empty($id)) {
            $id = Options::get('ai_provider', 'openai');
        }

        if (!isset($this->providers[$id])) {
            throw new \Exception(sprintf(__('AI Provider "%s" is not registered or supported.', 'seo-world'), esc_html($id)));
        }

        return $this->providers[$id];
    }

    /**
     * Get Primary AI Engine configuration.
     *
     * @return array
     */
    public function get_primary_config(): array {
        $provider = Options::get('primary_provider', Options::get('ai_provider', 'openrouter'));
        $model    = Options::get('primary_model', Options::get($provider . '_model', ''));
        $api_key  = Options::get('primary_api_key', '');
        if (empty($api_key)) {
            $api_key = Options::get($provider . '_api_key', '');
        }
        $base_url = Options::get('primary_base_url', '');
        if (empty($base_url)) {
            $base_url = Options::get($provider . '_base_url', '');
        }
        return [
            'provider' => $provider,
            'model'    => $model,
            'api_key'  => $api_key,
            'base_url' => $base_url,
        ];
    }

    /**
     * Get Backup Failover AI Engine configuration.
     *
     * @return array
     */
    public function get_backup_config(): array {
        $enabled  = (bool) Options::get('backup_enabled', 0);
        $provider = Options::get('backup_provider', 'openai');
        $model    = Options::get('backup_model', Options::get($provider . '_model', ''));
        $api_key  = Options::get('backup_api_key', '');
        $base_url = Options::get('backup_base_url', '');
        $same_key = (bool) Options::get('backup_same_key', 1);

        $primary = $this->get_primary_config();
        // If backup uses same provider as primary and same_key is enabled, reuse primary credentials
        if ($same_key && $provider === $primary['provider'] && !empty($primary['api_key'])) {
            $api_key = $primary['api_key'];
            if (empty($base_url)) {
                $base_url = $primary['base_url'];
            }
        }
        if (empty($api_key)) {
            $api_key = Options::get($provider . '_api_key', '');
        }
        if (empty($base_url)) {
            $base_url = Options::get($provider . '_base_url', '');
        }

        return [
            'enabled'  => $enabled,
            'provider' => $provider,
            'model'    => $model,
            'api_key'  => $api_key,
            'base_url' => $base_url,
        ];
    }

    /**
     * Execute text generation with automated failover and token logging.
     *
     * @param string $action
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    public function generate_text(string $action, string $prompt, array $options = []): array {
        // Refuse before any provider call when a spend or rate ceiling is reached.
        // Thrown outside the try block so a policy block never triggers failover.
        SpendGuard::assert_can_spend();

        $primary = $this->get_primary_config();
        $provider = $this->get_provider($primary['provider']);

        $primary_opts = array_merge([
            'model'    => $primary['model'],
            'api_key'  => $primary['api_key'],
            'base_url' => $primary['base_url'],
        ], $options);

        try {
            $result = $provider->generate_text($prompt, $primary_opts);
            $chosen_model = !empty($primary_opts['model']) ? $primary_opts['model'] : $provider->get_model();
            TokenTracker::log(
                $provider->get_id(),
                $chosen_model,
                $action,
                $result['prompt_tokens'] ?? 0,
                $result['completion_tokens'] ?? 0,
                $result['cost'] ?? 0.0
            );
            SpendGuard::record_request();
            return $result;
        } catch (\Exception $primary_exception) {
            // A timeout is not a broken provider: retrying on the backup engine would
            // only burn a second full timeout and leave the editor request hanging.
            if ($this->is_timeout_exception($primary_exception)) {
                throw $primary_exception;
            }

            $backup = $this->get_backup_config();
            if ($backup['enabled'] && !empty($backup['model']) && !empty($backup['api_key'])) {
                $backup_provider = $this->get_provider($backup['provider']);
                $backup_opts = array_merge([
                    'model'    => $backup['model'],
                    'api_key'  => $backup['api_key'],
                    'base_url' => $backup['base_url'],
                ], $options);

                try {
                    $result = $backup_provider->generate_text($prompt, $backup_opts);
                    $result['failover_triggered'] = true;
                    $result['failover_from'] = $primary['provider'] . ' (' . $primary['model'] . ')';
                    $result['failover_to']   = $backup['provider'] . ' (' . $backup['model'] . ')';
                    $result['failover_error']= $primary_exception->getMessage();

                    $chosen_model = !empty($backup_opts['model']) ? $backup_opts['model'] : $backup_provider->get_model();
                    TokenTracker::log(
                        $backup_provider->get_id(),
                        $chosen_model,
                        $action . '_failover',
                        $result['prompt_tokens'] ?? 0,
                        $result['completion_tokens'] ?? 0,
                        $result['cost'] ?? 0.0
                    );
                    SpendGuard::record_request();
                    return $result;
                } catch (\Exception $backup_exception) {
                    throw new \Exception(sprintf(
                        __('Both Primary AI Engine (%s) and Backup Failover (%s) failed. Primary error: %s | Backup error: %s', 'seo-world'),
                        esc_html($primary['model']),
                        esc_html($backup['model']),
                        esc_html($primary_exception->getMessage()),
                        esc_html($backup_exception->getMessage())
                    ));
                }
            }
            throw $primary_exception;
        }
    }

    /**
     * Detect a transport timeout so failover can be skipped.
     *
     * @param \Exception $e
     * @return bool
     */
    private function is_timeout_exception(\Exception $e): bool {
        $message = strtolower($e->getMessage());
        foreach (['timed out', 'timeout', 'curl error 28', 'operation timed out'] as $needle) {
            if (strpos($message, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Execute JSON generation with automated failover and token logging.
     *
     * @param string $action
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    public function generate_json(string $action, string $prompt, array $options = []): array {
        // Refuse before any provider call when a spend or rate ceiling is reached.
        SpendGuard::assert_can_spend();

        $primary = $this->get_primary_config();
        $provider = $this->get_provider($primary['provider']);

        $primary_opts = array_merge([
            'model'    => $primary['model'],
            'api_key'  => $primary['api_key'],
            'base_url' => $primary['base_url'],
        ], $options);

        try {
            $result = $provider->generate_json($prompt, $primary_opts);
            $chosen_model = !empty($primary_opts['model']) ? $primary_opts['model'] : $provider->get_model();
            TokenTracker::log(
                $provider->get_id(),
                $chosen_model,
                $action,
                $result['prompt_tokens'] ?? 0,
                $result['completion_tokens'] ?? 0,
                $result['cost'] ?? 0.0
            );
            SpendGuard::record_request();
            return $result;
        } catch (\Exception $primary_exception) {
            if ($this->is_timeout_exception($primary_exception)) {
                throw $primary_exception;
            }

            $backup = $this->get_backup_config();
            if ($backup['enabled'] && !empty($backup['model']) && !empty($backup['api_key'])) {
                $backup_provider = $this->get_provider($backup['provider']);
                $backup_opts = array_merge([
                    'model'    => $backup['model'],
                    'api_key'  => $backup['api_key'],
                    'base_url' => $backup['base_url'],
                ], $options);

                try {
                    $result = $backup_provider->generate_json($prompt, $backup_opts);
                    $result['failover_triggered'] = true;
                    $result['failover_from'] = $primary['provider'] . ' (' . $primary['model'] . ')';
                    $result['failover_to']   = $backup['provider'] . ' (' . $backup['model'] . ')';
                    $result['failover_error']= $primary_exception->getMessage();

                    $chosen_model = !empty($backup_opts['model']) ? $backup_opts['model'] : $backup_provider->get_model();
                    TokenTracker::log(
                        $backup_provider->get_id(),
                        $chosen_model,
                        $action . '_failover',
                        $result['prompt_tokens'] ?? 0,
                        $result['completion_tokens'] ?? 0,
                        $result['cost'] ?? 0.0
                    );
                    SpendGuard::record_request();
                    return $result;
                } catch (\Exception $backup_exception) {
                    throw new \Exception(sprintf(
                        __('Both Primary AI Engine (%s) and Backup Failover (%s) failed. Primary error: %s | Backup error: %s', 'seo-world'),
                        esc_html($primary['model']),
                        esc_html($backup['model']),
                        esc_html($primary_exception->getMessage()),
                        esc_html($backup_exception->getMessage())
                    ));
                }
            }
            throw $primary_exception;
        }
    }

    /**
     * High-level: Generate AI Meta Titles
     */
    public function generate_meta_titles(string $post_title, string $content_snippet, string $keyword = ''): array {
        $tone = Options::get('ai_tone', 'professional');
        $language = Options::get('ai_language', 'en');
        $prompt = Prompts::meta_titles($post_title, $content_snippet, $keyword, $tone, $language);
        return $this->generate_json('generate_meta_titles', $prompt);
    }

    /**
     * High-level: Generate AI Meta Descriptions
     */
    public function generate_meta_descriptions(string $post_title, string $content_snippet, string $keyword = ''): array {
        $tone = Options::get('ai_tone', 'professional');
        $language = Options::get('ai_language', 'en');
        $prompt = Prompts::meta_descriptions($post_title, $content_snippet, $keyword, $tone, $language);
        return $this->generate_json('generate_meta_descriptions', $prompt);
    }

    /**
     * High-level: Extract FAQs & Generate Schema
     */
    public function generate_faqs(string $post_title, string $content): array {
        $snippet = substr(wp_strip_all_tags($content), 0, 4000);
        $prompt = Prompts::extract_faq_schema($post_title, $snippet);
        return $this->generate_json('generate_faq_schema', $prompt);
    }

    /**
     * High-level: AI Content Optimization & Fix Recommendations
     */
    public function optimize_content(string $title, string $content, string $keyword, array $metrics): array {
        $snippet = substr(wp_strip_all_tags($content), 0, 3000);
        $prompt = Prompts::content_optimizer($title, $snippet, $keyword, $metrics);
        return $this->generate_json('optimize_content', $prompt);
    }

    /**
     * High-level: Suggest Internal Links
     */
    public function suggest_internal_links(string $current_title, string $content, array $candidate_posts): array {
        $snippet = substr(wp_strip_all_tags($content), 0, 3000);
        $prompt = Prompts::internal_linking($current_title, $snippet, $candidate_posts);
        return $this->generate_json('internal_linking', $prompt);
    }

    /**
     * High-level: Extract Keywords, Entities & Tags
     */
    public function extract_keywords(string $title, string $content): array {
        $snippet = substr(wp_strip_all_tags($content), 0, 3000);
        $prompt = Prompts::extract_keywords($title, $snippet);
        return $this->generate_json('extract_keywords', $prompt);
    }

    /**
     * High-level: Expand a seed keyword into a clustered keyword plan
     */
    public function research_keywords(string $seed_keyword, string $locale = ''): array {
        $locale = $locale ?: Options::get('ai_language', 'en');
        $prompt = Prompts::keyword_research($seed_keyword, $locale);
        return $this->generate_json('keyword_research', $prompt);
    }
}
