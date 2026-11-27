<?php
declare(strict_types=1);

namespace App;

/**
 * Encrypts small secrets (the OpenRouter key) at rest with AES-256-GCM.
 * The encryption key is derived from config('app_key').
 */
class Crypto
{
    public static function encrypt(string $plaintext): string
    {
        $key = self::key();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Could not encrypt the secret. Check that the openssl extension is enabled.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }

    public static function decrypt(?string $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }
        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }

    public static function configured(): bool
    {
        $key = (string) config('app_key', '');
        return strlen($key) >= 16 && !str_contains($key, 'change-me');
    }

    private static function key(): string
    {
        if (!self::configured()) {
            throw new \RuntimeException('Set a strong app_key in config.php before saving API keys.');
        }
        return hash('sha256', (string) config('app_key'), true);
    }
}
