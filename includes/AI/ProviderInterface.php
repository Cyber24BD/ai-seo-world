<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Interface ProviderInterface
 * Contract for all LLM providers (OpenAI, Gemini, Anthropic, DeepSeek).
 */
interface ProviderInterface {
    /**
     * Provider unique identifier (e.g. 'openai', 'gemini').
     *
     * @return string
     */
    public function get_id(): string;

    /**
     * Provider display name.
     *
     * @return string
     */
    public function get_name(): string;

    /**
     * Available models for this provider.
     *
     * @return array
     */
    public function get_available_models(): array;

    /**
     * Test connection to provider API with optional runtime key, base url, and model.
     *
     * @param string $api_key
     * @param string $base_url
     * @param string $model
     * @return array ['success' => bool, 'message' => string]
     */
    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array;

    /**
     * Dynamically fetch available models directly from provider API.
     *
     * @param string $api_key
     * @param string $base_url
     * @return array ['success' => bool, 'models' => array, 'message' => string]
     */
    public function fetch_remote_models(string $api_key = '', string $base_url = ''): array;

    /**
     * Generate text completion.
     *
     * @param string $prompt
     * @param array $options
     * @return array ['text' => string, 'prompt_tokens' => int, 'completion_tokens' => int, 'cost' => float]
     * @throws \Exception
     */
    public function generate_text(string $prompt, array $options = []): array;

    /**
     * Generate structured JSON output.
     *
     * @param string $prompt
     * @param array $options
     * @return array
     * @throws \Exception
     */
    public function generate_json(string $prompt, array $options = []): array;
}
