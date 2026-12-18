<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

$token = $_GET['token'] ?? '';

if (!empty($token)) {
    try {
        // Verificar se o token existe e a conta não está verificada
        $stmt = $pdo->prepare("SELECT id, nome, token_expiracao FROM clientes WHERE token_verificacao = ? AND verificado = 0");
        $stmt->execute([$token]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC); // ⬅️ ADICIONA ISTO
        
        if ($cliente) {
            // Verificar se o token não expirou
            if (strtotime($cliente['token_expiracao']) > time()) {
                // Ativar a conta
                $stmt = $pdo->prepare("UPDATE clientes SET verificado = 1, token_verificacao = NULL, token_expiracao = NULL WHERE id = ?");
                $stmt->execute([$cliente['id']]);
                
                $_SESSION['mensagem_login'] = 'Conta verificada com sucesso! Já pode fazer login.';
                $_SESSION['tipo_login'] = 'success';
                
            } else {
                $_SESSION['mensagem_login'] = 'Link de verificação expirado. <a href="reenviar_verificacao.php" style="color: #d4af37;">Reenviar email de verificação</a>';
                $_SESSION['tipo_login'] = 'error';
            }
        } else {
            $_SESSION['mensagem_login'] = 'Link de verificação inválido ou conta já verificada.';
            $_SESSION['tipo_login'] = 'error';
        }
        
    } catch (Exception $e) {
        $_SESSION['mensagem_login'] = 'Erro ao verificar conta: ' . $e->getMessage();
        $_SESSION['tipo_login'] = 'error';
    }
    
    header('Location: conta.php');
    exit;
} else {
    // Se não houver token, redireciona para a página de login
    header('Location: conta.php');
    exit;
}
?>