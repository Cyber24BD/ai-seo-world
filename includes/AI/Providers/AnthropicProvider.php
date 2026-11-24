<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class AnthropicProvider implements ProviderInterface {
    const API_URL = 'https://api.anthropic.com/v1/messages';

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

    private function get_api_key(): string {
        return trim(Options::get('anthropic_api_key', ''));
    }

    private function get_model(): string {
        return Options::get('anthropic_model', 'claude-3-5-haiku-20241022');
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('Anthropic API key is missing.', 'seo-world')];
        }

        $chosen_model = !empty($model) ? trim($model) : $this->get_model();

        try {
            $options = ['max_tokens' => 10, 'model' => $chosen_model];
            if (!empty($key)) $options['api_key'] = $key;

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

        $endpoint = 'https://api.anthropic.com/v1/models';
        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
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
            throw new \Exception(__('Anthropic API key is missing. Please configure it in SEO World AI settings.', 'seo-world'));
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

        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
        $response = wp_remote_post(self::API_URL, [
            'timeout'     => $timeout,
            'headers'     => [
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
                'Content-Type'      => 'application/json',
            ],
            'body'        => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            throw new \Exception(sprintf(__('AI Request Error: %s', 'seo-world'), $response->get_error_message()));
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $data = json_decode($raw_body, true);

        if ($status !== 200) {
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : __('Anthropic API error occurred (Status ' . $status . ')', 'seo-world');
            throw new \Exception($error_msg);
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

        $cost = ($prompt_tokens * 0.0000008) + ($completion_tokens * 0.000004);

        return [
            'text'              => $content,
            'prompt_tokens'     => $prompt_tokens,
            'completion_tokens' => $completion_tokens,
            'cost'              => round($cost, 6),
        ];
    }

    public function generate_json(string $prompt, array $options = []): array {
        if (empty($options['system'])) {
            $options['system'] = 'You are an SEO algorithm that strictly returns valid JSON without markdown code fences.';
        } else {
            $options['system'] .= ' Return ONLY a valid JSON object without markdown or formatting.';
        }

        $result = $this->generate_text($prompt, $options);
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($result['text']));
        $decoded = json_decode($clean, true);

        if ($decoded === null) {
            throw new \Exception(__('AI returned invalid JSON response.', 'seo-world') . ' Output: ' . substr($result['text'], 0, 150));
        }

        return [
            'data'              => $decoded,
            'prompt_tokens'     => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'cost'              => $result['cost'],
        ];
    }
}
