<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autologin.php';
require_once __DIR__ . '/../config/conexao.php';

initSecureSession();
addSecurityHeaders();

// Verificar se o usuário está logado
if (!isset($_SESSION['cliente_id'])) {
    header("Location: conta.php");
    exit();
}

$cliente_id = $_SESSION['cliente_id'];

// Buscar produtos da lista de desejos
$stmt = $conn->prepare("
    SELECT p.*, p.imagem as imagem_produto
    FROM listadesejos ld 
    JOIN produtos p ON ld.produto_id = p.IdProduto 
    WHERE ld.cliente_id = ?
");
$stmt->execute([$cliente_id]);
$desejos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ordenação
$ordenacao = $_GET['ordenar'] ?? 'recentes';
usort($desejos, function($a, $b) use ($ordenacao) {
    switch ($ordenacao) {
        case 'menor_preco':
            return $a['Preco'] <=> $b['Preco'];
        case 'maior_preco':
            return $b['Preco'] <=> $a['Preco'];
        case 'recentes':
        default:
            return $b['IdProduto'] <=> $a['IdProduto'];
    }
});

// Buscar produtos recomendados
$produtos_ids_desejados = array_column($desejos, 'IdProduto');

if (!empty($produtos_ids_desejados)) {
    $placeholders = str_repeat('?,', count($produtos_ids_desejados) - 1) . '?';
    $stmt_recomendados = $conn->prepare("
        SELECT * FROM produtos 
        WHERE IdProduto NOT IN ($placeholders)
        ORDER BY RAND() 
        LIMIT 8
    ");
    $stmt_recomendados->execute($produtos_ids_desejados);
} else {
    $stmt_recomendados = $conn->prepare("
        SELECT * FROM produtos 
        ORDER BY RAND() 
        LIMIT 8
    ");
    $stmt_recomendados->execute();
}

$produtos_recomendados = $stmt_recomendados->fetchAll(PDO::FETCH_ASSOC);

// Fallback se não encontrar produtos recomendados
if (empty($produtos_recomendados)) {
    $stmt_recomendados = $conn->prepare("SELECT * FROM produtos ORDER BY RAND() LIMIT 8");
    $stmt_recomendados->execute();
    $produtos_recomendados = $stmt_recomendados->fetchAll(PDO::FETCH_ASSOC);
}

$nome_cliente = $_SESSION['nome'] ?? 'Cliente';
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Favoritos | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Regular.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Medium.ttf') format('truetype');
            font-weight: 500;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'MiSans';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/MiSans-Bold.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlimamaShuHeiTi';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlimamaShuHeiTi-Bold.otf') format('opentype');
            font-weight: bold;
            font-style: normal;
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
            background-color: var(--white);
            color: var(--black);
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        /* Header Styles */
        header {
            width: 100%;
            height: auto;
            min-height: 80px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: fixed;
            top: 0;
            z-index: 1000;
        }

        @media (min-width: 768px) {
            header {
                padding: 0 50px;
                height: 80px;
            }
        }

        .logo {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            font-weight: bold;
            color: var(--black);
            text-decoration: none;
        }

        @media (min-width: 768px) {
            .logo {
                font-size: 32px;
            }
        }

        .logo span {
            color: var(--gold);
        }

        .nav-menu {
            display: none;
        }

        @media (min-width: 768px) {
            .nav-menu {
                display: flex;
                list-style: none;
            }
        }

        .nav-menu li {
            margin: 0 18px;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--black);
            font-weight: 500;
            font-size: 16px;
            transition: color 0.3s;
            position: relative;
        }

        .nav-menu a:hover {
            color: var(--gold);
        }

        .icons {
            display: flex;
            gap: 15px;
            position: relative;
        }

        @media (min-width: 768px) {
            .icons {
                gap: 20px;
            }
        }

        .icon-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 20px;
            color: var(--black);
            transition: color 0.3s;
            position: relative;
        }

        @media (min-width: 768px) {
            .icon-btn {
                font-size: 22px;
            }
        }

        .icon-btn:hover {
            color: var(--gold);
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--gold);
            color: var(--black);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Mobile Menu */
        .mobile-menu-btn {
            display: block;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--black);
            cursor: pointer;
        }

        @media (min-width: 768px) {
            .mobile-menu-btn {
                display: none;
            }
        }

        .mobile-menu {
            position: fixed;
            top: 80px;
            left: 0;
            width: 100%;
            background: var(--white);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            z-index: 999;
            display: none;
        }

        .mobile-menu.active {
            display: block;
        }

        .mobile-menu ul {
            list-style: none;
            padding: 20px;
        }

        .mobile-menu li {
            margin-bottom: 15px;
        }

        .mobile-menu a {
            text-decoration: none;
            color: var(--black);
            font-size: 16px;
            font-weight: 500;
            display: block;
            padding: 10px 15px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .mobile-menu a:hover {
            background: var(--light-blue);
            color: var(--black);
        }

        /* Main Content */
        main {
            margin-top: 80px;
            padding: 20px;
            width: 100%;
        }

        @media (min-width: 768px) {
            main {
                padding: 40px 50px;
            }
        }

        .page-title {
            text-align: center;
            margin-bottom: 20px;
            font-family: 'AlimamaShuHeiTi', sans-serif;
            position: relative;
        }

        @media (min-width: 768px) {
            .page-title {
                margin-bottom: 30px;
            }
        }

        .page-title h1 {
            font-size: 28px;
            font-weight: bold;
            color: var(--black);
            display: inline-block;
        }

        @media (min-width: 768px) {
            .page-title h1 {
                font-size: 36px;
            }
        }

        .page-title h1::before,
        .page-title h1::after {
            content: '♥';
            color: var(--gold);
            font-size: 20px;
            margin: 0 10px;
            vertical-align: middle;
        }

        @media (min-width: 768px) {
            .page-title h1::before,
            .page-title h1::after {
                font-size: 24px;
                margin: 0 15px;
            }
        }

        .welcome-message {
            font-size: 16px;
            margin-bottom: 20px;
            color: var(--brown);
            text-align: center;
        }

        @media (min-width: 768px) {
            .welcome-message {
                font-size: 18px;
                margin-bottom: 30px;
            }
        }

        .controls {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 25px;
            background-color: var(--beige);
            padding: 15px;
            border-radius: 12px;
        }

        @media (min-width: 768px) {
            .controls {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 30px;
                padding: 20px 30px;
                border-radius: 15px;
            }
        }

        .item-count {
            font-size: 14px;
            color: var(--brown);
            font-weight: 500;
            text-align: center;
        }

        @media (min-width: 768px) {
            .item-count {
                font-size: 16px;
                text-align: left;
            }
        }

        .control-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: center;
            width: 100%;
        }

        @media (min-width: 768px) {
            .control-actions {
                flex-direction: row;
                gap: 20px;
                width: auto;
            }
        }

        select {
            padding: 10px 15px;
            border: 1px solid var(--light-purple);
            border-radius: 8px;
            background-color: var(--white);
            font-size: 14px;
            cursor: pointer;
            color: var(--black);
            width: 100%;
        }

        @media (min-width: 768px) {
            select {
                width: auto;
            }
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
        }

        @media (min-width: 768px) {
            .btn {
                width: auto;
                padding: 12px 25px;
            }
        }

        .btn-primary {
            background-color: var(--gold);
            color: var(--black);
        }

        .btn-primary:hover {
            background-color: #c19b2e;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: var(--white);
            color: var(--black);
            border: 2px solid var(--brown);
        }

        .btn-secondary:hover {
            background-color: var(--brown);
            color: var(--white);
        }

        /* Products Grid - MOBILE FIRST */
        .products-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 40px;
        }

        @media (min-width: 480px) {
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (min-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 25px;
                margin-bottom: 50px;
            }
        }

        @media (min-width: 1024px) {
            .products-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 30px;
                margin-bottom: 60px;
            }
        }

        .product-card {
            background-color: var(--white);
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            width: 100%;
        }

        @media (min-width: 768px) {
            .product-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            }
        }

        .product-image {
            height: 180px;
            background-color: var(--light-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        @media (min-width: 768px) {
            .product-image {
                height: 220px;
            }
        }

        @media (min-width: 1024px) {
            .product-image {
                height: 250px;
            }
        }

        .remove-favorite {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            border: none;
            z-index: 2;
        }
        
        /* Esconde botões não interativos no mobile para evitar duplicados/overlays */
        @media (max-width: 767px) {
            /* No carrossel de recomendados, esconda o coração se não for necessário/funcional em mobile */
            .recommended-section .product-card .remove-favorite {
                display: none;
            }
        }

        @media (min-width: 768px) {
            .remove-favorite {
                top: 15px;
                right: 15px;
                width: 40px;
                height: 40px;
            }
        }

        .remove-favorite i {
            font-size: 18px;
            color: var(--gold);
        }

        @media (min-width: 768px) {
            .remove-favorite i {
                font-size: 20px;
            }
        }

        .remove-favorite:hover {
            background-color: rgba(255, 255, 255, 1);
            transform: scale(1.1);
        }

        .product-info {
            padding: 15px;
        }

        @media (min-width: 768px) {
            .product-info {
                padding: 20px;
            }
        }

        .product-name {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--black);
            height: 36px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        @media (min-width: 768px) {
            .product-name {
                font-size: 16px;
                height: 40px;
            }
        }

        .price-container {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .current-price {
            font-size: 16px;
            font-weight: bold;
            color: var(--gold);
        }

        @media (min-width: 768px) {
            .current-price {
                font-size: 18px;
            }
        }

        .product-availability {
            font-size: 12px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        @media (min-width: 768px) {
            .product-availability {
                font-size: 14px;
                margin-bottom: 15px;
            }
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
            gap: 8px;
        }

        .product-actions .btn {
            flex: 1;
            justify-content: center;
            font-size: 12px;
            padding: 8px 5px;
        }

        @media (min-width: 768px) {
            .product-actions .btn {
                font-size: 13px;
                padding: 10px 5px;
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background-color: var(--beige);
            border-radius: 12px;
            margin-bottom: 40px;
        }

        @media (min-width: 768px) {
            .empty-state {
                padding: 80px 0;
                border-radius: 15px;
                margin-bottom: 60px;
            }
        }

        .empty-state i {
            font-size: 60px;
            color: var(--brown);
            margin-bottom: 15px;
        }

        @media (min-width: 768px) {
            .empty-state i {
                font-size: 80px;
                margin-bottom: 20px;
            }
        }

        .empty-state h2 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--black);
        }

        @media (min-width: 768px) {
            .empty-state h2 {
                font-size: 24px;
                margin-bottom: 15px;
            }
        }

        .empty-state p {
            font-size: 14px;
            color: var(--brown);
            margin-bottom: 20px;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
        }

        @media (min-width: 768px) {
            .empty-state p {
                font-size: 16px;
                margin-bottom: 30px;
                max-width: 500px;
            }
        }

        .empty-state .btn {
            margin: 5px;
        }

        .no-image {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--black);
            font-size: 12px;
            height: 100%;
        }

        @media (min-width: 768px) {
            .no-image {
                font-size: 14px;
            }
        }

        .no-image i {
            font-size: 30px;
            margin-bottom: 8px;
            color: var(--brown);
        }

        @media (min-width: 768px) {
            .no-image i {
                font-size: 40px;
                margin-bottom: 10px;
            }
        }

        /* Recommended Section */
        .recommended-section {
            margin-bottom: 40px;
        }

        @media (min-width: 768px) {
            .recommended-section {
                margin-bottom: 60px;
            }
        }

        .section-title {
            font-size: 20px;
            font-weight: 500;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--black);
        }

        @media (min-width: 768px) {
            .section-title {
                font-size: 24px;
                margin-bottom: 20px;
                gap: 10px;
            }
        }

        .section-title i {
            color: var(--gold);
        }

        .carousel {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding: 10px 5px 20px;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        @media (min-width: 768px) {
            .carousel {
                gap: 25px;
                padding: 10px 0 30px;
            }
        }
.carousel::-webkit-scrollbar {
    display: none;
}

.carousel .product-card {
    flex: 0 0 180px;
    width: 180px;
}

@media (min-width: 480px) {
    .carousel .product-card {
        flex-basis: 220px;
        width: 220px;
    }
}

@media (min-width: 768px) {
    .carousel .product-card {
        flex-basis: 250px;
        width: 250px;
    }
}

@media (min-width: 1024px) {
    .carousel .product-card {
        flex-basis: 280px;
        width: 280px;
    }
}

        .carousel .product-image {
            height: 140px;
        }

        @media (min-width: 768px) {
            .carousel .product-image {
                height: 160px;
            }
        }

        @media (min-width: 1024px) {
            .carousel .product-image {
                height: 180px;
            }
        }

        .carousel-controls {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 15px;
        }

        @media (min-width: 768px) {
            .carousel-controls {
                gap: 15px;
                margin-top: 20px;
            }
        }

        .carousel-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--white);
            border: 1px solid var(--light-purple);
            color: var(--black);
            font-size: 16px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        @media (min-width: 768px) {
            .carousel-btn {
                width: 40px;
                height: 40px;
                font-size: 18px;
            }
        }

        .carousel-btn:hover {
            background-color: var(--light-purple);
            color: var(--white);
        }

        /* Ordenação Mobile */
        .mobile-sort {
            display: block;
            margin-bottom: 20px;
        }

        @media (min-width: 768px) {
            .mobile-sort {
                display: none;
            }
        }

        .mobile-sort select {
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            display: block;
        }

        /* Desktop controls */
        .desktop-controls {
            display: none;
        }

        @media (min-width: 768px) {
            .desktop-controls {
                display: flex;
            }
        }

        /* Pagination for mobile */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-btn {
            width: 36px;
            height: 36px;
            border: 1px solid var(--light-purple);
            background: var(--white);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .page-btn.active {
            background: var(--gold);
            color: var(--white);
            border-color: var(--gold);
        }

        .page-btn:hover:not(.active) {
            background: var(--light-blue);
        }

        /* Footer adjustments */
        footer {
            padding: 30px 20px;
            background: var(--beige);
            margin-top: 40px;
        }

        @media (min-width: 768px) {
            footer {
                padding: 40px 50px;
                margin-top: 60px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <div class="page-title">
            <h1>Meus Favoritos</h1>
        </div>
        
        <p class="welcome-message">Olá, <?php echo htmlspecialchars($nome_cliente); ?>, aqui estão seus itens favoritos</p>

        <!-- Mobile Sort -->
        <div class="mobile-sort">
            <select id="ordenar-mobile" onchange="ordenarProdutos(this.value)">
                <option value="recentes" <?php echo $ordenacao === 'recentes' ? 'selected' : ''; ?>>Mais recentes</option>
                <option value="menor_preco" <?php echo $ordenacao === 'menor_preco' ? 'selected' : ''; ?>>Menor preço</option>
                <option value="maior_preco" <?php echo $ordenacao === 'maior_preco' ? 'selected' : ''; ?>>Maior preço</option>
            </select>
        </div>

        <div class="controls">
            <div class="item-count">
                <?php echo count($desejos); ?> itens na sua lista de desejos
            </div>
            
            <div class="desktop-controls">
                <select id="ordenar-desktop" onchange="ordenarProdutos(this.value)">
                    <option value="recentes" <?php echo $ordenacao === 'recentes' ? 'selected' : ''; ?>>Ordenar por: Mais recentes</option>
                    <option value="menor_preco" <?php echo $ordenacao === 'menor_preco' ? 'selected' : ''; ?>>Ordenar por: Menor preço</option>
                    <option value="maior_preco" <?php echo $ordenacao === 'maior_preco' ? 'selected' : ''; ?>>Ordenar por: Maior preço</option>
                </select>
                
                <?php if (!empty($desejos)): ?>
                <div>
                    <a href="colecao_f.php" class="btn btn-primary">Continuar Comprando</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Lista de Desejos -->
        <?php if (empty($desejos)): ?>
            <div class="empty-state">
                <i class="ri-heart-line"></i>
                <h2>Sua lista de desejos está vazia</h2>
                <p>Explore nossos produtos e adicione itens que você ama à sua lista de desejos.</p>
                <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;">
                    <a href="colecao_f.php" class="btn btn-primary" style="width: 200px;">Ver Coleção Feminina</a>
                    <a href="colecao_m.php" class="btn btn-secondary" style="width: 200px;">Ver Coleção Masculina</a>
                </div>
            </div>
        <?php else: ?>
            <div class="products-grid">
                <?php foreach ($desejos as $produto): ?>
                    <div class="product-card" onclick="window.location.href='produto.php?id=<?php echo $produto['IdProduto']; ?>'" style="cursor:pointer;">
                        <div class="product-image" style="<?php echo !empty($produto['imagem_produto']) ? 'background-image: url(' . htmlspecialchars($produto['imagem_produto']) . ')' : 'background-color: var(--light-blue);'; ?>">
                            <?php if (empty($produto['imagem_produto'])): ?>
                                <div class="no-image">
                                    <i class="ri-image-line"></i>
                                    <span>Sem imagem</span>
                                </div>
                            <?php endif; ?>
                            <button class="remove-favorite" onclick="event.stopPropagation(); removerDosDesejos(<?php echo $produto['IdProduto']; ?>)">
                                <i class="ri-heart-fill"></i>
                            </button>
                        </div>

                        <div class="product-info">
                            <h3 class="product-name"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h3>
                            <div class="price-container">
                                <span class="current-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</span>
                            </div>
                            <div class="product-availability <?php echo $produto['Estoque'] > 10 ? 'in-stock' : ($produto['Estoque'] > 0 ? 'low-stock' : 'out-of-stock'); ?>">
                                <i class="ri-checkbox-circle-line"></i>
                                <?php
                                if ($produto['Estoque'] > 10) {
                                    echo 'Em estoque';
                                } elseif ($produto['Estoque'] > 0) {
                                    echo 'Poucas unidades';
                                } else {
                                    echo 'Esgotado';
                                }
                                ?>
                            </div>
                            
                            <div class="product-actions">
                                <a class="btn btn-primary" href="produto.php?id=<?php echo $produto['IdProduto']; ?>" onclick="event.stopPropagation();">
                                    <i class="ri-eye-line"></i> Ver produto
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Produtos Recomendados -->
        <div class="recommended-section">
            <h2 class="section-title">
                <i class="ri-sparkling-line"></i> Você também pode gostar
            </h2>
            <div class="carousel" id="recommended-carousel">
                <?php if (!empty($produtos_recomendados)): ?>
                    <?php foreach ($produtos_recomendados as $produto): ?>
                        <div class="product-card" onclick="window.location.href='produto.php?id=<?php echo $produto['IdProduto']; ?>'" style="cursor:pointer;">
                            <div class="product-image" style="<?php echo !empty($produto['imagem']) ? 'background-image: url(' . htmlspecialchars($produto['imagem']) . ')' : 'background-color: var(--light-blue);'; ?>">
                                <?php if (empty($produto['imagem'])): ?>
                                    <div class="no-image">
                                        <i class="ri-image-line"></i>
                                        <span>Sem imagem</span>
                                    </div>
                                <?php endif; ?>
                                <button class="remove-favorite" onclick="event.stopPropagation(); adicionarAosDesejos(<?php echo $produto['IdProduto']; ?>)">
                                    <i class="ri-heart-line"></i>
                                </button>
                            </div>

                            <div class="product-info">
                                <h3 class="product-name"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h3>
                                <div class="price-container">
                                    <span class="current-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</span>
                                </div>
                                <div class="product-availability <?php echo $produto['Estoque'] > 10 ? 'in-stock' : ($produto['Estoque'] > 0 ? 'low-stock' : 'out-of-stock'); ?>">
                                    <i class="ri-checkbox-circle-line"></i>
                                    <?php
                                    if ($produto['Estoque'] > 10) {
                                        echo 'Em estoque';
                                    } elseif ($produto['Estoque'] > 0) {
                                        echo 'Poucas unidades';
                                    } else {
                                        echo 'Esgotado';
                                    }
                                    ?>
                                </div>
                                
                                <div class="product-actions">
                                    <a class="btn btn-primary" href="produto.php?id=<?php echo $produto['IdProduto']; ?>" onclick="event.stopPropagation();">
                                        <i class="ri-eye-line"></i> Ver produto
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: var(--brown); min-width: 100%;">
                        <i class="ri-inbox-line" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p>Nenhum produto recomendado disponível no momento.</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($produtos_recomendados)): ?>
            <div class="carousel-controls">
                <button class="carousel-btn" onclick="scrollCarousel(-280)"><i class="ri-arrow-left-s-line"></i></button>
                <button class="carousel-btn" onclick="scrollCarousel(280)"><i class="ri-arrow-right-s-line"></i></button>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Menu mobile já é gerido pelo ../includes/header.php. Removida a duplicação deste ficheiro.

        // Funções do carousel
        function scrollCarousel(scrollAmount) {
            const carousel = document.querySelector('.carousel');
            carousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
        }

        // Funções dos produtos
        function adicionarAoCarrinho(produtoId) {
            const params = new URLSearchParams();
            params.append('produto_id', produtoId);
            params.append('quantidade', 1);
            params.append('ajax', 1);

            fetch('../ajax/adicionar_carrinho.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: params.toString()
            })
            .then(r => r.json())
            .then(data => {
                const notify = (msg, type) => {
                    if (typeof showCustomMessage === 'function') {
                        showCustomMessage(msg, type);
                    } else {
                        alert(msg);
                    }
                };

                if (data && data.success) {
                    notify(data.message || 'Produto adicionado ao carrinho!', 'success');
                    // Tentar atualizar o contador do carrinho, se existir no header
                    const cartCountEl = document.querySelector('.cart-count');
                    if (cartCountEl && typeof data.cart_count !== 'undefined') {
                        cartCountEl.textContent = data.cart_count;
                    }
                } else {
                    notify((data && data.message) || 'Erro ao adicionar produto ao carrinho', 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                const fallback = 'Erro ao adicionar produto ao carrinho';
                if (typeof showCustomMessage === 'function') {
                    showCustomMessage(fallback, 'error');
                } else {
                    alert(fallback);
                }
            });
        }

        function removerDosDesejos(produtoId) {
            showConfirmModal('Deseja remover este produto dos seus favoritos?', function(result) {
                if (result) {
                    const formData = new FormData();
                    formData.append('csrf_token', '<?php echo generateCsrfToken(); ?>');

                    fetch('../ajax/remover_desejo.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showCustomMessage('Produto removido dos favoritos!', 'success');
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            showCustomMessage('Erro ao remover produto dos favoritos', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        showCustomMessage('Erro ao remover produto dos favoritos', 'error');
                    });
                }
            });
        }

        function adicionarAosDesejos(produtoId) {
            const params = new URLSearchParams();
            params.append('produto_id', produtoId);
            params.append('ajax', 1);

            fetch('../ajax/adicionar_desejo.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomMessage(data.message || 'Produto adicionado aos desejos!', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showCustomMessage(data.message || 'Erro ao adicionar produto aos desejos', 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showCustomMessage('Erro ao adicionar produto aos desejos', 'error');
            });
        }

        function notificarEsgotado(produtoId) {
            showCustomMessage('Iremos notificá-lo quando este produto estiver disponível!', 'info');
        }

        // Ordenação
        function ordenarProdutos(ordenacao) {
            window.location.href = `?ordenar=${ordenacao}`;
        }

        // Sync mobile and desktop sort selectors
        document.addEventListener('DOMContentLoaded', function() {
            const mobileSelect = document.getElementById('ordenar-mobile');
            const desktopSelect = document.getElementById('ordenar-desktop');
            
            if (mobileSelect && desktopSelect) {
                mobileSelect.addEventListener('change', function() {
                    desktopSelect.value = this.value;
                    ordenarProdutos(this.value);
                });
                
                desktopSelect.addEventListener('change', function() {
                    mobileSelect.value = this.value;
                    ordenarProdutos(this.value);
                });
            }
        });

        // Debug
        console.log('🛠️ DEBUG:');
        console.log('Produtos nos desejos:', <?php echo count($desejos); ?>);
        console.log('Produtos recomendados:', <?php echo count($produtos_recomendados); ?>);
        console.log('Viewport width:', window.innerWidth);
    </script>
</body>
</html>