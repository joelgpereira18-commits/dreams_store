<?php
require_once '../config/config.php';
require_once '../config/conexao.php';
require_once 'admin_functions.php';
require_once '../config/encryption.php';
require_once '../config/desencript.php';

// Iniciar sessão segura e adicionar headers de segurança
initSecureSession();
addSecurityHeaders();

// Verificar autenticação de admin
requireAdmin();

// 📅 LIMPAR PEDIDOS COM MAIS DE 6 MESES (SEM BACKUP - TABELA NÃO EXISTE)
try {
    $seis_meses_atras = date('Y-m-d H:i:s', strtotime('-6 months'));
    
    // ⚠️ REMOVI A PARTE DO BACKUP (tabela não existe)
    $stmt_limpar = $pdo->prepare("
        DELETE FROM pedidos 
        WHERE estado IN ('entregue', 'cancelado') 
        AND data_criacao < ?
    ");
    $stmt_limpar->execute([$seis_meses_atras]);
    
    $linhas_afetadas = $stmt_limpar->rowCount();
    if ($linhas_afetadas > 0) {
        error_log("Admin - Limpeza automática: $linhas_afetadas pedidos antigos removidos (SEM BACKUP)");
    }
    
} catch (PDOException $e) {
    error_log("⚠️ Aviso ao limpar pedidos antigos: " . $e->getMessage());
    // Continua mesmo com erro de limpeza
}

// Lista de estados válidos
$estados_validos = ['pendente','processando','pago','enviado','entregue','cancelado'];

// 📦 PROCESSAR AÇÕES
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validar CSRF
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem_erro'] = "Token de segurança inválido. Tente novamente.";
        header('Location: Venda.php');
        exit();
    }

    // Rate limiting: max 30 ações por minuto
    if (!checkRateLimit('venda_estado_' . $_SESSION['admin_id'], 30, 60)) {
        $_SESSION['mensagem_erro'] = 'Muitas tentativas. Tente novamente mais tarde.';
        header('Location: Venda.php');
        exit();
    }

    if (isset($_POST['acao']) && $_POST['acao'] === 'mudar_estado') {
        $pedido_id = isset($_POST['pedido_id']) ? filter_var($_POST['pedido_id'], FILTER_VALIDATE_INT) : false;
        $novo_estado = isset($_POST['novo_estado']) ? strtolower(trim($_POST['novo_estado'])) : '';

        if ($pedido_id === false || $pedido_id === null || $pedido_id <= 0) {
            $_SESSION['mensagem_erro'] = "ID do pedido inválido.";
            header('Location: Venda.php');
            exit();
        }

        if (!in_array($novo_estado, $estados_validos, true)) {
            $_SESSION['mensagem_erro'] = "Estado inválido: " . htmlspecialchars($novo_estado);
            header('Location: Venda.php');
            exit();
        }

        try {
            $stmt_verificar = $pdo->prepare("SELECT id, estado FROM pedidos WHERE id = ?");
            $stmt_verificar->execute([$pedido_id]);
            $pedido_existente = $stmt_verificar->fetch(PDO::FETCH_ASSOC);

            if (!$pedido_existente) {
                $_SESSION['mensagem_erro'] = "Pedido não encontrado.";
                header('Location: Venda.php');
                exit();
            }

            $stmt = $pdo->prepare("UPDATE pedidos SET estado = ?, data_atualizacao = NOW() WHERE id = ?");
            $resultado = $stmt->execute([$novo_estado, $pedido_id]);

            if ($resultado) {
                $_SESSION['mensagem_sucesso'] = "Pedido #" . $pedido_id . " atualizado para: " . ucfirst($novo_estado);
            } else {
                $_SESSION['mensagem_erro'] = "Erro ao atualizar o pedido.";
            }
            
            header('Location: Venda.php');
            exit();
            
        } catch (PDOException $e) {
            error_log("Erro ao atualizar pedido: " . $e->getMessage());
            $_SESSION['mensagem_erro'] = "Erro de base de dados ao atualizar o pedido.";
            header('Location: Venda.php');
            exit();
        }
    } else {
        $_SESSION['mensagem_erro'] = "Ação inválida.";
        header('Location: Venda.php');
        exit();
    }
}

