<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\AiProviderException;
use SeoWorld\AI\Pricing;
use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class OpenAiProvider implements ProviderInterface {
    use ProviderHelpers;

    const API_URL = 'https://api.openai.com/v1/chat/completions';
    const DEFAULT_BASE_URL = 'https://api.openai.com/v1';

    public function get_id(): string {
        return 'openai';
    }

    public function get_name(): string {
        return 'OpenAI';
    }

    public function get_available_models(): array {
        return [
            'gpt-4o-mini' => 'GPT-4o Mini (Fast & Cost-Efficient - Recommended)',
            'gpt-4o'      => 'GPT-4o (Most Intelligent Flagship)',
            'o3-mini'     => 'o3-mini (Advanced Reasoning)',
            'gpt-4-turbo' => 'GPT-4 Turbo',
        ];
    }

    public function get_base_url(): string {
        $custom = trim((string) Options::get('openai_base_url', ''));
        if (!empty($custom)) {
            return rtrim($custom, '/');
        }
        return self::DEFAULT_BASE_URL;
    }

    public function get_endpoint(): string {
        return $this->chat_endpoint('', $this->get_base_url());
    }

    private function get_api_key(): string {
        return trim((string) Options::get('openai_api_key', ''));
    }

    private function get_model(): string {
        return Options::get('openai_model', 'gpt-4o-mini');
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('OpenAI API key is missing.', 'seo-world')];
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
            return ['success' => false, 'message' => __('Please enter an API Key to fetch models.', 'seo-world')];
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

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status !== 200 || empty($body['data'])) {
            $err = $body['error']['message'] ?? sprintf(__('Endpoint returned HTTP %d', 'seo-world'), $status);
            return ['success' => false, 'message' => $err];
        }

        $models = [];
        foreach ($body['data'] as $item) {
            if (!empty($item['id'])) {
                $id = $item['id'];
                $models[] = [
                    'id'   => $id,
                    'name' => $id,
                ];
            }
        }

        // Sort so popular models appear first
        usort($models, function($a, $b) {
            $prio = ['gpt-4o' => 1, 'gpt-4o-mini' => 2, 'o3-mini' => 3, 'gpt-4-turbo' => 4, 'gpt-4' => 5, 'gpt-3.5-turbo' => 6];
            $rankA = $prio[$a['id']] ?? 999;
            $rankB = $prio[$b['id']] ?? 999;
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            return strcmp($a['id'], $b['id']);
        });

        return [
            'success' => true,
            'models'  => $models,
            'message' => sprintf(__('Found %d models available from endpoint.', 'seo-world'), count($models)),
        ];
    }

    public function generate_text(string $prompt, array $options = []): array {
        $api_key = !empty($options['api_key']) ? trim($options['api_key']) : $this->get_api_key();
        if (empty($api_key)) {
            throw new AiProviderException(
                __('OpenAI API key is missing. Please configure it in SEO World AI settings.', 'seo-world'),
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
            throw AiProviderException::from_http((int) $status, $error_msg, 'OpenAI');
        }

        if (!is_array($data)) {
            throw new AiProviderException(
                __('Invalid JSON response received from OpenAI.', 'seo-world'),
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
            $options['system'] = 'You are an SEO algorithm that strictly returns valid, minified JSON without markdown code fences.';
        } else {
            $options['system'] .= ' Return ONLY a valid JSON object.';
        }

        $result = $this->generate_text($prompt, $options);
        $decoded = $this->decode_json_text($result['text'], 'OpenAI');

        return [
            'data'              => $decoded,
            'prompt_tokens'     => $result['prompt_tokens'],
            'completion_tokens' => $result['completion_tokens'],
            'cost'              => $result['cost'],
        ];
    }
}
