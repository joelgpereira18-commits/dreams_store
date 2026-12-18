<?php
/**
 * Reenviar email de verificação de conta
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

initSecureSession();
addSecurityHeaders();

$email = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validar CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem_login'] = 'Token de segurança inválido.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }

    $email = trim($_POST['email'] ?? '');

    // Rate limiting
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!checkRateLimit('resend_verification', $clientIp, 3, 3600)) {
        $_SESSION['mensagem_login'] = 'Muitas tentativas. Tente novamente em 1 hora.';
        $_SESSION['tipo_login'] = 'error';
        header('Location: conta.php');
        exit;
    }

    if (!empty($email)) {
        try {
            $stmt = $pdo->prepare("SELECT id, nome, verificado FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($cliente) {
                if ($cliente['verificado']) {
                    $_SESSION['mensagem_login'] = 'Esta conta já está verificada.';
                    $_SESSION['tipo_login'] = 'info';
                } else {
                    // Gerar novo token
                    $novo_token = bin2hex(random_bytes(32));
                    $nova_expiracao = date('Y-m-d H:i:s', strtotime('+24 hours'));

                    $stmt = $pdo->prepare("UPDATE clientes SET token_verificacao = ?, token_expiracao = ? WHERE id = ?");
                    $stmt->execute([$novo_token, $nova_expiracao, $cliente['id']]);

                    // REENVIAR EMAIL COM PHPMailer
                    $smtpConfig = smtpConfig();
                    $mail = new PHPMailer(true);

                    try {
                        $mail->isSMTP();
                        $mail->Host = $smtpConfig['host'];
                        $mail->SMTPAuth = true;
                        $mail->Username = $smtpConfig['username'];
                        $mail->Password = $smtpConfig['password'];
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = $smtpConfig['port'];
                        $mail->CharSet = 'UTF-8';

                        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
                        $mail->addAddress($email, $cliente['nome']);

                        $mail->isHTML(true);
                        $mail->Subject = 'Novo link de verificação - Dreams';

                        $siteUrl = rtrim(env('SITE_URL', 'https://dreams-store.pt'), '/');
                        $link_verificacao = $siteUrl . "/verificar_email.php?token=" . $novo_token;

                        $mail->Body = "
                        <html>
                        <head>
                            <meta charset='UTF-8'>
                            <style>
                                body { font-family: Arial, sans-serif; background-color: #f5f0e8; margin: 0; padding: 20px; }
                                .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
                                .button { background: #d4af37; color: white; padding: 14px 30px; text-decoration: none; border-radius: 8px; display: inline-block; font-weight: bold; margin: 20px 0; }
                                .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #f5f0e8; color: #666; }
                            </style>
                        </head>
                        <body>
                            <div class='container'>
                                <h2 style='color: #333;'>Olá " . htmlspecialchars($cliente['nome']) . "!</h2>
                                <p>Recebemos um pedido para reenviar o email de verificação.</p>
                                <p>Para ativar sua conta, clique no botão abaixo:</p>

                                <div style='text-align: center;'>
                                    <a href='" . htmlspecialchars($link_verificacao) . "' class='button'>Verificar Minha Conta</a>
                                </div>

                                <p>Ou copie e cole este link no seu navegador:</p>
                                <p style='background: #f9f9f9; padding: 15px; border-radius: 8px; word-break: break-all;'>
                                    <strong>" . htmlspecialchars($link_verificacao) . "</strong>
                                </p>

                                <p><em>Este link expira em 24 horas.</em></p>

                                <div class='footer'>
                                    <p>Atenciosamente,<br><strong>Equipe Dreams</strong></p>
                                    <p>Se você não solicitou este email, por favor ignore.</p>
                                </div>
                            </div>
                        </body>
                        </html>
                        ";

                        $mail->AltBody = "Olá {$cliente['nome']}! Novo link de verificação: $link_verificacao";

                        $mail->send();

                        $_SESSION['mensagem_login'] = 'Novo email de verificação enviado! Verifique sua caixa de entrada.';
                        $_SESSION['tipo_login'] = 'success';

                    } catch (Exception $e) {
                        error_log("Resend verification email error: " . $e->getMessage());
                        $_SESSION['mensagem_login'] = 'Conta encontrada! Link de verificação: ' . $link_verificacao;
                        $_SESSION['tipo_login'] = 'warning';
                    }
                }
            } else {
                // Por segurança, não revelamos se o email existe
                $_SESSION['mensagem_login'] = 'Se o email estiver registado e não verificado, receberá um novo link.';
                $_SESSION['tipo_login'] = 'success';
            }

        } catch (Exception $e) {
            error_log("Resend verification error: " . $e->getMessage());
            $_SESSION['mensagem_login'] = 'Erro ao processar pedido. Tente novamente.';
            $_SESSION['tipo_login'] = 'error';
        }

        header('Location: conta.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reenviar Verificação - Dreams</title>
    <style>
        body { display: flex; justify-content: center; align-items: center; min-height: 100vh; background: linear-gradient(135deg, #d0e6ff, #e6d0ff); margin: 0; font-family: 'MiSans', sans-serif; }
        .resend-form { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); width: 90%; max-width: 400px; text-align: center; }
        .form-title { color: #333; margin-bottom: 20px; font-size: 24px; }
        .form-input { width: 100%; padding: 15px 20px; margin: 10px 0; border: 2px solid #f5f0e6; border-radius: 25px; font-size: 14px; outline: none; }
        .form-input:focus { border-color: #d4af37; }
        .submit-btn { width: 100%; padding: 15px; margin: 10px 0; background: #333; color: white; border: none; border-radius: 25px; font-size: 16px; cursor: pointer; transition: all 0.3s; }
        .submit-btn:hover { background: #d4af37; transform: translateY(-2px); }
        .back-link { display: block; margin-top: 20px; color: #8c7566; text-decoration: none; }
        .back-link:hover { color: #d4af37; }
    </style>
</head>
<body>
    <div class="resend-form">
        <h2 class="form-title">Reenviar Verificação</h2>
        <p style="color: #666; margin-bottom: 20px;">Digite seu email para reenviar o link de verificação</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
            <input type="email" name="email" class="form-input" placeholder="Seu email" value="<?php echo htmlspecialchars($email); ?>" required>
            <button type="submit" class="submit-btn">Reenviar Email</button>
        </form>
        <a href="conta.php" class="back-link">← Voltar ao Login</a>
    </div>
</body>
</html>