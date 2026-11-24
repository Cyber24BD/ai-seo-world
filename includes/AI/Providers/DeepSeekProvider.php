<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class DeepSeekProvider implements ProviderInterface {
    const API_URL = 'https://api.deepseek.com/chat/completions';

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
        $custom = trim(Options::get('deepseek_base_url', ''));
        if (!empty($custom)) {
            return rtrim($custom, '/');
        }
        return 'https://api.deepseek.com';
    }

    public function get_endpoint(): string {
        $base = $this->get_base_url();
        if (strpos($base, '/chat/completions') !== false) {
            return $base;
        }
        return $base . '/chat/completions';
    }

    private function get_api_key(): string {
        return trim(Options::get('deepseek_api_key', ''));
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
            $options = ['max_tokens' => 5, 'model' => $chosen_model];
            if (!empty($key)) $options['api_key'] = $key;
            if (!empty($base_url)) $options['base_url'] = $base_url;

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

        $base = !empty($base_url) ? rtrim(trim($base_url), '/') : $this->get_base_url();
        if (substr($base, -17) === '/chat/completions') {
            $base = substr($base, 0, -17);
        }
        $endpoint = $base . '/models';

        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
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
            throw new \Exception(__('DeepSeek API key is missing. Please configure it in SEO World AI settings.', 'seo-world'));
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

        $endpoint = !empty($options['base_url']) ? rtrim($options['base_url'], '/') . '/chat/completions' : $this->get_endpoint();

        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
        $response = wp_remote_post($endpoint, [
            'timeout'     => $timeout,
            'headers'     => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body'        => wp_json_encode($body),
        ]);

        if (is_wp_error($response)) {
            throw new \Exception(sprintf(__('AI Request Error: %s', 'seo-world'), $response->get_error_message()));
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $data = json_decode($raw_body, true);

        if ($status !== 200) {
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : __('DeepSeek API error occurred (Status ' . $status . ')', 'seo-world');
            throw new \Exception($error_msg);
        }

        $content = isset($data['choices'][0]['message']['content']) ? trim($data['choices'][0]['message']['content']) : '';
        $prompt_tokens = isset($data['usage']['prompt_tokens']) ? (int)$data['usage']['prompt_tokens'] : 0;
        $completion_tokens = isset($data['usage']['completion_tokens']) ? (int)$data['usage']['completion_tokens'] : 0;

        $cost = ($prompt_tokens * 0.00000014) + ($completion_tokens * 0.00000028);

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
