<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autologin.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

// Buscar produtos mais recentes - IMAGEM CORRETA
try {
    $stmt = $conn->prepare("
        SELECT p.*, p.imagem as imagem_produto, c.nome as categoria_nome, s.nome as subcategoria_nome
        FROM produtos p
        LEFT JOIN subcategorias s ON p.id_subcategoria = s.id
        LEFT JOIN categorias c ON s.id_categoria = c.id
        WHERE p.imagem IS NOT NULL AND p.imagem != ''
        GROUP BY p.IdProduto
        ORDER BY p.IdProduto DESC
    ");
    $stmt->execute();
    $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Se não houver produtos com imagem, buscar qualquer produto
    if (empty($produtos)) {
        $stmt = $conn->prepare("
            SELECT p.*, p.imagem as imagem_produto, c.nome as categoria_nome, s.nome as subcategoria_nome
            FROM produtos p
            LEFT JOIN subcategorias s ON p.id_subcategoria = s.id
            LEFT JOIN categorias c ON s.id_categoria = c.id
            GROUP BY p.IdProduto
            ORDER BY p.IdProduto DESC
        ");
        $stmt->execute();
        $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Contar total de produtos
    $total_produtos = count($produtos);

} catch (Exception $e) {
    error_log("Erro ao buscar produtos: " . $e->getMessage());
    $produtos = [];
    $total_produtos = 0;
}

// Buscar categorias disponíveis para filtro
try {
    $stmt_categorias = $conn->prepare("
        SELECT * FROM categorias
        WHERE id IN (3, 4) -- Homem e Mulher
        ORDER BY nome
    ");
    $stmt_categorias->execute();
    $categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Erro ao buscar categorias: " . $e->getMessage());
    $categorias = [];
}

// Buscar subcategorias disponíveis
try {
    $stmt_subcategorias = $conn->prepare("
        SELECT * FROM subcategorias
        WHERE id_categoria IN (3, 4)
        ORDER BY nome
    ");
    $stmt_subcategorias->execute();
    $subcategorias = $stmt_subcategorias->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Erro ao buscar produtos: " . $e->getMessage());
    $subcategorias = [];
}

// Processar filtros
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_subcategoria = $_GET['subcategoria'] ?? '';
$filtro_preco_min = $_GET['preco_min'] ?? 0;
$filtro_preco_max = $_GET['preco_max'] ?? 1000;
$filtro_ordenar = $_GET['ordenar'] ?? 'novidades';

// Aplicar filtros aos produtos
if (!empty($produtos)) {
    // Filtrar por categoria
    if (!empty($filtro_categoria)) {
        $produtos = array_filter($produtos, function($produto) use ($filtro_categoria) {
            return isset($produto['id_categoria']) && $produto['id_categoria'] == $filtro_categoria;
        });
    }

    // Filtrar por subcategoria
    if (!empty($filtro_subcategoria)) {
        $produtos = array_filter($produtos, function($produto) use ($filtro_subcategoria) {
            return $produto['id_subcategoria'] == $filtro_subcategoria;
        });
    }

    // Filtrar por preço
    $produtos = array_filter($produtos, function($produto) use ($filtro_preco_min, $filtro_preco_max) {
        $preco = floatval($produto['Preco']);
        return $preco >= $filtro_preco_min && $preco <= $filtro_preco_max;
    });

    // Ordenar produtos
    switch ($filtro_ordenar) {
        case 'menor_preco':
            usort($produtos, function($a, $b) {
                return floatval($a['Preco']) <=> floatval($b['Preco']);
            });
            break;
        case 'maior_preco':
            usort($produtos, function($a, $b) {
                return floatval($b['Preco']) <=> floatval($a['Preco']);
            });
            break;
        case 'nome':
            usort($produtos, function($a, $b) {
                return strcmp($a['NomeProduto'], $b['NomeProduto']);
            });
            break;
        default: // novidades
            // Já está ordenado por ID (mais recentes primeiro)
            break;
    }
}

$produtos_filtrados = count($produtos);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novidades | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        /* === ESTILOS BÁSICOS === */
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Regular.ttf') format('truetype');
            font-weight: normal;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Medium.ttf') format('truetype');
            font-weight: 500;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Bold.ttf') format('truetype');
            font-weight: bold;
        }
        
        @font-face {
            font-family: 'AlimamaShuHeiTi';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlimamaShuHeiTi-Bold.otf') format('opentype');
            font-weight: bold;
        }

        :root {
            --light-blue: #d0e6ff;
            --light-purple: #e6d0ff;
            --white: #ffffff;
            --beige: #f5f0e6;
            --brown: #8c7566;
            --black: #333333;
            --gold: #d4af37;
            --success-green: #4CAF50;
            --warning-orange: #FF9800;
            --error-red: #F44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'MiSans', sans-serif;
        }

        body {
            width: 100%;
            background-color: var(--white);
            color: var(--black);
            overflow-x: hidden;
        }

        /* Main Content */
        main {
            margin-top: 70px;
        }

        /* Category Banner - MOBILE FIRST */
        .category-banner {
            background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)),
                        url('https://assets-persist.lovart.ai/agent_images/082659e4-e5aa-4668-965b-34ea4baefcb9.jpg') center/cover no-repeat;
            height: 400px;
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 0 20px;
            position: relative;
            overflow: hidden;
        }

        .category-banner h1 {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 32px;
            color: var(--white);
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            padding: 50px 20px;
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Filter Sidebar - MOBILE FIRST */
        .filters {
            width: 100%;
            background-color: var(--beige);
            padding: 25px;
            border-radius: 15px;
            order: 2;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .filter-section {
            margin-bottom: 25px;
        }

        .filter-section h3 {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 15px;
            color: var(--black);
            padding-bottom: 10px;
            border-bottom: 2px solid var(--gold);
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group label {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            cursor: pointer;
            font-size: 14px;
        }

        .filter-group input[type="radio"] {
            margin-right: 10px;
            accent-color: var(--gold);
        }

        .price-inputs {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .price-inputs input {
            width: 100px;
            padding: 8px 10px;
            border: 1px solid var(--light-purple);
            border-radius: 8px;
            font-size: 14px;
        }

        select {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--light-purple);
            border-radius: 8px;
            background-color: var(--white);
            font-size: 14px;
            cursor: pointer;
            color: var(--black);
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--gold);
            color: var(--black);
        }

        .btn-secondary {
            background-color: var(--white);
            color: var(--black);
            border: 2px solid var(--brown);
        }

        .filter-button {
            width: 100%;
            justify-content: center;
            margin-bottom: 10px;
        }

        /* Products Section - MOBILE FIRST */
        .products-section {
            flex-grow: 1;
            order: 1;
            width: 100%;
        }

        .products-header {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 30px;
            background-color: var(--beige);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        @media (min-width: 768px) {
            .products-header {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: 20px 25px;
            }
        }

        .products-count {
            font-size: 16px;
            color: var(--brown);
            font-weight: 500;
        }

        .sort-dropdown {
            position: relative;
        }

        .sort-dropdown select {
            width: 100%;
        }

        @media (min-width: 768px) {
            .sort-dropdown select {
                width: 200px;
            }
        }

        /* Products Grid - MOBILE FIRST */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 15px;
            width: 100%;
        }

        .product-card {
            background-color: var(--white);
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
            position: relative;
            cursor: pointer;
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }

        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--gold);
            color: var(--black);
            padding: 5px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
        }

        .product-image {
            height: 200px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: center;
            align-items: center;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
        }

        .product-favorite {
            position: absolute;
            top: 15px;
            right: 15px;
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            z-index: 5;
            text-decoration: none;
        }

        .product-favorite i {
            font-size: 20px;
            color: #ccc;
            transition: color 0.3s;
        }

        .product-favorite.active i {
            color: #ff6b6b;
        }

        .product-info {
            padding: 15px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-category {
            font-size: 12px;
            color: var(--brown);
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .product-name {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            line-height: 1.3;
            height: 40px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .product-price {
            font-size: 18px;
            font-weight: bold;
            color: var(--gold);
            margin-bottom: 12px;
        }

        .product-availability {
            font-size: 14px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .in-stock {
            color: var(--success-green);
        }

        .low-stock {
            color: var(--warning-orange);
        }

        .out-of-stock {
            color: var(--error-red);
        }

        .product-actions {
            display: flex;
            gap: 10px;
            margin-top: auto;
        }

        .product-actions .btn {
            flex: 1;
            justify-content: center;
            font-size: 13px;
            padding: 10px 5px;
        }

        .no-image {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--black);
            font-size: 12px;
        }

        .no-image i {
            font-size: 30px;
            margin-bottom: 8px;
            color: var(--brown);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 80px 0;
            background-color: var(--beige);
            border-radius: 15px;
            margin-bottom: 60px;
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 80px;
            color: var(--brown);
            margin-bottom: 20px;
        }

        .empty-state h3 {
            font-size: 24px;
            margin-bottom: 15px;
            color: var(--black);
        }

        .empty-state p {
            font-size: 16px;
            color: var(--brown);
            margin-bottom: 30px;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA TABLET (768px+) */
        /* ============================================== */

        @media (min-width: 768px) {
            /* Category Banner para Tablet */
            .category-banner {
                height: 500px;
            }

            .category-banner h1 {
                font-size: 48px;
            }

            /* Main Content para Tablet */
            .main-content {
                flex-direction: row;
                padding: 70px 40px;
                gap: 40px;
            }

            /* Filter Sidebar para Tablet */
            .filters {
                width: 280px;
                flex-shrink: 0;
                order: 1;
                position: sticky;
                top: 90px;
                align-self: flex-start;
                max-height: calc(100vh - 120px);
                overflow-y: auto;
            }

            /* Products Section para Tablet */
            .products-section {
                order: 2;
                flex-grow: 1;
            }

            /* Products Grid para Tablet - 2 produtos por linha */
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }

            .product-card {
                max-width: none;
                margin: 0;
            }

            .product-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            }
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA DESKTOP (1024px+) */
        /* ============================================== */

        @media (min-width: 1024px) {
            /* Layout geral para Desktop */
            body {
                max-width: 1400px;
                margin: 0 auto;
            }

            /* Category Banner para Desktop */
            .category-banner {
                height: 600px;
                border-radius: 15px;
                margin: 100px 40px 0;
                width: calc(100% - 80px);
                background-attachment: fixed;
            }

            /* Main Content para Desktop */
            .main-content {
                padding: 80px 40px;
                max-width: 1400px;
                margin: 0 auto;
            }

            /* Filter Sidebar para Desktop */
            .filters {
                width: 300px;
            }

            /* Products Grid para Desktop - 3 produtos por linha */
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 30px;
            }

            /* Ajustar espaçamento */
            .product-image {
                height: 220px;
            }
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA DESKTOP GRANDE (1200px+) */
        /* ============================================== */

        @media (min-width: 1200px) {
            /* Category Banner para Desktop Grande */
            .category-banner h1 {
                font-size: 56px;
            }

            /* Products Grid para Desktop Grande - 4 produtos por linha */
            .products-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 30px;
            }

            /* Ajustar fontes */
            .product-name {
                font-size: 18px;
            }

            .product-price {
                font-size: 20px;
            }

            .product-image {
                height: 240px;
            }
        }

        /* ============================================== */
        /* ANIMAÇÕES E EFECTOS PARA DESKTOP */
        /* ============================================== */

        @media (min-width: 768px) {
            /* Efeitos hover */
            .btn-primary:hover {
                background-color: var(--gold);
                color: var(--black);
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }

            .btn-secondary:hover {
                background-color: var(--brown);
                color: var(--white);
            }

            .product-favorite:hover i {
                color: #ff6b6b;
            }

            /* Efeito de shimmer no hover da imagem */
            .product-image {
                position: relative;
                overflow: hidden;
            }

            .product-image::after {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(
                    90deg,
                    transparent,
                    rgba(255, 255, 255, 0.4),
                    transparent
                );
                transform: translateX(-100%);
                transition: transform 0.6s;
            }

            .product-card:hover .product-image::after {
                transform: translateX(100%);
            }

            /* Efeito no badge */
            .product-badge {
                transition: transform 0.3s;
            }

            .product-card:hover .product-badge {
                transform: scale(1.1);
            }
        }

        /* ============================================== */
        /* CORREÇÕES ESPECÍFICAS PARA O LAYOUT */
        /* ============================================== */

        /* Garantir que o conteúdo principal não seja coberto */
        .main-content {
            position: relative;
            z-index: 1;
        }

        /* Corrigir z-index do header */
        header {
            z-index: 1000;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: var(--white);
        }

        /* Corrigir margem do main para header fixo */
        main {
            margin-top: 70px;
        }

        @media (min-width: 768px) {
            main {
                margin-top: 80px;
            }
        }

        /* Corrigir scroll do sidebar */
        .filters::-webkit-scrollbar {
            width: 5px;
        }

        .filters::-webkit-scrollbar-track {
            background: transparent;
        }

        .filters::-webkit-scrollbar-thumb {
            background: var(--gold);
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <!-- Category Banner -->
        <div class="category-banner">
            <h1>Novidades</h1>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Sidebar Filters -->
            <aside class="filters">
                <form method="GET" action="" id="filter-form">
                    <div class="filter-section">
                        <h3>Categorias</h3>
                        <div class="filter-group">
                            <label>
                                <input type="radio" name="categoria" value="" <?php echo empty($filtro_categoria) ? 'checked' : ''; ?>> Todas
                            </label>
                            <?php foreach ($categorias as $categoria): ?>
                            <label>
                                <input type="radio" name="categoria" value="<?php echo $categoria['id']; ?>"
                                       <?php echo $filtro_categoria == $categoria['id'] ? 'checked' : ''; ?>>
                                <?php echo htmlspecialchars($categoria['nome']); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-section">
                        <h3>Filtrar por Tipo</h3>
                        <div class="filter-group">
                            <label>
                                <input type="radio" name="subcategoria" value="" <?php echo empty($filtro_subcategoria) ? 'checked' : ''; ?>> Todas
                            </label>
                            <?php foreach ($subcategorias as $subcategoria): ?>
                            <label>
                                <input type="radio" name="subcategoria" value="<?php echo $subcategoria['id']; ?>"
                                       <?php echo $filtro_subcategoria == $subcategoria['id'] ? 'checked' : ''; ?>>
                                <?php echo htmlspecialchars($subcategoria['nome']); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-section">
                        <h3>Preço</h3>
                        <div class="price-inputs">
                            <input type="number" name="preco_min" placeholder="Mín" value="<?php echo $filtro_preco_min; ?>" min="0">
                            <input type="number" name="preco_max" placeholder="Máx" value="<?php echo $filtro_preco_max; ?>" min="0">
                        </div>
                    </div>

                    <div class="filter-section">
                        <h3>Ordenar por</h3>
                        <select name="ordenar">
                            <option value="novidades" <?php echo ($filtro_ordenar == 'novidades') ? 'selected' : ''; ?>>Novidades</option>
                            <option value="menor_preco" <?php echo ($filtro_ordenar == 'menor_preco') ? 'selected' : ''; ?>>Menor Preço</option>
                            <option value="maior_preco" <?php echo ($filtro_ordenar == 'maior_preco') ? 'selected' : ''; ?>>Maior Preço</option>
                            <option value="nome" <?php echo ($filtro_ordenar == 'nome') ? 'selected' : ''; ?>>Nome A-Z</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary filter-button">Aplicar Filtros</button>
                    <button type="button" class="btn btn-secondary filter-button" onclick="clearFilters()">Limpar Filtros</button>
                </form>
            </aside>

            <!-- Products Section -->
            <section class="products-section">
                <div class="products-header">
                    <div class="products-count">
                        <?php if ($produtos_filtrados > 0): ?>
                            Exibindo <?php echo $produtos_filtrados; ?> produtos
                        <?php else: ?>
                            Nenhum produto encontrado
                        <?php endif; ?>
                    </div>
                    
                   
                </div>

                <?php if (empty($produtos)): ?>
                    <div class="empty-state">
                        <i class="ri-search-line"></i>
                        <h3>Nenhum produto encontrado</h3>
                        <p>Não encontramos produtos no momento.</p>
                        <button class="btn btn-primary" onclick="clearFilters()">Ver Todos os Produtos</button>
                    </div>
                <?php else: ?>
                   <div class="products-grid">
    <?php foreach ($produtos as $produto):
        $imagem = $produto['imagem_produto'];
        $preco_formatado = number_format($produto['Preco'], 2, ',', '.');
        $produto_id = $produto['IdProduto'];
        $estoque = $produto['Estoque'];

        // Verificar se produto está nos favoritos
        $is_favorito = false;
        if (isset($_SESSION['cliente_id'])) {
            $stmt_fav = $conn->prepare("SELECT id FROM listadesejos WHERE cliente_id = ? AND produto_id = ?");
            $stmt_fav->execute([$_SESSION['cliente_id'], $produto_id]);
            $is_favorito = $stmt_fav->fetch() !== false;
        }
    ?>
        <!-- MODIFICAÇÃO AQUI: Adicionar onclick no product-card -->
        <div class="product-card" onclick="verProduto(<?php echo $produto_id; ?>)">
            <div class="product-badge">NOVO</div>
            <div class="product-image" style="<?php echo !empty($imagem) ? 'background-image: url(' . htmlspecialchars($imagem) . ')' : 'background-color: var(--light-blue);'; ?>">
                <?php if (empty($imagem)): ?>
                    <div class="no-image">
                        <i class="ri-image-line"></i>
                        <span>Sem imagem</span>
                    </div>
                <?php endif; ?>
                <!-- MODIFICAÇÃO AQUI: Adicionar event.stopPropagation() no botão favorito -->
                <a href="produto.php?id=<?php echo $produto_id; ?>" class="product-favorite <?php echo $is_favorito ? 'active' : ''; ?>">
                    <i class="ri-heart-line"></i>
                </a>
            </div>
            <div class="product-info">
                <div class="product-category"><?php echo htmlspecialchars($produto['categoria_nome'] ?? 'Geral'); ?></div>
                <h3 class="product-name"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h3>
                <div class="product-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</div>
                <div class="product-availability <?php echo $estoque > 10 ? 'in-stock' : ($estoque > 0 ? 'low-stock' : 'out-of-stock'); ?>">
                    <i class="ri-checkbox-circle-line"></i>
                    <?php
                    if ($estoque > 10) {
                        echo 'Em estoque';
                    } elseif ($estoque > 0) {
                        echo 'Poucas unidades';
                    } else {
                        echo 'Esgotado';
                    }
                    ?>
                </div>
                <div class="product-actions">
                    <?php if ($estoque > 0): ?>
                        <!-- MODIFICAÇÃO AQUI: Adicionar event.stopPropagation() -->
                        <a href="produto.php?id=<?php echo $produto_id; ?>" class="btn btn-primary">
                            <i class="ri-shopping-cart-line"></i> Adicionar
                        </a>
                    <?php else: ?>
                     
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Função para ver produto
        function verProduto(produtoId) {
            window.location.href = `produto.php?id=${produtoId}`;
        }
        
        // Função para limpar filtros
        function clearFilters() {
            window.location.href = 'novidades.php';
        }

        // Adicionar evento para prevenir clique no botão favorito
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.product-favorite').forEach(button => {
                button.addEventListener('click', function(event) {
                    event.stopPropagation();
                });
            });
            
            document.querySelectorAll('.product-actions a').forEach(button => {
                button.addEventListener('click', function(event) {
                    event.stopPropagation();
                });
            });
        });
    </script>
</body>
</html>