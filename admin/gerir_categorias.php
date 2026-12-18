<?php
// gerir_categorias.php
require_once __DIR__ . '/../config/config.php';
initSecureSession();
addSecurityHeaders();

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/admin_functions.php';
requireAdmin();

// Funções para a árvore de categorias
function getCategoriasByParent($parent_id = 0) {
    global $pdo;
    
    if ($parent_id == 0) {
        // Buscar categorias principais
        $stmt = $pdo->prepare("SELECT * FROM categorias ORDER BY nome");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Buscar subcategorias
        $stmt = $pdo->prepare("SELECT * FROM subcategorias WHERE id_categoria = ? ORDER BY nome");
        $stmt->execute([$parent_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function getProdutosBySubcategoria($subcategoria_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT p.*, 
               GROUP_CONCAT(DISTINCT p.cor) as cores_disponiveis,
               COUNT(p.IdProduto) as total_produtos
        FROM produtos p 
        WHERE p.id_subcategoria = ? 
        GROUP BY p.NomeProduto, p.Modelo
        ORDER BY p.NomeProduto
    ");
    $stmt->execute([$subcategoria_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoriaPath($current_id, $is_subcategoria = false) {
    $path = [];
    
    if ($is_subcategoria) {
        $subcategoria = getCategoriaById($current_id, true);
        if ($subcategoria) {
            $categoria = getCategoriaById($subcategoria['id_categoria'], false);
            $path[] = ['id' => $categoria['id'], 'nome' => $categoria['nome'], 'is_sub' => false];
            $path[] = ['id' => $subcategoria['id'], 'nome' => $subcategoria['nome'], 'is_sub' => true];
        }
    } else if ($current_id > 0) {
        $categoria = getCategoriaById($current_id, false);
        if ($categoria) {
            $path[] = ['id' => $categoria['id'], 'nome' => $categoria['nome'], 'is_sub' => false];
        }
    }
    
    return $path;
}

function getCategoriaById($id, $is_subcategoria = false) {
    global $pdo;
    
    if ($is_subcategoria) {
        $stmt = $pdo->prepare("SELECT * FROM subcategorias WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id = ?");
    }
    
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obter parâmetros
$categoria_id = $_GET['categoria_id'] ?? 0;
$subcategoria_id = $_GET['subcategoria_id'] ?? 0;
$current_path = [];
$current_items = [];
$produtos = [];

if ($subcategoria_id > 0) {
    // Estamos a ver produtos de uma subcategoria
    $current_path = getCategoriaPath($subcategoria_id, true);
    $produtos = getProdutosBySubcategoria($subcategoria_id);
} else if ($categoria_id > 0) {
    // Estamos a ver subcategorias de uma categoria
    $current_path = getCategoriaPath($categoria_id, false);
    $current_items = getCategoriasByParent($categoria_id);
} else {
    // Estamos na página principal (categorias)
    $current_items = getCategoriasByParent(0);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visualizar Categorias - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        .page-container {
            max-width: 1200px;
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
        
        .breadcrumb span {
            color: var(--brown);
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
        }
        
        .section-title h3 {
            font-size: 22px;
            color: var(--black);
            margin: 0;
            font-weight: 600;
        }
        
        /* Tree View Styles */
        .tree-view {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 30px;
            border: 1px solid #e8dfca;
            margin-bottom: 30px;
        }
        
        .tree-item {
            padding: 20px;
            border: 1px solid #e8dfca;
            border-radius: 10px;
            margin-bottom: 15px;
            background-color: var(--white);
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            text-decoration: none;
            color: inherit;
        }
        
        .tree-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: var(--gold);
        }
        
        .tree-item-content {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }
        
        .tree-item-icon {
            font-size: 24px;
            color: var(--gold);
        }
        
        .tree-item-info h4 {
            margin: 0 0 5px 0;
            color: var(--black);
            font-weight: 600;
            font-size: 18px;
        }
        
        .tree-item-info p {
            margin: 0;
            color: var(--brown);
            font-size: 14px;
        }
        
        /* Product Grid Styles */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .product-card {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #e8dfca;
            transition: all 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
            background-color: var(--white);
        }
        
        .product-info h4 {
            margin: 0 0 10px 0;
            color: var(--black);
            font-weight: 600;
            font-size: 18px;
        }
        
        .product-details {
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
        }
        
        .detail-value {
            color: var(--black);
            font-weight: 600;
        }
        
        .colors-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        
        .color-badge {
            padding: 4px 12px;
            background-color: var(--gold);
            color: var(--white);
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .stock-info {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
            margin-top: 10px;
        }
        
        .stock-high {
            background-color: #e8f5e8;
            color: #2e8b57;
        }
        
        .stock-medium {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .stock-low {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        /* Empty States */
        .no-items {
            text-align: center;
            padding: 60px 40px;
            color: var(--brown);
            background-color: var(--beige);
            border-radius: 12px;
            border: 2px dashed #e8dfca;
        }
        
        .no-items i {
            font-size: 48px;
            color: var(--gold);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .no-items p {
            font-size: 16px;
            margin: 0;
            color: var(--brown);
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
        
        .stats-bar {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--gold), #e6c158);
            color: var(--white);
            padding: 15px 25px;
            border-radius: 10px;
            text-align: center;
            flex: 1;
            min-width: 150px;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
        
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                padding: 100px 20px;
            }
            
            .product-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-bar {
                flex-direction: column;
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
                    <li class="active"><a href="gerir_categorias.php"><i class="ri-folder-open-line"></i> Visualizar Categorias</a></li>
                    <li><a href="gerir_cliente.php"><i class="ri-user-line"></i> Gerir Clientes</a></li>
                    <li><a href="Venda.php"><i class="ri-shopping-cart-line"></i> Pedidos</a></li>
                    <li><a href="Relatorio.php"><i class="ri-bar-chart-line"></i> Relatórios</a></li>
                    <li><a href="../public/logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <div class="admin-content">
                <!-- Cabeçalho -->
                <div class="page-header">
                    <h1>Visualizar Categorias</h1>
                    <p class="welcome">Analise a estrutura de categorias e produtos da loja</p>
                </div>
                
                <!-- Breadcrumb Navigation -->
                <div class="breadcrumb">
                    <a href="gerir_categorias.php">Home</a>
                    <?php foreach ($current_path as $index => $item): ?>
                        <span class="separator">></span>
                        <a href="gerir_categorias.php?<?php echo $item['is_sub'] ? 'subcategoria_id=' . $item['id'] : 'categoria_id=' . $item['id']; ?>">
                            <?php echo htmlspecialchars($item['nome']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($categoria_id > 0 || $subcategoria_id > 0): ?>
                <a href="gerir_categorias.php" class="back-btn">
                    <i class="ri-arrow-left-line"></i> Voltar para Categorias Principais
                </a>
                <?php endif; ?>
                
                <!-- Estatísticas -->
                <?php if ($subcategoria_id > 0 && !empty($produtos)): ?>
                <div class="stats-bar">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($produtos); ?></div>
                        <div class="stat-label">Modelos Disponíveis</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php 
                            $total_stock = 0;
                            foreach ($produtos as $produto) {
                                $total_stock += $produto['Estoque'];
                            }
                            echo $total_stock;
                            ?>
                        </div>
                        <div class="stat-label">Unidades em Stock</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php
                            $cores_unicas = [];
                            foreach ($produtos as $produto) {
                                $cores = explode(',', $produto['cores_disponiveis']);
                                foreach ($cores as $cor) {
                                    $cores_unicas[trim($cor)] = true;
                                }
                            }
                            echo count($cores_unicas);
                            ?>
                        </div>
                        <div class="stat-label">Cores Diferentes</div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Conteúdo Principal -->
                <div class="section">
                    <div class="section-title">
                        <h3>
                            <?php if ($subcategoria_id > 0): ?>
                                Produtos de <?php echo htmlspecialchars(end($current_path)['nome'] ?? ''); ?>
                            <?php elseif ($categoria_id > 0): ?>
                                Subcategorias de <?php echo htmlspecialchars($current_path[0]['nome'] ?? ''); ?>
                            <?php else: ?>
                                Categorias Principais
                            <?php endif; ?>
                        </h3>
                    </div>
                    
                    <div class="tree-view">
                        <?php if ($subcategoria_id > 0): ?>
                            <!-- Mostrar Produtos -->
                            <?php if (empty($produtos)): ?>
                                <div class="no-items">
                                    <i class="ri-shopping-bag-line"></i>
                                    <p>Nenhum produto encontrado nesta subcategoria.</p>
                                </div>
                            <?php else: ?>
                                <div class="product-grid">
                                    <?php foreach ($produtos as $produto): ?>
                                    <div class="product-card">
                                        <?php if (!empty($produto['imagem'])): ?>
                                            <img src="<?php echo htmlspecialchars($produto['imagem']); ?>" alt="<?php echo htmlspecialchars($produto['NomeProduto']); ?>" class="product-image" onerror="this.style.display='none'">
                                        <?php else: ?>
                                            <div class="product-image" style="display: flex; align-items: center; justify-content: center; background-color: var(--light-blue); color: var(--brown);">
                                                <i class="ri-image-line" style="font-size: 48px;"></i>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="product-info">
                                            <h4><?php echo htmlspecialchars($produto['NomeProduto']); ?></h4>
                                            
                                            <div class="product-details">
                                                <div class="detail-item">
                                                    <span class="detail-label">Modelo:</span>
                                                    <span class="detail-value"><?php echo htmlspecialchars($produto['Modelo'] ?? 'N/A'); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Preço:</span>
                                                    <span class="detail-value">€<?php echo number_format($produto['Preco'], 2); ?></span>
                                                </div>
                                                <div class="detail-item">
                                                    <span class="detail-label">Stock:</span>
                                                    <span class="detail-value"><?php echo $produto['Estoque']; ?> unidades</span>
                                                </div>
                                            </div>
                                            
                                            <?php if (!empty($produto['cores_disponiveis'])): ?>
                                                <div class="detail-item">
                                                    <span class="detail-label">Cores disponíveis:</span>
                                                </div>
                                                <div class="colors-list">
                                                    <?php 
                                                    $cores = explode(',', $produto['cores_disponiveis']);
                                                    $cores_unicas = array_unique(array_map('trim', $cores));
                                                    foreach ($cores_unicas as $cor): 
                                                    ?>
                                                        <span class="color-badge"><?php echo htmlspecialchars($cor); ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="stock-info <?php 
                                                echo $produto['Estoque'] > 20 ? 'stock-high' : 
                                                     ($produto['Estoque'] > 5 ? 'stock-medium' : 'stock-low'); 
                                            ?>">
                                                <?php 
                                                if ($produto['Estoque'] > 20) {
                                                    echo 'Stock Elevado';
                                                } elseif ($produto['Estoque'] > 5) {
                                                    echo 'Stock Médio';
                                                } else {
                                                    echo 'Stock Baixo';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <!-- Mostrar Categorias/Subcategorias -->
                            <?php if (empty($current_items)): ?>
                                <div class="no-items">
                                    <i class="ri-folder-open-line"></i>
                                    <p>
                                        <?php if ($categoria_id == 0): ?>
                                            Nenhuma categoria encontrada.
                                        <?php else: ?>
                                            Nenhuma subcategoria encontrada.
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($current_items as $item): ?>
                                <a href="gerir_categorias.php?<?php echo $categoria_id == 0 ? 'categoria_id=' . $item['id'] : 'subcategoria_id=' . $item['id']; ?>" class="tree-item">
                                    <div class="tree-item-content">
                                        <div class="tree-item-icon">
                                            <?php if ($categoria_id == 0): ?>
                                                <i class="ri-folder-3-fill"></i>
                                            <?php else: ?>
                                                <i class="ri-folder-2-fill"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="tree-item-info">
                                            <h4><?php echo htmlspecialchars($item['nome']); ?></h4>
                                            <?php if ($categoria_id == 0 && isset($item['descricao'])): ?>
                                                <p><?php echo htmlspecialchars($item['descricao']); ?></p>
                                            <?php endif; ?>
                                            <?php if ($categoria_id == 0): ?>
                                                <p><small>Clique para ver subcategorias</small></p>
                                            <?php else: ?>
                                                <p><small>Clique para ver produtos</small></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="tree-item-icon">
                                        <i class="ri-arrow-right-s-line"></i>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>