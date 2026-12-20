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
     * Execute text generation with automated failover, retry, caching and token logging.
     *
     * @param string $action
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    public function generate_text(string $action, string $prompt, array $options = []): array {
        return $this->run('text', $action, $prompt, $options);
    }

    /**
     * Execute JSON generation with automated failover, retry, caching and token logging.
     *
     * @param string $action
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    public function generate_json(string $action, string $prompt, array $options = []): array {
        return $this->run('json', $action, $prompt, $options);
    }

    /**
     * Shared generation pipeline for text and JSON modes.
     *
     * Order: spend policy -> response cache -> primary (with bounded retry) ->
     * backup failover -> log/record success. Timeouts skip failover so a slow
     * provider never doubles the editor wait.
     *
     * @param string $mode 'text' or 'json'
     * @param string $action
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    private function run(string $mode, string $action, string $prompt, array $options): array {
        // Refuse before any provider call when a spend or rate ceiling is reached.
        // Thrown outside the try block so a policy block never triggers failover.
        SpendGuard::assert_can_spend();

        $primary = $this->get_primary_config();
        $provider = $this->get_provider($primary['provider']);
        $primary_opts = $this->build_provider_options($primary, $options);

        $cache_key = $this->build_cache_key($mode, $action, $provider->get_id(), $prompt, $primary_opts);
        $cache_ttl = $this->get_cache_ttl($options);
        if ($cache_ttl > 0 && empty($options['no_cache'])) {
            $cached = get_transient($cache_key);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        try {
            $result = $this->invoke_with_retry($provider, $mode, $prompt, $primary_opts);
            $this->record_success($provider, $primary_opts, $action, $result);
            $this->store_cache($cache_key, $result, $cache_ttl, $options);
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
                $backup_opts = $this->build_provider_options($backup, $options);

                try {
                    $result = $this->invoke_with_retry($backup_provider, $mode, $prompt, $backup_opts);
                    $result['failover_triggered'] = true;
                    $result['failover_from'] = $primary['provider'] . ' (' . $primary['model'] . ')';
                    $result['failover_to']   = $backup['provider'] . ' (' . $backup['model'] . ')';
                    $result['failover_error'] = $primary_exception->getMessage();

                    $this->record_success($backup_provider, $backup_opts, $action . '_failover', $result);
                    $this->store_cache($cache_key, $result, $cache_ttl, $options);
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
     * Build provider request options from a slot configuration.
     *
     * @param array $config
     * @param array $options
     * @return array
     */
    private function build_provider_options(array $config, array $options): array {
        return array_merge([
            'model'    => $config['model'],
            'api_key'  => $config['api_key'],
            'base_url' => $config['base_url'],
        ], $options);
    }

    /**
     * Call a provider with bounded retry + short backoff for retryable errors.
     *
     * @param ProviderInterface $provider
     * @param string $mode
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    private function invoke_with_retry(ProviderInterface $provider, string $mode, string $prompt, array $options): array {
        $max_retries = max(0, (int) apply_filters('seo_world_ai_max_retries', 1));
        $attempt = 0;

        while (true) {
            try {
                return $mode === 'json'
                    ? $provider->generate_json($prompt, $options)
                    : $provider->generate_text($prompt, $options);
            } catch (\Exception $e) {
                // Timeouts are never retried: a second full wait only stalls the editor.
                if ($attempt >= $max_retries || $this->is_timeout_exception($e) || !$this->is_retryable_exception($e)) {
                    throw $e;
                }
                $attempt++;
                $delay_ms = (int) apply_filters('seo_world_ai_retry_delay_ms', 300);
                $delay_ms = max(0, min(5000, $delay_ms));
                if ($delay_ms > 0) {
                    usleep($delay_ms * 1000 * $attempt);
                }
            }
        }
    }

    /**
     * Log a successful call and consume one request of the hourly quota.
     *
     * @param ProviderInterface $provider
     * @param array $options
     * @param string $action
     * @param array $result
     */
    private function record_success(ProviderInterface $provider, array $options, string $action, array $result): void {
        $model = !empty($options['model']) ? $options['model'] : Options::get($provider->get_id() . '_model', $provider->get_id());
        TokenTracker::log(
            $provider->get_id(),
            $model,
            $action,
            $result['prompt_tokens'] ?? 0,
            $result['completion_tokens'] ?? 0,
            $result['cost'] ?? 0.0
        );
        SpendGuard::record_request();
    }

    /**
     * Cache TTL for a request, honouring a per-call override.
     *
     * @param array $options
     * @return int
     */
    private function get_cache_ttl(array $options): int {
        if (isset($options['cache_ttl'])) {
            $ttl = (int) $options['cache_ttl'];
        } else {
            $ttl = (int) Options::get('ai_cache_ttl', 300);
        }
        return max(0, (int) apply_filters('seo_world_ai_cache_ttl', $ttl, $options));
    }

    /**
     * Build a transient key for a deterministic generation request.
     *
     * @param string $mode
     * @param string $action
     * @param string $provider_id
     * @param string $prompt
     * @param array $options
     * @return string
     */
    private function build_cache_key(string $mode, string $action, string $provider_id, string $prompt, array $options): string {
        $relevant = [
            'mode'     => $mode,
            'action'   => $action,
            'provider' => $provider_id,
            'model'    => $options['model'] ?? '',
            'base_url' => $options['base_url'] ?? '',
            'prompt'   => $prompt,
            'system'   => $options['system'] ?? '',
            'json'     => !empty($options['json']),
            'temp'     => $options['temperature'] ?? null,
            'max'      => $options['max_tokens'] ?? null,
        ];
        return 'seo_world_ai_c_' . md5((string) wp_json_encode($relevant));
    }

    /**
     * Persist a successful result in the transient cache.
     *
     * @param string $key
     * @param array $result
     * @param int $ttl
     * @param array $options
     */
    private function store_cache(string $key, array $result, int $ttl, array $options): void {
        if ($ttl <= 0 || !empty($options['no_cache']) || empty($result)) {
            return;
        }
        set_transient($key, $result, $ttl);
    }

    /**
     * Whether a provider failure is transient and safe to retry once.
     *
     * @param \Exception $e
     * @return bool
     */
    private function is_retryable_exception(\Exception $e): bool {
        if ($e instanceof AiProviderException) {
            return $e->is_retryable();
        }
        return false;
    }

    /**
     * Detect a transport timeout so retry/failover can be skipped.
     *
     * @param \Exception $e
     * @return bool
     */
    private function is_timeout_exception(\Exception $e): bool {
        if ($e instanceof AiProviderException) {
            return $e->is_timeout();
        }
        // Backward compatibility for third-party providers still throwing plain \Exception.
        return AiProviderException::looks_like_timeout($e->getMessage());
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
     * High-level: Generate a descriptive alt text for an image attachment.
     */
    public function generate_alt_text(string $title, string $context = '', string $keyword = ''): array {
        $max_length = max(20, (int) Options::get('alt_text_max_length', 125));
        $language   = Options::get('ai_language', 'en');
        $prompt     = Prompts::image_alt_text($title, $context, $keyword, $max_length, $language);
        return $this->generate_json('generate_alt_text', $prompt, ['max_tokens' => 300]);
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
