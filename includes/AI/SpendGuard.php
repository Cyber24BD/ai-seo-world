<?php
namespace SeoWorld\AI;

use SeoWorld\Core\Options;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Guards the provider account against runaway AI usage.
 *
 * Two independent ceilings, both configurable in Settings -> AI Spend Guard:
 *  - a per-user hourly request limit (transient counter)
 *  - a site-wide daily estimated-spend ceiling (sum of today's logged cost)
 *
 * Both default to a sane value and can be set to 0 to disable.
 */
class SpendGuard {
    const RATE_TRANSIENT_PREFIX = 'seo_world_ai_rl_';

    /**
     * Refuse the request if either ceiling is already reached.
     *
     * @throws SpendLimitException
     */
    public static function assert_can_spend(): void {
        $per_hour = (int) Options::get('ai_rate_limit_per_hour', 20);
        if ($per_hour > 0) {
            $used = self::user_requests_this_hour();
            if ($used >= $per_hour) {
                throw new SpendLimitException(sprintf(
                    __('AI request limit reached: %1$d requests per hour. Try again later or raise the limit in Settings.', 'seo-world'),
                    $per_hour
                ));
            }
        }

        $daily_limit = (float) Options::get('ai_daily_cost_limit', 5.00);
        if ($daily_limit > 0) {
            $spent = self::spent_today();
            if ($spent >= $daily_limit) {
                throw new SpendLimitException(sprintf(
                    __('Daily AI spend limit reached ($%1$s of $%2$s). Raise the limit in Settings to continue.', 'seo-world'),
                    number_format($spent, 2),
                    number_format($daily_limit, 2)
                ));
            }
        }
    }

    /**
     * Count one request against the current user's hourly allowance.
     * Called after a successful generation so failed calls do not consume quota.
     */
    public static function record_request(): void {
        $key = self::rate_key();
        $count = (int) get_transient($key);
        set_transient($key, $count + 1, HOUR_IN_SECONDS);
    }

    /**
     * Requests this user has made in the current rolling hour.
     */
    public static function user_requests_this_hour(): int {
        return (int) get_transient(self::rate_key());
    }

    /**
     * Estimated spend logged so far today, in USD.
     */
    public static function spent_today(): float {
        global $wpdb;

        $table = $wpdb->prefix . 'seo_world_ai_logs';

        // Table may not exist yet on a fresh install before the first upgrade runs.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return 0.0;
        }

        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(cost_estimate) FROM $table WHERE created_at >= %s",
            current_time('Y-m-d') . ' 00:00:00'
        ));

        return round((float) $total, 6);
    }

    /**
     * Remaining daily budget, or null when the ceiling is disabled.
     */
    public static function remaining_today(): ?float {
        $limit = (float) Options::get('ai_daily_cost_limit', 5.00);
        if ($limit <= 0) {
            return null;
        }
        return max(0.0, $limit - self::spent_today());
    }

    /**
     * Per-user transient key for the hourly counter.
     */
    private static function rate_key(): string {
        $user_id = get_current_user_id();
        return self::RATE_TRANSIENT_PREFIX . ($user_id > 0 ? $user_id : 'anon');
    }
}
