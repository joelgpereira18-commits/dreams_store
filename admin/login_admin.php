<?php
/**
 * Admin Login
 * NO BACKDOORS - Clean authentication only
 */

require_once __DIR__ . '/../config/config.php';

// Initialize secure session
initSecureSession();

// Add security headers
addSecurityHeaders();

// Check rate limiting
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit('admin_login', $clientIp, 5, 300)) {
    $error = "Muitas tentativas de login. Tente novamente em 5 minutos.";
}

// If already logged in as admin, redirect
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
    header('Location: backoffice.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = "Token de segurança inválido. Tente novamente.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        require_once __DIR__ . '/../config/conexao.php';

        try {
            $stmt = $pdo->prepare("SELECT * FROM administradores WHERE email = ? AND ativo = 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin) {
                // Verify password using password_verify only
                if (password_verify($password, $admin['password_hash'])) {
                    // Regenerate session ID for security
                    session_regenerate_id(true);

                    $_SESSION['is_admin'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_nome'] = $admin['nome'];
                    $_SESSION['admin_nivel'] = $admin['nivel_acesso'] ?? 'admin';
                    $_SESSION['recovery_access'] = false;

                    // Log successful login
                    error_log("Admin login: {$admin['email']} from IP: {$clientIp}");

                    header('Location: backoffice.php');
                    exit();
                } else {
                    $error = "Credenciais inválidas!";
                    error_log("Failed admin login attempt for: {$email} from IP: {$clientIp}");
                }
            } else {
                $error = "Credenciais inválidas!";
                error_log("Failed admin login attempt for non-existent: {$email} from IP: {$clientIp}");
            }
        } catch (PDOException $e) {
            error_log("Admin login DB error: " . $e->getMessage());
            $error = "Erro temporário. Tente novamente.";
        }
    }
}

// Generate CSRF token for form
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .admin-login { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        .admin-logo { text-align: center; margin-bottom: 30px; font-size: 24px; font-weight: bold; color: #333; }
        .admin-logo span { color: #d4af37; }
        .admin-login h2 { text-align: center; margin-bottom: 30px; color: #333; font-size: 24px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e1e1e1; border-radius: 8px; font-size: 16px; transition: border-color 0.3s; }
        .form-control:focus { outline: none; border-color: #d4af37; }
        .btn-login { width: 100%; padding: 12px; background: #d4af37; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: background 0.3s; }
        .btn-login:hover { background: #b8941f; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #f5c6cb; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #666; text-decoration: none; }
        .back-link a:hover { color: #d4af37; }
    </style>
</head>
<body>
    <div class="admin-login">
        <div class="admin-logo">Dreams<span>.</span> Admin</div>
        <h2>Login Administrativo</h2>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

            <div class="form-group">
                <label for="email">Email Administrativo</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="admin@dreams.pt" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Sua password" required autocomplete="current-password">
            </div>

            <button type="submit" class="btn-login"><i class="ri-login-box-line"></i> Entrar no Backoffice</button>
        </form>

        <div class="back-link">
            <a href="../public/index.php"><i class="ri-arrow-left-line"></i> Voltar para a Loja</a>
        </div>
    </div>
</body>
</html>