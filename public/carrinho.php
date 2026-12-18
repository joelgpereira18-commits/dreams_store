<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();
addSecurityHeaders();

// Verificar se o usuário está logado
if (!isset($_SESSION['cliente_id'])) {
    header('Location: conta.php');
    exit;
}

$cliente_id = $_SESSION['cliente_id'];

// ✅ VERIFICAR SE O CLIENTE TEM TELEMÓVEL REGISTADO NO ENDEREÇO
try {
    // Verificar se existe algum telefone_contacto em enderecos_cliente para este cliente
    $stmt_tel = $conn->prepare("SELECT telefone_contacto FROM enderecos_cliente WHERE cliente_id = ? AND telefone_contacto IS NOT NULL AND telefone_contacto <> '' LIMIT 1");
    $stmt_tel->execute([$cliente_id]);
    $endereco = $stmt_tel->fetch(PDO::FETCH_ASSOC);

    $cliente_tem_telefone = !empty($endereco['telefone_contacto']);
} catch (PDOException $e) {
    $cliente_tem_telefone = false;
    error_log("Erro ao verificar telefone do cliente: " . $e->getMessage());
}

// Buscar itens do carrinho - QUERY CORRIGIDA
$carrinho_itens = [];
$subtotal = 0;
$total_itens = 0;
// Verificar se o usuário tem cartões cadastrados

try {
    // Contar cartões
    $stmt_cartoes = $conn->prepare("SELECT COUNT(*) as total FROM cartoescliente WHERE cliente_id = ? AND ativo = 1");
    $stmt_cartoes->execute([$cliente_id]);
    $total_cartoes = $stmt_cartoes->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Contar PayPal
    $stmt_paypal = $conn->prepare("SELECT COUNT(*) as total FROM paypalcliente WHERE cliente_id = ? AND ativo = 1");
    $stmt_paypal->execute([$cliente_id]);
    $total_paypal = $stmt_paypal->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Contar MB Way
    $stmt_mbway = $conn->prepare("SELECT COUNT(*) as total FROM mbwaycliente WHERE cliente_id = ? AND ativo = 1");
    $stmt_mbway->execute([$cliente_id]);
    $total_mbway = $stmt_mbway->fetch(PDO::FETCH_ASSOC)['total'];
    
    $total_metodos_pagamento = $total_cartoes + $total_paypal + $total_mbway;
    
} catch (PDOException $e) {
    $total_metodos_pagamento = 0;
}


