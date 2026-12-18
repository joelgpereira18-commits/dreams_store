<?php
/**
 * System Recovery - DISABLED
 * This backdoor has been removed for security.
 * Account recovery should be handled through secure, audited processes.
 */

require_once __DIR__ . '/../config/config.php';
addSecurityHeaders();

http_response_code(403);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso Negado - Dreams</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f5f5f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); max-width: 500px; text-align: center; }
        .icon { font-size: 64px; color: #d4af37; margin-bottom: 20px; }
        h1 { color: #333; margin-bottom: 15px; }
        p { color: #666; line-height: 1.6; margin-bottom: 15px; }
        .btn { display: inline-block; padding: 12px 24px; background: #d4af37; color: #333; text-decoration: none; border-radius: 8px; font-weight: 600; margin-top: 20px; }
        .btn:hover { background: #b8941f; }
    </style>
</head>
<body>
    <div class="container">
        <i class="ri-shield-keyhole-line icon"></i>
        <h1>Sistema de Recuperação Desativado</h1>
        <p>Esta funcionalidade foi removida por motivos de segurança.</p>
        <p>Para recuperação de acesso administrativo, contacte o administrador do sistema através de canais seguros.</p>
        <a href="../public/index.php" class="btn"><i class="ri-home-line"></i> Voltar à Loja</a>
    </div>
</body>
</html>