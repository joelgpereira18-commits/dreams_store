<?php
/**
 * Enviar mensagem de contacto
 * Usa configuração SMTP do .env
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

initSecureSession();
addSecurityHeaders();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validar CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        session_start();
        $_SESSION['mensagem_contacto'] = ['tipo' => 'error', 'texto' => 'Token de segurança inválido.'];
        header('Location: ../public/contacto.php');
        exit;
    }

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $assunto = trim($_POST['assunto'] ?? 'Dúvida');
    $mensagem = trim($_POST['mensagem'] ?? '');
    $newsletter = isset($_POST['newsletter']) ? 'Sim' : 'Não';

    // Validação básica
    if (empty($nome) || empty($email) || empty($mensagem)) {
        session_start();
        $_SESSION['mensagem_contacto'] = ['tipo' => 'error', 'texto' => 'Preencha todos os campos obrigatórios.'];
        header('Location: ../public/contacto.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        session_start();
        $_SESSION['mensagem_contacto'] = ['tipo' => 'error', 'texto' => 'Email inválido.'];
        header('Location: ../public/contacto.php');
        exit;
    }

    // Rate limiting para formulário de contacto
    session_start();
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!checkRateLimit('contact_form', $clientIp, 3, 3600)) {
        $_SESSION['mensagem_contacto'] = ['tipo' => 'error', 'texto' => 'Muitas tentativas. Tente novamente em 1 hora.'];
        header('Location: ../public/contacto.php');
        exit;
    }

    $smtpConfig = smtpConfig();
    $mail = new PHPMailer(true);

    try {
        // Configurações SMTP do .env
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = $smtpConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtpConfig['username'];
        $mail->Password = $smtpConfig['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $smtpConfig['port'];

        // 📧 EMAIL 1: PARA A EMPRESA
        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
        $mail->addAddress($smtpConfig['from_email']);
        $mail->addReplyTo($email, $nome);

        $mail->isHTML(true);
        $mail->Subject = 'Novo contacto do site Dreams - ' . htmlspecialchars($assunto);

        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #a3c1e0, #c8b6e2); padding: 20px; color: white; text-align: center; }
                .content { padding: 20px; background: #f5f0e8; }
                .info-item { margin-bottom: 10px; }
                .info-label { font-weight: bold; color: #4a3c30; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>📨 Novo Contacto - Dreams</h2>
                </div>
                <div class='content'>
                    <div class='info-item'><span class='info-label'>👤 Nome:</span> " . htmlspecialchars($nome) . "</div>
                    <div class='info-item'><span class='info-label'>📧 Email:</span> " . htmlspecialchars($email) . "</div>
                    <div class='info-item'><span class='info-label'>📞 Telefone:</span> " . htmlspecialchars($telefone ?: 'Não fornecido') . "</div>
                    <div class='info-item'><span class='info-label'>📋 Assunto:</span> " . htmlspecialchars($assunto) . "</div>
                    <div class='info-item'><span class='info-label'>📢 Newsletter:</span> $newsletter</div>
                    <div class='info-item'><span class='info-label'>💬 Mensagem:</span></div>
                    <div style='background: white; padding: 15px; border-radius: 5px; margin-top: 10px; border-left: 4px solid #d4af37;'>" . nl2br(htmlspecialchars($mensagem)) . "</div>
                </div>
            </div>
        </body>
        </html>
        ";

        $mail->AltBody = "NOVO CONTACTO - DREAMS\n\nNome: $nome\nEmail: $email\nTelefone: " . ($telefone ?: 'Não fornecido') . "\nAssunto: $assunto\nNewsletter: $newsletter\n\nMENSAGEM:\n$mensagem";

        $mail->send();

        // 📧 EMAIL 2: CONFIRMAÇÃO PARA O CLIENTE
        $mail->clearAddresses();
        $mail->clearReplyTos();

        $mail->setFrom($smtpConfig['from_email'], $smtpConfig['from_name']);
        $mail->addAddress($email, $nome);

        $mail->Subject = 'Confirmação de Contacto - Dreams';

        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #a3c1e0, #c8b6e2); padding: 30px; color: white; text-align: center; }
                .content { padding: 30px; background: #f5f0e8; }
                .footer { padding: 20px; text-align: center; color: #666; font-size: 14px; }
                .info-box { background: white; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #d4af37; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Dreams</h1>
                    <p>Acessórios Únicos</p>
                </div>
                <div class='content'>
                    <h2>Obrigado pelo seu contacto, " . htmlspecialchars($nome) . "!</h2>
                    <p>Recebemos a sua mensagem através do nosso formulário de contacto e agradecemos o seu interesse.</p>

                    <div class='info-box'>
                        <h3>📋 Resumo do seu contacto:</h3>
                        <p><strong>Assunto:</strong> " . htmlspecialchars($assunto) . "</p>
                        <p><strong>Data:</strong> " . date('d/m/Y H:i') . "</p>
                        <p><strong>Email para resposta:</strong> " . htmlspecialchars($email) . "</p>
                    </div>

                    <p><strong>⏰ O que esperar a seguir:</strong></p>
                    <ul>
                        <li>Analisaremos o seu pedido com a máxima atenção</li>
                        <li>Entraremos em contacto dentro de 24-48 horas</li>
                        <li>Responderemos para o email: <strong>" . htmlspecialchars($email) . "</strong></li>
                    </ul>
                </div>
                <div class='footer'>
                    <p>Este é um email automático de confirmação. Por favor, não responda a esta mensagem.</p>
                    <p>&copy; " . date('Y') . " Dreams. Todos os direitos reservados.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $mail->send();

        $_SESSION['mensagem_contacto'] = [
            'tipo' => 'success',
            'texto' => 'Mensagem enviada com sucesso! Receberá uma confirmação por email.'
        ];

        header('Location: ../public/contacto.php');
        exit;

    } catch (Exception $e) {
        error_log("Contact form email error: " . $e->getMessage());
        $_SESSION['mensagem_contacto'] = [
            'tipo' => 'error',
            'texto' => 'Erro ao enviar mensagem. Tente novamente.'
        ];
        header('Location: ../public/contacto.php');
        exit;
    }
} else {
    header("Location: ../public/contacto.php");
    exit;
}