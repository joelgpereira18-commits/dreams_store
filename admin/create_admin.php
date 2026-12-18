<?php
/**
 * Script de Criação de Administrador Inicial
 * ⚠️ APAGUE ESTE ARQUIVO APÓS USAR!
 * Acesse via browser: http://localhost/create_admin.php
 * Ou via CLI: php create_admin.php
 */

require_once __DIR__ . '/../config/config.php';

// Inicializa sessão segura
initSecureSession();
addSecurityHeaders();

// Verifica se já existe algum admin
try {
    $pdo = dbConnect();
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM administradores");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    if ($count > 0) {
        // Em produção, bloqueia acesso se já houver admins
        // Comente a linha abaixo se precisar criar admins adicionais
        die('Já existe(m) administrador(es) cadastrado(s). Por segurança, este script está bloqueado. Apague este arquivo após uso.');
    }
} catch (PDOException $e) {
    die('Erro de conexão com banco de dados: ' . $e->getMessage());
}

// Processa formulário
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF inválido. Recarregue a página.';
    } else {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        $nivel = $_POST['nivel_acesso'] ?? 'admin';

        // Validações
        if (empty($nome) || strlen($nome) < 2 || strlen($nome) > 100) {
            $errors[] = 'Nome deve ter entre 2 e 100 caracteres.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email inválido.';
        }

        if (strlen($password) < 12) {
            $errors[] = 'Senha deve ter no mínimo 12 caracteres.';
        }

        if ($password !== $password_confirm) {
            $errors[] = 'Senhas não coincidem.';
        }

        if (!in_array($nivel, ['admin', 'superadmin'])) {
            $errors[] = 'Nível de acesso inválido.';
        }

        // Verifica email único
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT id FROM administradores WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'Este email já está cadastrado.';
                }
            } catch (PDOException $e) {
                $errors[] = 'Erro ao verificar email: ' . $e->getMessage();
            }
        }

        // Cria admin
        if (empty($errors)) {
            try {
                $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                $stmt = $pdo->prepare("
                    INSERT INTO administradores (nome, email, password_hash, nivel_acesso, ativo)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->execute([$nome, $email, $password_hash, $nivel]);

                $success = true;
                error_log('Admin criado: ' . $email . ' (nível: ' . $nivel . ')');
            } catch (PDOException $e) {
                $errors[] = 'Erro ao criar administrador: ' . $e->getMessage();
            }
        }
    }
}

// Gera token CSRF para o formulário
$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Administrador Inicial - Dreams</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }
        .container {
            background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            padding: 40px; width: 100%; max-width: 450px;
        }
        .warning {
            background: #fff3cd; border: 1px solid #ffc107; color: #856404;
            padding: 15px; border-radius: 8px; margin-bottom: 25px; font-size: 14px;
        }
        .warning strong { display: block; margin-bottom: 5px; }
        h1 { color: #333; margin-bottom: 10px; font-size: 24px; text-align: center; }
        .subtitle { color: #666; text-align: center; margin-bottom: 30px; font-size: 14px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 6px; font-weight: 500; color: #333; }
        input, select {
            width: 100%; padding: 12px 15px; border: 1px solid #ddd; border-radius: 8px;
            font-size: 16px; transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus { outline: none; border-color: #007bff; box-shadow: 0 0 0 3px rgba(0,123,255,0.15); }
        .error-list { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24;
            padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .error-list ul { margin: 0; padding-left: 20px; }
        .error-list li { margin-bottom: 5px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724;
            padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        button {
            width: 100%; padding: 14px; background: #007bff; color: white; border: none;
            border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer;
            transition: background 0.2s;
        }
        button:hover { background: #0056b3; }
        button:disabled { background: #6c757d; cursor: not-allowed; }
        .requirements { font-size: 12px; color: #666; margin-top: 5px; }
        .requirements li { margin: 2px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="warning">
            <strong>⚠️ IMPORTANTE - SEGURANÇA</strong>
            Este script cria o primeiro administrador do sistema.
            <strong>APAGUE ESTE ARQUIVO (create_admin.php) IMEDIATAMENTE APÓS USAR.</strong>
            Não o deixe acessível em produção.
        </div>

        <h1>Criar Administrador</h1>
        <p class="subtitle">Primeiro acesso ao backoffice Dreams</p>

        <?php if ($success): ?>
            <div class="success">
                <strong>✅ Administrador criado com sucesso!</strong><br>
                Agora você pode acessar o <a href="login_admin.php" style="color: #155724;">login_admin.php</a> com as credenciais definidas.<br><br>
                <strong>⚠️ LEMBRE-SE: Apague este arquivo (create_admin.php) agora!</strong>
            </div>
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="error-list">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="form-group">
                    <label for="nome">Nome Completo</label>
                    <input type="text" id="nome" name="nome" required maxlength="100" minlength="2"
                           value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" autocomplete="name">
                </div>

                <div class="form-group">
                    <label for="email">Email (será o login)</label>
                    <input type="email" id="email" name="email" required maxlength="255"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" required minlength="12" autocomplete="new-password">
                    <ul class="requirements">
                        <li>Mínimo 12 caracteres</li>
                        <li>Recomendado: frase-senha (ex: "cavalo-azul-corri-rapido-2025")</li>
                    </ul>
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirmar Senha</label>
                    <input type="password" id="password_confirm" name="password_confirm" required minlength="12" autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="nivel_acesso">Nível de Acesso</label>
                    <select id="nivel_acesso" name="nivel_acesso">
                        <option value="admin">Admin (gerencia produtos, pedidos, clientes)</option>
                        <option value="superadmin">Superadmin (acesso total + gestão de admins)</option>
                    </select>
                </div>

                <button type="submit">Criar Administrador</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
<?php

/**
 * Conexão PDO reutilizando ../config/config.php
 */
function dbConnect() {
    $db = dbConfig();
    $dsn = "mysql:host={$db['host']};dbname={$db['dbname']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    return new PDO($dsn, $db['user'], $db['pass'], $options);
}