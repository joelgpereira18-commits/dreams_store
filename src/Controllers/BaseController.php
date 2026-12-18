<?php
/**
 * Base Controller
 */

namespace App\Controllers;

use App\Core\Session;
use App\Core\CSRF;
use App\Core\SecurityHeaders;

abstract class BaseController
{
    protected function init(): void
    {
        Session::init();
        SecurityHeaders::apply();
    }

    protected function view(string $view, array $data = []): void
    {
        extract($data);
        $csrfToken = CSRF::generate();
        $flash = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $flash[$type] = Session::flash($type);
        }

        $layout = __DIR__ . "/../Views/layouts/main.php";
        $viewPath = __DIR__ . "/../Views/{$view}.php";

        if (file_exists($layout)) {
            ob_start();
            if (file_exists($viewPath)) {
                include $viewPath;
            }
            $content = ob_get_clean();
            include $layout;
        } elseif (file_exists($viewPath)) {
            include $viewPath;
        } else {
            http_response_code(500);
            echo "View not found: {$view}";
        }
    }

    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function requireCsrf(): void
    {
        CSRF::verifyOrFail();
    }

    protected function isLoggedIn(): bool
    {
        return Session::has('user_id');
    }

    protected function requireAuth(): void
    {
        if (!$this->isLoggedIn()) {
            Session::set('redirect_after_login', $_SERVER['REQUEST_URI'] ?? '/');
            $this->redirect('/../../public/login.php');
        }
    }

    protected function isAdmin(): bool
    {
        return Session::has('admin_id');
    }

    protected function requireAdmin(): void
    {
        if (!$this->isAdmin()) {
            http_response_code(403);
            die('Acesso negado: área administrativa');
        }
    }

    protected function user(): ?array
    {
        if (!$this->isLoggedIn()) return null;
        return [
            'id' => Session::get('user_id'),
            'nome' => Session::get('user_nome'),
            'email' => Session::get('user_email'),
        ];
    }
}