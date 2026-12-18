<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/conexao.php';

initSecureSession();

// Evitar que o autologin seja processado durante o login manual
$isLoginPage = basename($_SERVER['PHP_SELF']) === '../public/login.php';
$isLogoutPage = basename($_SERVER['PHP_SELF']) === '../public/logout.php';

// Limpar tokens expirados periodicamente (1 vez a cada 100 requisições)
if (rand(1, 100) === 1) {
    $conn->exec("DELETE FROM logintokens WHERE expires_at <= NOW()");
}

// Verificar autologin apenas se não houver sessão ativa E não estiver na página de login/logout
if (empty($_SESSION['cliente_id']) && isset($_COOKIE['autologin_token']) && !$isLoginPage && !$isLogoutPage) {
    try {
        $token = $_COOKIE['autologin_token'];
        
        // Verificar se o token é válido
        $stmt = $conn->prepare("SELECT c.*, lt.token 
                              FROM clientes c 
                              JOIN logintokens lt ON c.id = lt.cliente_id 
                              WHERE lt.token = ? AND lt.expires_at > NOW() AND c.bloqueado = 0");
        $stmt->execute([$token]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cliente) {
            // Login bem-sucedido
            $_SESSION['cliente_id'] = $cliente['id'];
            $_SESSION['cliente_nome'] = $cliente['nome'];
            $_SESSION['cliente_email'] = $cliente['email'];
            $_SESSION['autologin'] = true; // Flag para identificar que foi autologin
            
            // Renovar token (atualizar expiração)
            $newExpires = date('Y-m-d H:i:s', strtotime('+30 days'));
            $stmt = $conn->prepare("UPDATE logintokens SET expires_at = ? WHERE token = ?");
            $stmt->execute([$newExpires, $token]);
            
            // Renovar cookie
            setcookie('autologin_token', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
            
            // Redirecionar para página inicial se estiver na página de login
            if ($isLoginPage) {
                header('Location: index.php');
                exit();
            }
        } else {
            // Token inválido ou expirado - limpar cookie
            setcookie('autologin_token', '', time() - 3600, '/', '', true, true);
        }
        
    } catch (Exception $e) {
        error_log("Erro no autologin: " . $e->getMessage());
        setcookie('autologin_token', '', time() - 3600, '/', '', true, true);
    }
}

// Função para criar token
function criarAutologinToken($cliente_id, $conn) {
    // Primeiro, remover tokens antigos do mesmo cliente
    $stmt = $conn->prepare("DELETE FROM logintokens WHERE cliente_id = ?");
    $stmt->execute([$cliente_id]);
    
    // Criar novo token
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
    
    $stmt = $conn->prepare("INSERT INTO logintokens (cliente_id, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$cliente_id, $token, $expires_at]);
    
    // Definir cookie
    setcookie('autologin_token', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
    
    return $token;
}

// Função para fazer logout (deve ser usada na página de logout)
function fazerLogoutAutologin($conn) {
    if (isset($_COOKIE['autologin_token'])) {
        $token = $_COOKIE['autologin_token'];
        
        // Remover token da base de dados
        $stmt = $conn->prepare("DELETE FROM logintokens WHERE token = ?");
        $stmt->execute([$token]);
        
        // Limpar cookie
        setcookie('autologin_token', '', time() - 3600, '/', '', true, true);
    }
    
    // Destruir sessão
    $_SESSION = array();
    session_destroy();
}

// Função para remover token (quando usuário desativa "lembrar-me")
function removerAutologinToken($cliente_id, $conn) {
    // Remover tokens do cliente
    $stmt = $conn->prepare("DELETE FROM logintokens WHERE cliente_id = ?");
    $stmt->execute([$cliente_id]);
    
    // Limpar cookie
    setcookie('autologin_token', '', time() - 3600, '/', '', true, true);
}
?>