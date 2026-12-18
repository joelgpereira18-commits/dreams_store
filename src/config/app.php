<?php
/**
 * Application Configuration
 * Centralized config loader with .env support
 */

// Prevent direct access
if (!defined('APP_STARTED')) {
    define('APP_STARTED', true);

    // Load .env file
    $envPath = __DIR__ . '/../../.env';
    if (file_exists($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if (str_starts_with($line, '#')) continue;
            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                if (strpos($value, '#') !== false) {
                    $value = trim(substr($value, 0, strpos($value, '#')));
                }
                $value = trim($value, '"\'');
                if (!isset($_ENV[$key]) && !isset($_SERVER[$key]) && getenv($key) === false) {
                    putenv("$key=$value");
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }
}

/**
 * Get env variable with type casting
 */
function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?? false;
    if ($value === false) return $default;
    if (in_array(strtolower($value), ['true', 'false'], true)) {
        return strtolower($value) === 'true';
    }
    if (ctype_digit($value) || (str_starts_with($value, '-') && ctype_digit(substr($value, 1)))) {
        return (int)$value;
    }
    if (is_numeric($value) && strpos($value, '.') !== false) {
        return (float)$value;
    }
    return $value;
}

function envRequired(string $key) {
    $value = env($key);
    if ($value === null || $value === '') {
        throw new RuntimeException("Required environment variable '$key' is not set");
    }
    return $value;
}

/**
 * Database configuration
 */
function dbConfig(): array {
    return [
        'host' => envRequired('DB_HOST'),
        'port' => env('DB_PORT', 3306),
        'dbname' => envRequired('DB_NAME'),
        'username' => envRequired('DB_USER'),
        'password' => env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ];
}

/**
 * Stripe configuration
 */
function stripeConfig(): array {
    return [
        'secret_key' => envRequired('STRIPE_SECRET_KEY'),
        'public_key' => envRequired('STRIPE_PUBLIC_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ];
}

/**
 * SMTP configuration
 */
function smtpConfig(): array {
    return [
        'host' => env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => env('SMTP_PORT', 587),
        'username' => envRequired('SMTP_USERNAME'),
        'password' => envRequired('SMTP_PASSWORD'),
        'from_email' => env('SMTP_FROM_EMAIL', env('SMTP_USERNAME')),
        'from_name' => env('SMTP_FROM_NAME', 'Dreams'),
    ];
}

/**
 * Encryption configuration
 */
function encryptionConfig(): array {
    $key = envRequired('ENCRYPTION_KEY');
    if (strlen($key) === 44 && base64_decode($key, true) !== false) {
        $key = base64_decode($key);
    }
    if (strlen($key) !== 32) {
        throw new RuntimeException('ENCRYPTION_KEY must be 32 bytes');
    }
    return ['key' => $key, 'method' => 'AES-256-GCM'];
}

/**
 * Application configuration
 */
function appConfig(): array {
    return [
        'env' => env('APP_ENV', 'production'),
        'debug' => env('APP_DEBUG', false),
        'site_url' => env('SITE_URL', 'http://localhost'),
        'session_lifetime' => env('SESSION_LIFETIME', 7200),
        'csrf_secret' => envRequired('CSRF_SECRET'),
        'rate_limit_login' => env('RATE_LIMIT_LOGIN', 5),
        'rate_limit_window' => env('RATE_LIMIT_WINDOW', 300),
    ];
}