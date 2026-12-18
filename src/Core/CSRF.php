<?php
/**
 * CSRF Protection
 */

namespace App\Core;

class CSRF
{
    public static function generate(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validate(string $token): bool
    {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function getTokenField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::generate()) . '">';
    }

    public static function verifyOrFail(): void
    {
        if (!self::validate($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Token CSRF inválido');
        }
    }
}