try {
    // PRIMEIRO: Tentar com campo 'imagem' direto da tabela produtos
    $stmt = $conn->prepare("SELECT c.*, p.NomeProduto, p.Preco, p.Estoque, p.imagem
                          FROM carrinho c 
                          JOIN produtos p ON c.produto_id = p.IdProduto 
                          WHERE c.cliente_id = ?");
    $stmt->execute([$cliente_id]);
    $carrinho_itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // DEBUG: Verificar o que está a ser retornado
    error_log("DEBUG Carrinho: " . count($carrinho_itens) . " itens encontrados");
    foreach ($carrinho_itens as $index => $item) {
        error_log("DEBUG Item $index: " . $item['NomeProduto'] . " - Imagem: " . ($item['imagem'] ?? 'NULL'));
    }
    
} catch (PDOException $e) {
    error_log("Erro ao buscar carrinho: " . $e->getMessage());
}

// Se não encontrou imagens, tentar método alternativo
if (!empty($carrinho_itens) && empty($carrinho_itens[0]['imagem'])) {
    try {
        // TENTAR COM produto_imagens se a primeira query não funcionou
        $stmt = $conn->prepare("SELECT c.*, p.NomeProduto, p.Preco, p.Estoque, 
                              (SELECT pi.caminho FROM produto_imagens pi 
                               WHERE pi.IdProduto = p.IdProduto 
                               ORDER BY pi.id LIMIT 1) as imagem 
                              FROM carrinho c 
                              JOIN produtos p ON c.produto_id = p.IdProduto 
                              WHERE c.cliente_id = ?");
        $stmt->execute([$cliente_id]);
        $carrinho_itens = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Erro ao buscar carrinho (método alternativo): " . $e->getMessage());
    }
}

// Calcular subtotal
foreach ($carrinho_itens as $item) {
    $subtotal += $item['Preco'] * $item['quantidade'];
    $total_itens += $item['quantidade'];
}

// Processar ações do carrinho - CORREÇÃO: FECHAR O IF CORRETAMENTE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['atualizar_quantidade'])) {
        $produto_id = $_POST['produto_id'];
        $nova_quantidade = (int)$_POST['quantidade'];
        
        if ($nova_quantidade > 0) {
            try {
                $stmt = $conn->prepare("UPDATE carrinho SET quantidade = ? WHERE cliente_id = ? AND produto_id = ?");
                $stmt->execute([$nova_quantidade, $cliente_id, $produto_id]);
                
                $_SESSION['mensagem'] = 'Quantidade atualizada!';
                $_SESSION['tipo'] = 'success';
                header('Location: carrinho.php');
                exit;
            } catch (PDOException $e) {
                $_SESSION['mensagem'] = 'Erro ao atualizar quantidade';
                $_SESSION['tipo'] = 'error';
            }
        }
    }
    
    if (isset($_POST['remover_item'])) {
        $produto_id = $_POST['produto_id'];
        
        try {
            $stmt = $conn->prepare("DELETE FROM carrinho WHERE cliente_id = ? AND produto_id = ?");
            $stmt->execute([$cliente_id, $produto_id]);
            
            $_SESSION['mensagem'] = 'Item removido do carrinho!';
            $_SESSION['tipo'] = 'success';
            header('Location: carrinho.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = 'Erro ao remover item';
            $_SESSION['tipo'] = 'error';
        }
    }
    
    if (isset($_POST['limpar_carrinho'])) {
        try {
            $stmt = $conn->prepare("DELETE FROM carrinho WHERE cliente_id = ?");
            $stmt->execute([$cliente_id]);
            
            $_SESSION['mensagem'] = 'Carrinho limpo!';
            $_SESSION['tipo'] = 'success';
            header('Location: carrinho.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = 'Erro ao limpar carrinho';
            $_SESSION['tipo'] = 'error';
        }
    }
} // ✅ FECHAR O IF DO $_SERVER['REQUEST_METHOD'] AQUI

// Calcular frete inteligente (baseado no valor e quantidade)
if ($subtotal == 0) {
    $frete = 0;
} elseif ($subtotal >= 30) {
    $frete = 0; 
} elseif ($total_itens == 1) {
    $frete = 4.19; // Frete económico para 1 item
} else {
    $frete = 1.90; // Frete padrão para múltiplos itens
}

$total = $subtotal + $frete;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seu Carrinho - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        @font-face {
            font-family: 'AlibabaSans-Regular';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlibabaSans-Regular.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlibabaSans-Medium';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlibabaSans-Medium.otf') format('opentype');
            font-weight: 500;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlibabaSans-Bold';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/Alibaba-PuHuiTi-Bold.otf') format('opentype');
            font-weight: bold;
            font-style: normal;
        }

        :root {
            --light-blue: #d8e6f3;
            --light-purple: #e6d8f3;
            --beige: #f5f2e9;
            --brown: #8c7566;
            --gold: #d4af37;
            --dark: #333333;
            --white: #ffffff;
            --gray: #f7f7f7;
            --light-gray: #e5e5e5;
            --medium-gray: #999999;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'AlibabaSans-Regular', sans-serif;
        }

        body {
            width: 1440px;
            margin: 0 auto;
            color: var(--dark);
            background-color: var(--white);
        }

        /* Header Styles */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 50px;
            background-color: var(--white);
            border-bottom: 1px solid var(--light-gray);
        }

        .logo {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 32px;
            color: var(--dark);
            text-decoration: none;
        }

        .logo span {
            color: var(--gold);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        nav ul li a {
            text-decoration: none;
            color: var(--dark);
            font-size: 16px;
            transition: color 0.3s;
        }

        nav ul li a:hover {
            color: var(--gold);
        }

        .header-icons {
            display: flex;
            gap: 20px;
        }

        .icon-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 20px;
            color: var(--dark);
            transition: color 0.3s;
            padding: 5px;
        }

        .icon-btn:hover {
            color: var(--gold);
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--gold);
            color: var(--dark);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Main Content Styles */
        .page-title {
            text-align: center;
            padding: 40px 0;
        }

        .page-title h1 {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 36px;
            color: var(--dark);
            position: relative;
            display: inline-block;
        }

        .page-title h1:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--gold);
        }

        .cart-container {
            display: flex;
            gap: 30px;
            padding: 0 50px 60px;
        }

        /* Cart Items Section */
        .cart-items {
            flex: 7;
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--light-gray);
            position: relative;
        }

        .item-image {
            width: 120px;
            height: 120px;
            background-color: var(--light-gray);
            border-radius: 8px;
            margin-right: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-size: cover;
            background-position: center;
        }

        .item-image i {
            font-size: 40px;
            color: var(--medium-gray);
        }

        .item-details {
            flex: 1;
        }

        .item-name {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .item-price {
            font-size: 16px;
            margin-bottom: 15px;
            color: var(--gold);
            font-weight: bold;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border: 1px solid var(--light-gray);
            background: var(--white);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
        }

        .quantity-input {
            width: 50px;
            height: 30px;
            text-align: center;
            border: 1px solid var(--light-gray);
            border-radius: 4px;
        }

        .item-total {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 18px;
            margin-left: 30px;
            width: 100px;
            text-align: right;
            color: var(--dark);
        }

        .remove-item {
            position: absolute;
            top: 20px;
            right: 20px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--medium-gray);
        }

        .remove-item:hover {
            color: #d95555;
        }

        .cart-actions {
            margin-top: 30px;
            display: flex;
            gap: 15px;
        }

        .continue-shopping-btn, .clear-cart-btn {
            background: none;
            border: 1px solid var(--dark);
            padding: 12px 25px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 5px;
        }

        .continue-shopping-btn:hover {
            background-color: var(--dark);
            color: var(--white);
        }

        .clear-cart-btn {
            border-color: #d95555;
            color: #d95555;
        }

        .clear-cart-btn:hover {
            background-color: #d95555;
            color: var(--white);
        }

        /* Order Summary Section */
        .order-summary {
            flex: 3;
            background-color: var(--beige);
            border-radius: 10px;
            padding: 30px;
            height: fit-content;
        }

        .summary-title {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--light-gray);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .summary-label {
            font-size: 16px;
        }

        .summary-value {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
        }

        .shipping-options {
            margin: 20px 0;
        }

        .shipping-option {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .shipping-option:hover {
            background-color: var(--light-blue);
        }

        .shipping-option input {
            margin-right: 10px;
        }

        .shipping-option-details {
            flex: 1;
        }

        .shipping-option-price {
            font-family: 'AlibabaSans-Medium', sans-serif;
        }

        .total-row {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 20px;
            margin: 20px 0;
            padding-top: 15px;
            border-top: 1px solid var(--light-gray);
        }

        .checkout-btn {
            width: 100%;
            padding: 15px;
            background-color: var(--gold);
            color: var(--white);
            border: none;
            border-radius: 5px;
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 18px;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-bottom: 20px;
        }

        .checkout-btn:hover {
            background-color: #c19b2e;
        }

        .checkout-btn:disabled {
            background-color: var(--medium-gray);
            cursor: not-allowed;
        }

        .payment-methods {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }

        .payment-methods i {
            font-size: 24px;
            color: var(--medium-gray);
        }

        /* Empty Cart */
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-cart i {
            font-size: 80px;
            color: var(--medium-gray);
            margin-bottom: 20px;
        }

        .empty-cart h3 {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 24px;
            margin-bottom: 15px;
            color: var(--dark);
        }

        .empty-cart p {
            color: var(--medium-gray);
            margin-bottom: 30px;
        }

        .shop-now-btn {
            background-color: var(--gold);
            color: var(--white);
            border: none;
            padding: 15px 30px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }

        .shop-now-btn:hover {
            background-color: #c19b2e;
            color: var(--white);
            text-decoration: none;
        }

        /* Messages */
        .message {
            padding: 15px 20px;
            margin: 20px 50px;
            border-radius: 5px;
            font-weight: 500;
            border-left: 4px solid;
        }

        .message.success {
            background-color: #f0f9f0;
            color: #2e8b57;
            border-left-color: #2e8b57;
        }

        .message.error {
            background-color: #fef0f0;
            color: #d95555;
            border-left-color: #d95555;
        }

        /* Price formatting */
        .preco-formatado {
            font-weight: bold;
            color: var(--gold);
        }

        /* ✅ NOVOS ESTILOS ADICIONADOS PARA TELEFONE */
        .add-phone-btn {
            background: linear-gradient(135deg, #ff6b6b, #ff8e8e);
            color: var(--white);
            border: none;
            padding: 15px;
            border-radius: 5px;
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .add-phone-btn:hover {
            background: linear-gradient(135deg, #ff5252, #ff7b7b);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }

        .phone-warning {
            text-align: center;
            padding: 15px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            margin-bottom: 15px;
            color: #856404;
        }

        .phone-warning i {
            color: #ffc107;
            margin-right: 8px;
        }

        .phone-info {
            text-align: center;
            margin-top: 10px;
            color: var(--brown);
            font-size: 14px;
        }

        .phone-info i {
            margin-right: 5px;
        }
            <style>
        /* ===== VARIÁVEIS DE CORES ===== */
        :root {
            --light-blue: #d8e6f3;
            --beige: #f5f2e9;
            --brown: #8c7566;
            --gold: #d4af37;
            --black: #333333;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
        }
        
        /* ===== RESET ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--black);
            line-height: 1.6;
        }
        
        /* ===== LAYOUT PRINCIPAL ===== */
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            min-height: calc(100vh - 200px);
        }
        
        .page-header {
            text-align: center;
            padding: 40px 0;
            margin-bottom: 20px;
        }
        
        .page-header h1 {
            font-size: 32px;
            color: var(--black);
            font-weight: bold;
        }
        
        /* ===== LAYOUT DO CARRINHO ===== */
        .cart-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        @media (min-width: 992px) {
            .cart-container {
                flex-direction: row;
            }
        }
        
        /* ===== LISTA DE PRODUTOS ===== */
        .cart-items {
            flex: 1;
        }
        
        .cart-section {
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--beige);
        }
        
        .section-header h2 {
            font-size: 22px;
            color: var(--black);
            font-weight: 600;
        }
        
        .cart-count {
            background: var(--gold);
            color: var(--white);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* ===== PRODUTOS NO CARRINHO ===== */
        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--brown);
        }
        
        .cart-empty i {
            font-size: 80px;
            color: var(--gold);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .cart-empty h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: var(--black);
        }
        
        .cart-empty p {
            font-size: 16px;
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* ===== ITEM DO CARRINHO ===== */
        .cart-item {
            display: flex;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid var(--beige);
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-image {
            width: 120px;
            height: 120px;
            background: var(--light-blue);
            border-radius: 8px;
            flex-shrink: 0;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .cart-item-image i {
            font-size: 40px;
            color: var(--brown);
            opacity: 0.5;
        }
        
        .cart-item-info {
            flex: 1;
        }
        
        .cart-item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .cart-item-name {
            font-size: 16px;
            font-weight: 500;
            color: var(--black);
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            color: var(--gold);
            font-weight: bold;
            font-size: 18px;
        }
        
        .stock-info {
            font-size: 14px;
            margin: 5px 0;
        }
        
        .stock-in {
            color: var(--success);
        }
        
        .stock-low {
            color: var(--warning);
        }
        
        .stock-out {
            color: var(--danger);
        }
        
        .cart-item-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 32px;
            height: 32px;
            border: 1px solid var(--medium-gray);
            background: var(--white);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 16px;
            color: var(--black);
            transition: all 0.3s;
        }
        
        .quantity-btn:hover {
            background: var(--light-gray);
        }
        
        .quantity-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .quantity-input {
            width: 60px;
            height: 32px;
            border: 1px solid var(--medium-gray);
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
        }
        
        .remove-btn {
            color: var(--danger);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .remove-btn:hover {
            background: rgba(220, 53, 69, 0.1);
        }
        
        .item-total {
            font-weight: 600;
            color: var(--black);
            font-size: 16px;
            margin-left: auto;
        }
        
        /* ===== RESUMO DO CARRINHO ===== */
        .cart-summary {
            width: 100%;
        }
        
        @media (min-width: 992px) {
            .cart-summary {
                width: 350px;
                flex-shrink: 0;
            }
        }
        
        .summary-card {
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 25px;
            position: sticky;
            top: 20px;
        }
        
        .summary-title {
            font-size: 20px;
            color: var(--black);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--beige);
            font-weight: 600;
        }
        
        .summary-details {
            margin-bottom: 25px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
        }
        
        .summary-row.total {
            border-top: 2px solid var(--beige);
            margin-top: 15px;
            padding-top: 15px;
            font-size: 18px;
            font-weight: 600;
            color: var(--black);
        }
        
        .summary-label {
            color: var(--dark-gray);
        }
        
        .summary-value {
            color: var(--black);
            font-weight: 500;
        }
        
        /* ===== BOTÕES ===== */
        .btn {
            padding: 12px 24px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--gold);
            color: var(--white);
            border: none;
        }
        
        .btn-primary:hover {
            background: #c9a633;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        }
        
        .btn-secondary {
            background: transparent;
            color: var(--gold);
            border-color: var(--gold);
        }
        
        .btn-secondary:hover {
            background: var(--gold);
            color: var(--white);
        }
        
        .btn-full {
            width: 100%;
            padding: 15px;
            font-size: 16px;
        }
        
        .cart-actions {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        /* ===== MENSAGENS ===== */
        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: 500;
            border-left: 4px solid;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border-left-color: var(--success);
        }
        
        .message.error {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
            border-left-color: var(--danger);
        }
        
        .message.warning {
            background-color: rgba(255, 193, 7, 0.1);
            color: var(--warning);
            border-left-color: var(--warning);
        }
        
        /* ===== CONTINUAR COMPRANDO ===== */
        .continue-shopping {
            text-align: center;
            padding: 30px 20px;
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        
        /* ===== RESPONSIVIDADE ===== */
        @media (max-width: 768px) {
            .page-container {
                padding: 15px;
            }
            
            .page-header {
                padding: 30px 0;
            }
            
            .page-header h1 {
                font-size: 28px;
            }
            
            .cart-item {
                flex-direction: column;
                gap: 15px;
            }
            
            .cart-item-image {
                width: 100%;
                height: 200px;
            }
            
            .cart-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .item-total {
                margin-left: 0;
                margin-top: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .cart-item-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .cart-item-actions {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .quantity-control {
                width: 100%;
                justify-content: center;
            }
        /* Adicionar estilos para os links */
.item-image {
    cursor: pointer;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
}

.item-image:hover {
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.item-image:hover::after {
    content: 'Ver produto';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: rgba(212, 175, 55, 0.9);
    color: white;
    font-size: 12px;
    padding: 5px;
    text-align: center;
    border-radius: 0 0 8px 8px;
}

.item-name {
    cursor: pointer;
    transition: color 0.3s ease;
    display: inline-block;
    position: relative;
}

.item-name:hover {
    color: var(--gold);
}

.item-name:hover::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 100%;
    height: 1px;
    background-color: var(--gold);
}

/* Garantir que os links ocupem a área toda clicável */
a[href*="produto.php"] {
    display: block;
}

/* Para a imagem */
.item-image-container {
    position: relative;
    display: inline-block;
}

/* Para o nome */
.item-name-link {
    text-decoration: none;
    color: inherit;
}

/* Efeito visual ao passar o mouse sobre toda a linha do produto */
.cart-item:hover {
    background-color: rgba(248, 249, 250, 0.5);
}

/* Estilo para o botão remover (mantém acima) */
.remove-item {
    position: absolute;
    top: 20px;
    right: 20px;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid var(--light-gray);
    border-radius: 50%;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 10;
    transition: all 0.3s;
}

.remove-item:hover {
    background: #ff6b6b;
    color: white;
    border-color: #ff6b6b;
}
        }
    </style>
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <!-- Page Title -->
    <div class="page-title">
        <h1>Seu Carrinho</h1>
    </div>

    <!-- Messages -->
    <?php if (isset($_SESSION['mensagem'])): ?>
    <div class="message <?php echo $_SESSION['tipo']; ?>">
        <?php echo $_SESSION['mensagem']; ?>
        <?php unset($_SESSION['mensagem']); unset($_SESSION['tipo']); ?>
    </div>
    <?php endif; ?>

    <!-- ✅ MENSAGEM DE TELEFONE EM FALTA - NOVA ADIÇÃO -->
    <?php if (!$cliente_tem_telefone && !empty($carrinho_itens)): ?>
    <div class="phone-warning" style="margin: 20px 50px;">
        <i class="ri-phone-line"></i>
        <strong>Telefone em falta!</strong> Para finalizar a compra, precisa de ter um número de telefone registado na sua conta.
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="cart-container">
        <?php if (empty($carrinho_itens)): ?>
        <!-- Empty Cart -->
        <div class="empty-cart" style="width: 100%;">
            <i class="ri-shopping-cart-line"></i>
            <h3>Seu carrinho está vazio</h3>
            <p>Adicione alguns produtos incríveis ao seu carrinho!</p>
            <a href="index.php" class="shop-now-btn">
                <i class="ri-store-line"></i> Continuar Comprando
            </a>
        </div>
        <?php else: ?>
        <!-- Cart Items -->
        <div class="cart-items">
            <?php foreach ($carrinho_itens as $item): ?>
<div class="cart-item">
    <!-- IMAGEM CLICÁVEL -->
    <a href="produto.php?id=<?php echo $item['produto_id']; ?>" style="text-decoration: none; display: inline-block;">
        <div class="item-image" style="<?php echo !empty($item['imagem']) ? 'background-image: url(' . htmlspecialchars($item['imagem']) . ')' : ''; ?>">
            <?php if (empty($item['imagem'])): ?>
            <i class="ri-shirt-line"></i>
            <?php endif; ?>
        </div>
    </a>
    
    <div class="item-details">
        <!-- NOME DO PRODUTO CLICÁVEL -->
        <a href="produto.php?id=<?php echo $item['produto_id']; ?>" style="text-decoration: none; color: inherit;">
            <h3 class="item-name"><?php echo htmlspecialchars($item['NomeProduto']); ?></h3>
        </a>
        
        <div class="item-price">
            <?php echo number_format($item['Preco'], 2, ',', ' '); ?> €
        </div>
        
        <form method="POST" class="quantity-control">
            <input type="hidden" name="produto_id" value="<?php echo $item['produto_id']; ?>">
            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['produto_id']; ?>, <?php echo $item['quantidade'] - 1; ?>)">-</button>
            <input type="text" class="quantity-input" value="<?php echo $item['quantidade']; ?>" id="quantity_<?php echo $item['produto_id']; ?>" readonly>
            <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['produto_id']; ?>, <?php echo $item['quantidade'] + 1; ?>)">+</button>
        </form>
    </div>
    
    <div class="item-total">
        <?php echo number_format($item['Preco'] * $item['quantidade'], 2, ',', ' '); ?> €
    </div>
    
    <!-- Botão de remover (mantém no lugar) -->
    <form method="POST" style="position: absolute; top: 20px; right: 20px;">
        <input type="hidden" name="produto_id" value="<?php echo $item['produto_id']; ?>">
        <button type="submit" name="remover_item" class="remove-item" onclick="return confirm('Remover este item do carrinho?')">
            <i class="ri-close-line"></i>
        </button>
    </form>
</div>
<?php endforeach; ?>

            <div class="cart-actions">
                <a href="index.php" class="continue-shopping-btn">
                    <i class="ri-arrow-left-line"></i> Continuar Comprando
                </a>
                <form method="POST">
                    <button type="submit" name="limpar_carrinho" class="clear-cart-btn" onclick="return confirm('Tem certeza que deseja limpar todo o carrinho?')">
                        <i class="ri-delete-bin-line"></i> Limpar Carrinho
                    </button>
                </form>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h2 class="summary-title">Resumo do Pedido</h2>
            
            <div class="summary-row">
                <span class="summary-label">Subtotal (<?php echo $total_itens; ?> itens)</span>
                <span class="summary-value"><?php echo number_format($subtotal, 2, ',', ' '); ?> €</span>
            </div>
            
            <div class="shipping-options">
                <h4>Frete:</h4>
                <div class="shipping-option">
                    <input type="radio" name="shipping" id="standard" checked>
                    <div class="shipping-option-details">
                        <label for="standard">Entrega Padrão (3-5 dias úteis)</label>
                    </div>
                    <span class="shipping-option-price"><?php echo number_format($frete, 2, ',', ' '); ?> €</span>
                </div>
            </div>
            
            <div class="summary-row total-row">
                <span class="summary-label">Total</span>
                <span class="summary-value"><?php echo number_format($total, 2, ',', ' '); ?> €</span>
            </div>
            
            <!-- ✅ VERIFICAÇÃO DE TELEFONE + MÉTODO PAGAMENTO - NOVA ADIÇÃO -->
            <?php if (!$cliente_tem_telefone): ?>
                <!-- SEM TELEFONE - OBRIGATÓRIO ADICIONAR PRIMEIRO -->
                <button class="add-phone-btn" onclick="window.location.href='enderecos.php'">
                    <i class="ri-phone-line"></i> Adicionar Telefone
                </button>
                <div class="phone-info">
                    <i class="ri-information-line"></i> 
                    Telefone obrigatório para finalizar compra
                </div>
                
            <?php elseif ($total_metodos_pagamento > 0): ?>
                <!-- COM TELEFONE E MÉTODO PAGAMENTO - PODE FINALIZAR -->
                <button class="checkout-btn" onclick="window.location.href='compra.php'">
                    <i class="ri-shopping-bag-line"></i> Finalizar Compra
                </button>
                
            <?php else: ?>
                <!-- COM TELEFONE MAS SEM MÉTODO PAGAMENTO -->
                <button class="checkout-btn" onclick="window.location.href='metodo_pagamento.php'" 
                        style="background-color: var(--gold);">
                    <i class="ri-wallet-3-line"></i> Adicionar Método de Pagamento
                </button>
                <div class="phone-info">
                    <i class="ri-information-line"></i> 
                    Método de pagamento necessário
                </div>
            <?php endif; ?>
            
            <div class="payment-methods">
               
                <i class="ri-bank-card-line"></i>
                
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function updateQuantity(produtoId, novaQuantidade) {
            if (novaQuantidade < 1) return;
            
            const formData = new FormData();
            formData.append('atualizar_quantidade', 'true');
            formData.append('produto_id', produtoId);
            formData.append('quantidade', novaQuantidade);
            
            fetch('carrinho.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao atualizar quantidade');
            });
        }

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>
