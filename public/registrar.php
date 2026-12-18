<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
/**
 * User Registration
 * Uses environment variables for SMTP credentials
 */

require_once __DIR__ . '/../config/config.php';

// Initialize secure session
initSecureSession();
addSecurityHeaders();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem'] = 'Token de segurança inválido.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }

    // Rate limiting: max 5 registos por hora
    if (!checkRateLimit('cliente_registo', 5, 3600)) {
        $_SESSION['mensagem'] = 'Muitas tentativas de registo. Tente novamente mais tarde.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    // Validate data
    if (empty($nome) || empty($email) || empty($senha)) {
        $_SESSION['mensagem'] = 'Por favor, preencha todos os campos obrigatórios.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['mensagem'] = 'Email inválido.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }

    // Validate password strength
    if (strlen($senha) < 8) {
        $_SESSION['mensagem'] = 'A senha deve ter pelo menos 8 caracteres.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }

    require_once __DIR__ . '/../config/conexao.php';
    require_once __DIR__ . '/../vendor/autoload.php';

    

    try {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM clientes WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['mensagem'] = 'Este email já está registrado.';
            $_SESSION['tipo'] = 'error';
            header('Location: conta.php');
            exit;
        }

        // Hash password
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

        // Generate verification token
        $token_verificacao = bin2hex(random_bytes(32));
        $data_expiracao = date('Y-m-d H:i:s', strtotime('+24 hours'));

        // Insert new client with pending verification
        $stmt = $conn->prepare("INSERT INTO clientes (nome, email, senha, data_registro, verificado, token_verificacao, token_expiracao)
                                VALUES (?, ?, ?, NOW(), 0, ?, ?)");
        $stmt->execute([$nome, $email, $senhaHash, $token_verificacao, $data_expiracao]);

        if ($stmt->rowCount() > 0) {
            // Send email with PHPMailer using environment variables
            $smtpConfig = smtpConfig();
            $mail = new PHPMailer(true);

            try {
                $mail->CharSet = 'UTF-8';
                $mail->isSMTP();
                $mail->Host = $smtpConfig['host'];
                $mail->SMTPAuth = true;
                $mail->Username = $smtpConfig['username'];
                $mail->Password = $smtpConfig['password'];
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = $smtpConfig['port'];

                // Sender and recipient
                $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
                $mail->addAddress($email, $nome);

                // Email content
                $mail->isHTML(true);
                $mail->Subject = 'Verifique sua conta - Dreams';

                $link_verificacao = "https://dreams-store.pt/verificar_email.php?token=" . $token_verificacao;

                $mail->Body = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; background-color: #f5f0e8; margin: 0; padding: 20px; }
                        .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
                        .button { background: #d4af37; color: white; padding: 14px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold; margin: 20px 0; }
                        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #f5f0e8; color: #666; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <h2 style='color: #333;'>Olá {$nome}!</h2>
                        <p>Obrigado por se registrar na <strong>Dreams</strong>.</p>
                        <p>Para ativar sua conta, clique no botão abaixo:</p>
                        <div style='text-align: center;'>
                            <a href='{$link_verificacao}' class='button'>Verificar Minha Conta</a>
                        </div>
                        <p>Ou copie e cole este link no seu navegador:</p>
                        <p style='background: #f9f9f9; padding: 15px; border-radius: 8px; word-break: break-all;'><strong>{$link_verificacao}</strong></p>
                        <p><em>Este link expira em 24 horas.</em></p>
                        <div class='footer'>
                            <p>Atenciosamente,<br><strong>Equipe Dreams</strong></p>
                            <p>Se você não criou esta conta, por favor ignore este email.</p>
                        </div>
                    </div>
                </body>
                </html>
                ";

                $mail->AltBody = "Olá {$nome}! Verifique sua conta Dreams: {$link_verificacao}";

                $mail->send();

                $_SESSION['mensagem'] = 'Conta criada com sucesso! Enviamos um email de verificação para ' . $email;
                $_SESSION['tipo'] = 'success';

            } catch (Exception $e) {
                error_log("Email sending failed: " . $e->getMessage());
                $_SESSION['mensagem'] = 'Conta criada! Verifique seu email ou use este link: ' . $link_verificacao;
                $_SESSION['tipo'] = 'warning';
            }

            header('Location: conta.php');
            exit;

        } else {
            throw new Exception('Erro ao criar conta.');
        }

    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        $_SESSION['mensagem'] = 'Erro ao registrar. Tente novamente.';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }
} else {
    header('Location: conta.php');
    exit;
}