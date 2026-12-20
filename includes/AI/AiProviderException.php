<?php
namespace SeoWorld\AI;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Structured provider failure.
 *
 * Carries an error category, optional HTTP status and whether a retry may help,
 * so AiManager no longer has to guess from the exception message string.
 */
class AiProviderException extends \Exception {
    const CODE_TIMEOUT          = 'timeout';
    const CODE_TRANSPORT        = 'transport_error';
    const CODE_RATE_LIMIT       = 'rate_limit';
    const CODE_AUTH             = 'auth_error';
    const CODE_SERVER           = 'server_error';
    const CODE_INVALID_RESPONSE = 'invalid_response';
    const CODE_CONFIG           = 'config_error';
    const CODE_PROVIDER         = 'provider_error';

    /** @var string */
    private $error_code;

    /** @var int */
    private $http_status;

    /** @var bool */
    private $retryable;

    /**
     * @param string $message
     * @param string $error_code One of the CODE_* constants.
     * @param int $http_status HTTP status when the failure came from a response.
     * @param bool $retryable Whether retrying the same provider may succeed.
     * @param \Throwable|null $previous
     */
    public function __construct(string $message, string $error_code = self::CODE_PROVIDER, int $http_status = 0, bool $retryable = false, ?\Throwable $previous = null) {
        parent::__construct($message, 0, $previous);
        $this->error_code  = $error_code;
        $this->http_status = $http_status;
        $this->retryable   = $retryable;
    }

    /**
     * Build an exception from a WordPress HTTP API error.
     *
     * @param \WP_Error $error
     * @param string $provider_label
     * @return self
     */
    public static function from_wp_error($error, string $provider_label = ''): self {
        $message = $error instanceof \WP_Error ? $error->get_error_message() : __('Unknown HTTP transport error.', 'seo-world');
        $code    = $error instanceof \WP_Error ? (string) $error->get_error_code() : '';

        if ($code === 'http_request_timeout' || self::looks_like_timeout($message)) {
            return new self(
                sprintf(__('AI Request Error: %s', 'seo-world'), $message),
                self::CODE_TIMEOUT,
                0,
                false
            );
        }

        return new self(
            sprintf(__('AI Request Error: %s', 'seo-world'), $message),
            self::CODE_TRANSPORT,
            0,
            true
        );
    }

    /**
     * Build an exception from a non-200 provider response.
     *
     * @param int $status
     * @param string $message
     * @param string $provider_label
     * @return self
     */
    public static function from_http(int $status, string $message = '', string $provider_label = ''): self {
        $label = $provider_label !== '' ? $provider_label . ' ' : '';
        if ($message === '') {
            $message = sprintf(__('%sAPI error occurred (Status %d)', 'seo-world'), $label, $status);
        }

        if ($status === 429) {
            return new self($message, self::CODE_RATE_LIMIT, $status, true);
        }
        if ($status === 408) {
            return new self($message, self::CODE_TIMEOUT, $status, true);
        }
        if ($status === 401 || $status === 403) {
            return new self($message, self::CODE_AUTH, $status, false);
        }
        if ($status >= 500) {
            return new self($message, self::CODE_SERVER, $status, true);
        }

        return new self($message, self::CODE_PROVIDER, $status, false);
    }

    /**
     * Whether a transport error message represents a timeout.
     * Kept in one place; existing custom providers may still throw plain \Exception.
     *
     * @param string $message
     * @return bool
     */
    public static function looks_like_timeout(string $message): bool {
        $message = strtolower($message);
        foreach (['timed out', 'timeout', 'curl error 28', 'operation timed out'] as $needle) {
            if (strpos($message, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    public function get_error_code(): string {
        return $this->error_code;
    }

    public function get_http_status(): int {
        return $this->http_status;
    }

    public function is_retryable(): bool {
        return $this->retryable;
    }

    public function is_timeout(): bool {
        return $this->error_code === self::CODE_TIMEOUT;
    }
}
