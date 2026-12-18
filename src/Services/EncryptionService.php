<?php
/**
 * Encryption Service (AES-256-GCM)
 */

namespace App\Services;

class EncryptionService
{
    private string $key;
    private string $method = 'AES-256-GCM';

    public function __construct()
    {
        $config = \encryptionConfig();
        $this->key = $config['key'];
        $this->method = $config['method'];
    }

    public function encrypt(string $data): string
    {
        $iv = random_bytes(12); // 96-bit IV for GCM
        $ciphertext = openssl_encrypt($data, $this->method, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed');
        }
        // Store as base64: IV + ciphertext + tag
        return base64_encode($iv . $ciphertext . $tag);
    }

    public function decrypt(string $encryptedData): string
    {
        $raw = base64_decode($encryptedData, true);
        if ($raw === false || strlen($raw) < 12 + 16) {
            throw new \RuntimeException('Invalid encrypted data');
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, -16);
        $ciphertext = substr($raw, 12, -16);
        $data = openssl_decrypt($ciphertext, $this->method, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($data === false) {
            throw new \RuntimeException('Decryption failed (auth tag mismatch)');
        }
        return $data;
    }
}