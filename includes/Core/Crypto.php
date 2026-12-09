<?php
namespace SeoWorld\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Small cryptographic helpers shared by API clients.
 */
class Crypto {
    /**
     * Encode data as base64url (RFC 4648) for JWT segments.
     */
    public static function base64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
