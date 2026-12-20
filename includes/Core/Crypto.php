<?php
namespace SeoWorld\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Small cryptographic helpers shared by API clients and option storage.
 */
class Crypto {
    /**
     * Versioned prefix marking an encrypted option value.
     */
    const PREFIX = 'swenc:v1:';

    /**
     * Encode data as base64url (RFC 4648) for JWT segments.
     */
    public static function base64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode base64url data.
     *
     * @param string $data
     * @return string
     */
    public static function base64url_decode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }

    /**
     * Whether a stored value already carries the encryption marker.
     *
     * @param mixed $value
     * @return bool
     */
    public static function is_encrypted($value): bool {
        return is_string($value) && strpos($value, self::PREFIX) === 0;
    }

    /**
     * Whether a usable encryption backend is available.
     *
     * @return bool
     */
    public static function is_available(): bool {
        if (function_exists('sodium_crypto_secretbox')) {
            return self::derive_key() !== '';
        }
        if (function_exists('openssl_encrypt') && function_exists('openssl_get_cipher_methods')) {
            return in_array('aes-256-gcm', openssl_get_cipher_methods(), true) && self::derive_key() !== '';
        }
        return false;
    }

    /**
     * Encrypt a plaintext string.
     *
     * Uses sodium secretbox when available, otherwise OpenSSL AES-256-GCM.
     * Returns the input unchanged for empty values, already-encrypted values,
     * or when no crypto backend / WP salts are available (graceful no-op).
     *
     * @param string $plaintext
     * @return string Ciphertext with the `swenc:v1:` prefix, or plaintext on no-op.
     */
    public static function encrypt(string $plaintext): string {
        if ($plaintext === '' || self::is_encrypted($plaintext)) {
            return $plaintext;
        }

        $key = self::derive_key();
        if ($key === '') {
            return $plaintext;
        }

        if (function_exists('sodium_crypto_secretbox') && function_exists('random_bytes')) {
            try {
                $nonce  = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);
                return self::PREFIX . self::base64url_encode($nonce . $cipher);
            } catch (\Exception $e) {
                // Fall through to OpenSSL below.
            }
        }

        if (function_exists('openssl_encrypt') && function_exists('openssl_get_cipher_methods')
            && in_array('aes-256-gcm', openssl_get_cipher_methods(), true) && function_exists('random_bytes')) {
            try {
                $iv  = random_bytes(12);
                $tag = '';
                $cipher = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, self::PREFIX, 16);
                if ($cipher !== false) {
                    return self::PREFIX . self::base64url_encode($iv . $tag . $cipher);
                }
            } catch (\Exception $e) {
                return $plaintext;
            }
        }

        return $plaintext;
    }

    /**
     * Decrypt a value produced by encrypt(). Plaintext is returned unchanged.
     *
     * @param string $value
     * @return string Plaintext, or an empty string when decryption fails.
     */
    public static function decrypt(string $value): string {
        if (!self::is_encrypted($value)) {
            return $value;
        }

        $key = self::derive_key();
        if ($key === '') {
            return '';
        }

        $raw = self::base64url_decode(substr($value, strlen(self::PREFIX)));
        if ($raw === '') {
            return '';
        }

        if (function_exists('sodium_crypto_secretbox_open')) {
            $nonce_len = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            if (strlen($raw) <= $nonce_len) {
                return '';
            }
            $nonce  = substr($raw, 0, $nonce_len);
            $cipher = substr($raw, $nonce_len);
            $plain  = sodium_crypto_secretbox_open($cipher, $nonce, $key);
            return $plain === false ? '' : $plain;
        }

        if (function_exists('openssl_decrypt') && function_exists('openssl_get_cipher_methods')
            && in_array('aes-256-gcm', openssl_get_cipher_methods(), true)) {
            if (strlen($raw) <= 28) {
                return '';
            }
            $iv         = substr($raw, 0, 12);
            $tag        = substr($raw, 12, 16);
            $ciphertext = substr($raw, 28);
            $plain      = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, self::PREFIX);
            return $plain === false ? '' : $plain;
        }

        return '';
    }

    /**
     * Derive a 32-byte key from the WordPress salts using HKDF-SHA256.
     *
     * @return string Raw key bytes, or empty string when salts are unavailable.
     */
    private static function derive_key(): string {
        $ikm = '';
        $constants = [
            'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY',
            'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT',
        ];
        foreach ($constants as $constant) {
            if (defined($constant)) {
                $ikm .= (string) constant($constant);
            }
        }

        if ($ikm === '' && function_exists('wp_salt')) {
            $ikm = (string) wp_salt('auth') . (string) wp_salt('secure_auth');
        }

        if ($ikm === '') {
            return '';
        }

        $salt = 'seo-world-encryption-salt-v1';
        $info = 'seo-world-encryption-v1';

        if (function_exists('hash_hkdf')) {
            $key = hash_hkdf('sha256', $ikm, 32, $info, $salt);
            return is_string($key) ? $key : '';
        }

        // Manual HKDF-SHA256 (extract + single expand block) for completeness.
        $prk = hash_hmac('sha256', $ikm, $salt, true);
        $okm = hash_hmac('sha256', $info . chr(1), $prk, true);
        return substr($okm, 0, 32);
    }
}
