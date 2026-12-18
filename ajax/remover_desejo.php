<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

header('Content-Type: application/json');

if (!isset($_SESSION['cliente_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit;
}

// Validate CSRF token
if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Token de segurança inválido']);
    exit;
}

$cliente_id = $_SESSION['cliente_id'];
$produto_id = isset($_POST['produto_id']) ? intval($_POST['produto_id']) : 0;

if ($produto_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Produto inválido']);
    exit;
}

// Remove da lista de desejos
$stmt = $pdo->prepare('DELETE FROM listadesejos WHERE cliente_id = ? AND produto_id = ?');
if ($stmt->execute([$cliente_id, $produto_id])) {
    echo json_encode(['success' => true, 'message' => 'Produto removido dos favoritos']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao remover produto']);
}
exit;
?>