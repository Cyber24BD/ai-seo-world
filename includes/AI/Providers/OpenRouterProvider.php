<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\AiProviderException;
use SeoWorld\AI\Pricing;
use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * OpenRouter AI Provider
 * Unified gateway to 200+ state-of-the-art LLMs (Claude, DeepSeek, Llama, GPT-4o, Qwen, Mistral).
 */
class OpenRouterProvider implements ProviderInterface {
    use ProviderHelpers;

    const DEFAULT_BASE_URL = 'https://openrouter.ai/api/v1';

    public function get_id(): string {
        return 'openrouter';
    }

    public function get_name(): string {
        return 'OpenRouter (200+ AI Models)';
    }

    public function get_available_models(): array {
        return [
            'deepseek/deepseek-chat'            => 'DeepSeek V3 (Fast & Affordable - Recommended)',
            'deepseek/deepseek-r1'              => 'DeepSeek R1 (State-of-the-Art Reasoning)',
            'anthropic/claude-3.5-sonnet'       => 'Anthropic: Claude 3.5 Sonnet',
            'openai/gpt-4o-mini'                => 'OpenAI: GPT-4o Mini',
            'openai/gpt-4o'                     => 'OpenAI: GPT-4o Flagship',
            'google/gemini-2.0-flash-exp:free'  => 'Google: Gemini 2.0 Flash (Free Tier)',
            'meta-llama/llama-3.3-70b-instruct' => 'Meta: Llama 3.3 70B Instruct',
            'mistralai/mistral-large-2411'      => 'Mistral: Mistral Large 2411',
            'qwen/qwen-2.5-72b-instruct'        => 'Qwen: Qwen 2.5 72B Instruct',
            'custom'                            => 'Custom Model ID (Specified below)',
        ];
    }

    public function get_base_url(): string {
        $custom = trim((string) Options::get('openrouter_base_url', ''));
        if (!empty($custom)) {
            return rtrim($custom, '/');
        }
        return self::DEFAULT_BASE_URL;
    }

    public function get_endpoint(): string {
        return $this->chat_endpoint('', $this->get_base_url());
    }

    private function get_api_key(): string {
        return trim((string) Options::get('openrouter_api_key', ''));
    }

