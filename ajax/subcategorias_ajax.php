<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

header('Content-Type: application/json');

$id_categoria = isset($_GET['id_categoria']) ? intval($_GET['id_categoria']) : 0;

if ($id_categoria > 0) {
    $stmt = $pdo->prepare('SELECT ID_Sub, Nome_Categoria FROM sub_categoria WHERE ID_SubCategoria = ? ORDER BY Nome_Categoria');
    $stmt->execute([$id_categoria]);
    $subcategorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($subcategorias);
} else {
    echo json_encode([]);
}
