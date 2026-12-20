<?php
namespace SeoWorld\AI\Providers;

use SeoWorld\AI\AiProviderException;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Small shared helpers for provider endpoint resolution and JSON parsing.
 */
trait ProviderHelpers {
    /**
     * Normalise a custom base URL, falling back to the provider default.
     */
    protected function resolve_base_url(string $base_url, string $default_base): string {
        $base = trim($base_url);
        if ($base === '') {
            $base = $default_base;
        }
        return rtrim($base, '/');
    }

    /**
     * Resolve an OpenAI-compatible chat completions endpoint without
     * double-appending `/chat/completions`.
     */
    protected function chat_endpoint(string $base_url, string $default_base): string {
        $base = $this->resolve_base_url($base_url, $default_base);
        if (preg_match('#/chat/completions/?$#i', $base)) {
            return rtrim($base, '/');
        }
        return $base . '/chat/completions';
    }

    /**
     * Resolve an OpenAI-compatible `/models` endpoint from a base URL that may
     * already include `/chat/completions`.
     */
    protected function models_endpoint(string $base_url, string $default_base): string {
        $base = $this->resolve_base_url($base_url, $default_base);
        $base = preg_replace('#/chat/completions/?$#i', '', $base);
        $base = rtrim($base, '/');
        if (preg_match('#/models$#i', $base)) {
            return $base;
        }
        return $base . '/models';
    }

    /**
     * Decode a JSON HTTP response body into an array.
     *
     * @throws AiProviderException
     */
    protected function decode_json_body(string $raw_body, string $provider_name): array {
        $data = json_decode($raw_body, true);
        if (!is_array($data)) {
            throw new AiProviderException(
                sprintf(__('Invalid JSON response received from %s.', 'seo-world'), $provider_name),
                AiProviderException::CODE_INVALID_RESPONSE
            );
        }
        return $data;
    }

    /**
     * Extract and decode a JSON object/array from model text output.
     *
     * @throws AiProviderException
     */
    protected function decode_json_text(string $text, string $provider_name): array {
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($text));
        $decoded = json_decode($clean, true);

        if (!is_array($decoded)) {
            if (preg_match('/\{[\s\S]*\}|\[[\s\S]*\]/', $clean, $matches)) {
                $decoded = json_decode($matches[0], true);
            }
        }

        if (!is_array($decoded)) {
            throw new AiProviderException(
                sprintf(__('Failed to decode JSON response from %s.', 'seo-world'), $provider_name) . ' Output: ' . substr($text, 0, 150),
                AiProviderException::CODE_INVALID_RESPONSE
            );
        }
        return $decoded;
    }
}
