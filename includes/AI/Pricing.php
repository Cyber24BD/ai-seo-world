<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Per-provider / per-model token pricing in USD.
 *
 * Rates are expressed per 1,000,000 tokens as [input, output] and can be
 * extended with the `seo_world_ai_model_pricing` filter.
 */
class Pricing {
    /**
     * @var array|null
     */
    private static $rates = null;

    /**
     * Raw rate table (USD per 1M tokens).
     *
     * @return array
     */
    public static function get_table(): array {
        if (self::$rates === null) {
            self::$rates = [
                'openai' => [
                    'gpt-4o-mini' => [0.15, 0.60],
                    'gpt-4o'      => [2.50, 10.00],
                    'o3-mini'     => [1.10, 4.40],
                    'o1-mini'     => [1.10, 4.40],
                    'o1-preview'  => [15.00, 60.00],
                    'gpt-4-turbo' => [10.00, 30.00],
                    'gpt-4'       => [30.00, 60.00],
                    'gpt-3.5-turbo' => [0.50, 1.50],
                ],
                'openrouter' => [
                    'deepseek/deepseek-chat'            => [0.27, 1.10],
                    'deepseek/deepseek-r1'              => [0.55, 2.19],
                    'anthropic/claude-3.5-sonnet'       => [3.00, 15.00],
                    'anthropic/claude-3.5-haiku'        => [0.80, 4.00],
                    'openai/gpt-4o-mini'                => [0.15, 0.60],
                    'openai/gpt-4o'                     => [2.50, 10.00],
                    'google/gemini-2.0-flash-exp:free'  => [0.00, 0.00],
                    'google/gemini-2.0-flash-001'       => [0.10, 0.40],
                    'google/gemini-1.5-flash'           => [0.075, 0.30],
                    'meta-llama/llama-3.3-70b-instruct' => [0.12, 0.30],
                    'mistralai/mistral-large-2411'      => [2.00, 6.00],
                    'qwen/qwen-2.5-72b-instruct'        => [0.35, 0.40],
                ],
                'anthropic' => [
                    'claude-3-5-haiku-20241022'  => [0.80, 4.00],
                    'claude-3-5-haiku'           => [0.80, 4.00],
                    'claude-3-5-sonnet-20241022' => [3.00, 15.00],
                    'claude-3-5-sonnet'          => [3.00, 15.00],
                    'claude-3-opus-20240229'     => [15.00, 75.00],
                    'claude-3-opus'              => [15.00, 75.00],
                    'claude-3-haiku-20240307'    => [0.25, 1.25],
                    'claude-3-haiku'             => [0.25, 1.25],
                ],
                'gemini' => [
                    'gemini-2.0-flash-exp' => [0.00, 0.00],
                    'gemini-2.0-flash'     => [0.10, 0.40],
                    'gemini-1.5-flash'     => [0.075, 0.30],
                    'gemini-1.5-pro'       => [1.25, 5.00],
                ],
                'deepseek' => [
                    'deepseek-chat'     => [0.14, 0.28],
                    'deepseek-reasoner' => [0.55, 2.19],
                ],
            ];
            self::$rates = apply_filters('seo_world_ai_model_pricing', self::$rates);
        }
        return self::$rates;
    }

    /**
     * Resolve [input, output] rates per 1M tokens for a provider/model pair.
     *
     * @param string $provider
     * @param string $model
     * @return array{0:float,1:float}
     */
    public static function get_rates(string $provider, string $model): array {
        $provider = strtolower(trim($provider));
        $model    = strtolower(trim($model));
        $table    = self::get_table();
        $provider_table = isset($table[$provider]) && is_array($table[$provider]) ? $table[$provider] : [];

        // Free variants on OpenRouter / Gemini never cost tokens.
        if (strpos($model, ':free') !== false || substr($model, -5) === '-free') {
            return [0.0, 0.0];
        }

        if (isset($provider_table[$model])) {
            return [(float) $provider_table[$model][0], (float) $provider_table[$model][1]];
        }

        // Longest prefix match handles dated snapshots and minor variants
        // (e.g. claude-3-5-sonnet-20241022 -> claude-3-5-sonnet).
        $keys = array_keys($provider_table);
        usort($keys, function ($a, $b) {
            return strlen($b) <=> strlen($a);
        });
        foreach ($keys as $key) {
            if ($key !== '' && strpos($model, $key) === 0) {
                return [(float) $provider_table[$key][0], (float) $provider_table[$key][1]];
            }
        }

        // Provider-level fallback keeps estimates sane for unknown/custom models.
        $fallbacks = [
            'openai'     => [0.15, 0.60],
            'openrouter' => [0.15, 0.60],
            'anthropic'  => [0.80, 4.00],
            'gemini'     => [0.075, 0.30],
            'deepseek'   => [0.14, 0.28],
        ];
        $fallback = $fallbacks[$provider] ?? [0.15, 0.60];
        return [(float) $fallback[0], (float) $fallback[1]];
    }

    /**
     * Estimate USD cost for a request.
     *
     * @param string $provider
     * @param string $model
     * @param int $prompt_tokens
     * @param int $completion_tokens
     * @return float
     */
    public static function estimate(string $provider, string $model, int $prompt_tokens, int $completion_tokens): float {
        $rates = self::get_rates($provider, $model);
        $cost  = ($prompt_tokens * $rates[0] / 1000000) + ($completion_tokens * $rates[1] / 1000000);
        return round((float) $cost, 6);
    }
}
