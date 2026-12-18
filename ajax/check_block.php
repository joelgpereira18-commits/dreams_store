<?php
// check_block.php - Sistema de verificação de bloqueio de cliente
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

// Session already initialized by including page via initSecureSession()

if (isset($_SESSION['cliente_id'])) {
    try {
        $stmt = $conn->prepare("SELECT bloqueado, motivo_bloqueio FROM clientes WHERE id = ?");
        $stmt->execute([$_SESSION['cliente_id']]);
        $cliente_status = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($cliente_status && $cliente_status['bloqueado'] == 1) {
            $motivo_bloqueio = $cliente_status['motivo_bloqueio'] ?: 'Contacte o suporte para mais informações.';
            ?>
            <!DOCTYPE html>
            <html lang="pt">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Conta Bloqueada - Dreams</title>
                <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
                <style>
                    * {
                        margin: 0;
                        padding: 0;
                        box-sizing: border-box;
                    }
                    body {
                        font-family: Arial, sans-serif;
                        background-color: #f5f5f5;
                    }
                    .block-overlay {
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0, 0, 0, 0.9);
                        z-index: 10000;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        color: white;
                        text-align: center;
                        padding: 20px;
                    }
                    .block-content {
                        max-width: 600px;
                        background-color: rgba(255, 255, 255, 0.1);
                        padding: 40px;
                        border-radius: 15px;
                        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
                        backdrop-filter: blur(10px);
                    }
                    .block-icon {
                        font-size: 64px;
                        color: #d4af37;
                        margin-bottom: 20px;
                    }
                    .block-title {
                        font-size: 32px;
                        margin-bottom: 20px;
                        color: #d4af37;
                    }
                    .block-message {
                        font-size: 18px;
                        margin-bottom: 30px;
                        line-height: 1.6;
                    }
                    .block-reason {
                        background-color: rgba(255, 255, 255, 0.2);
                        padding: 20px;
                        border-radius: 10px;
                        margin-bottom: 30px;
                        border-left: 4px solid #d4af37;
                        text-align: left;
                    }
                    .block-contact {
                        font-size: 16px;
                        opacity: 0.9;
                        margin-bottom: 20px;
                    }
                    .logout-btn {
                        display: inline-block;
                        padding: 12px 24px;
                        background-color: #d4af37;
                        color: black;
                        text-decoration: none;
                        border-radius: 25px;
                        font-weight: bold;
                        transition: background-color 0.3s;
                    }
                    .logout-btn:hover {
                        background-color: #c19b2e;
                    }
                </style>
            </head>
            <body>
                <div class="block-overlay">
                    <div class="block-content">
                        <i class="ri-lock-line block-icon"></i>
                        <h1 class="block-title">Conta Bloqueada</h1>
                        <p class="block-message">
                            Sua conta foi bloqueada pelo administrador e você não pode acessar o site.
                        </p>
                        <div class="block-reason">
                            <strong>Motivo do bloqueio:</strong><br>
                            <?php echo htmlspecialchars($motivo_bloqueio); ?>
                        </div>
                        <p class="block-contact">
                            Para resolver esta situação, entre em contacto connosco através do email: geraldreams0312@gmail.com
                        </p>
                        <a href="../public/logout.php" class="logout-btn">Sair da Conta</a>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit; // Para a execução da página
        }
    } catch (Exception $e) {
        error_log("Erro ao verificar bloqueio do cliente: " . $e->getMessage());
    }
}
?>