    private function get_model(): string {
        $selected = Options::get('openrouter_model', 'deepseek/deepseek-chat');
        if ($selected === 'custom') {
            $custom = trim((string) Options::get('openrouter_custom_model', ''));
            if (!empty($custom)) {
                return $custom;
            }
        }
        return $selected;
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('OpenRouter API key is missing.', 'seo-world')];
        }

        $chosen_model = !empty($model) ? trim($model) : $this->get_model();

        try {
            $options = ['max_tokens' => 5, 'model' => $chosen_model, 'api_key' => $key];
            if (!empty($base_url)) {
                $options['base_url'] = $base_url;
            }

            $this->generate_text('Respond with one word: Connected.', $options);
            return [
                'success' => true,
                'message' => sprintf(__('Connection verified & secure! Model "%s" responded successfully.', 'seo-world'), esc_html($chosen_model)),
            ];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function fetch_remote_models(string $api_key = '', string $base_url = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('Please enter an OpenRouter API Key to fetch models.', 'seo-world')];
        }

        $endpoint = $this->models_endpoint($base_url, $this->get_base_url());

        $timeout = (int) apply_filters('seo_world_http_timeout', 40);
        $response = wp_remote_get($endpoint, [
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'HTTP-Referer'  => esc_url_raw(home_url()),
                'X-Title'       => sanitize_text_field(get_bloginfo('name')) . ' (SEO World AI)',
                'Content-Type'  => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status !== 200 || empty($body['data'])) {
            $err = $body['error']['message'] ?? sprintf(__('OpenRouter returned HTTP %d', 'seo-world'), $status);
            return ['success' => false, 'message' => $err];
        }

        $models = [];
        foreach ($body['data'] as $item) {
            if (!empty($item['id'])) {
                $id = $item['id'];
                $name = !empty($item['name']) ? $item['name'] . ' (' . $id . ')' : $id;
                $models[] = [
                    'id'   => $id,
                    'name' => $name,
                ];
            }
        }

        // Prioritize popular OpenRouter models
        usort($models, function($a, $b) {
            $prio = [
                'deepseek/deepseek-chat'            => 1,
                'deepseek/deepseek-r1'              => 2,
                'anthropic/claude-3.5-sonnet'       => 3,
                'openai/gpt-4o-mini'                => 4,
                'openai/gpt-4o'                     => 5,
                'google/gemini-2.0-flash-exp:free'  => 6,
                'meta-llama/llama-3.3-70b-instruct' => 7,
            ];
            $rankA = $prio[$a['id']] ?? 999;
            $rankB = $prio[$b['id']] ?? 999;
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            return strcmp($a['name'], $b['name']);
        });

        return [
            'success' => true,
            'models'  => $models,
            'message' => sprintf(__('Found %d models from OpenRouter catalog.', 'seo-world'), count($models)),
        ];
    }

    public function generate_text(string $prompt, array $options = []): array {
        $api_key = !empty($options['api_key']) ? trim($options['api_key']) : $this->get_api_key();
        if (empty($api_key)) {
            throw new AiProviderException(
                __('OpenRouter API key is missing. Please configure it in SEO World AI settings.', 'seo-world'),
                AiProviderException::CODE_CONFIG
            );
        }

        $model = !empty($options['model']) ? $options['model'] : $this->get_model();
        $temperature = isset($options['temperature']) ? (float)$options['temperature'] : 0.7;
        $max_tokens = isset($options['max_tokens']) ? (int)$options['max_tokens'] : 1500;
        $system_prompt = !empty($options['system']) ? $options['system'] : 'You are an elite, world-class SEO strategist and copywriter.';

        $messages = [
            ['role' => 'system', 'content' => $system_prompt],
            ['role' => 'user', 'content' => $prompt]
        ];

        $body = [
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => $temperature,
            'max_tokens'  => $max_tokens,
        ];

        if (!empty($options['json'])) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $endpoint = $this->chat_endpoint(isset($options['base_url']) ? (string) $options['base_url'] : '', $this->get_base_url());

        $timeout = (int) apply_filters('seo_world_http_timeout', 40);
        $response = wp_remote_post($endpoint, [
            'timeout'     => $timeout,
            'headers'     => [
                'Authorization' => 'Bearer ' . $api_key,
                'HTTP-Referer'  => esc_url_raw(home_url()),
                'X-Title'       => sanitize_text_field(get_bloginfo('name')) . ' (SEO World AI)',
                'Content-Type'  => 'application/json',
            ],
            'body'        => wp_json_encode($body),
        ]);

        if (is_wp_error($response)) {
            throw AiProviderException::from_wp_error($response);
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $data = json_decode($raw_body, true);

        if ($status !== 200) {
            $error_msg = (is_array($data) && isset($data['error']['message'])) ? $data['error']['message'] : '';
            throw AiProviderException::from_http((int) $status, $error_msg, 'OpenRouter');
        }

        if (!is_array($data)) {
            throw new AiProviderException(
                __('Invalid JSON response received from OpenRouter.', 'seo-world'),
                AiProviderException::CODE_INVALID_RESPONSE
            );
        }

        $content = isset($data['choices'][0]['message']['content']) ? trim($data['choices'][0]['message']['content']) : '';
        $prompt_tokens = isset($data['usage']['prompt_tokens']) ? (int)$data['usage']['prompt_tokens'] : 0;
        $completion_tokens = isset($data['usage']['completion_tokens']) ? (int)$data['usage']['completion_tokens'] : 0;

        // OpenRouter reports the real credit cost when available; otherwise estimate.
        $reported_cost = 0.0;
        if (isset($data['usage']['cost'])) {
            $reported_cost = (float) $data['usage']['cost'];
        } elseif (isset($data['usage']['total_cost'])) {
            $reported_cost = (float) $data['usage']['total_cost'];
        }
        $cost = $reported_cost > 0 ? $reported_cost : Pricing::estimate($this->get_id(), $model, $prompt_tokens, $completion_tokens);

        return [
            'text'              => $content,
            'prompt_tokens'     => $prompt_tokens,
            'completion_tokens' => $completion_tokens,
            'cost'              => round($cost, 6),
        ];
    }

    public function generate_json(string $prompt, array $options = []): array {
        $options['json'] = true;
        if (empty($options['system'])) {
            $options['system'] = 'You are an SEO algorithm that strictly returns valid, minified JSON without markdown code fences.';
        } else {
            $options['system'] .= ' Return ONLY a valid JSON object without markdown or formatting.';
        }

        $result = $this->generate_text($prompt, $options);
        $json_data = $this->decode_json_text($result['text'], 'OpenRouter');

        $result['data'] = $json_data;
        return $result;
    }
}
