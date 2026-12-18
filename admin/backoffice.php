<?php
require_once '../config/config.php';
require_once 'admin_functions.php';
require_once '../config/conexao.php';

// Iniciar sessão segura e adicionar headers de segurança
initSecureSession();
addSecurityHeaders();

// Verificar autenticação de admin
requireAdmin();

// Buscar estatísticas - VERSÃO SEGURA (sem erro se tabelas não existirem)
try {
    $produtos_query = $pdo->query("SELECT COUNT(*) as total FROM produtos");
    $totalProdutos = $produtos_query->fetchColumn();
} catch (PDOException $e) {
    $totalProdutos = 0;
}

try {
    // Se não tens tabela encomendas, usa outra ou deixa 0
    $vendas_query = $pdo->query("SELECT COUNT(*) as total FROM encomendas WHERE status = 'concluida'");
    $totalVendas = $vendas_query->fetchColumn();
} catch (PDOException $e) {
    $totalVendas = 0; // Ou usa outra tabela como pedidos, vendas, etc.
}

try {
    $utilizadores_query = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $totalUtilizadores = $utilizadores_query->fetchColumn();
} catch (PDOException $e) {
    $totalUtilizadores = 0;
}

try {
    $categorias_query = $pdo->query("SELECT COUNT(*) as total FROM categorias");
    $totalCategorias = $categorias_query->fetchColumn();
} catch (PDOException $e) {
    $totalCategorias = 0;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backoffice - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
   <link href="../assets/style.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background: #f8f9fa; color: #333; }
        .admin-header { background: white; padding: 20px 50px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; }
        .admin-logo { font-size: 28px; font-weight: bold; color: #333; }
        .admin-logo span { color: #d4af37; }
        .admin-user { display: flex; align-items: center; gap: 15px; }
        .admin-nav { background: #333; padding: 0 50px; }
        .admin-nav ul { display: flex; list-style: none; gap: 0; }
        .admin-nav a { display: block; padding: 15px 25px; color: white; text-decoration: none; transition: background 0.3s; }
        .admin-nav a:hover, .admin-nav a.active { background: #d4af37; }
        .admin-container { padding: 30px 50px; max-width: 1400px; margin: 0 auto; }
        .welcome-banner { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; border-left: 4px solid #d4af37; }
        .stat-number { font-size: 36px; font-weight: bold; color: #333; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 14px; }
        .quick-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .action-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s; cursor: pointer; }
        .action-card:hover { transform: translateY(-5px); }
        .action-icon { font-size: 40px; color: #d4af37; margin-bottom: 15px; }
        .btn-logout { padding: 8px 15px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-logout:hover { background: #c82333; }
        .recovery-alert { background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 5px; margin: 10px 0; font-size: 12px; color: #856404; }
        .btn-home {
            padding: 8px 15px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            margin-right: 10px;
        }

        .btn-home:hover {
            background: #218838;
        }

        .btn-logout {
            padding: 8px 15px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-logout:hover {
            background: #c82333;
        }
    </style>
</head>
<body>
    
    <header class="admin-header">
        <div class="admin-logo">Dreams<span>.</span> Admin</div>
        <div class="admin-user">
            <span>Bem-vindo, <?php echo $_SESSION['admin_nome'] ?? 'Admin'; ?></span>
            <a href="../public/index.php" class="btn-home">
                <i class="ri-home-line"></i> Ver Loja
            </a>
            <a href="logout_admin.php" class="btn-logout">
                <i class="ri-logout-box-line"></i> Sair
            </a>
        </div>
    </header>

    <nav class="admin-nav">
        <ul>
            <li><a href="backoffice.php" class="active"><i class="ri-dashboard-line"></i> Dashboard</a></li>
            <li><a href="gerir_produtos.php"><i class="ri-box-line"></i> Produtos</a></li>
            <li><a href="gerir_categorias.php"><i class="ri-list-check-2"></i> Categorias</a></li>
            <li><a href="gerir_cliente.php"><i class="ri-user-line"></i> Utilizadores</a></li>
        </ul>
    </nav>

    <main class="admin-container">
        <div class="welcome-banner">
            <h1>Painel Administrativo</h1>
            <p>Gerir a loja Dreams - <?php echo date('d/m/Y H:i'); ?></p>
                    </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalProdutos; ?></div>
                <div class="stat-label">Produtos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalVendas; ?></div>
                <div class="stat-label">Vendas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalUtilizadores; ?></div>
                <div class="stat-label">Clientes</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $totalCategorias; ?></div>
                <div class="stat-label">Categorias</div>
            </div>
        </div>

        <div class="quick-actions">
            <div class="action-card" onclick="window.location.href='gerir_produtos.php'">
                <div class="action-icon"><i class="ri-add-box-line"></i></div>
                <h3>Adicionar Produto</h3>
                <p>Criar novo produto na loja</p>
            </div>
            <div class="action-card" onclick="window.location.href='gerir_cliente.php'">
                <div class="action-icon"><i class="ri-user-add-line"></i></div>
                <h3>Gerir Clientes</h3>
                <p>Ver e gerir clientes</p>
            </div>
            <div class="action-card" onclick="window.location.href='gerir_categorias.php'">
                <div class="action-icon"><i class="ri-list-check-2"></i></div>
                <h3>Categorias</h3>
                <p>Gerir categorias</p>
            </div>
            <div class="action-card" onclick="window.location.href='Venda.php'">
                <div class="action-icon"><i class="ri-store-line"></i></div>
                <h3>Vendas</h3>
                <p>Possiblita a visão das encomendas a enviar </p>
            </div>
        </div>
    </main>
</body>
</html>
