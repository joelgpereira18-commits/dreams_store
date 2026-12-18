<?php
/**
 * Rate Limiting (session-based)
 */

namespace App\Core;

class RateLimiter
{
    public static function check(string $action, string $identifier, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        $key = "rate_limit_{$action}_{$identifier}";
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = [];
        }

        $_SESSION[$key] = array_filter($_SESSION[$key], fn($ts) => $now - $ts < $windowSeconds);

        if (count($_SESSION[$key]) >= $maxAttempts) {
            return false;
        }

        $_SESSION[$key][] = $now;
        return true;
    }

    public static function remaining(string $action, string $identifier, int $maxAttempts = 5, int $windowSeconds = 300): int
    {
        $key = "rate_limit_{$action}_{$identifier}";
        $now = time();

        if (!isset($_SESSION[$key])) {
            return $maxAttempts;
        }

        $valid = array_filter($_SESSION[$key], fn($ts) => $now - $ts < $windowSeconds);
        return max(0, $maxAttempts - count($valid));
    }

    public static function reset(string $action, string $identifier): void
    {
        $key = "rate_limit_{$action}_{$identifier}";
        unset($_SESSION[$key]);
    }
}