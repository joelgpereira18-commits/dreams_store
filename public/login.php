<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();
addSecurityHeaders();

// Se já estiver logado via autologin, redirecionar
if (!empty($_SESSION['cliente_id']) && isset($_SESSION['autologin'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem_login'] = 'Token de segurança inválido.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }

    // Rate limiting: max 10 tentativas de login por 5 minutos
    if (!checkRateLimit('cliente_login', 10, 300)) {
        $_SESSION['mensagem_login'] = 'Muitas tentativas de login. Tente novamente mais tarde.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }

    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    if (empty($email) || empty($senha)) {
        $_SESSION['mensagem_login'] = 'Por favor, preencha email e senha.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE email = ?");
        $stmt->execute([$email]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cliente && password_verify($senha, $cliente['senha'])) {
            // Verificar se a conta está bloqueada
            if ($cliente['bloqueado'] == 1) {
                $_SESSION['mensagem_login'] = 'Conta bloqueada: ' . ($cliente['motivo_bloqueio'] ?? 'Contacte o suporte.');
                $_SESSION['tipo_login'] = 'error';
                header('Location: conta.php');
                exit;
            }

            // VERIFICAR SE EMAIL ESTÁ VERIFICADO
            if (!$cliente['verificado']) {
                $_SESSION['mensagem_login'] = 'Por favor, verifique seu email antes de fazer login. <a href="reenviar_verificacao.php?email=' . urlencode($email) . '" style="color: #d4af37; text-decoration: underline;">Reenviar email de verificação</a>';
                $_SESSION['tipo_login'] = 'error';
                header('Location: conta.php');
                exit;
            }

            // Login bem-sucedido
            $_SESSION['cliente_id'] = $cliente['id'];
            $_SESSION['cliente_nome'] = $cliente['nome'];
            $_SESSION['cliente_email'] = $cliente['email'];
            $_SESSION['autologin'] = false; // Não é autologin

            // Criar token para autologin usando a função
            criarAutologinToken($cliente['id'], $conn);

            $_SESSION['mensagem'] = 'Login realizado com sucesso!';
            $_SESSION['tipo'] = 'success';
            header('Location: index.php');
            exit;

        } else {
            $_SESSION['mensagem_login'] = 'Email ou senha incorretos.';
            $_SESSION['tipo_login'] = 'error';
            header('Location: conta.php');
            exit;
        }

    } catch (Exception $e) {
        $_SESSION['mensagem_login'] = 'Erro ao fazer login: ' . $e->getMessage();
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }
} else {
    header('Location: conta.php');
    exit;
}
?>