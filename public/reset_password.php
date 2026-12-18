<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem_login'] = 'Token de segurança inválido.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: reset_password.php?token=' . urlencode($token));
        exit;
    }

    $token = $_POST['token'];
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if ($nova_senha !== $confirmar_senha) {
        $_SESSION['mensagem_login'] = 'As passwords não coincidem.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: reset_password.php?token=' . $token);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE token_recuperacao = ? AND recuperacao_expiracao > NOW()");
        $stmt->execute([$token]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($cliente) {
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE clientes SET senha = ?, token_recuperacao = NULL, recuperacao_expiracao = NULL WHERE id = ?");
            $stmt->execute([$senha_hash, $cliente['id']]);
            
            $_SESSION['mensagem_login'] = 'Password alterada com sucesso! Faça login.';
            $_SESSION['tipo_login'] = 'success';
            header('Location: conta.php');
            exit;
        } else {
            $_SESSION['mensagem_login'] = 'Link inválido ou expirado.';
            $_SESSION['tipo_login'] = 'error';
            header('Location: recuperar_password.php');
            exit;
        }
        
    } catch (Exception $e) {
        $_SESSION['mensagem_login'] = 'Erro ao redefinir password: ' . $e->getMessage();
        $_SESSION['tipo_login'] = 'error';
        header('Location: reset_password.php?token=' . $token);
        exit;
    }
}

if (!empty($token)) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE token_recuperacao = ? AND recuperacao_expiracao > NOW()");
        $stmt->execute([$token]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cliente) {
            $_SESSION['mensagem_login'] = 'Link inválido ou expirado.';
            $_SESSION['tipo_login'] = 'error';
            header('Location: recuperar_password.php');
            exit;
        }
    } catch (Exception $e) {
        $_SESSION['mensagem_login'] = 'Erro ao verificar token: ' . $e->getMessage();
        $_SESSION['tipo_login'] = 'error';
        header('Location: recuperar_password.php');
        exit;
    }
} else {
    header('Location: recuperar_password.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Password - Dreams</title>
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #d0e6ff, #e6d0ff);
            margin: 0;
            font-family: 'MiSans', sans-serif;
        }
        
        .reset-form {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            width: 90%;
            max-width: 400px;
            text-align: center;
        }
        
        .form-title {
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .form-input {
            width: 100%;
            padding: 15px 20px;
            margin: 10px 0;
            border: 2px solid #f5f0e6;
            border-radius: 25px;
            font-size: 14px;
            outline: none;
        }
        
        .form-input:focus {
            border-color: #d4af37;
        }
        
        .submit-btn {
            width: 100%;
            padding: 15px;
            margin: 10px 0;
            background: #333;
            color: white;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .submit-btn:hover {
            background: #d4af37;
            transform: translateY(-2px);
        }
        
        .back-link {
            display: block;
            margin-top: 20px;
            color: #8c7566;
            text-decoration: none;
        }
        
        .back-link:hover {
            color: #d4af37;
        }
    </style>
</head>
<body>
    <div class="reset-form">
        <h2 class="form-title">Redefinir Password</h2>
        <p style="color: #666; margin-bottom: 20px;">Crie uma nova password para sua conta</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="password" name="nova_senha" class="form-input" placeholder="Nova password" required minlength="6">
            <input type="password" name="confirmar_senha" class="form-input" placeholder="Confirmar nova password" required minlength="6">
            <button type="submit" class="submit-btn">Redefinir Password</button>
        </form>
        <a href="conta.php" class="back-link">← Voltar ao Login</a>
    </div>
</body>
</html>