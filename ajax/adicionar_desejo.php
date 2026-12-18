<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

// Verificar se é uma requisição AJAX
$isAjax = isset($_POST['ajax']) || isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';

// Obter URL de retorno (se existir)
$return_url = isset($_POST['current_url']) ? urldecode($_POST['current_url']) : '../public/index.php';

if (!isset($_POST['produto_id']) || !isset($_SESSION['cliente_id'])) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Por favor, faça login para adicionar produtos aos favoritos',
            'tipo' => 'error'
        ]);
        exit;
    } else {
        $_SESSION['mensagem'] = 'Por favor, faça login para adicionar produtos aos favoritos';
        $_SESSION['tipo_mensagem'] = 'error';
        header('Location: ' . $return_url);
        exit;
    }
}

$produto_id = intval($_POST['produto_id']);
$cliente_id = $_SESSION['cliente_id'];
$action = $_POST['action'] ?? 'add';

try {
    // Buscar nome do produto
    $stmt = $conn->prepare("SELECT NomeProduto FROM produtos WHERE IdProduto = ?");
    $stmt->execute([$produto_id]);
    $produto_info = $stmt->fetch(PDO::FETCH_ASSOC);
    $nome_produto = $produto_info['NomeProduto'] ?? 'Produto';

    // Verificar se já está na lista de desejos
    $stmt = $conn->prepare("SELECT id FROM listadesejos WHERE cliente_id = ? AND produto_id = ?");
    $stmt->execute([$cliente_id, $produto_id]);
    $ja_existe = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($action === 'remove') {
        if ($ja_existe) {
            $stmt = $conn->prepare("DELETE FROM listadesejos WHERE cliente_id = ? AND produto_id = ?");
            $stmt->execute([$cliente_id, $produto_id]);

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => "\"{$nome_produto}\" removido dos favoritos!"
                ]);
                exit;
            } else {
                $_SESSION['mensagem'] = "\"{$nome_produto}\" removido dos favoritos!";
            }
        } else {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => "Este produto não está na sua lista de desejos",
                    'tipo' => 'info'
                ]);
                exit;
            } else {
                $_SESSION['mensagem'] = "Este produto não está na sua lista de desejos";
                $_SESSION['tipo_mensagem'] = 'info';
            }
        }
    } else {
        // Action is 'add'
        if ($ja_existe) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => "Este produto já está na sua lista de desejos",
                    'tipo' => 'info'
                ]);
                exit;
            } else {
                $_SESSION['mensagem'] = "Este produto já está na sua lista de desejos";
                $_SESSION['tipo_mensagem'] = 'info';
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO listadesejos (cliente_id, produto_id) VALUES (?, ?)");
            $stmt->execute([$cliente_id, $produto_id]);

            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => "\"{$nome_produto}\" adicionado aos favoritos!"
                ]);
                exit;
            } else {
                $_SESSION['mensagem'] = "\"{$nome_produto}\" adicionado aos favoritos!";
            }
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = 'Erro ao adicionar produto aos favoritos';
    
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $errorMessage,
            'tipo' => 'error'
        ]);
        exit;
    } else {
        $_SESSION['mensagem'] = $errorMessage;
        $_SESSION['tipo_mensagem'] = 'error';
    }
}

// Se não for AJAX, redirecionar para a URL de origem
if (!$isAjax) {
    header('Location: ' . $return_url);
    exit;
}
?>
