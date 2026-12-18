<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();
addSecurityHeaders();

// Verifica se o usuário está logado
if (!isset($_SESSION['cliente_id'])) {
    header("Location: login.php");
    exit();
}

$cliente_id = $_SESSION['cliente_id'];

// 📅 LIMPAR PEDIDOS COM MAIS DE 6 MESES (entregues e cancelados)
try {
    $seis_meses_atras = date('Y-m-d H:i:s', strtotime('-6 months'));
    
    // Limpeza automática de pedidos antigos
    $stmt_limpar = $conn->prepare("
        DELETE FROM pedidos 
        WHERE cliente_id = ? 
        AND estado IN ('entregue', 'cancelado') 
        AND data_criacao < ?
    ");
    $stmt_limpar->execute([$cliente_id, $seis_meses_atras]);
    
    $linhas_afetadas = $stmt_limpar->rowCount();
    if ($linhas_afetadas > 0) {
        error_log("Limpeza automática: $linhas_afetadas pedidos antigos removidos");
    }
    
} catch (PDOException $e) {
    error_log("Erro ao limpar pedidos antigos: " . $e->getMessage());
}

// Busca todos os pedidos do usuário COM PRODUTOS
try {
    $stmt = $conn->prepare("
        SELECT 
            p.*, 
            ip.produto_id,
            ip.quantidade,
            ip.preco_unitario,
            prod.NomeProduto as produto_nome,
            prod.imagem as produto_imagem
        FROM pedidos p
        LEFT JOIN itens_pedido ip ON p.id = ip.pedido_id
        LEFT JOIN produtos prod ON ip.produto_id = prod.IdProduto
        WHERE p.cliente_id = ? 
        ORDER BY 
            CASE 
                WHEN p.estado IN ('pendente', 'processando', 'pago') THEN 1
                WHEN p.estado = 'enviado' THEN 2
                WHEN p.estado = 'entregue' THEN 3
                WHEN p.estado = 'cancelado' THEN 4
                ELSE 5
            END,
            p.data_criacao DESC
    ");
    $stmt->execute([$cliente_id]);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organizar os pedidos com seus produtos
    $pedidos = [];
    foreach ($resultados as $linha) {
        $pedido_id = $linha['id'];
        
        if (!isset($pedidos[$pedido_id])) {
            $pedidos[$pedido_id] = [
                'id' => $linha['id'],
                'numero_pedido' => $linha['numero_pedido'] ?? null,
                'cliente_id' => $linha['cliente_id'],
                'total' => $linha['total'] ?? 0,
                'estado' => $linha['estado'] ?? 'pendente',
                'metodo_pagamento' => $linha['metodo_pagamento'] ?? 'N/A',
                'morada' => $linha['morada'] ?? null,
                'data_criacao' => $linha['data_criacao'] ?? date('Y-m-d H:i:s'),
                'produtos' => []
            ];
        }
        
        // Adicionar produto se existir
        if ($linha['produto_id']) {
            $pedidos[$pedido_id]['produtos'][] = [
                'id' => $linha['produto_id'],
                'nome' => $linha['produto_nome'],
                'imagem' => $linha['produto_imagem'],
                'quantidade' => $linha['quantidade'],
                'preco_unitario' => $linha['preco_unitario']
            ];
        }
    }
    
    $pedidos = array_values($pedidos);
    
} catch (PDOException $e) {
    error_log("Erro ao buscar pedidos: " . $e->getMessage());
    
    // Se a tabela pedidos não existir, tenta compra
    try {
        $stmt = $conn->prepare("
            SELECT c.*, 
                   cp.produto_id,
                   cp.quantidade,
                   prod.NomeProduto as produto_nome,
                   prod.imagem as produto_imagem
            FROM compra c
            LEFT JOIN compra_produtos cp ON c.id = cp.compra_id
            LEFT JOIN produtos prod ON cp.produto_id = prod.IdProduto
            WHERE c.cliente_id = ? 
            ORDER BY c.data_pedido DESC
        ");
        $stmt->execute([$cliente_id]);
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Organizar as compras com seus produtos
        $pedidos = [];
        foreach ($resultados as $linha) {
            $compra_id = $linha['id'];
            
            if (!isset($pedidos[$compra_id])) {
                $pedidos[$compra_id] = [
                    'id' => $linha['id'],
                    'total' => $linha['total'] ?? 0,
                    'estado' => $linha['estado'] ?? 'completo',
                    'metodo_pagamento' => $linha['metodo_pagamento'] ?? 'N/A',
                    'data_pedido' => $linha['data_pedido'] ?? date('Y-m-d H:i:s'),
                    'morada' => $linha['morada'] ?? null,
                    'produtos' => []
                ];
            }
            
            // Adicionar produto se existir
            if ($linha['produto_id']) {
                $pedidos[$compra_id]['produtos'][] = [
                    'id' => $linha['produto_id'],
                    'nome' => $linha['produto_nome'],
                    'imagem' => $linha['produto_imagem'],
                    'quantidade' => $linha['quantidade']
                ];
            }
        }
        
        $pedidos = array_values($pedidos);
        
    } catch (PDOException $e2) {
        error_log("Erro ao buscar compras: " . $e2->getMessage());
        $pedidos = [];
    }
}

// Função para contar pedidos por estado
function contarPedidosPorEstado($pedidos) {
    $contadores = [
        'ativos' => 0,
        'enviados' => 0,
        'entregues' => 0,
        'cancelados' => 0,
        'total' => count($pedidos)
    ];
    
    foreach ($pedidos as $pedido) {
        $estado = $pedido['estado'] ?? '';
        if (in_array($estado, ['pendente', 'processando', 'pago'])) {
            $contadores['ativos']++;
        } elseif ($estado === 'enviado') {
            $contadores['enviados']++;
        } elseif ($estado === 'entregue') {
            $contadores['entregues']++;
        } elseif ($estado === 'cancelado') {
            $contadores['cancelados']++;
        }
    }
    
    return $contadores;
}

$contadores = contarPedidosPorEstado($pedidos);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Pedidos | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
        <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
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
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --text: #2c3e50;
            --text-light: #7f8c8d;
            --border: #bdc3c7;
            --shadow: 0 2px 15px rgba(0,0,0,0.08);
        }

        body {
            background: #f8f9fa;
            color: var(--text);
            line-height: 1.6;
        }
/* Adicione este CSS na seção de estilos */
.produtos-pedido {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.produto-imagem-container {
    position: relative;
    width: 60px;
    height: 60px;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid var(--beige);
}

.produto-imagem {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.produto-quantidade {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--gold);
    color: white;
    font-size: 11px;
    font-weight: bold;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.sem-imagem {
    width: 100%;
    height: 100%;
    background: var(--light-blue);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--brown);
    font-size: 20px;
}

.produtos-info {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid var(--beige);
}

.produtos-info h4 {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: var(--black);
    margin-bottom: 10px;
    font-weight: 600;
}

.produtos-lista {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.produto-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    background: var(--beige);
    border-radius: 8px;
}

.produto-item-imagem {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    overflow: hidden;
    flex-shrink: 0;
}

.produto-item-imagem img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.produto-item-detalhes {
    flex: 1;
}

.produto-item-nome {
    font-size: 13px;
    font-weight: 500;
    color: var(--black);
    margin-bottom: 3px;
}

.produto-item-quantidade {
    font-size: 12px;
    color: var(--brown);
}
        .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .account-container {
            display: flex;
            background-color: var(--white);
            margin: 30px 0;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            min-height: 800px;
        }
        
        /* Sidebar Styles */
        .account-sidebar {
            width: 250px;
            background-color: var(--beige);
            padding: 180px 15px 30px 15px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--brown);
            padding: 12px 15px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid transparent;
            font-size: 14px;
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            font-size: 18px;
            width: 24px;
            text-align: center;
        }
        
        .sidebar-menu li a:hover {
            background-color: var(--light-blue);
            color: var(--black);
            border-color: var(--gold);
        }
        
        .sidebar-menu li.active a {
            background-color: var(--gold);
            color: var(--white);
            font-weight: bold;
            border-color: var(--gold);
        }
        
        .sidebar-menu li.logout {
            margin-top: 50px;
            border-top: 1px solid var(--brown);
            padding-top: 20px;
        }
        
        .sidebar-menu li.logout a {
            color: #d95555;
            background-color: #fef0f0;
        }
        
        .sidebar-menu li.logout a:hover {
            background-color: #f8d7d7;
            color: #c53030;
        }
        
        /* Main Content Area Styles */
        .account-content {
            flex: 1;
            padding: 40px;
            background-color: var(--white);
        }
        
        .page-title {
            text-align: center;
            padding: 40px 0;
            font-size: 32px;
            font-weight: bold;
            color: var(--black);
            background-color: var(--white);
            border-bottom: 1px solid var(--beige);
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Stats Bar */
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--gold), #e6c158);
            color: var(--white);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }

        /* Orders Container */
        .orders-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .status-section {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            border: 2px solid;
            transition: all 0.3s;
        }

        .status-section:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        /* Cores diferentes para cada seção */
        .section-ativos {
            border-color: var(--warning);
            background: linear-gradient(135deg, #fff9e6, var(--white));
        }

        .section-enviados {
            border-color: var(--warning);
            background: linear-gradient(135deg, #fff3cd, var(--white));
        }

        .section-entregues {
            border-color: var(--success);
            background: linear-gradient(135deg, #e6f7e6, var(--white));
        }

        .section-cancelados {
            border-color: var(--danger);
            background: linear-gradient(135deg, #fef0f0, var(--white));
        }

        .section-title-header {
            font-size: 22px;
            color: var(--black);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 600;
        }

        .section-ativos .section-title-header {
            border-color: var(--warning);
            color: var(--warning);
        }

        .section-enviados .section-title-header {
            border-color: var(--warning);
            color: var(--warning);
        }

        .section-entregues .section-title-header {
            border-color: var(--success);
            color: var(--success);
        }

        .section-cancelados .section-title-header {
            border-color: var(--danger);
            color: var(--danger);
        }

        .section-count {
            background: var(--white);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .orders-grid {
            display: grid;
            gap: 20px;
        }

        /* Grid para pedidos ativos e enviados */
        .grid-detalhado {
            grid-template-columns: 1fr;
        }

        /* Grid compacto para entregues e cancelados */
        .grid-compacto {
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
        }

        .order-card {
            background-color: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 1px solid var(--beige);
            transition: all 0.3s ease;
        }

        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.12);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--beige);
        }

        .order-info h3 {
            font-size: 1.2rem;
            color: var(--black);
            margin-bottom: 5px;
        }

        .order-meta {
            color: var(--brown);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .order-meta i {
            color: var(--gold);
        }

        .order-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 2px solid;
        }

        .status-pendente {
            background-color: #fff8e6;
            color: #d4a017;
            border-color: #ffeaa7;
        }

        .status-processando {
            background-color: #d6eaf8;
            color: #2980b9;
            border-color: #aed6f1;
        }

        .status-pago {
            background-color: #e6f7e6;
            color: #2e8b57;
            border-color: #2e8b57;
        }

        .status-enviado {
            background-color: #fff3cd;
            color: #856404;
            border-color: #ffeaa7;
        }

        .status-entregue {
            background-color: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }

        .status-cancelado {
            background-color: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }

        .order-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }

        .info-section h4 {
            font-size: 14px;
            color: var(--black);
            margin-bottom: 12px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e8dfca;
        }

        .info-item {
            margin-bottom: 8px;
            display: flex;
        }

        .info-label {
            font-weight: 600;
            color: var(--text);
            min-width: 100px;
            font-size: 13px;
        }

        .info-value {
            color: var(--text-light);
            font-size: 13px;
            flex: 1;
        }

        .order-footer {
            padding-top: 15px;
            border-top: 2px solid var(--beige);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: var(--text-light);
        }

        .order-total {
            font-size: 18px;
            font-weight: 700;
            color: var(--black);
        }

        .order-total-sm {
            font-size: 16px;
            font-weight: 700;
            color: var(--black);
        }

        .client-name {
            font-size: 14px;
            color: var(--text);
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 8px 16px;
            border: 2px solid var(--gold);
            background: transparent;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            color: var(--gold);
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn:hover {
            background-color: var(--gold);
            color: var(--white);
        }

        .btn-success {
            color: var(--success);
            border-color: var(--success);
        }
        
        .btn-success:hover {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            color: var(--warning);
            border-color: var(--warning);
        }
        
        .btn-warning:hover {
            background: var(--warning);
            color: white;
        }

        .btn-danger {
            color: var(--danger);
            border-color: var(--danger);
        }
        
        .btn-danger:hover {
            background: var(--danger);
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--brown);
            background-color: var(--beige);
            border-radius: 12px;
            border: 2px dashed #e8dfca;
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--gold);
            margin-bottom: 15px;
            display: block;
            opacity: 0.7;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--black);
        }

        .empty-state p {
            margin-bottom: 20px;
            font-size: 1rem;
            color: var(--text-light);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--black), #555);
            color: var(--white);
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--gold), #e6c158);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.3);
            text-decoration: none;
            color: var(--white);
        }

        .cleanup-notice {
            background: #e8f4fd;
            border: 1px solid #b8daff;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
            font-size: 13px;
            color: #004085;
            text-align: center;
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 0 15px;
            }
            
            .account-container {
                flex-direction: column;
                margin: 20px 0;
            }
            
            .account-sidebar {
                width: 100%;
                padding: 20px;
            }
            
            .account-content {
                padding: 25px;
            }
            
            .order-body {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .grid-compacto {
                grid-template-columns: 1fr;
            }
            
            .order-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            
            .action-buttons {
                justify-content: center;
            }
            
            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-bar {
                grid-template-columns: 1fr;
            }
            
            .section-title-header {
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <!-- Page Title -->
    <div class="page-title">
        <h1>Meus Pedidos</h1>
    </div>
    
    <!-- Main Container -->
    <div class="page-container">
        <!-- Account Container -->
        <div class="account-container">
            <!-- Sidebar -->
            <div class="account-sidebar">
                <ul class="sidebar-menu">
                    <li><a href="edit_perfil.php"><i class="ri-dashboard-line"></i> Visão Geral</a></li>
                    <li class="active"><a href="meus_pedidos.php"><i class="ri-shopping-bag-line"></i> Meus Pedidos</a></li>
                    <li><a href="enderecos.php"><i class="ri-map-pin-line"></i> Endereços</a></li>
                    <li><a href="desejos.php"><i class="ri-heart-line"></i> Lista de Desejos</a></li>
                    <li class="logout"><a href="logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <!-- Main Content -->
            <div class="account-content">
                <!-- Statistics -->
                <div class="stats-bar">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $contadores['ativos']; ?></div>
                        <div class="stat-label">Pedidos Ativos</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $contadores['enviados']; ?></div>
                        <div class="stat-label">Enviados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $contadores['entregues']; ?></div>
                        <div class="stat-label">Entregues</div>
                    </div>
                </div>

                <?php if (empty($pedidos)): ?>
                    <div class="empty-state">
                        <i class="ri-shopping-bag-line"></i>
                        <h3>Nenhum pedido encontrado</h3>
                        <p>Você ainda não realizou nenhuma compra em nossa loja.</p>
                        <a href="index.php" class="btn-primary">Começar a Comprar</a>
                    </div>
                <?php else: ?>
                    <!-- Orders List Organized by Status -->
                    <div class="orders-container">
                        <!-- 🟡 Pedidos Ativos -->
                        <div class="status-section section-ativos">
                            <h3 class="section-title-header">
                                <span>
                                    <i class="ri-time-line"></i> Pedidos Ativos
                                </span>
                                <span class="section-count"><?php echo $contadores['ativos']; ?> pedidos</span>
                            </h3>
                            <div class="orders-grid grid-detalhado">
                                <?php 
                                $pedidos_ativos = array_filter($pedidos, function($pedido) {
                                    return in_array($pedido['estado'] ?? '', ['pendente', 'processando', 'pago']);
                                });
                                ?>
                                
                                <?php if (empty($pedidos_ativos)): ?>
                                    <div class="empty-state">
                                        <i class="ri-inbox-line"></i>
                                        <h3>Nenhum pedido ativo</h3>
                                        <p>Não existem pedidos pendentes no momento.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($pedidos_ativos as $pedido): ?>
                                        <div class="order-card">
                                            <div class="order-header">
                                                <div class="order-info">
                                                    <h3>Pedido #<?php echo htmlspecialchars($pedido['numero_pedido'] ?? $pedido['id'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                                    <div class="order-meta">
                                                        <i class="ri-calendar-line"></i>
                                                        <?php echo date('d/m/Y H:i', strtotime($pedido['data_criacao'] ?? $pedido['data_pedido'])); ?>
                                                    </div>
                                                </div>
                                                <div class="order-status status-<?php echo preg_replace('/[^a-z0-9_-]/','',strtolower($pedido['estado'] ?? '')); ?>">
                                                    <?php echo htmlspecialchars(ucfirst($pedido['estado'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                            </div>

                                            <div class="order-body">
                                                <div class="info-section">
                                                    <h4><i class="ri-information-line"></i> Informações</h4>
                                                    <div class="info-item">
                                                        <span class="info-label">Total:</span>
                                                        <span class="info-value">€<?php echo number_format((float)($pedido['total'] ?? 0), 2); ?></span>
                                                    </div>
                                                    <div class="info-item">
                                                        <span class="info-label">Método:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($pedido['metodo_pagamento'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                </div>

                                                <div class="info-section">
                                                    <h4><i class="ri-truck-line"></i> Entrega</h4>
                                                    <div class="info-item">
                                                        <span class="info-label">Estado:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($pedido['estado'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                    <?php if (!empty($pedido['morada'])): ?>
                                                    <div class="info-item">
                                                        <span class="info-label">Morada:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars($pedido['morada'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- ADICIONE ESTA SEÇÃO PARA MOSTRAR OS PRODUTOS -->
                                            <?php if (!empty($pedido['produtos'])): ?>
                                            <div class="produtos-info">
                                                <h4><i class="ri-shopping-bag-line"></i> Produtos Comprados</h4>
                                                
                                                <!-- Versão compacta (apenas imagens) -->
                                                <div class="produtos-pedido">
                                                    <?php foreach ($pedido['produtos'] as $produto): ?>
                                                    <div class="produto-imagem-container" title="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <?php if (!empty($produto['imagem'])): ?>
                                                            <img src="<?php echo htmlspecialchars($produto['imagem'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 alt="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 class="produto-imagem"
                                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\"sem-imagem\"><i class=\"ri-image-line\"></i></div>
                                                        <?php else: ?>
                                                            <div class="sem-imagem">
                                                                <i class="ri-image-line"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($produto['quantidade']) && $produto['quantidade'] > 1): ?>
                                                            <span class="produto-quantidade">×<?php echo $produto['quantidade']; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                
                                                <!-- Versão detalhada (opcional, para telas maiores) -->
                                                <div class="produtos-lista" style="display: none;">
                                                    <?php foreach ($pedido['produtos'] as $produto): ?>
                                                    <div class="produto-item">
                                                        <div class="produto-item-imagem">
                                                            <?php if (!empty($produto['imagem'])): ?>
                                                                <img src="<?php echo htmlspecialchars($produto['imagem'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                     alt="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                                            <?php else: ?>
                                                                <div class="sem-imagem" style="font-size: 16px;">
                                                                    <i class="ri-image-line"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="produto-item-detalhes">
                                                            <div class="produto-item-nome"><?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                            <div class="produto-item-quantidade">
                                                                Quantidade: <?php echo $produto['quantidade'] ?? 1; ?> × 
                                                                €<?php echo number_format((float)($produto['preco_unitario'] ?? 0), 2); ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>

                                            <div class="order-footer">
                                                <div class="payment-method">
                                                    <i class="ri-bank-card-line"></i>
                                                    <?php echo htmlspecialchars(ucfirst($pedido['metodo_pagamento'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?>
                                                </div>
                                                <div class="order-total">
                                                    €<?php echo number_format((float)($pedido['total'] ?? 0), 2); ?>
                                                </div>
                                                <div class="action-buttons">
                                                    
                                                    <a href="contacto.php" class="btn btn-warning btn-sm">
                                                        <i class="ri-customer-service-line"></i> Ajuda
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 🟠 Pedidos Enviados -->
                        <div class="status-section section-enviados">
                            <h3 class="section-title-header">
                                <span>
                                    <i class="ri-truck-line"></i> Pedidos Enviados
                                </span>
                                <span class="section-count"><?php echo $contadores['enviados']; ?> pedidos</span>
                            </h3>
                            <div class="orders-grid grid-detalhado">
                                <?php 
                                $pedidos_enviados = array_filter($pedidos, function($pedido) {
                                    return ($pedido['estado'] ?? '') === 'enviado';
                                });
                                ?>
                                
                                <?php if (empty($pedidos_enviados)): ?>
                                    <div class="empty-state">
                                        <i class="ri-truck-line"></i>
                                        <h3>Nenhum pedido enviado</h3>
                                        <p>Não existem pedidos em trânsito no momento.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($pedidos_enviados as $pedido): ?>
                                        <div class="order-card">
                                            <div class="order-header">
                                                <div class="order-info">
                                                    <h3>Pedido #<?php echo htmlspecialchars($pedido['numero_pedido'] ?? $pedido['id'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                                    <div class="order-meta">
                                                        <i class="ri-calendar-line"></i>
                                                        <?php echo date('d/m/Y H:i', strtotime($pedido['data_criacao'] ?? $pedido['data_pedido'])); ?>
                                                    </div>
                                                </div>
                                                <div class="order-status status-enviado">
                                                    Enviado
                                                </div>
                                            </div>

                                            <div class="order-body">
                                                <div class="info-section">
                                                    <h4><i class="ri-information-line"></i> Informações</h4>
                                                    <div class="info-item">
                                                        <span class="info-label">Total:</span>
                                                        <span class="info-value">€<?php echo number_format((float)($pedido['total'] ?? 0), 2); ?></span>
                                                    </div>
                                                    <div class="info-item">
                                                        <span class="info-label">Método:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($pedido['metodo_pagamento'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                </div>

                                                <div class="info-section">
                                                    <h4><i class="ri-truck-line"></i> Entrega</h4>
                                                    <div class="info-item">
                                                        <span class="info-label">Estado:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($pedido['estado'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                    <?php if (!empty($pedido['morada'])): ?>
                                                    <div class="info-item">
                                                        <span class="info-label">Morada:</span>
                                                        <span class="info-value"><?php echo htmlspecialchars($pedido['morada'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Produtos para pedidos enviados -->
                                            <?php if (!empty($pedido['produtos'])): ?>
                                            <div class="produtos-info">
                                                <h4><i class="ri-shopping-bag-line"></i> Produtos Comprados</h4>
                                                
                                                <div class="produtos-pedido">
                                                    <?php foreach ($pedido['produtos'] as $produto): ?>
                                                    <div class="produto-imagem-container" title="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <?php if (!empty($produto['imagem'])): ?>
                                                            <img src="<?php echo htmlspecialchars($produto['imagem'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 alt="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 class="produto-imagem"
                                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\"sem-imagem\"><i class=\"ri-image-line\"></i></div>
                                                        <?php else: ?>
                                                            <div class="sem-imagem">
                                                                <i class="ri-image-line"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($produto['quantidade']) && $produto['quantidade'] > 1): ?>
                                                            <span class="produto-quantidade">×<?php echo $produto['quantidade']; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 🟢 Pedidos Entregues -->
                        <div class="status-section section-entregues">
                            <h3 class="section-title-header">
                                <span>
                                    <i class="ri-checkbox-circle-line"></i> Pedidos Entregues
                                </span>
                                <span class="section-count"><?php echo $contadores['entregues']; ?> pedidos</span>
                            </h3>
                            <div class="cleanup-notice">
                                <i class="ri-information-line"></i>
                                Pedidos entregues há mais de 6 meses são automaticamente removidos.
                            </div>
                            <div class="orders-grid grid-compacto">
                                <?php 
                                $pedidos_entregues = array_filter($pedidos, function($pedido) {
                                    return ($pedido['estado'] ?? '') === 'entregue';
                                });
                                ?>
                                
                                <?php if (empty($pedidos_entregues)): ?>
                                    <div class="empty-state">
                                        <i class="ri-checkbox-circle-line"></i>
                                        <h3>Nenhum pedido entregue</h3>
                                        <p>Não existem pedidos finalizados no momento.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($pedidos_entregues as $pedido): ?>
                                        <div class="order-card">
                                            <div class="order-header">
                                                <div class="order-info">
                                                    <h4>Pedido #<?php echo htmlspecialchars($pedido['numero_pedido'] ?? $pedido['id'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                                    <div class="order-meta">
                                                        <?php echo date('d/m/Y', strtotime($pedido['data_criacao'] ?? $pedido['data_pedido'])); ?>
                                                    </div>
                                                </div>
                                                <div class="order-status status-entregue">
                                                    Entregue
                                                </div>
                                            </div>
                                            
                                            <!-- Produtos para pedidos entregues -->
                                            <?php if (!empty($pedido['produtos'])): ?>
                                            <div class="produtos-info" style="margin: 10px 0;">
                                                <div class="produtos-pedido">
                                                    <?php foreach ($pedido['produtos'] as $produto): ?>
                                                    <div class="produto-imagem-container" title="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>" style="width: 50px; height: 50px;">
                                                        <?php if (!empty($produto['imagem'])): ?>
                                                            <img src="<?php echo htmlspecialchars($produto['imagem'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 alt="<?php echo htmlspecialchars($produto['nome'], ENT_QUOTES, 'UTF-8'); ?>" 
                                                                 class="produto-imagem"
                                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\"sem-imagem\"><i class=\"ri-image-line\"></i></div>
                                                        <?php else: ?>
                                                            <div class="sem-imagem">
                                                                <i class="ri-image-line"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if (isset($produto['quantidade']) && $produto['quantidade'] > 1): ?>
                                                            <span class="produto-quantidade">×<?php echo $produto['quantidade']; ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="order-footer">
                                                <span class="client-name">Total: €<?php echo number_format((float)($pedido['total'] ?? 0), 2); ?></span>
                                                <span class="order-total-sm"><?php echo htmlspecialchars(ucfirst($pedido['metodo_pagamento'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Alternar entre visualização compacta e detalhada dos produtos
            document.querySelectorAll('.produtos-info').forEach(function(container) {
                const listaDetalhada = container.querySelector('.produtos-lista');
                const listaCompacta = container.querySelector('.produtos-pedido');
                
                if (listaDetalhada) {
                    const verMaisBtn = document.createElement('button');
                    verMaisBtn.className = 'btn btn-sm';
                    verMaisBtn.innerHTML = '<i class="ri-eye-line"></i> Ver Produtos';
                    verMaisBtn.style.marginTop = '10px';
                    verMaisBtn.style.fontSize = '11px';
                    
                    verMaisBtn.addEventListener('click', function() {
                        if (listaDetalhada.style.display === 'none' || listaDetalhada.style.display === '') {
                            listaDetalhada.style.display = 'block';
                            if (listaCompacta) listaCompacta.style.display = 'none';
                            verMaisBtn.innerHTML = '<i class="ri-eye-off-line"></i> Ver Imagens';
                        } else {
                            listaDetalhada.style.display = 'none';
                            if (listaCompacta) listaCompacta.style.display = 'flex';
                            verMaisBtn.innerHTML = '<i class="ri-eye-line"></i> Ver Produtos';
                        }
                    });
                    
                    container.appendChild(verMaisBtn);
                    listaDetalhada.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>