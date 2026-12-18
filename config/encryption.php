<?php
/**
 * Encryption Utilities
 * Uses AES-256-GCM (authenticated encryption) with key from environment
 */

require_once __DIR__ . '/config.php';

/**
 * Encrypt data using AES-256-GCM
 * Returns: base64 encoded (IV + ciphertext + auth tag)
 */
function encrypt_data(string $data): string {
    if ($data === '') return '';

    // Phone numbers (9 digits) are not encrypted
    if (preg_match('/^[0-9]{9}$/', $data)) {
        return $data;
    }

    try {
        $config = encryptionConfig();
        $key = $config['key'];
        $method = $config['method'];

        // Generate random IV (12 bytes for GCM)
        $iv = random_bytes(12);

        // Encrypt with authentication tag
        $ciphertext = openssl_encrypt(
            $data,
            $method,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new Exception('Encryption failed');
        }

        // Combine: IV (12) + ciphertext + tag (16)
        // Encode as base64 for storage
        return base64_encode($iv . $ciphertext . $tag);

    } catch (Exception $e) {
        error_log("Encryption error: " . $e->getMessage());
        return $data; // Fail open for non-critical data, but log error
    }
}

/**
 * Decrypt data using AES-256-GCM
 * Expects base64 encoded (IV + ciphertext + auth tag)
 */
function decrypt_data(string $encrypted_data): string {
    if ($encrypted_data === '') return '';

    // Phone numbers (9 digits) are not encrypted
    if (preg_match('/^[0-9]{9}$/', $encrypted_data)) {
        return $encrypted_data;
    }

    try {
        $config = encryptionConfig();
        $key = $config['key'];
        $method = $config['method'];

        // Decode from base64
        $raw = base64_decode($encrypted_data, true);
        if ($raw === false) {
            // Not base64, might be legacy unencrypted data
            return $encrypted_data;
        }

        // Need at least IV (12) + tag (16) = 28 bytes
        if (strlen($raw) < 28) {
            return $encrypted_data;
        }

        // Extract components
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, -16);
        $ciphertext = substr($raw, 12, -16);

        // Decrypt with authentication tag verification
        $decrypted = openssl_decrypt(
            $ciphertext,
            $method,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($decrypted === false) {
            error_log("Decryption failed: authentication tag verification failed");
            return $encrypted_data;
        }

        return $decrypted;

    } catch (Exception $e) {
        error_log("Decryption error: " . $e->getMessage());
        return $encrypted_data;
    }
}

/**
 * Check if a value appears to be encrypted
 */
function isEncrypted(string $value): bool {
    if ($value === '') return false;
    // Encrypted values are base64 and at least 28 bytes when decoded
    $raw = base64_decode($value, true);
    return $raw !== false && strlen($raw) >= 28;
}