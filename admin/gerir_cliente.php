<?php
// gerir_cliente.php
require_once '../config/config.php';
require_once 'admin_functions.php';
require_once '../config/encryption.php';
require_once '../config/desencript.php';

// Iniciar sessão segura e adicionar headers de segurança
initSecureSession();
addSecurityHeaders();

// Verificar autenticação de admin
requireAdmin();




// Funções para gestão de clientes
function getAllClientes() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(DISTINCT e.id) as total_enderecos,
               COUNT(DISTINCT l.id) as total_desejos,
               COUNT(DISTINCT cr.id) as total_carrinho,
               COUNT(DISTINCT p.id) as total_compras
        FROM clientes c
        LEFT JOIN enderecos_cliente e ON c.id = e.cliente_id
        LEFT JOIN listadesejos l ON c.id = l.cliente_id
        LEFT JOIN carrinho cr ON c.id = cr.cliente_id
        LEFT JOIN pedidos p ON c.id = p.cliente_id
        GROUP BY c.id
        ORDER BY c.data_registro DESC
    ");
    $stmt->execute();
    $clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 🎯 DESENCRIPTAR DADOS DOS CLIENTES
    $clientes = decrypt_resultset($clientes, 'clientes');
    
    return $clientes;
}

function getClienteDetalhes($cliente_id) {
    global $pdo;
    
    // Informações básicas do cliente
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$cliente) return null;
    
    // 🎯 DESENCRIPTAR DADOS DO CLIENTE
    $cliente = decrypt_row($cliente, 'clientes');
    
    // Endereços
    $stmt = $pdo->prepare("SELECT * FROM enderecos_cliente WHERE cliente_id = ? ORDER BY principal DESC");
    $stmt->execute([$cliente_id]);
    $enderecos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 🎯 DESENCRIPTAR DADOS DOS ENDEREÇOS
    $enderecos = decrypt_resultset($enderecos, 'enderecos_cliente');
    
    $cliente['enderecos'] = $enderecos;
    
    // Lista de desejos
    $stmt = $pdo->prepare("
        SELECT l.*, p.NomeProduto, p.Preco, p.imagem 
        FROM listadesejos l 
        JOIN produtos p ON l.produto_id = p.IdProduto 
        WHERE l.cliente_id = ?
        ORDER BY l.data_adicionado DESC
    ");
    $stmt->execute([$cliente_id]);
    $cliente['desejos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Carrinho atual
    $stmt = $pdo->prepare("
        SELECT cr.*, p.NomeProduto, p.Preco, p.imagem 
        FROM carrinho cr 
        JOIN produtos p ON cr.produto_id = p.IdProduto 
        WHERE cr.cliente_id = ?
        ORDER BY cr.adicionado_em DESC
    ");
    $stmt->execute([$cliente_id]);
    $cliente['carrinho'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
// 🎯 HISTÓRICO DE COMPRAS - USANDO OS CAMPOS CORRETOS DA TABELA PEDIDOS
$stmt = $pdo->prepare("
    SELECT p.*, 
           COUNT(ip.id) as total_itens,
           p.estado as status_pedido
    FROM pedidos p 
    LEFT JOIN itens_pedido ip ON p.id = ip.pedido_id 
    WHERE p.cliente_id = ? 
    GROUP BY p.id 
    ORDER BY p.data_criacao DESC
");
    $stmt->execute([$cliente_id]);
    $compras = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $cliente['compras'] = $compras;
    
    return $cliente;
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Bloquear/Desbloquear cliente
    if (isset($_POST['toggle_bloqueio'])) {
        // Validar CSRF
        if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
            $_SESSION['mensagem'] = 'Token CSRF inválido.';
            $_SESSION['tipo'] = 'error';
            header("Location: gerir_cliente.php");
            exit;
        }

        // Rate limiting: max 10 ações por minuto por admin
        if (!checkRateLimit('cliente_toggle_' . $_SESSION['admin_id'], 10, 60)) {
            $_SESSION['mensagem'] = 'Muitas tentativas. Tente novamente mais tarde.';
            $_SESSION['tipo'] = 'error';
            header("Location: gerir_cliente.php");
            exit;
        }

        $cliente_id = $_POST['cliente_id'];
        $motivo = trim($_POST['motivo_bloqueio'] ?? '');

        // Se tem motivo, é bloqueio (bloqueado = 1), senão é desbloqueio (bloqueado = 0)
        $bloqueado = !empty($motivo) ? 1 : 0;

        // Motivo sem encriptação
        $motivo_encrypt = $motivo;

        try {
            $stmt = $pdo->prepare("UPDATE clientes SET bloqueado = ?, motivo_bloqueio = ? WHERE id = ?");
            $stmt->execute([$bloqueado, $motivo_encrypt, $cliente_id]);

            $acao = $bloqueado ? 'bloqueado' : 'desbloqueado';
            $_SESSION['mensagem'] = "Cliente $acao com sucesso!";
            $_SESSION['tipo'] = 'success';

            header("Location: gerir_cliente.php" . (isset($_POST['detalhes']) ? "?detalhes=$cliente_id" : ""));
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = 'Erro ao atualizar cliente: ' . $e->getMessage();
            $_SESSION['tipo'] = 'error';
        }
    }
}

// Obter parâmetros
$detalhes_cliente_id = $_GET['detalhes'] ?? 0;
$clientes = getAllClientes();
$cliente_detalhes = null;

if ($detalhes_cliente_id > 0) {
    $cliente_detalhes = getClienteDetalhes($detalhes_cliente_id);
    
    // 🎯 DESENCRIPTAR MOTIVO DE BLOQUEIO SE EXISTIR
    if ($cliente_detalhes && !empty($cliente_detalhes['motivo_bloqueio'])) {
        $cliente_detalhes['motivo_bloqueio'] = decrypt_field($cliente_detalhes['motivo_bloqueio']);
    }
}

// Verificar se há mensagem para exibir
if (isset($_SESSION['mensagem'])) {
    $mensagem = $_SESSION['mensagem'];
    $tipo_mensagem = $_SESSION['tipo'];
    unset($_SESSION['mensagem']);
    unset($_SESSION['tipo']);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Clientes - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .admin-container {
            display: flex;
            background-color: var(--white);
            margin: 30px 0;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            min-height: 800px;
        }
        
        /* Sidebar Styles */
        .admin-sidebar {
            width: 280px;
            background-color: var(--beige);
            padding: 200px 20px 30px 20px;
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
            padding: 15px 20px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid transparent;
        }
        
        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 20px;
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
        
        /* Main Content Area Styles */
        .admin-content {
            flex: 1;
            padding: 40px;
            background-color: var(--white);
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--beige);
        }
        
        .page-header h1 {
            font-size: 32px;
            color: var(--black);
            margin: 0 0 10px 0;
            font-weight: 600;
        }
        
        .breadcrumb {
            margin: 20px 0;
            font-size: 14px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .breadcrumb a {
            color: var(--gold);
            text-decoration: none;
            font-weight: 500;
        }
        
        .breadcrumb .separator {
            color: var(--brown);
            margin: 0 5px;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-title {
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .section-title h3 {
            font-size: 22px;
            color: var(--black);
            margin: 0;
            font-weight: 600;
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
        
        /* Client Grid */
        .client-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .client-card {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #e8dfca;
            transition: all 0.3s;
            position: relative;
        }
        
        .client-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .client-card.bloqueado {
            border-left: 4px solid #d95555;
            background: linear-gradient(135deg, var(--beige), #f8d7d7);
        }
        
        .client-status {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-ativo {
            background-color: #e8f5e8;
            color: #2e8b57;
        }
        
        .status-bloqueado {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .client-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--light-blue), var(--gold));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--white);
            margin-bottom: 15px;
        }
        
        .client-info h4 {
            margin: 0 0 10px 0;
            color: var(--black);
            font-weight: 600;
            font-size: 18px;
        }
        
        .client-details {
            margin: 15px 0;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e8dfca;
        }
        
        .detail-label {
            color: var(--brown);
            font-weight: 500;
            font-size: 14px;
        }
        
        .detail-value {
            color: var(--black);
            font-weight: 600;
            font-size: 14px;
        }
        
        .client-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: 2px solid var(--gold);
            background: transparent;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            color: var(--gold);
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            flex: 1;
        }
        
        .btn:hover {
            background-color: var(--gold);
            color: var(--white);
        }
        
        .btn-danger {
            color: #d95555;
            border-color: #d95555;
        }
        
        .btn-danger:hover {
            background: #d95555;
            color: white;
        }
        
        /* Modal para motivo de bloqueio */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: var(--white);
            margin: 15% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            margin-bottom: 20px;
        }
        
        .modal-header h3 {
            margin: 0;
            color: var(--black);
            font-weight: 600;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--brown);
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e8dfca;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: var(--white);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--gold);
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        /* Detalhes do Cliente */
        .client-detail-view {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 30px;
            border: 1px solid #e8dfca;
            margin-bottom: 30px;
        }
        
        .client-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e8dfca;
        }
        
        .client-avatar-large {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--light-blue), var(--gold));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: var(--white);
        }
        
        .client-main-info h2 {
            margin: 0 0 10px 0;
            color: var(--black);
            font-weight: 600;
        }
        
        .client-main-info p {
            margin: 5px 0;
            color: var(--brown);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .info-section {
            background-color: var(--white);
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #e8dfca;
        }
        
        .info-section h4 {
            margin: 0 0 20px 0;
            color: var(--black);
            font-weight: 600;
            font-size: 18px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--gold);
        }
        
        .item-list {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .list-item {
            padding: 15px;
            border: 1px solid #e8dfca;
            border-radius: 8px;
            margin-bottom: 10px;
            background-color: var(--beige);
        }
        
        .list-item h5 {
            margin: 0 0 8px 0;
            color: var(--black);
            font-weight: 600;
        }
        
        .list-item p {
            margin: 4px 0;
            color: var(--brown);
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--brown);
        }
        
        .empty-state i {
            font-size: 48px;
            color: var(--gold);
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background-color: var(--light-blue);
            color: var(--black);
            text-decoration: none;
            border-radius: 25px;
            font-weight: 500;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .back-btn:hover {
            background-color: var(--gold);
            color: var(--white);
        }
        
        /* Message Styles */
        .message {
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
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
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                padding: 100px 20px;
            }
            
            .client-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-bar {
                grid-template-columns: 1fr;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .client-header {
                flex-direction: column;
                text-align: center;
            }
            
            .client-actions {
                flex-direction: column;
            }
             .page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .admin-container {
            display: flex;
            background-color: var(--white);
            margin: 30px 0;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            min-height: 800px;
        }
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
                    <li class="active"><a href="gerir_cliente.php"><i class="ri-user-line"></i> Gerir Clientes</a></li>
                    <li><a href="Venda.php"><i class="ri-shopping-cart-line"></i> Vendas</a></li>
                    <li><a href="Relatorio.php"><i class="ri-bar-chart-line"></i> Relatórios</a></li>
                    <li><a href="../public/logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <div class="admin-content">
                <!-- Cabeçalho -->
                <div class="page-header">
                    <h1>Gerir Clientes</h1>
                    <p class="welcome">Visualize e analise a informação dos clientes da loja</p>
                </div>
                
                <!-- Mensagens -->
                <?php if (isset($mensagem)): ?>
                <div class="message <?php echo $tipo_mensagem; ?>">
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
                <?php endif; ?>
                
                <!-- Breadcrumb -->
                <div class="breadcrumb">
                    <a href="gerir_cliente.php">Todos os Clientes</a>
                    <?php if ($detalhes_cliente_id > 0 && $cliente_detalhes): ?>
                        <span class="separator">></span>
                        <span>Detalhes de <?php echo htmlspecialchars($cliente_detalhes['nome']); ?></span>
                    <?php endif; ?>
                </div>
                
                <?php if ($detalhes_cliente_id > 0): ?>
                <a href="gerir_cliente.php" class="back-btn">
                    <i class="ri-arrow-left-line"></i> Voltar para Lista de Clientes
                </a>
                <?php endif; ?>
                
                <?php if ($detalhes_cliente_id > 0 && $cliente_detalhes): ?>
                    <!-- Vista de Detalhes do Cliente -->
                    <div class="client-detail-view">
                        <div class="client-header">
                            <div class="client-avatar-large">
                                <?php echo strtoupper(substr($cliente_detalhes['nome'], 0, 1)); ?>
                            </div>
                            <div class="client-main-info">
                                <h2><?php echo htmlspecialchars($cliente_detalhes['nome']); ?></h2>
                                <p><i class="ri-mail-line"></i> <?php echo htmlspecialchars($cliente_detalhes['email']); ?></p>
                                <p><i class="ri-phone-line"></i> <?php echo htmlspecialchars($cliente_detalhes['telefone'] ?? 'N/A'); ?></p>
                                <p><i class="ri-map-pin-line"></i> <?php echo htmlspecialchars($cliente_detalhes['endereco'] ?? 'N/A'); ?> - <?php echo htmlspecialchars($cliente_detalhes['codigo_postal'] ?? 'N/A'); ?></p>
                                <p><i class="ri-calendar-line"></i> Registado em: <?php echo date('d/m/Y H:i', strtotime($cliente_detalhes['data_registro'])); ?></p>
                            </div>
                            <div class="client-actions">
                                <?php if ($cliente_detalhes['bloqueado']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                        <input type="hidden" name="cliente_id" value="<?php echo $cliente_detalhes['id']; ?>">
                                        <input type="hidden" name="bloqueado" value="0">
                                        <input type="hidden" name="detalhes" value="1">
                                        <button type="submit" name="toggle_bloqueio" class="btn">
                                            <i class="ri-lock-unlock-line"></i> Desbloquear
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-danger" onclick="showBlockModal(<?php echo $cliente_detalhes['id']; ?>)">
                                        <i class="ri-lock-line"></i> Bloquear
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="info-grid">
                            <!-- Endereços -->
                            <div class="info-section">
                                <h4><i class="ri-map-pin-line"></i> Endereços (<?php echo count($cliente_detalhes['enderecos']); ?>)</h4>
                                <div class="item-list">
                                    <?php if (empty($cliente_detalhes['enderecos'])): ?>
                                        <div class="empty-state">
                                            <i class="ri-map-pin-line"></i>
                                            <p>Nenhum endereço registado</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($cliente_detalhes['enderecos'] as $endereco): ?>
                                        <div class="list-item">
                                            <h5><?php echo htmlspecialchars($endereco['nome']); ?> <?php echo $endereco['principal'] ? '🏠' : ''; ?></h5>
                                            <p><strong>Tipo:</strong> <?php echo ucfirst($endereco['tipo']); ?></p>
                                            <p><strong>Morada:</strong> <?php echo htmlspecialchars($endereco['morada']); ?></p>
                                            <p><strong>Código Postal:</strong> <?php echo htmlspecialchars($endereco['codigo_postal']); ?></p>
                                            <p><strong>Localidade:</strong> <?php echo htmlspecialchars($endereco['localidade']); ?></p>
                                            <p><strong>País:</strong> <?php echo htmlspecialchars($endereco['pais']); ?></p>
                                            <?php if (!empty($endereco['telefone_contacto'])): ?>
                                                <p><strong>Telefone:</strong> <?php echo htmlspecialchars($endereco['telefone_contacto']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Lista de Desejos -->
                            <div class="info-section">
                                <h4><i class="ri-heart-line"></i> Lista de Desejos (<?php echo count($cliente_detalhes['desejos']); ?>)</h4>
                                <div class="item-list">
                                    <?php if (empty($cliente_detalhes['desejos'])): ?>
                                        <div class="empty-state">
                                            <i class="ri-heart-line"></i>
                                            <p>Lista de desejos vazia</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($cliente_detalhes['desejos'] as $desejo): ?>
                                        <div class="list-item">
                                            <h5><?php echo htmlspecialchars($desejo['NomeProduto']); ?></h5>
                                            <p><strong>Preço:</strong> €<?php echo number_format($desejo['Preco'], 2); ?></p>
                                            <p><strong>Adicionado em:</strong> <?php echo date('d/m/Y H:i', strtotime($desejo['data_adicionado'])); ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Carrinho Atual -->
                            <div class="info-section">
                                <h4><i class="ri-shopping-cart-line"></i> Carrinho Atual (<?php echo count($cliente_detalhes['carrinho']); ?>)</h4>
                                <div class="item-list">
                                    <?php if (empty($cliente_detalhes['carrinho'])): ?>
                                        <div class="empty-state">
                                            <i class="ri-shopping-cart-line"></i>
                                            <p>Carrinho vazio</p>
                                        </div>
                                    <?php else: ?>
                                        <?php 
                                        $total_carrinho = 0;
                                        foreach ($cliente_detalhes['carrinho'] as $item):
                                            $total_item = $item['Preco'] * $item['quantidade'];
                                            $total_carrinho += $total_item;
                                        ?>
                                        <div class="list-item">
                                            <h5><?php echo htmlspecialchars($item['NomeProduto']); ?></h5>
                                            <p><strong>Quantidade:</strong> <?php echo $item['quantidade']; ?></p>
                                            <p><strong>Preço Unitário:</strong> €<?php echo number_format($item['Preco'], 2); ?></p>
                                            <p><strong>Total:</strong> €<?php echo number_format($total_item, 2); ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                        <div class="list-item" style="background: var(--gold); color: white;">
                                            <h5>Total do Carrinho</h5>
                                            <p><strong>€<?php echo number_format($total_carrinho, 2); ?></strong></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- 🎯 HISTÓRICO DE COMPRAS ATUALIZADO -->
                            <div class="info-section">
                                <h4><i class="ri-history-line"></i> Histórico de Compras (<?php echo count($cliente_detalhes['compras']); ?>)</h4>
                                <div class="item-list">
                                    <?php if (empty($cliente_detalhes['compras'])): ?>
                                        <div class="empty-state">
                                            <i class="ri-history-line"></i>
                                            <p>Nenhuma compra realizada</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($cliente_detalhes['compras'] as $compra): ?>
                                        <div class="list-item">
                                            <h5>Pedido #<?php echo $compra['numero_pedido']; ?></h5>
                                           <p><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($compra['data_criacao'])); ?></p>  
                                            <p><strong>Total:</strong> €<?php echo number_format($compra['total'], 2); ?></p>
                                            <p><strong>Status:</strong> <?php echo ucfirst($compra['estado']); ?></p>
                                            <p><strong>Itens:</strong> <?php echo $compra['total_itens']; ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- Vista de Lista de Clientes -->
                    
                    <!-- Estatísticas -->
                    <div class="stats-bar">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($clientes); ?></div>
                            <div class="stat-label">Total de Clientes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number">
                                <?php echo count(array_filter($clientes, function($c) { return !$c['bloqueado']; })); ?>
                            </div>
                            <div class="stat-label">Clientes Ativos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number">
                                <?php echo count(array_filter($clientes, function($c) { return $c['bloqueado']; })); ?>
                            </div>
                            <div class="stat-label">Clientes Bloqueados</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number">
                                <?php echo array_sum(array_column($clientes, 'total_compras')); ?>
                            </div>
                            <div class="stat-label">Total de Compras</div>
                        </div>
                    </div>
                    
                    <!-- Lista de Clientes -->
                    <div class="section">
                        <div class="section-title">
                            <h3>Todos os Clientes</h3>
                        </div>
                        
                        <div class="client-grid">
                            <?php if (empty($clientes)): ?>
                                <div class="no-items" style="grid-column: 1 / -1;">
                                    <i class="ri-user-line"></i>
                                    <p>Nenhum cliente encontrado.</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($clientes as $cliente): ?>
                                <div class="client-card <?php echo $cliente['bloqueado'] ? 'bloqueado' : ''; ?>">
                                    <div class="client-status <?php echo $cliente['bloqueado'] ? 'status-bloqueado' : 'status-ativo'; ?>">
                                        <?php echo $cliente['bloqueado'] ? 'Bloqueado' : 'Ativo'; ?>
                                    </div>
                                    
                                    <div class="client-avatar">
                                        <?php echo strtoupper(substr($cliente['nome'], 0, 1)); ?>
                                    </div>
                                    
                                    <div class="client-info">
                                        <h4><?php echo htmlspecialchars($cliente['nome']); ?></h4>
                                        
                                        <div class="client-details">
                                            <div class="detail-item">
                                                <span class="detail-label">Email:</span>
                                                <span class="detail-value"><?php echo htmlspecialchars($cliente['email']); ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Telefone:</span>
                                                <span class="detail-value"><?php echo htmlspecialchars($cliente['telefone'] ?? 'N/A'); ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Endereço:</span>
                                                <span class="detail-value"><?php echo htmlspecialchars($cliente['endereco'] ?? 'N/A'); ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Registado em:</span>
                                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($cliente['data_registro'])); ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Endereços:</span>
                                                <span class="detail-value"><?php echo $cliente['total_enderecos']; ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Lista Desejos:</span>
                                                <span class="detail-value"><?php echo $cliente['total_desejos']; ?></span>
                                            </div>
                                            <div class="detail-item">
                                                <span class="detail-label">Compras:</span>
                                                <span class="detail-value"><?php echo $cliente['total_compras']; ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="client-actions">
                                            <a href="gerir_cliente.php?detalhes=<?php echo $cliente['id']; ?>" class="btn">
                                                <i class="ri-eye-line"></i> Ver Detalhes
                                            </a>
                                            <?php if ($cliente['bloqueado']): ?>
                                                <form method="POST" style="display: inline; flex: 1;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                    <input type="hidden" name="cliente_id" value="<?php echo $cliente['id']; ?>">
                                                    <button type="submit" name="toggle_bloqueio" class="btn">
                                                        <i class="ri-lock-unlock-line"></i> Desbloquear
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-danger" onclick="showBlockModal(<?php echo $cliente['id']; ?>)">
                                                    <i class="ri-lock-line"></i> Bloquear
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($cliente['bloqueado'] && !empty($cliente['motivo_bloqueio'])): ?>
                                            <div style="margin-top: 15px; padding: 10px; background: #f8d7da; border-radius: 5px;">
                                                <small><strong>Motivo do bloqueio:</strong> <?php echo htmlspecialchars($cliente['motivo_bloqueio']); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal para motivo de bloqueio -->
    <div id="blockModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="ri-lock-line"></i> Bloquear Cliente</h3>
            </div>
            <form method="POST" id="blockForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="cliente_id" id="modalClienteId">
                <div class="form-group">
                    <label for="motivo_bloqueio">Motivo do Bloqueio (obrigatório):</label>
                    <textarea name="motivo_bloqueio" id="motivo_bloqueio" class="form-input" rows="4" placeholder="Digite o motivo do bloqueio..." required></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn" onclick="closeModal()">Cancelar</button>
                    <button type="submit" name="toggle_bloqueio" class="btn btn-danger">Confirmar Bloqueio</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
        function showBlockModal(clienteId) {
            document.getElementById('modalClienteId').value = clienteId;
            document.getElementById('blockModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('blockModal').style.display = 'none';
            document.getElementById('motivo_bloqueio').value = '';
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            const modal = document.getElementById('blockModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>