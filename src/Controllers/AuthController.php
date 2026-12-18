<?php
/**
 * Authentication Controller
 */

namespace App\Controllers;

use App\Models\User;
use App\Services\EmailService;
use App\Core\RateLimiter;
use App\Core\Session;

class AuthController extends BaseController
{
    private User $userModel;
    private EmailService $emailService;

    public function __construct()
    {
        $this->init();
        $this->userModel = new User();
        $this->emailService = new EmailService();
    }

    public function showLogin(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('/../../public/conta.php');
        }
        $this->view('auth/login', ['title' => 'Login - Dreams']);
    }

    public function login(): void
    {
        $this->requireCsrf();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            Session::flash('error', 'Preencha todos os campos');
            $this->redirect('/../../public/login.php');
        }

        $identifier = 'login_' . $email;
        if (!RateLimiter::check('login', $identifier, 5, 300)) {
            Session::flash('error', 'Muitas tentativas. Tente novamente em 5 minutos');
            $this->redirect('/../../public/login.php');
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['senha'])) {
            Session::flash('error', 'Email ou senha inválidos');
            $this->redirect('/../../public/login.php');
        }

        if ($user['bloqueado']) {
            Session::flash('error', 'Conta bloqueada. Contacte suporte');
            $this->redirect('/../../public/login.php');
        }

        if (!$user['verificado']) {
            Session::flash('warning', 'Email não verificado. Verifique sua caixa de entrada');
            $this->redirect('/../../public/login.php');
        }

        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user_nome', $user['nome']);
        Session::set('user_email', $user['email']);
        RateLimiter::reset('login', $identifier);

        $redirect = Session::get('redirect_after_login', '/../../public/conta.php');
        Session::delete('redirect_after_login');
        $this->redirect($redirect);
    }

    public function showRegister(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('/../../public/conta.php');
        }
        $this->view('auth/register', ['title' => 'Registar - Dreams']);
    }

    public function register(): void
    {
        $this->requireCsrf();

        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        $errors = [];
        if (strlen($nome) < 2) $errors[] = 'Nome muito curto';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido';
        if (strlen($password) < 12) $errors[] = 'Senha deve ter no mínimo 12 caracteres';
        if ($password !== $passwordConfirm) $errors[] = 'Senhas não coincidem';

        if ($this->userModel->findByEmail($email)) {
            $errors[] = 'Email já registado';
        }

        if ($errors) {
            Session::flash('error', implode('<br>', $errors));
            $this->redirect('/../../public/registrar.php');
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $userId = $this->userModel->create([
            'nome' => $nome,
            'email' => $email,
            'senha' => $passwordHash,
        ]);

        // Send verification email
        $user = $this->userModel->findById($userId);
        if ($user && $user['token_verificacao']) {
            $this->emailService->sendVerification($email, $nome, $user['token_verificacao']);
        }

        Session::flash('success', 'Registo efetuado! Verifique seu email para ativar a conta');
        $this->redirect('/../../public/login.php');
    }

    public function logout(): void
    {
        Session::destroy();
        $this->redirect('/../../public/login.php');
    }

    public function showForgotPassword(): void
    {
        $this->view('auth/forgot_password', ['title' => 'Recuperar Senha - Dreams']);
    }

    public function forgotPassword(): void
    {
        $this->requireCsrf();

        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Email inválido');
            $this->redirect('/../../public/recuperar_password.php');
        }

        $user = $this->userModel->findByEmail($email);
        // Always show success for security (don't reveal if email exists)
        Session::flash('success', 'Se o email existir, receberá instruções para redefinir a senha');

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $this->userModel->setResetToken($user['id'], $token);
            $this->emailService->sendPasswordReset($email, $user['nome'], $token);
        }

        $this->redirect('/../../public/login.php');
    }

    public function showResetPassword(): void
    {
        $token = $_GET['token'] ?? '';
        if (!$token) {
            $this->redirect('/../../public/login.php');
        }

        $user = $this->userModel->findByResetToken($token);
        if (!$user) {
            Session::flash('error', 'Token inválido ou expirado');
            $this->redirect('/../../public/recuperar_password.php');
        }

        $this->view('auth/reset_password', ['title' => 'Redefinir Senha - Dreams', 'token' => $token]);
    }

    public function resetPassword(): void
    {
        $this->requireCsrf();

        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        $user = $this->userModel->findByResetToken($token);
        if (!$user) {
            Session::flash('error', 'Token inválido ou expirado');
            $this->redirect('/../../public/recuperar_password.php');
        }

        if (strlen($password) < 12 || $password !== $passwordConfirm) {
            Session::flash('error', 'Senha deve ter 12+ caracteres e coincidir');
            $this->redirect("/../../public/reset_password.php?token={$token}");
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->userModel->resetPassword($user['id'], $passwordHash);

        Session::flash('success', 'Senha alterada com sucesso!');
        $this->redirect('/../../public/login.php');
    }

    public function verifyEmail(): void
    {
        $token = $_GET['token'] ?? '';
        if (!$token) {
            Session::flash('error', 'Token inválido');
            $this->redirect('/../../public/login.php');
        }

        if ($this->userModel->verifyEmail($token)) {
            Session::flash('success', 'Email verificado com sucesso! Pode agora fazer login');
        } else {
            Session::flash('error', 'Token inválido ou expirado');
        }
        $this->redirect('/../../public/login.php');
    }

    public function resendVerification(): void
    {
        $this->requireCsrf();

        $email = trim($_POST['email'] ?? '');
        $user = $this->userModel->findByEmail($email);

        Session::flash('success', 'Se o email existir e não estiver verificado, reenviaremos o link');

        if ($user && !$user['verificado'] && $user['token_verificacao']) {
            $this->emailService->sendVerification($email, $user['nome'], $user['token_verificacao']);
        }

        $this->redirect('/../../public/login.php');
    }
}