// 📊 BUSCAR VENDAS COM INFORMAÇÕES DE ENVIO
try {
    // PRIMEIRO: Verificar se há pedidos na tabela
    $stmt_count = $pdo->query("SELECT COUNT(*) as total_pedidos FROM pedidos");
    $count_result = $stmt_count->fetch(PDO::FETCH_ASSOC);
    $total_pedidos = $count_result['total_pedidos'] ?? 0;
    
    error_log("📊 Total de pedidos na tabela: " . $total_pedidos);
    
    if ($total_pedidos > 0) {
        // Buscar últimos 5 pedidos para debug
        $stmt_debug = $pdo->query("SELECT id, numero_pedido, cliente_id, total, estado FROM pedidos ORDER BY id DESC LIMIT 5");
        $debug_pedidos = $stmt_debug->fetchAll(PDO::FETCH_ASSOC);
        error_log("📝 Últimos 5 pedidos: " . print_r($debug_pedidos, true));
    }
    
    // Query principal corrigida
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.numero_pedido,
            p.total,
            p.metodo_pagamento,
            p.estado,
            p.data_criacao,
            p.data_atualizacao,
            p.cliente_id,
            p.endereco_entrega_id,
            c.nome as nome_cliente,
            c.email as email_cliente,
            e.morada,
            e.codigo_postal,
            e.localidade,
            e.pais,
            e.telefone_contacto
        FROM pedidos p
        LEFT JOIN clientes c ON p.cliente_id = c.id
        LEFT JOIN enderecos_cliente e ON p.endereco_entrega_id = e.id
        ORDER BY 
            CASE 
                WHEN p.estado IN ('pendente', 'processando', 'pago') THEN 1
                WHEN p.estado = 'enviado' THEN 2
                WHEN p.estado = 'entregue' THEN 3
                WHEN p.estado = 'cancelado' THEN 4
                ELSE 5
            END,
            p.data_criacao DESC
        LIMIT 100
    ");
    $stmt->execute();
    $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("📦 Vendas encontradas: " . count($vendas));
    
    if (count($vendas) > 0) {
        error_log("📄 Primeira venda: " . print_r($vendas[0], true));
        
        // ✅ DESENCRIPTAÇÃO AUTOMÁTICA
        $vendas = decrypt_resultset($vendas, 'enderecos_cliente');
    }

} catch (PDOException $e) {
    $vendas = [];
    $error = "❌ ERRO ao carregar vendas: " . $e->getMessage();
    error_log($error);
    // Adicionar mensagem de erro para mostrar na página
    $_SESSION['mensagem_erro'] = "Erro ao carregar vendas: " . $e->getMessage();
}

