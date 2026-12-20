<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\AiProviderException;
use SeoWorld\AI\Pricing;
use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class AnthropicProvider implements ProviderInterface {
    use ProviderHelpers;

    const API_URL = 'https://api.anthropic.com/v1/messages';
    const DEFAULT_BASE_URL = 'https://api.anthropic.com/v1';

    public function get_id(): string {
        return 'anthropic';
    }

    public function get_name(): string {
        return 'Anthropic Claude';
    }

    public function get_available_models(): array {
        return [
            'claude-3-5-haiku-20241022'  => 'Claude 3.5 Haiku (Lightning Fast & Affordable)',
            'claude-3-5-sonnet-20241022' => 'Claude 3.5 Sonnet (Superior Reasoning & Writing)',
            'claude-3-opus-20240229'     => 'Claude 3 Opus (Deep Analysis)',
        ];
    }

    public function get_base_url(): string {
        $custom = trim((string) Options::get('anthropic_base_url', ''));
        if (!empty($custom)) {
            return rtrim($custom, '/');
        }
        return self::DEFAULT_BASE_URL;
    }

    private function get_api_key(): string {
        return trim((string) Options::get('anthropic_api_key', ''));
    }

    private function get_model(): string {
        return Options::get('anthropic_model', 'claude-3-5-haiku-20241022');
    }

    private function get_messages_endpoint(string $base_url = ''): string {
        $base = $this->resolve_base_url($base_url, $this->get_base_url());
        if (preg_match('#/messages/?$#i', $base)) {
            return rtrim($base, '/');
        }
        return $base . '/messages';
    }

    private function get_models_endpoint(string $base_url = ''): string {
        $base = $this->resolve_base_url($base_url, $this->get_base_url());
        $base = preg_replace('#/messages/?$#i', '', $base);
        $base = rtrim($base, '/');
        if (preg_match('#/models$#i', $base)) {
            return $base;
        }
        return $base . '/models';
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('Anthropic API key is missing.', 'seo-world')];
        }

        $chosen_model = !empty($model) ? trim($model) : $this->get_model();

        try {
            $options = ['max_tokens' => 10, 'model' => $chosen_model, 'api_key' => $key];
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
            return ['success' => false, 'message' => __('Please enter an Anthropic API Key to fetch models.', 'seo-world')];
        }

        $endpoint = $this->get_models_endpoint($base_url);
        $timeout = (int) apply_filters('seo_world_http_timeout', 40);
        $response = wp_remote_get($endpoint, [
            'timeout' => $timeout,
            'headers' => [
                'x-api-key'         => $key,
                'anthropic-version' => '2023-06-01',
            ]
        ]);

        $models = [];
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (!empty($body['data'])) {
                foreach ($body['data'] as $item) {
                    if (!empty($item['id'])) {
                        $name = !empty($item['display_name']) ? $item['display_name'] : $item['id'];
                        $models[] = ['id' => $item['id'], 'name' => $name];
                    }
                }
            }
        }

        if (empty($models)) {
            foreach ($this->get_available_models() as $m_id => $m_name) {
                $models[] = ['id' => $m_id, 'name' => $m_name];
            }
        }

        return [
            'success' => true,
            'models'  => $models,
            'message' => sprintf(__('Found %d models for Anthropic.', 'seo-world'), count($models)),
        ];
    }

    public function generate_text(string $prompt, array $options = []): array {
        $api_key = !empty($options['api_key']) ? trim($options['api_key']) : $this->get_api_key();
        if (empty($api_key)) {
            throw new AiProviderException(
                __('Anthropic API key is missing. Please configure it in SEO World AI settings.', 'seo-world'),
                AiProviderException::CODE_CONFIG
            );
        }

        $model = !empty($options['model']) ? $options['model'] : $this->get_model();
        $temperature = isset($options['temperature']) ? (float)$options['temperature'] : 0.7;
        $max_tokens = isset($options['max_tokens']) ? (int)$options['max_tokens'] : 1500;
        $system_prompt = !empty($options['system']) ? $options['system'] : 'You are an elite, world-class SEO strategist and copywriter.';

        $payload = [
            'model'       => $model,
            'max_tokens'  => $max_tokens,
            'temperature' => $temperature,
            'system'      => $system_prompt,
            'messages'    => [
                ['role' => 'user', 'content' => $prompt]
            ]
        ];

        $endpoint = $this->get_messages_endpoint(isset($options['base_url']) ? (string) $options['base_url'] : '');

        $timeout = (int) apply_filters('seo_world_http_timeout', 40);
        $response = wp_remote_post($endpoint, [
            'timeout'     => $timeout,
            'headers'     => [
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type'      => 'application/json',
            ],
            'body'        => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            throw AiProviderException::from_wp_error($response);
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $data = json_decode($raw_body, true);

        if ($status !== 200) {
            $error_msg = (is_array($data) && isset($data['error']['message'])) ? $data['error']['message'] : '';
            throw AiProviderException::from_http((int) $status, $error_msg, 'Anthropic');
        }

        if (!is_array($data)) {
            throw new AiProviderException(
                __('Invalid JSON response received from Anthropic.', 'seo-world'),
                AiProviderException::CODE_INVALID_RESPONSE
            );
        }

        $content = '';
        if (!empty($data['content']) && is_array($data['content'])) {
            foreach ($data['content'] as $block) {
                if (isset($block['type']) && $block['type'] === 'text') {
                    $content .= $block['text'];
                }
            }
        }
        $content = trim($content);

        $prompt_tokens = isset($data['usage']['input_tokens']) ? (int)$data['usage']['input_tokens'] : 0;
        $completion_tokens = isset($data['usage']['output_tokens']) ? (int)$data['usage']['output_tokens'] : 0;

        $reported_cost = isset($data['usage']['cost']) ? (float) $data['usage']['cost'] : 0.0;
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
            $options['system'] = 'You are an SEO algorithm that strictly returns valid JSON without markdown code fences.';
        } else {
            $options['system'] .= ' Return ONLY a valid JSON object without markdown or formatting.';
        }

        $result = $this->generate_text($prompt, $options);
        $decoded = $this->decode_json_text($result['text'], 'Anthropic');

        return [
            'data'              => $decoded,
            'prompt_tokens'     => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'cost'              => $result['cost'],
        ];
    }
}
