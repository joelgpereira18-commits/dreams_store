<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

header('Content-Type: application/json');

if (isset($_SESSION['cliente_id'])) {
    $cliente_id = $_SESSION['cliente_id'];
    $stmt = $pdo->prepare("SELECT SUM(quantidade) FROM carrinho WHERE cliente_id = ?");
    $stmt->execute([$cliente_id]);
    $cartCount = (int)$stmt->fetchColumn();
} else {
    $cartCount = isset($_SESSION['carrinho']) ? array_sum($_SESSION['carrinho']) : 0;
}

echo json_encode(['cartCount' => $cartCount]);
?>