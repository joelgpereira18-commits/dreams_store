<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/encryption.php';
require_once __DIR__ . '/../config/payment_config.php';

initSecureSession();
addSecurityHeaders();

if (!isset($_SESSION['cliente_id'])) {
    header('Location: conta.php');
    exit;
}

$cliente_id = $_SESSION['cliente_id'];
$erro = '';
$sucesso = '';
$redirect_url = '';

// Função para calcular totais
function calcularTotais($carrinho) {
    $subtotal = 0;
    $total_itens = 0;
    
    foreach ($carrinho as $item) {
        $subtotal += $item['Preco'] * $item['quantidade'];
        $total_itens += $item['quantidade'];
    }
    
    // CALCULAR FRETE IGUAL AO carrinho.php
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
    
    return [
        'subtotal' => $subtotal, 
        'frete' => $frete, 
        'total' => $total,
        'total_itens' => $total_itens
    ];
}

// Buscar carrinho
$stmt = $conn->prepare("
    SELECT c.*, p.NomeProduto, p.Preco, p.Estoque
    FROM carrinho c
    JOIN produtos p ON c.produto_id = p.IdProduto
    WHERE c.cliente_id = ?
");
$stmt->execute([$cliente_id]);
$carrinho = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($carrinho)) {
    header('Location: carrinho.php');
    exit;
}

$totais = calcularTotais($carrinho);
$subtotal = $totais['subtotal'];
$frete = $totais['frete'];
$total = $totais['total'];
$total_itens = $totais['total_itens'];

// Buscar TODOS os endereços do cliente
$stmt_enderecos = $conn->prepare("SELECT * FROM enderecos_cliente WHERE cliente_id = ? ORDER BY principal DESC, id DESC");
$stmt_enderecos->execute([$cliente_id]);
$enderecos = $stmt_enderecos->fetchAll(PDO::FETCH_ASSOC);

// Desencriptar dados dos endereços
foreach ($enderecos as &$endereco) {
    $endereco['morada'] = !empty($endereco['morada']) ? decrypt_data($endereco['morada']) : '';
    $endereco['codigo_postal'] = !empty($endereco['codigo_postal']) ? decrypt_data($endereco['codigo_postal']) : '';
    $endereco['localidade'] = !empty($endereco['localidade']) ? decrypt_data($endereco['localidade']) : '';
    $endereco['nome'] = !empty($endereco['nome']) ? decrypt_data($endereco['nome']) : '';
    $endereco['telefone'] = !empty($endereco['telefone_contacto']) ? decrypt_data($endereco['telefone_contacto']) : '';
}
unset($endereco);

// Endereço selecionado (inicialmente o principal)
$endereco_selecionado = null;
foreach ($enderecos as $endereco) {
    if ($endereco['principal'] == 1) {
        $endereco_selecionado = $endereco;
        break;
    }
}
if (!$endereco_selecionado && count($enderecos) > 0) {
    $endereco_selecionado = $enderecos[0];
}

