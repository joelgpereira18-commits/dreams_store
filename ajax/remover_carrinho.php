<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

// Verifica login pelo padrão atual (cliente_id definido na sessão)
if (!isset($_SESSION['cliente_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Validate CSRF token
if (!validateCsrfToken($_GET['csrf_token'] ?? '')) {
    header("Location: ../public/carrinho.php?error=invalid_token");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cliente_id = (int)$_SESSION['cliente_id'];

if ($id > 0) {
    // Remove apenas itens do carrinho pertencentes ao cliente logado
    $stmt = $pdo->prepare("DELETE FROM carrinho WHERE id = ? AND cliente_id = ?");
    $stmt->execute([$id, $cliente_id]);
}

header("Location: ../public/carrinho.php");
exit();
?>
