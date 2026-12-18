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
            'message' => 'Por favor, faça login para adicionar produtos ao carrinho',
            'tipo' => 'error'
        ]);
        exit;
    } else {
        $_SESSION['mensagem'] = 'Por favor, faça login para adicionar produtos ao carrinho';
        $_SESSION['tipo_mensagem'] = 'error';
        header('Location: ' . $return_url);
        exit;
    }
}

$produto_id = intval($_POST['produto_id']);
$quantidade = intval($_POST['quantidade'] ?? 1);
$cliente_id = $_SESSION['cliente_id'];

try {
    // Verificar stock - CORRIGIDO: Estoque em vez de Stock
    $stmt = $conn->prepare("SELECT NomeProduto, Estoque FROM produtos WHERE IdProduto = ?");
    $stmt->execute([$produto_id]);
    $produto_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$produto_info) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Produto não encontrado',
                'tipo' => 'error'
            ]);
            exit;
        } else {
            $_SESSION['mensagem'] = 'Produto não encontrado';
            $_SESSION['tipo_mensagem'] = 'error';
        }
    } elseif ($produto_info['Estoque'] <= 0) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Lamentamos, este item está fora de stock',
                'tipo' => 'error'
            ]);
            exit;
        } else {
            $_SESSION['mensagem'] = 'Lamentamos, este item está fora de stock';
            $_SESSION['tipo_mensagem'] = 'error';
        }
    } else {
        $nome_produto = $produto_info['NomeProduto'];
        
        // Verificar se o produto já está no carrinho
        $stmt = $conn->prepare("SELECT id, quantidade FROM carrinho WHERE cliente_id = ? AND produto_id = ?");
        $stmt->execute([$cliente_id, $produto_id]);
        $item_existente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($item_existente) {
            // Atualizar quantidade
            $nova_quantidade = $item_existente['quantidade'] + $quantidade;
            $stmt = $conn->prepare("UPDATE carrinho SET quantidade = ? WHERE id = ?");
            $stmt->execute([$nova_quantidade, $item_existente['id']]);
            $mensagem = "\"{$nome_produto}\" - Quantidade atualizada no carrinho";
        } else {
            // Adicionar novo item
            $stmt = $conn->prepare("INSERT INTO carrinho (cliente_id, produto_id, quantidade) VALUES (?, ?, ?)");
            $stmt->execute([$cliente_id, $produto_id, $quantidade]);
            $mensagem = "\"{$nome_produto}\" adicionado ao carrinho!";
        }
        
        // Obter novo contador do carrinho
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM carrinho WHERE cliente_id = ?");
        $stmt->execute([$cliente_id]);
        $cartCount = $stmt->fetchColumn();
        
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => $mensagem,
                'cart_count' => $cartCount
            ]);
            exit;
        } else {
            $_SESSION['mensagem'] = $mensagem;
        }
    }
    
} catch (PDOException $e) {
    $errorMessage = 'Erro ao adicionar produto ao carrinho';
    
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