// Processar compra
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obter dados do POST
    $endereco_id = $_POST['endereco_id'] ?? null;
    $stripe_payment_intent_id = $_POST['stripe_payment_intent_id'] ?? null;
    
    if (!$endereco_id) {
        $erro = "❌ Por favor, selecione um endereço de entrega.";
    } elseif (!$stripe_payment_intent_id) {
        $erro = "❌ Erro no processamento do cartão. Tente novamente.";
    } else {
        // Encontrar endereço selecionado
        $endereco_selecionado = null;
        foreach ($enderecos as $endereco) {
            if ($endereco['id'] == $endereco_id) {
                $endereco_selecionado = $endereco;
                break;
            }
        }
        
        if (!$endereco_selecionado) {
            $erro = "❌ Endereço selecionado inválido.";
        } else {
            try {
                $conn->beginTransaction();
                
                // ✅ 1. VERIFICAR ESTOQUE ANTES DE PROCESSAR
                foreach ($carrinho as $item) {
                    if ($item['Estoque'] < $item['quantidade']) {
                        throw new Exception("Produto '{$item['NomeProduto']}' não tem estoque suficiente. Disponível: {$item['Estoque']}, Pedido: {$item['quantidade']}");
                    }
                }
                
                // ✅ 2. Criar pedido
                $numero_pedido = 'PED' . date('YmdHis') . rand(100, 999);
                
                // LOG para debug
                error_log("📝 Criando pedido - Cliente: $cliente_id, Total: €$total, Endereço: " . $endereco_selecionado['id']);
                
                $stmt_pedido = $conn->prepare("INSERT INTO pedidos 
                    (cliente_id, numero_pedido, total, metodo_pagamento, metodo_pagamento_id, 
                     endereco_entrega_id, estado) 
                    VALUES (?, ?, ?, 'cartao', ?, ?, 'pendente')");
                $resultado = $stmt_pedido->execute([
                    $cliente_id, 
                    $numero_pedido, 
                    $total, 
                    $stripe_payment_intent_id,
                    $endereco_selecionado['id']
                ]);
                
                if (!$resultado) {
                    throw new Exception("Falha ao inserir pedido no banco de dados");
                }
                
                $pedido_id = $conn->lastInsertId();
                
                if (!$pedido_id) {
                    throw new Exception("Falha ao obter ID do pedido");
                }
                
                error_log("✅ Pedido criado: ID $pedido_id, Número: $numero_pedido");
                
                // ✅ 3. Adicionar itens do pedido
                $stmt_item = $conn->prepare("INSERT INTO itens_pedido 
                    (pedido_id, produto_id, quantidade, preco_unitario, subtotal) 
                    VALUES (?, ?, ?, ?, ?)");
                
                // ✅ 4. ATUALIZAR ESTOQUE DOS PRODUTOS
                $stmt_update_estoque = $conn->prepare("UPDATE produtos SET Estoque = Estoque - ? WHERE IdProduto = ?");
                
                foreach ($carrinho as $item) {
                    $subtotal_item = $item['Preco'] * $item['quantidade'];
                    
                    // Inserir item do pedido
                    $stmt_item->execute([
                        $pedido_id, 
                        $item['produto_id'], 
                        $item['quantidade'], 
                        $item['Preco'], 
                        $subtotal_item
                    ]);
                    
                    error_log("📦 Item pedido: {$item['NomeProduto']} x{$item['quantidade']}");
                    
                    // ✅ DESCONTAR ESTOQUE
                    $stmt_update_estoque->execute([$item['quantidade'], $item['produto_id']]);
                    
                    error_log("📊 Estoque atualizado: Produto {$item['produto_id']} -{$item['quantidade']} unidades");
                }
                
                // ✅ 5. VERIFICAR PAGAMENTO STRIPE
                error_log("💳 Verificando pagamento Stripe: $stripe_payment_intent_id");
                $resultado_stripe = confirmarPagamentoStripe($stripe_payment_intent_id);
                
                if ($resultado_stripe['sucesso'] && $resultado_stripe['estado'] == 'succeeded') {
                    // Pagamento bem-sucedido
                    $estado_pedido = 'pago';
                    
                    // Atualizar pedido
                    $stmt_update = $conn->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
                    $stmt_update->execute([$estado_pedido, $pedido_id]);
                    
                    error_log("✅ Pagamento confirmado! Pedido #$numero_pedido marcado como 'pago'");
                    
                    // Salvar dados na sessão
                    $_SESSION['pedido_sucesso'] = [
                        'pedido_id' => $pedido_id,
                        'numero_pedido' => $numero_pedido,
                        'metodo_pagamento' => 'cartao',
                        'valor' => $total,
                        'id_transacao' => $stripe_payment_intent_id,
                        'estado' => $estado_pedido,
                        'mensagem' => 'Pagamento com cartão confirmado!'
                    ];
                    
                    $sucesso = "cartao_sucesso";
                    $redirect_url = "conta.php?pedidos&sucesso=1";
                    
                } else {
                    throw new Exception('Pagamento com cartão falhou. ' . ($resultado_stripe['erro'] ?? ''));
                }
                
                // Salvar dados de contacto
                $_SESSION['pedido_contato'] = [
                    'telefone' => $endereco_selecionado['telefone'] ?? '',
                    'nome' => $endereco_selecionado['nome'],
                    'morada' => $endereco_selecionado['morada'],
                    'codigo_postal' => $endereco_selecionado['codigo_postal'],
                    'localidade' => $endereco_selecionado['localidade'],
                    'pedido_id' => $pedido_id,
                    'numero_pedido' => $numero_pedido,
                    'valor_total' => $total
                ];
                
                // ✅ 6. Limpar carrinho (após sucesso)
                $stmt_limpar = $conn->prepare("DELETE FROM carrinho WHERE cliente_id = ?");
                $stmt_limpar->execute([$cliente_id]);
                
                $conn->commit();
                
                // ✅ LOG FINAL
                error_log("🎉 Compra finalizada: Pedido #$numero_pedido, Total: €$total, Cliente: $cliente_id");
                
                // Redirecionar
                if ($redirect_url) {
                    header('Location: ' . $redirect_url);
                    exit;
                }
                
            } catch (Exception $e) {
                $conn->rollBack();
                $erro = "Erro no processamento: " . $e->getMessage();
                error_log("❌ ERRO PAGAMENTO: " . $e->getMessage());
                error_log("❌ Trace: " . $e->getTraceAsString());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra - Dreams Store</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <script src="https://js.stripe.com/v3/"></script>
    <style>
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
            --success: #2e8b57;
            --error: #d95555;
            --warning: #ffc107;
            --stripe-purple: #635bff;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--gray);
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .page-header {
            text-align: center;
            padding: 40px 0;
            background: linear-gradient(135deg, var(--light-blue), var(--light-purple));
            border-radius: 15px;
            margin-bottom: 30px;
            color: var(--dark);
        }

        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .page-header p {
            font-size: 1.1rem;
            opacity: 0.8;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background-color: rgba(217, 85, 85, 0.1);
            color: var(--error);
            border-left-color: var(--error);
        }

        .alert-success {
            background-color: rgba(46, 139, 87, 0.1);
            color: var(--success);
            border-left-color: var(--success);
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            margin-bottom: 50px;
        }

        .form-section {
            background: var(--white);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--light-gray);
        }

        .form-section h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--dark);
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 0.85rem;
            background: var(--light-gray);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: var(--dark);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s ease;
        }

        .btn-small:hover {
            background: var(--medium-gray);
            color: var(--white);
        }

        .options-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .option-card {
            border: 2px solid var(--light-gray);
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .option-card:hover {
            border-color: var(--gold);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.1);
        }

        .option-card.selected {
            border-color: var(--gold);
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.05), rgba(212, 175, 55, 0.1));
        }

        .option-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--gold);
            color: var(--white);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .option-content {
            color: #666;
            line-height: 1.5;
        }

        .option-content strong {
            color: var(--dark);
            font-size: 1.1rem;
            display: block;
            margin-bottom: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--medium-gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .payment-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .payment-info-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stripe-icon { 
            background: linear-gradient(135deg, var(--stripe-purple), #8a84ff); 
        }

        .btn {
            padding: 15px 25px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold), #c19b2e);
            color: var(--white);
            width: 100%;
            font-size: 1.1rem;
            padding: 18px;
            margin-top: 20px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .checkout-summary {
            position: sticky;
            top: 20px;
        }

        .resumo-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--light-gray);
        }

        .resumo-item:last-child {
            border-bottom: none;
        }

        .resumo-total {
            background: var(--beige);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            font-size: 1.2rem;
            font-weight: 700;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Stripe Elements */
        .StripeElement {
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: white;
            transition: all 0.3s ease;
        }

        .StripeElement--focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 1px var(--gold);
        }

        .StripeElement--invalid {
            border-color: var(--error);
        }

        .stripe-card-container {
            margin-top: 20px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 12px;
            border: 1px solid var(--light-gray);
        }

        .card-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--dark);
            font-size: 1.1rem;
        }

        #card-errors {
            color: var(--error);
            font-size: 0.9rem;
            margin-top: 10px;
            min-height: 20px;
            padding: 10px;
            border-radius: 5px;
            background: rgba(217, 85, 85, 0.1);
        }

        .payment-security {
            margin-top: 15px;
            padding: 10px;
            background: #e8f5e9;
            border-radius: 8px;
            border-left: 4px solid var(--success);
        }

        .payment-security i {
            color: var(--success);
        }

        @media (max-width: 768px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }
            
            .checkout-summary {
                position: static;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1><i class="ri-shopping-bag-line"></i> Finalizar Compra</h1>
            <p>Pagamento seguro com cartão de crédito/débito</p>
        </div>
        
        <?php if (!empty($erro)): ?>
            <div class="alert alert-error">
                <i class="ri-error-warning-line"></i> <?php echo $erro; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($sucesso === "cartao_sucesso" && isset($_SESSION['pedido_sucesso'])): ?>
            <div class="alert alert-success">
                <i class="ri-checkbox-circle-line"></i> Pagamento confirmado! Seu pedido foi processado com sucesso.
            </div>
            <script>
                setTimeout(function() {
                    window.location.href = 'conta.php?pedidos&sucesso=1';
                }, 2000);
            </script>
        <?php else: ?>
        <div class="checkout-grid">
            <div class="checkout-form">
                <form method="POST" id="compraForm">
                    <!-- Campos hidden -->
                    <input type="hidden" name="endereco_id" id="endereco_id" value="<?php echo $endereco_selecionado['id'] ?? ''; ?>">
                    <input type="hidden" name="stripe_payment_intent_id" id="stripe_payment_intent_id">

                    <!-- Endereço de Entrega -->
                    <div class="form-section">
                        <h3>
                            <i class="ri-map-pin-line"></i> Endereço de Entrega
                            <a href="enderecos.php" class="btn-small" style="margin-left: auto;">
                                <i class="ri-add-line"></i> Gerir
                            </a>
                        </h3>
                        
                        <?php if (count($enderecos) > 0): ?>
                            <div class="options-grid" id="enderecos-container">
                                <?php foreach ($enderecos as $endereco): ?>
                                    <div class="option-card <?php echo ($endereco_selecionado && $endereco['id'] == $endereco_selecionado['id']) ? 'selected' : ''; ?>" 
                                         data-endereco-id="<?php echo $endereco['id']; ?>"
                                         onclick="selecionarEndereco(this, <?php echo $endereco['id']; ?>)">
                                        <?php if ($endereco['principal']): ?>
                                            <span class="option-badge">Principal</span>
                                        <?php endif; ?>
                                        <div class="option-content">
                                            <strong><?php echo htmlspecialchars($endereco['nome']); ?></strong>
                                            <i class="ri-home-line"></i> <?php echo htmlspecialchars($endereco['morada']); ?><br>
                                            <i class="ri-map-pin-line"></i> <?php echo htmlspecialchars($endereco['codigo_postal']); ?> <?php echo htmlspecialchars($endereco['localidade']); ?><br>
                                            <?php if (!empty($endereco['telefone'])): ?>
                                                <i class="ri-phone-line"></i> <strong>Contacto:</strong> <?php echo htmlspecialchars($endereco['telefone']); ?>
                                            <?php else: ?>
                                                <i class="ri-phone-line"></i> <span style="color: #999;">Sem contacto</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="ri-map-pin-line"></i>
                                <p>Nenhum endereço encontrado</p>
                                <a href="enderecos.php" class="btn btn-primary">
                                    <i class="ri-add-line"></i> Adicionar Endereço
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Método de Pagamento - APENAS CARTÃO -->
                    <div class="form-section">
                        <h3><i class="ri-bank-card-line"></i> Método de Pagamento</h3>
                        
                        <div class="payment-info">
                            <div class="payment-info-icon stripe-icon">
                                <i class="ri-bank-card-line"></i>
                            </div>
                            <div>
                                <strong>Cartão de Crédito/Débito</strong>
                                <div style="color: #666; font-size: 0.95rem; margin-top: 5px;">
                                    Pagamento seguro processado pela Stripe. Aceitamos Visa, Mastercard, American Express.
                                </div>
                            </div>
                        </div>

                        <!-- Formulário do Cartão -->
                        <div class="stripe-card-container">
                            <label class="card-label">
                                <i class="ri-bank-card-line"></i> Dados do Cartão
                            </label>
                            
                            <div style="margin-bottom: 15px; font-size: 0.9rem; color: #666; background: #f8f9fa; padding: 12px; border-radius: 6px;">
                                <i class="ri-information-line"></i> 
                                Insira o número do cartão, data de validade e CVV (3 dígitos)
                            </div>
                            
                            <!-- Container do cartão -->
                            <div id="card-element-wrapper" style="margin-bottom: 20px;">
                                <div id="card-element" style="min-height: 50px; padding: 15px; background: white; border: 1px solid #ddd; border-radius: 8px;"></div>
                            </div>
                            
                            <!-- Área de erros -->
                            <div id="card-errors" role="alert" style="min-height: 50px;"></div>
                            
                            <!-- Cartões aceites -->
                            <div style="display: flex; align-items: center; gap: 10px; margin: 15px 0; padding: 10px; background: white; border-radius: 8px; border: 1px solid #eee;">
                                <span style="color: #666; font-size: 0.85rem;">Aceitamos:</span>
                                <div style="display: flex; gap: 8px; font-size: 24px;">
                                    <i class="ri-visa-line" title="Visa" style="color: #1a1f71;"></i>
                                    <i class="ri-mastercard-line" title="Mastercard" style="color: #eb001b;"></i>
                                    <i class="ri-american-express-line" title="American Express" style="color: #0070ba;"></i>
                                </div>
                            </div>
                            
                            <!-- Segurança -->
                            <div class="payment-security">
                                <i class="ri-shield-check-line"></i>
                                <span style="font-size: 0.85rem;">
                                    <strong>Pagamento 100% seguro</strong> - Processado diretamente pela Stripe. Nunca vemos os dados do seu cartão.
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Botão de finalizar compra -->
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="ri-check-line"></i> Finalizar Compra - €<?php echo number_format($total, 2); ?>
                    </button>
                </form>
            </div>
            
            <!-- Resumo do Pedido -->
            <div class="checkout-summary">
                <div class="form-section">
                    <h3><i class="ri-shopping-bag-line"></i> Resumo do Pedido</h3>
                    
                    <?php if (!empty($carrinho)): ?>
                        <?php foreach ($carrinho as $item): ?>
                            <div class="resumo-item">
                                <div>
                                    <strong><?php echo htmlspecialchars($item['NomeProduto']); ?></strong>
                                    <div style="color: #666; font-size: 0.9rem;">
                                        Qtd: <?php echo $item['quantidade']; ?> x €<?php echo number_format($item['Preco'], 2); ?>
                                    </div>
                                </div>
                                <div style="font-weight: bold; color: var(--gold);">
                                    €<?php echo number_format($item['Preco'] * $item['quantidade'], 2); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="resumo-item">
                            <div><strong>Subtotal</strong></div>
                            <div style="font-weight: bold;">€<?php echo number_format($subtotal, 2); ?></div>
                        </div>
                        
                        <div class="resumo-item">
                            <div>
                                <strong>Frete</strong>
                                <div style="color: #666; font-size: 0.9rem;">
                                    <?php if ($frete == 0): ?>
                                        🚚 <strong>Grátis</strong> (compras acima de €30)
                                    <?php elseif ($total_itens == 1): ?>
                                        📦 Entrega Económica (1 item)
                                    <?php else: ?>
                                        📦 Entrega Padrão (<?php echo $total_itens; ?> itens)
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="font-weight: bold;">
                                <?php echo $frete == 0 ? 'Grátis' : '€' . number_format($frete, 2); ?>
                            </div>
                        </div>
                        
                        <div class="resumo-total">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>Total:</span>
                                <span style="font-size: 1.4rem; color: var(--gold);">€<?php echo number_format($total, 2); ?></span>
                            </div>
                        </div>

                        <!-- Informações de Contacto Selecionadas -->
                        <div style="margin-top: 20px; padding: 15px; background: var(--light-gray); border-radius: 10px;">
                            <h4 style="margin-bottom: 10px; color: var(--dark);">📞 Contacto para Entrega</h4>
                            <div id="contacto-info">
                                <?php if ($endereco_selecionado && !empty($endereco_selecionado['telefone'])): ?>
                                    <strong><?php echo htmlspecialchars($endereco_selecionado['telefone']); ?></strong>
                                    <div style="font-size: 0.9rem; color: #666; margin-top: 5px;">
                                        <?php echo htmlspecialchars($endereco_selecionado['nome']); ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: #999;">Nenhum contacto selecionado</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="ri-shopping-cart-line"></i>
                            <p>Carrinho vazio</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- DEBUG INFO (remover em produção) -->
        <?php if (isset($_SESSION['debug']) && $_SESSION['debug']): ?>
            <div style="background: #f0f0f0; padding: 15px; margin-top: 20px; border-radius: 5px;">
                <h4>Debug Info:</h4>
                <p>Cliente ID: <?php echo $cliente_id; ?></p>
                <p>Carrinho: <?php echo count($carrinho); ?> itens</p>
                <p>Endereços: <?php echo count($enderecos); ?> encontrados</p>
                <p>Endereço selecionado ID: <?php echo $endereco_selecionado['id'] ?? 'N/A'; ?></p>
                <p>Total: €<?php echo number_format($total, 2); ?></p>
            </div>
        <?php endif; ?>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        // ✅ CONFIGURAÇÃO BÁSICA
        const stripe = Stripe('<?php echo $stripeConfig['public_key']; ?>');
        let cardElement = null;
        
        // ✅ INICIALIZAR STRIPE
        function inicializarStripe() {
            try {
                const elements = stripe.elements();
                cardElement = elements.create('card');
                cardElement.mount('#card-element');
                console.log('✅ Stripe Elements carregado');
                return true;
            } catch (error) {
                console.error('❌ Erro Stripe:', error);
                return false;
            }
        }
        
        // ✅ PROCESSAR PAGAMENTO
        async function processarPagamento() {
            const submitBtn = document.getElementById('submitBtn');
            const cardErrors = document.getElementById('card-errors');
            
            // Validar endereço
            const enderecoId = document.getElementById('endereco_id').value;
            if (!enderecoId) {
                alert('❌ Selecione um endereço de entrega');
                return false;
            }
            
            // Desabilitar botão
            submitBtn.innerHTML = '<div class="loading"></div> Processando...';
            submitBtn.disabled = true;
            cardErrors.innerHTML = '';
            
            try {
                // 1. Criar PaymentMethod
                const { paymentMethod, error: pmError } = await stripe.createPaymentMethod({
                    type: 'card',
                    card: cardElement
                });
                
                if (pmError) throw new Error(pmError.message);
                
                // 2. Criar PaymentIntent
                const response = await fetch('../ajax/criar_payment_intent.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        amount: <?php echo $total; ?>,
                        pedido_ref: 'PED_<?php echo date("YmdHis"); ?>'
                    })
                });
                
                const data = await response.json();
                
                if (!data.sucesso) {
                    throw new Error(data.erro || 'Erro no pagamento');
                }
                
                // 3. Confirmar pagamento
                const { error, paymentIntent } = await stripe.confirmCardPayment(
                    data.client_secret,
                    { payment_method: paymentMethod.id }
                );
                
                if (error) throw new Error(error.message);
                
                // 4. Sucesso
                document.getElementById('stripe_payment_intent_id').value = paymentIntent.id;
                
                // Submeter formulário
                setTimeout(() => {
                    document.getElementById('compraForm').submit();
                }, 1000);
                
                return true;
                
            } catch (error) {
                cardErrors.innerHTML = `
                    <div style="color: #d95555; padding: 10px; background: rgba(217, 85, 85, 0.1); border-radius: 6px;">
                        ❌ ${error.message}
                    </div>
                `;
                
                submitBtn.innerHTML = '<i class="ri-check-line"></i> Finalizar Compra';
                submitBtn.disabled = false;
                return false;
            }
        }
        
        // ✅ FUNÇÃO SIMPLES PARA ENDEREÇO
        window.selecionarEndereco = function(element, enderecoId) {
            document.querySelectorAll('#enderecos-container .option-card').forEach(card => {
                card.classList.remove('selected');
            });
            element.classList.add('selected');
            document.getElementById('endereco_id').value = enderecoId;
        }
        
        // ✅ INICIALIZAR
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Inicializar Stripe
            inicializarStripe();
            
            // 2. Configurar formulário
            document.getElementById('compraForm').addEventListener('submit', function(e) {
                e.preventDefault();
                processarPagamento();
            });
        });
    </script>
</body>
</html>