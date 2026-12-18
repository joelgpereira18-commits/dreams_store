<?php
/**
 * Secure Session Management
 */

namespace App\Core;

class Session
{
    public static function init(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $config = \appConfig();
            $isProduction = ($config['env'] ?? 'production') === 'production';

            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', $isProduction ? '1' : '0');
            ini_set('session.cookie_samesite', $isProduction ? 'Strict' : 'Lax');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.gc_maxlifetime', (string)$config['session_lifetime']);

            session_set_cookie_params([
                'lifetime' => $config['session_lifetime'],
                'path' => '/',
                'domain' => '',
                'secure' => $isProduction,
                'httponly' => true,
                'samesite' => $isProduction ? 'Strict' : 'Lax',
            ]);

            session_start();
        }
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function delete(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, $value = null)
    {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
        } else {
            $val = $_SESSION['_flash'][$key] ?? null;
            unset($_SESSION['_flash'][$key]);
            return $val;
        }
    }
}