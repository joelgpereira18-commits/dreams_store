<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../admin/admin_functions.php';

initSecureSession();
addSecurityHeaders();

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $pedido_id = $input['pedido_id'] ?? null;
    $novo_estado = $input['estado'] ?? null;
    
    if ($pedido_id && $novo_estado) {
        try {
            $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
            $stmt->execute([$novo_estado, $pedido_id]);
            
            echo json_encode(['success' => true, 'message' => 'Estado atualizado']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    }
}
?>