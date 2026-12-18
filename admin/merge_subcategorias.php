<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/admin_functions.php';

initSecureSession();
addSecurityHeaders();

requireAdmin();

// Merges similar subcategories by updating names and reassigning products
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gerir_categorias.php');
    exit;
}

if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['mensagem'] = 'Token de segurança inválido.';
    $_SESSION['tipo'] = 'error';
    header('Location: gerir_categorias.php');
    exit;
}

try {
    // Define merges: old name => new name
    $merges = [
        'brinco' => 'Brincos',
        'anel' => 'Anéis',
        'colar' => 'Colares',
        'pulseira' => 'Pulseiras',
        'relogio' => 'Relógios',
        'oculos' => 'Óculos',
        // Add more as needed
    ];

    foreach ($merges as $old => $new) {
        // Find the target subcategoria id for the new name
        $stmt = $pdo->prepare("SELECT id FROM subcategorias WHERE nome = ? LIMIT 1");
        $stmt->execute([$new]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($target) {
            $target_id = $target['id'];

            // Update products to use the target subcategoria
            $stmt = $pdo->prepare("UPDATE produtos SET id_subcategoria = ? WHERE id_subcategoria IN (SELECT id FROM subcategorias WHERE nome = ?)");
            $stmt->execute([$target_id, $old]);

            // Delete the old subcategoria
            $stmt = $pdo->prepare("DELETE FROM subcategorias WHERE nome = ?");
            $stmt->execute([$old]);

            echo "Merged '$old' into '$new'<br>";
        } else {
            // If no target, just rename
            $stmt = $pdo->prepare("UPDATE subcategorias SET nome = ? WHERE nome = ?");
            $stmt->execute([$new, $old]);
            echo "Renamed '$old' to '$new'<br>";
        }
    }

    echo "Merge completed.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>