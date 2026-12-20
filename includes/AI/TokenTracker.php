<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Tracks AI token usage and estimated spend.
 */
class TokenTracker {
    /**
     * Log an AI generation event.
     *
     * @param string $provider
     * @param string $model
     * @param string $action
     * @param int $prompt_tokens
     * @param int $completion_tokens
     * @param float $cost
     */
    public static function log($provider, $model, $action, $prompt_tokens, $completion_tokens, $cost) {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';

        $wpdb->insert(
            $table,
            [
                'provider'          => sanitize_text_field($provider),
                'model'             => sanitize_text_field($model),
                'action'            => sanitize_text_field($action),
                'prompt_tokens'     => (int) $prompt_tokens,
                'completion_tokens' => (int) $completion_tokens,
                'cost_estimate'     => (float) $cost,
                'created_at'        => current_time('mysql'),
            ],
            ['%s', '%s', '%s', '%d', '%d', '%f', '%s']
        );
    }

    /**
     * Get aggregate usage statistics.
     *
     * @return array
     */
    public static function get_summary() {
        global $wpdb;
        $table = $wpdb->prefix . 'seo_world_ai_logs';

        // Check if table exists
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return [
                'total_calls'  => 0,
                'total_tokens' => 0,
                'total_cost'   => 0.00,
            ];
        }

        $row = $wpdb->get_row("
            SELECT 
                COUNT(*) as total_calls,
                SUM(prompt_tokens + completion_tokens) as total_tokens,
                SUM(cost_estimate) as total_cost
            FROM $table
        ", ARRAY_A);

        return [
            'total_calls'  => (int) ($row['total_calls'] ?? 0),
            'total_tokens' => (int) ($row['total_tokens'] ?? 0),
            'total_cost'   => round((float) ($row['total_cost'] ?? 0), 4),
        ];
    }
}