// Função para contar pedidos por estado
function contarPedidosPorEstado($vendas) {
    $contadores = [
        'ativos' => 0,
        'enviados' => 0,
        'entregues' => 0,
        'cancelados' => 0,
        'total' => count($vendas)
    ];
    
    foreach ($vendas as $venda) {
        $estado = $venda['estado'] ?? '';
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

$contadores = contarPedidosPorEstado($vendas);

// Estatísticas
try {
    $stats = $pdo->query("
        SELECT 
            COUNT(*) as total,
            COALESCE(SUM(total),0) as receita,
            COALESCE(AVG(total),0) as media,
            COUNT(CASE WHEN estado = 'pendente' THEN 1 END) as pendentes
        FROM pedidos
    ")->fetch(PDO::FETCH_ASSOC);
    
    error_log("📊 Estatísticas - Total: {$stats['total']}, Receita: {$stats['receita']}");
    
} catch (PDOException $e) {
    $stats = ['total' => 0, 'receita' => 0, 'media' => 0, 'pendentes' => 0];
    error_log("Erro ao carregar estatísticas: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Vendas - Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles_admin.css">
    <style>
        .btn-loading {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .btn-loading i {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            font-size: 14px;
            color: #495057;
        }
        
        .debug-info h4 {
            color: #6c757d;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<div class="page-container">
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <ul class="sidebar-menu">
                <li><a href="backoffice.php"><i class="ri-dashboard-line"></i> Dashboard</a></li>
                <li><a href="gerir_produtos.php"><i class="ri-shopping-bag-line"></i> Gerir Produtos</a></li>
                <li><a href="gerir_categorias.php"><i class="ri-folder-open-line"></i> Visualizar Categorias</a></li>
                <li><a href="gerir_cliente.php"><i class="ri-user-line"></i> Gerir Clientes</a></li>
                <li class="active"><a href="Venda.php"><i class="ri-shopping-cart-line"></i> Vendas</a></li>
                <li><a href="Relatorio.php"><i class="ri-bar-chart-line"></i> Relatórios</a></li>
                <li><a href="logout_admin.php"><i class="ri-logout-box-line"></i> Sair</a></li>
            </ul>
        </div>
        
        <div class="admin-content">
            <!-- Mensagens de Sucesso/Erro -->
            <?php if (isset($_SESSION['mensagem_sucesso'])): ?>
                <div class="alert alert-success">
                    <i class="ri-checkbox-circle-line"></i> <?php echo htmlspecialchars($_SESSION['mensagem_sucesso'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php unset($_SESSION['mensagem_sucesso']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['mensagem_erro'])): ?>
                <div class="alert alert-error">
                    <i class="ri-error-warning-line"></i> <?php echo htmlspecialchars($_SESSION['mensagem_erro'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php unset($_SESSION['mensagem_erro']); ?>
                </div>
            <?php endif; ?>
            
            <!-- DEBUG INFO (remover em produção) -->
            <?php if (isset($_SESSION['debug']) && $_SESSION['debug']): ?>
                <div class="debug-info">
                    <h4><i class="ri-bug-line"></i> Informações de Debug</h4>
                    <p><strong>Pedidos na tabela:</strong> <?php echo $total_pedidos ?? 0; ?></p>
                    <p><strong>Vendas carregadas:</strong> <?php echo count($vendas); ?></p>
                    <p><strong>Usuário logado:</strong> <?php echo $_SESSION['cliente_id'] ?? 'N/A'; ?></p>
                    <p><strong>É admin:</strong> <?php echo isset($_SESSION['is_admin']) ? 'Sim' : 'Não'; ?></p>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="page-header">
                <h1><i class="ri-shopping-bag-line"></i> Gestão de Vendas</h1>
                <p>Monitorize e gere todos os pedidos da sua loja</p>
                <?php if (count($vendas) === 0): ?>
                    <div style="margin-top: 10px; padding: 10px; background: #fff3cd; border-radius: 5px; color: #856404;">
                        <i class="ri-information-line"></i> Nenhum pedido encontrado na base de dados.
                    </div>
                <?php endif; ?>
            </div>

            <!-- Statistics -->
            <div class="stats-bar">
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format((int)$stats['total']); ?></div>
                    <div class="stat-label">Total de Pedidos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">€<?php echo number_format((float)$stats['receita'], 2); ?></div>
                    <div class="stat-label">Receita Total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">€<?php echo number_format((float)$stats['media'], 2); ?></div>
                    <div class="stat-label">Ticket Médio</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format((int)$stats['pendentes']); ?></div>
                    <div class="stat-label">Pendentes</div>
                </div>
            </div>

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
                        $pedidos_ativos = array_filter($vendas, function($venda) {
                            return in_array($venda['estado'] ?? '', ['pendente', 'processando', 'pago']);
                        });
                        ?>
                        
                        <?php if (empty($pedidos_ativos)): ?>
                            <div class="empty-state">
                                <i class="ri-inbox-line"></i>
                                <h3>Nenhum pedido ativo</h3>
                                <p>Não existem pedidos pendentes no momento.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pedidos_ativos as $venda): ?>
                                <div class="order-card">
                                    <!-- Order Header -->
                                    <div class="order-header">
                                        <div class="order-info">
                                            <h3><?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                                            <div class="order-meta">
                                                <i class="ri-calendar-line"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($venda['data_criacao'])); ?>
                                                <?php if (!empty($venda['data_atualizacao']) && $venda['data_criacao'] != $venda['data_atualizacao']): ?>
                                                    | <i class="ri-refresh-line"></i> 
                                                    Atualizado: <?php echo date('d/m/Y H:i', strtotime($venda['data_atualizacao'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="order-status status-<?php echo preg_replace('/[^a-z0-9_-]/','',strtolower($venda['estado'] ?? '')); ?>">
                                            <?php echo htmlspecialchars(ucfirst($venda['estado'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </div>

                                    <!-- Order Body -->
                                    <div class="order-body">
                                        <div class="info-section">
                                            <h4><i class="ri-user-line"></i> Informações do Cliente</h4>
                                            <div class="info-item">
                                                <span class="info-label">Nome:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['nome_cliente'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Email:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['email_cliente'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </div>

                                        <?php if (!empty($venda['morada'])): ?>
                                        <div class="info-section">
                                            <h4><i class="ri-truck-line"></i> Morada de Entrega</h4>
                                            <div class="info-item">
                                                <span class="info-label">Morada:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['morada'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Código Postal:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['codigo_postal'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">Localidade:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['localidade'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <span class="info-label">País:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['pais'] ?? 'Portugal', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Order Footer -->
                                    <div class="order-footer">
                                        <div class="payment-method">
                                            <i class="ri-bank-card-line"></i>
                                            Pagamento via <?php echo htmlspecialchars(ucfirst($venda['metodo_pagamento'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="order-total">
                                            €<?php echo number_format((float)($venda['total'] ?? 0), 2); ?>
                                        </div>
                                        <div class="action-buttons">
                                            <?php if (($venda['estado'] ?? '') != 'entregue'): ?>
                                                <form method="POST" class="form-estado" onsubmit="return confirmarAcao('entregue', '<?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                                    <input type="hidden" name="pedido_id" value="<?php echo (int)$venda['id']; ?>">
                                                    <input type="hidden" name="acao" value="mudar_estado">
                                                    <input type="hidden" name="novo_estado" value="entregue">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="ri-check-line"></i> Entregue
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (($venda['estado'] ?? '') != 'enviado' && ($venda['estado'] ?? '') != 'entregue'): ?>
                                                <form method="POST" class="form-estado" onsubmit="return confirmarAcao('enviado', '<?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                                    <input type="hidden" name="pedido_id" value="<?php echo (int)$venda['id']; ?>">
                                                    <input type="hidden" name="acao" value="mudar_estado">
                                                    <input type="hidden" name="novo_estado" value="enviado">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                    <button type="submit" class="btn btn-warning btn-sm">
                                                        <i class="ri-truck-line"></i> Enviar
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if (($venda['estado'] ?? '') != 'cancelado'): ?>
                                                <form method="POST" class="form-estado" onsubmit="return confirmarAcao('cancelado', '<?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                                    <input type="hidden" name="pedido_id" value="<?php echo (int)$venda['id']; ?>">
                                                    <input type="hidden" name="acao" value="mudar_estado">
                                                    <input type="hidden" name="novo_estado" value="cancelado">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i class="ri-close-line"></i> Cancelar
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Resto do código permanece igual... -->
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
                        $pedidos_enviados = array_filter($vendas, function($venda) {
                            return ($venda['estado'] ?? '') === 'enviado';
                        });
                        ?>
                        
                        <?php if (empty($pedidos_enviados)): ?>
                            <div class="empty-state">
                                <i class="ri-truck-line"></i>
                                <h3>Nenhum pedido enviado</h3>
                                <p>Não existem pedidos em trânsito no momento.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pedidos_enviados as $venda): ?>
                                <div class="order-card">
                                    <div class="order-header">
                                        <div class="order-info">
                                            <h3><?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                                            <div class="order-meta">
                                                <i class="ri-calendar-line"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($venda['data_criacao'])); ?>
                                            </div>
                                        </div>
                                        <div class="order-status status-enviado">
                                            Enviado
                                        </div>
                                    </div>

                                    <div class="order-body">
                                        <div class="info-section">
                                            <h4><i class="ri-user-line"></i> Cliente</h4>
                                            <div class="info-item">
                                                <span class="info-label">Nome:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['nome_cliente'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <?php if (!empty($venda['localidade'])): ?>
                                            <div class="info-item">
                                                <span class="info-label">Localidade:</span>
                                                <span class="info-value"><?php echo htmlspecialchars($venda['localidade'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="order-footer">
                                        <div class="order-total">
                                            €<?php echo number_format((float)($venda['total'] ?? 0), 2); ?>
                                        </div>
                                        <div class="action-buttons">
                                            <form method="POST" class="form-estado" onsubmit="return confirmarAcao('entregue', '<?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')">
                                                <input type="hidden" name="pedido_id" value="<?php echo (int)$venda['id']; ?>">
                                                <input type="hidden" name="acao" value="mudar_estado">
                                                <input type="hidden" name="novo_estado" value="entregue">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="ri-check-line"></i> Marcar como Entregue
                                                </button>
                                            </form>
                                        </div>
                                    </div>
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
                    <div style="background: #e8f4fd; border: 1px solid #b6d7e8; border-radius: 8px; padding: 12px 15px; margin: 15px 0; font-size: 14px; color: #2c5a7d;">
                        <i class="ri-information-line"></i>
                        Pedidos entregues há mais de 6 meses são automaticamente removidos do sistema.
                    </div>
                    <div class="orders-grid grid-compacto">
                        <?php 
                        $pedidos_entregues = array_filter($vendas, function($venda) {
                            return ($venda['estado'] ?? '') === 'entregue';
                        });
                        ?>
                        
                        <?php if (empty($pedidos_entregues)): ?>
                            <div class="empty-state">
                                <i class="ri-checkbox-circle-line"></i>
                                <h3>Nenhum pedido entregue</h3>
                                <p>Não existem pedidos finalizados no momento.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pedidos_entregues as $venda): ?>
                                <div class="order-card compact-card">
                                    <div class="order-header">
                                        <div class="order-info">
                                            <h4><?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h4>
                                            <div class="order-meta">
                                                <?php echo date('d/m/Y', strtotime($venda['data_criacao'])); ?>
                                            </div>
                                        </div>
                                        <div class="order-status status-entregue">
                                            Entregue
                                        </div>
                                    </div>
                                    <div class="order-footer">
                                        <span class="client-name"><?php echo htmlspecialchars($venda['nome_cliente'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="order-total-sm">€<?php echo number_format((float)($venda['total'] ?? 0), 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 🔴 Pedidos Cancelados -->
                <div class="status-section section-cancelados">
                    <h3 class="section-title-header">
                        <span>
                            <i class="ri-close-circle-line"></i> Pedidos Cancelados
                        </span>
                        <span class="section-count"><?php echo $contadores['cancelados']; ?> pedidos</span>
                    </h3>
                    <div style="background: #e8f4fd; border: 1px solid #b6d7e8; border-radius: 8px; padding: 12px 15px; margin: 15px 0; font-size: 14px; color: #2c5a7d;">
                        <i class="ri-information-line"></i>
                        Pedidos cancelados há mais de 6 meses são automaticamente removidos do sistema.
                    </div>
                    <div class="orders-grid grid-compacto">
                        <?php 
                        $pedidos_cancelados = array_filter($vendas, function($venda) {
                            return ($venda['estado'] ?? '') === 'cancelado';
                        });
                        ?>
                        
                        <?php if (empty($pedidos_cancelados)): ?>
                            <div class="empty-state">
                                <i class="ri-close-circle-line"></i>
                                <h3>Nenhum pedido cancelado</h3>
                                <p>Não existem pedidos cancelados no momento.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($pedidos_cancelados as $venda): ?>
                                <div class="order-card compact-card">
                                    <div class="order-header">
                                        <div class="order-info">
                                            <h4><?php echo htmlspecialchars($venda['numero_pedido'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h4>
                                            <div class="order-meta">
                                                <?php echo date('d/m/Y', strtotime($venda['data_criacao'])); ?>
                                            </div>
                                        </div>
                                        <div class="order-status status-cancelado">
                                            Cancelado
                                        </div>
                                    </div>
                                    <div class="order-footer">
                                        <span class="client-name"><?php echo htmlspecialchars($venda['nome_cliente'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span>
                                        <span class="order-total-sm">€<?php echo number_format((float)($venda['total'] ?? 0), 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include "../includes/footer.php"; ?>

<script>
    // JavaScript mantido igual
    function confirmarAcao(acao, numeroPedido) {
        let mensagem = "";
        
        if (acao === 'entregue') {
            mensagem = `Marcar pedido ${numeroPedido} como ENTREGUE?`;
        } else if (acao === 'enviado') {
            mensagem = `Marcar pedido ${numeroPedido} como ENVIADO?`;
        } else if (acao === 'cancelado') {
            mensagem = `🚨 TEM CERTEZA que deseja CANCELAR o pedido ${numeroPedido}?\n\nEsta ação NÃO pode ser desfeita!`;
        }
        
        return confirm(mensagem);
    }

    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.form-estado');
        
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const button = this.querySelector('button[type="submit"]');
                
                if (button.disabled) {
                    e.preventDefault();
                    return;
                }
                
                button.disabled = true;
                button.classList.add('btn-loading');
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="ri-loader-4-line"></i> Processando...';
                
                setTimeout(() => {
                    button.disabled = false;
                    button.classList.remove('btn-loading');
                    button.innerHTML = originalText;
                }, 5000);
            });
        });
    });
</script>

</body>
</html>