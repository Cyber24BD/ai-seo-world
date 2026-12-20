<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\AiProviderException;
use SeoWorld\AI\Pricing;
use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class DeepSeekProvider implements ProviderInterface {
    use ProviderHelpers;

    const API_URL = 'https://api.deepseek.com/chat/completions';
    const DEFAULT_BASE_URL = 'https://api.deepseek.com';

    public function get_id(): string {
        return 'deepseek';
    }

    public function get_name(): string {
        return 'DeepSeek';
    }

    public function get_available_models(): array {
        return [
            'deepseek-chat'     => 'DeepSeek-V3 (State of the Art & Ultra Cheap)',
            'deepseek-reasoner' => 'DeepSeek-R1 (Reasoning Model)',
        ];
    }

    public function get_base_url(): string {
        $custom = trim((string) Options::get('deepseek_base_url', ''));
        if (!empty($custom)) {
            return rtrim($custom, '/');
        }
        return self::DEFAULT_BASE_URL;
    }

    public function get_endpoint(): string {
        return $this->chat_endpoint('', $this->get_base_url());
    }

    private function get_api_key(): string {
        return trim((string) Options::get('deepseek_api_key', ''));
    }

    private function get_model(): string {
        return Options::get('deepseek_model', 'deepseek-chat');
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('DeepSeek API key is missing.', 'seo-world')];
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
            return ['success' => false, 'message' => __('Please enter a DeepSeek API Key to fetch models.', 'seo-world')];
        }

        $endpoint = $this->models_endpoint($base_url, $this->get_base_url());

        $timeout = (int) apply_filters('seo_world_http_timeout', 40);
        $response = wp_remote_get($endpoint, [
            'timeout' => $timeout,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'Content-Type'  => 'application/json',
            ],
        ]);

        $models = [];
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            if (!empty($body['data'])) {
                foreach ($body['data'] as $item) {
                    if (!empty($item['id'])) {
                        $models[] = [
                            'id'   => $item['id'],
                            'name' => $item['id'],
                        ];
                    }
                }
            }
        }

        // If endpoint didn't return data, use known DeepSeek models
        if (empty($models)) {
            foreach ($this->get_available_models() as $m_id => $m_name) {
                $models[] = ['id' => $m_id, 'name' => $m_name];
            }
        }

        return [
            'success' => true,
            'models'  => $models,
            'message' => sprintf(__('Found %d models for DeepSeek.', 'seo-world'), count($models)),
        ];
    }

    public function generate_text(string $prompt, array $options = []): array {
        $api_key = !empty($options['api_key']) ? trim($options['api_key']) : $this->get_api_key();
        if (empty($api_key)) {
            throw new AiProviderException(
                __('DeepSeek API key is missing. Please configure it in SEO World AI settings.', 'seo-world'),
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
            throw AiProviderException::from_http((int) $status, $error_msg, 'DeepSeek');
        }

        if (!is_array($data)) {
            throw new AiProviderException(
                __('Invalid JSON response received from DeepSeek.', 'seo-world'),
                AiProviderException::CODE_INVALID_RESPONSE
            );
        }

        $content = isset($data['choices'][0]['message']['content']) ? trim($data['choices'][0]['message']['content']) : '';
        $prompt_tokens = isset($data['usage']['prompt_tokens']) ? (int)$data['usage']['prompt_tokens'] : 0;
        $completion_tokens = isset($data['usage']['completion_tokens']) ? (int)$data['usage']['completion_tokens'] : 0;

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
            $options['system'] = 'You are an SEO algorithm that strictly returns valid JSON.';
        } else {
            $options['system'] .= ' Return ONLY a valid JSON object.';
        }

        $result = $this->generate_text($prompt, $options);
        $decoded = $this->decode_json_text($result['text'], 'DeepSeek');

        return [
            'data'              => $decoded,
            'prompt_tokens'     => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'cost'              => $result['cost'],
        ];
    }
}
