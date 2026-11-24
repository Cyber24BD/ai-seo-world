<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\ProviderInterface;
use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

class GeminiProvider implements ProviderInterface {
    public function get_id(): string {
        return 'gemini';
    }

    public function get_name(): string {
        return 'Google Gemini';
    }

    public function get_available_models(): array {
        return [
            'gemini-1.5-flash' => 'Gemini 1.5 Flash (Ultra Fast & Cost-Effective)',
            'gemini-2.0-flash' => 'Gemini 2.0 Flash (Next-Gen Performance)',
            'gemini-1.5-pro'   => 'Gemini 1.5 Pro (Deep Multimodal & Long Context)',
        ];
    }

    private function get_api_key(): string {
        return trim(Options::get('gemini_api_key', ''));
    }

    private function get_model(): string {
        return Options::get('gemini_model', 'gemini-1.5-flash');
    }

    public function test_connection(string $api_key = '', string $base_url = '', string $model = ''): array {
        $key = !empty($api_key) ? trim($api_key) : $this->get_api_key();
        if (empty($key)) {
            return ['success' => false, 'message' => __('Google Gemini API key is missing.', 'seo-world')];
        }

        $chosen_model = !empty($model) ? trim($model) : $this->get_model();

        try {
            $options = ['model' => $chosen_model];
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
            return ['success' => false, 'message' => __('Please enter a Google AI Studio API Key to fetch models.', 'seo-world')];
        }

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($key);
        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
        $response = wp_remote_get($endpoint, ['timeout' => $timeout]);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status !== 200 || empty($body['models'])) {
            $err = $body['error']['message'] ?? sprintf(__('Gemini API returned HTTP %d', 'seo-world'), $status);
            return ['success' => false, 'message' => $err];
        }

        $models = [];
        foreach ($body['models'] as $m) {
            $supported = $m['supportedGenerationMethods'] ?? [];
            if (in_array('generateContent', $supported, true)) {
                $raw_name = $m['name'] ?? '';
                $id = str_replace('models/', '', $raw_name);
                $name = $m['displayName'] ?? $id;
                $models[] = [
                    'id'   => $id,
                    'name' => $name . ' (' . $id . ')',
                ];
            }
        }

        return [
            'success' => true,
            'models'  => $models,
            'message' => sprintf(__('Found %d Gemini models supporting content generation.', 'seo-world'), count($models)),
        ];
    }

    public function generate_text(string $prompt, array $options = []): array {
        $api_key = !empty($options['api_key']) ? trim($options['api_key']) : $this->get_api_key();
        if (empty($api_key)) {
            throw new \Exception(__('Google Gemini API key is missing. Please configure it in SEO World AI settings.', 'seo-world'));
        }

        $model = !empty($options['model']) ? $options['model'] : $this->get_model();
        $temperature = isset($options['temperature']) ? (float)$options['temperature'] : 0.7;
        $max_tokens = isset($options['max_tokens']) ? (int)$options['max_tokens'] : 1500;
        $system_prompt = !empty($options['system']) ? $options['system'] : 'You are an elite, world-class SEO strategist and copywriter.';

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($api_key);

        $payload = [
            'contents' => [
                [
                    'role'  => 'user',
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature'     => $temperature,
                'maxOutputTokens' => $max_tokens,
            ]
        ];

        if (!empty($system_prompt)) {
            $payload['systemInstruction'] = [
                'parts' => [
                    ['text' => $system_prompt]
                ]
            ];
        }

        if (!empty($options['json'])) {
            $payload['generationConfig']['responseMimeType'] = 'application/json';
        }

        $timeout = (int) apply_filters('seo_world_http_timeout', 15);
        $response = wp_remote_post($url, [
            'timeout' => $timeout,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode($payload),
        ]);

        if (is_wp_error($response)) {
            throw new \Exception(sprintf(__('AI Request Error: %s', 'seo-world'), $response->get_error_message()));
        }

        $status = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $data = json_decode($raw_body, true);

        if ($status !== 200) {
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : __('Gemini API error occurred (Status ' . $status . ')', 'seo-world');
            throw new \Exception($error_msg);
        }

        $content = isset($data['candidates'][0]['content']['parts'][0]['text']) ? trim($data['candidates'][0]['content']['parts'][0]['text']) : '';
        $prompt_tokens = isset($data['usageMetadata']['promptTokenCount']) ? (int)$data['usageMetadata']['promptTokenCount'] : 0;
        $completion_tokens = isset($data['usageMetadata']['candidatesTokenCount']) ? (int)$data['usageMetadata']['candidatesTokenCount'] : 0;

        $cost = ($prompt_tokens * 0.000000075) + ($completion_tokens * 0.0000003);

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
