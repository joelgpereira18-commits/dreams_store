<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();
addSecurityHeaders();

// ✅ CORREÇÃO: Contar itens no carrinho
$cartCount = 0;
if (isset($_SESSION['cliente_id'])) {
    try {
        $stmt_cart = $conn->prepare("SELECT COUNT(*) as total FROM carrinho WHERE cliente_id = ?");
        $stmt_cart->execute([$_SESSION['cliente_id']]);
        $cartCount = $stmt_cart->fetchColumn();
    } catch (Exception $e) {
        error_log("Erro ao contar carrinho: " . $e->getMessage());
        $cartCount = 0;
    }
}

// Verificar se o ID do produto foi passado
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$produto_id = intval($_GET['id']);

// Buscar informações do produto
try {
    $stmt = $conn->prepare("
        SELECT p.*, 
               s.nome as subcategoria_nome,
               c.nome as categoria_nome
        FROM produtos p 
        LEFT JOIN subcategorias s ON p.id_subcategoria = s.id 
        LEFT JOIN categorias c ON s.id_categoria = c.id 
        WHERE p.IdProduto = ?
    ");
    $stmt->execute([$produto_id]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$produto) {
        header('Location: index.php');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Erro ao buscar produto: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Buscar imagens do produto
try {
    $stmt = $conn->prepare("SELECT caminho FROM produto_imagens WHERE IdProduto = ? ORDER BY id");
    $stmt->execute([$produto_id]);
    $imagens = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao buscar imagens do produto: " . $e->getMessage());
    $imagens = [];
}

// Buscar produtos relacionados DA MESMA CATEGORIA
try {
    $stmt = $conn->prepare("
        SELECT p.* 
        FROM produtos p 
        LEFT JOIN subcategorias s ON p.id_subcategoria = s.id 
        WHERE p.IdProduto != ? 
        AND s.id_categoria = (
            SELECT s2.id_categoria 
            FROM produtos p2 
            LEFT JOIN subcategorias s2 ON p2.id_subcategoria = s2.id 
            WHERE p2.IdProduto = ?
        )
        ORDER BY RAND() 
        LIMIT 4
    ");
    $stmt->execute([$produto_id, $produto_id]);
    $produtos_relacionados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao buscar produtos relacionados: " . $e->getMessage());
    $produtos_relacionados = [];
}

// Processar adição ao carrinho
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['adicionar_carrinho'])) {
    if (!isset($_SESSION['cliente_id'])) {
        $_SESSION['mensagem'] = 'Por favor, faça login para adicionar produtos ao carrinho';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }
    
    $quantidade = intval($_POST['quantidade'] ?? 1);
    $cliente_id = $_SESSION['cliente_id'];
    
    try {
        // Verificar se o produto já está no carrinho
        $stmt = $conn->prepare("SELECT id, quantidade FROM carrinho WHERE cliente_id = ? AND produto_id = ?");
        $stmt->execute([$cliente_id, $produto_id]);
        $item_existente = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($item_existente) {
            // Atualizar quantidade
            $nova_quantidade = $item_existente['quantidade'] + $quantidade;
            $stmt = $conn->prepare("UPDATE carrinho SET quantidade = ? WHERE id = ?");
            $stmt->execute([$nova_quantidade, $item_existente['id']]);
        } else {
            // Adicionar novo item
            $stmt = $conn->prepare("INSERT INTO carrinho (cliente_id, produto_id, quantidade) VALUES (?, ?, ?)");
            $stmt->execute([$cliente_id, $produto_id, $quantidade]);
        }
        
        $_SESSION['mensagem'] = 'Produto adicionado ao carrinho!';
        $_SESSION['tipo'] = 'success';
        
    } catch (PDOException $e) {
        $_SESSION['mensagem'] = 'Erro ao adicionar produto ao carrinho';
        $_SESSION['tipo'] = 'error';
    }
}

// Processar adição à lista de desejos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['adicionar_desejos'])) {
    if (!isset($_SESSION['cliente_id'])) {
        $_SESSION['mensagem'] = 'Por favor, faça login para adicionar produtos aos favoritos';
        $_SESSION['tipo'] = 'error';
        header('Location: conta.php');
        exit;
    }
    
    $cliente_id = $_SESSION['cliente_id'];
    
    try {
        $stmt = $conn->prepare("INSERT IGNORE INTO listadesejos (cliente_id, produto_id) VALUES (?, ?)");
        $stmt->execute([$cliente_id, $produto_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['mensagem'] = 'Produto adicionado aos favoritos!';
            $_SESSION['tipo'] = 'success';
        } else {
            $_SESSION['mensagem'] = 'Este produto já está nos seus favoritos';
            $_SESSION['tipo'] = 'info';
        }
        
    } catch (PDOException $e) {
        $_SESSION['mensagem'] = 'Erro ao adicionar produto aos favoritos';
        $_SESSION['tipo'] = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($produto['NomeProduto']); ?> - Dreams Store</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        /* === ESTILOS BASE (MOBILE FIRST) === */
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
            --light-gray: #f7f7f7;
            --medium-gray: #999999;
            --dark-gray: #666666;
            --success: #2e8b57;
            --warning: #ffc107;
            --error: #d95555;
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
            line-height: 1.6;
        }

        /* === MAIN LAYOUT === */
        main {
            margin-top: 70px;
            padding: 15px;
        }

        .container {
            width: 100%;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* === BREADCRUMB === */
        .breadcrumb {
            margin-bottom: 25px;
            font-size: 13px;
            color: var(--brown);
            white-space: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding-bottom: 10px;
        }

        .breadcrumb::-webkit-scrollbar {
            display: none;
        }

        .breadcrumb a {
            color: var(--brown);
            text-decoration: none;
            transition: color 0.3s;
            margin-right: 5px;
        }

        .breadcrumb a:hover {
            color: var(--gold);
        }

        .breadcrumb span {
            margin-right: 5px;
        }

        .breadcrumb .current {
            color: var(--gold);
            font-weight: 600;
        }

        /* === PRODUCT DETAIL CONTAINER === */
        .product-detail {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 50px;
        }

        
        .product-images {
            width: 100%;
        }

        .main-image-container {
            position: relative;
            width: 100%;
            height: 350px;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 15px;
            background-color: var(--light-blue);
            border: 1px solid var(--light-gray);
        }

        .main-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brown);
        }

        .image-placeholder i {
            font-size: 60px;
            opacity: 0.5;
        }

        .image-thumbnails {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
            padding: 5px 0;
        }

        .image-thumbnails::-webkit-scrollbar {
            display: none;
        }

        .thumbnail {
            width: 70px;
            height: 70px;
            border-radius: 8px;
            background-color: var(--light-blue);
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s;
            background-size: cover;
            background-position: center;
            flex-shrink: 0;
        }

        .thumbnail.active {
            border-color: var(--gold);
            transform: scale(1.05);
        }

        .thumbnail:hover {
            border-color: var(--gold);
        }

        /* Touch feedback */
        .thumbnail:active {
            transform: scale(0.95);
        }

        /* === PRODUCT INFO SECTION === */
        .product-info {
            width: 100%;
        }

        .product-category {
            color: var(--gold);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .product-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--black);
            line-height: 1.3;
        }

        .product-price {
            font-size: 24px;
            font-weight: bold;
            color: var(--gold);
            margin-bottom: 15px;
        }

        .stock-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .in-stock {
            background-color: #e8f5e8;
            color: var(--success);
        }

        .low-stock {
            background-color: #fff3cd;
            color: var(--warning);
        }

        .out-of-stock {
            background-color: #f8d7da;
            color: var(--error);
        }

        .separator {
            height: 1px;
            background-color: var(--light-gray);
            margin: 20px 0;
        }

        .product-meta {
            margin-bottom: 25px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 14px;
        }

        .meta-item strong {
            color: var(--black);
            min-width: 60px;
        }

        .meta-item span {
            color: var(--dark-gray);
        }

        /* === QUANTITY SELECTOR === */
        .quantity-selector {
            margin-bottom: 25px;
        }

        .quantity-label {
            display: block;
            margin-bottom: 10px;
            font-weight: 500;
            color: var(--black);
            font-size: 15px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-btn {
            width: 42px;
            height: 42px;
            border: 1px solid var(--light-gray);
            background: var(--white);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-size: 18px;
            transition: all 0.3s;
            min-width: 42px;
            user-select: none;
        }

        .quantity-btn:active {
            background-color: var(--light-gray);
            transform: scale(0.95);
        }

        .quantity-input {
            width: 60px;
            height: 42px;
            text-align: center;
            border: 1px solid var(--light-gray);
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            background: var(--white);
        }

        /* === ACTION BUTTONS === */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .btn {
            padding: 14px 20px;
            border: none;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            min-height: 48px;
            flex: 1;
        }

        .btn-primary {
            background-color: var(--black);
            color: var(--white);
        }

        .btn-primary:active {
            background-color: var(--gold);
            transform: scale(0.98);
        }

        .btn-wishlist {
            background: var(--white);
            color: var(--black);
            border: 2px solid var(--light-gray);
            min-width: 48px;
            max-width: 48px;
        }

        .btn-wishlist:active {
            border-color: var(--gold);
            color: var(--gold);
            transform: scale(0.98);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        /* === DELIVERY INFO === */
        .delivery-info {
            background-color: var(--light-gray);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .delivery-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 14px;
            color: var(--dark-gray);
        }

        .delivery-item:last-child {
            margin-bottom: 0;
        }

        .delivery-item i {
            color: var(--gold);
            font-size: 16px;
            min-width: 20px;
        }

        /* === PRODUCT DESCRIPTION === */
        .product-description {
            margin-bottom: 25px;
        }

        .product-description h3 {
            font-size: 16px;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--black);
        }

        .product-description p {
            font-size: 14px;
            color: var(--dark-gray);
            line-height: 1.6;
            margin-bottom: 10px;
        }

        /* === PRODUCT FEATURES === */
        .product-features {
            margin-bottom: 30px;
        }

        .product-features h3 {
            font-size: 16px;
            margin-bottom: 12px;
            font-weight: 600;
            color: var(--black);
        }

        .features-list {
            list-style: none;
        }

        .features-list li {
            font-size: 14px;
            color: var(--dark-gray);
            margin-bottom: 8px;
            position: relative;
            padding-left: 20px;
            line-height: 1.5;
        }

        .features-list li::before {
            content: "•";
            position: absolute;
            left: 0;
            color: var(--gold);
            font-weight: bold;
            font-size: 18px;
        }

        /* === RELATED PRODUCTS === */
        .related-products {
            margin-top: 60px;
        }

        .section-title {
            font-size: 20px;
            margin-bottom: 25px;
            color: var(--black);
            position: relative;
            font-weight: 600;
            padding-bottom: 10px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background-color: var(--gold);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .product-card {
            background-color: var(--white);
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            border: 1px solid var(--light-gray);
        }

        .product-card:active {
            transform: scale(0.98);
        }

        .product-image {
            height: 150px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: center;
            align-items: center;
            background-size: cover;
            background-position: center;
        }

        .product-info-small {
            padding: 15px;
        }

        .product-name {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--black);
            height: 40px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            line-height: 1.3;
        }

        .product-price-small {
            font-size: 16px;
            font-weight: bold;
            color: var(--gold);
        }

        /* === MESSAGES === */
        .message {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
            border-left: 4px solid;
            font-size: 14px;
        }

        .message.success {
            background-color: #f0f9f0;
            color: var(--success);
            border-left-color: var(--success);
        }

        .message.error {
            background-color: #fef0f0;
            color: var(--error);
            border-left-color: var(--error);
        }

        .message.info {
            background-color: #e7f3ff;
            color: #0066cc;
            border-left-color: #0066cc;
        }

        /* === TABLET STYLES (768px+) === */
        @media (min-width: 768px) {
            main {
                padding: 30px;
            }
            
            .breadcrumb {
                font-size: 14px;
                white-space: normal;
                overflow: visible;
            }
            
            .product-detail {
                flex-direction: row;
                gap: 40px;
            }
            
            .product-images {
                flex: 1;
            }
            
            .main-image-container {
                height: 450px;
            }
            
            .thumbnail {
                width: 75px;
                height: 75px;
            }
            
            .product-info {
                flex: 1;
            }
            
            .product-title {
                font-size: 26px;
            }
            
            .product-price {
                font-size: 26px;
            }
            
            .quantity-btn {
                width: 38px;
                height: 38px;
                font-size: 16px;
            }
            
            .quantity-input {
                width: 55px;
                height: 38px;
                font-size: 15px;
            }
            
            .btn {
                padding: 12px 20px;
                min-height: 44px;
            }
            
            .btn-wishlist {
                min-width: 44px;
                max-width: 44px;
            }
            
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .product-image {
                height: 180px;
            }
            
            /* Hover effects for tablets and larger */
            .quantity-btn:hover {
                background-color: var(--light-gray);
            }
            
            .btn-primary:hover {
                background-color: var(--gold);
                transform: translateY(-2px);
            }
            
            .btn-wishlist:hover {
                border-color: var(--gold);
                color: var(--gold);
            }
            
            .product-card:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            }
        }

        /* === DESKTOP STYLES (1024px+) === */
        @media (min-width: 1024px) {
            main {
                padding: 40px 50px;
                margin-top: 80px;
            }
            
            .product-detail {
                gap: 60px;
            }
            
            .main-image-container {
                height: 500px;
                border-radius: 20px;
            }
            
            .thumbnail {
                width: 85px;
                height: 85px;
                border-radius: 10px;
            }
            
            .product-title {
                font-size: 32px;
            }
            
            .product-price {
                font-size: 28px;
            }
            
            .section-title {
                font-size: 24px;
            }
            
            .products-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 25px;
            }
            
            .product-image {
                height: 200px;
            }
            
            .product-name {
                font-size: 15px;
            }
            
            .product-price-small {
                font-size: 18px;
            }
        }

        /* === LARGE DESKTOP STYLES (1200px+) === */
        @media (min-width: 1200px) {
            .main-image-container {
                height: 550px;
            }
            
            .thumbnail {
                width: 90px;
                height: 90px;
            }
            
            .product-title {
                font-size: 36px;
            }
            
            .product-price {
                font-size: 32px;
            }
            
            .products-grid {
                gap: 30px;
            }
            
            .product-image {
                height: 220px;
            }
        }

        /* === ANIMATIONS === */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .product-detail {
            animation: fadeIn 0.5s ease-out;
        }

        /* === images/
        .main-image-container {
            transition: transform 0.3s;
        }

        @media (min-width: 768px) {
            .main-image-container:hover {
                transform: scale(1.01);
            }
        }

        /* === SHARE BUTTONS === */
        .share-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .share-button {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--light-gray);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--dark-gray);
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .share-button:active {
            transform: scale(0.95);
        }

        @media (min-width: 768px) {
            .share-button:hover {
                background: var(--gold);
                color: var(--white);
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <div class="container">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php">Início</a> &gt; 
                <?php if ($produto['categoria_nome']): ?>
                    <?php 
                    $link_categoria = '';
                    $categoria_lower = strtolower($produto['categoria_nome']);
                    if (strpos($categoria_lower, 'feminino') !== false) {
                        $link_categoria = 'colecao_f.php';
                    } elseif (strpos($categoria_lower, 'masculino') !== false) {
                        $link_categoria = 'colecao_m.php';
                    }
                    ?>
                    <?php if ($link_categoria): ?>
                        <a href="<?php echo $link_categoria; ?>">
                            <?php echo htmlspecialchars($produto['categoria_nome']); ?>
                        </a> &gt; 
                    <?php else: ?>
                        <span><?php echo htmlspecialchars($produto['categoria_nome']); ?></span> &gt; 
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($produto['subcategoria_nome']): ?>
                    <span><?php echo htmlspecialchars($produto['subcategoria_nome']); ?></span> &gt; 
                <?php endif; ?>
                <span class="current"><?php echo htmlspecialchars($produto['NomeProduto']); ?></span>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['mensagem'])): ?>
            <div class="message <?php echo $_SESSION['tipo']; ?>">
                <?php echo $_SESSION['mensagem']; ?>
                <?php unset($_SESSION['mensagem']); unset($_SESSION['tipo']); ?>
            </div>
            <?php endif; ?>

            <!-- Product Detail -->
            <div class="product-detail">
                <!-- Product Images -->
                <div class="product-images">
                    <div class="main-image-container">
                        <?php 
                        $main_image = '';
                        if (!empty($imagens)) {
                            $main_image = $imagens[0]['caminho'];
                        } elseif (!empty($produto['imagem'])) {
                            $main_image = $produto['imagem'];
                        }
                        
                        if ($main_image): ?>
                            <div class="main-image" id="mainImage" style="background-image: url('<?php echo htmlspecialchars($main_image); ?>')"></div>
                        <?php else: ?>
                            <div class="image-placeholder">
                                <i class="ri-image-line"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($imagens) && count($imagens) > 1): ?>
                    <div class="image-thumbnails">
                        <?php foreach ($imagens as $index => $imagem): ?>
                            <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                                 style="background-image: url('<?php echo htmlspecialchars($imagem['caminho']); ?>')"
                                 onclick="changeImage('<?php echo htmlspecialchars($imagem['caminho']); ?>', this)">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    
                </div>

                <!-- Product Info -->
                <div class="product-info">
                    <?php if ($produto['categoria_nome'] || $produto['subcategoria_nome']): ?>
                    <div class="product-category">
                        <?php 
                        $category_parts = [];
                        if ($produto['categoria_nome']) {
                            $category_parts[] = htmlspecialchars($produto['categoria_nome']);
                        }
                        if ($produto['subcategoria_nome']) {
                            $category_parts[] = htmlspecialchars($produto['subcategoria_nome']);
                        }
                        echo implode(' • ', $category_parts);
                        ?>
                    </div>
                    <?php endif; ?>

                    <h1 class="product-title"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h1>
                    
                    <div class="product-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</div>
                    
                    <?php
                    $estoque_class = '';
                    $estoque_text = '';
                    $estoque_icon = '';
                    if ($produto['Estoque'] > 10) {
                        $estoque_class = 'in-stock';
                        $estoque_text = 'Em stock';
                        $estoque_icon = 'ri-checkbox-circle-line';
                    } elseif ($produto['Estoque'] > 0) {
                        $estoque_class = 'low-stock';
                        $estoque_text = 'Poucas unidades';
                        $estoque_icon = 'ri-alert-line';
                    } else {
                        $estoque_class = 'out-of-stock';
                        $estoque_text = 'Esgotado';
                        $estoque_icon = 'ri-close-circle-line';
                    }
                    ?>
                    <div class="stock-status <?php echo $estoque_class; ?>">
                        <i class="<?php echo $estoque_icon; ?>"></i>
                        <?php echo $estoque_text; ?>
                    </div>

                    <div class="separator"></div>

                    <div class="product-meta">
                        <?php if ($produto['Modelo']): ?>
                        <div class="meta-item">
                            <strong>Modelo:</strong>
                            <span><?php echo htmlspecialchars($produto['Modelo']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($produto['cor']): ?>
                        <div class="meta-item">
                            <strong>Cor:</strong>
                            <span><?php echo htmlspecialchars($produto['cor']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Product Actions -->
                    <?php if ($produto['Estoque'] > 0): ?>
                    <form method="POST" class="product-actions">
                        <div class="quantity-selector">
                            <label class="quantity-label">Quantidade:</label>
                            <div class="quantity-controls">
                                <button type="button" class="quantity-btn" onclick="decreaseQuantity()" aria-label="Reduzir quantidade">-</button>
                                <input type="number" id="quantidade" name="quantidade" value="1" min="1" max="<?php echo $produto['Estoque']; ?>" class="quantity-input" readonly aria-label="Quantidade">
                                <button type="button" class="quantity-btn" onclick="increaseQuantity()" aria-label="Aumentar quantidade">+</button>
                            </div>
                        </div>

                        <div class="action-buttons">
                            <button type="submit" name="adicionar_carrinho" class="btn btn-primary">
                                <i class="ri-shopping-cart-line"></i>
                                <span>Adicionar ao Carrinho</span>
                            </button>
                            
                            <button type="submit" name="adicionar_desejos" class="btn btn-wishlist" aria-label="Adicionar aos favoritos">
                                <i class="ri-heart-line"></i>
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                    <div class="action-buttons">
                        <button class="btn btn-primary" disabled>
                            <i class="ri-notification-line"></i>
                            <span>Produto Esgotado</span>
                        </button>
                        <button class="btn btn-wishlist" onclick="alert('Entre em contacto para ser notificado quando este produto estiver disponível.')" aria-label="Notificar quando disponível">
                            <i class="ri-notification-line"></i>
                        </button>
                    </div>
                    <?php endif; ?>

                    <div class="delivery-info">
                        <div class="delivery-item">
                            <i class="ri-truck-line"></i>
                            <span>Entrega em 2-4 dias úteis</span>
                        </div>
                        
                        <div class="delivery-item">
                            <i class="ri-secure-payment-line"></i>
                            <span>Pagamento seguro</span>
                        </div>
                        
                        <div class="delivery-item">
                            <i class="ri-shield-check-line"></i>
                            <span>Garantia de satisfação</span>
                        </div>
                    </div>

                    <div class="separator"></div>

                    <?php if ($produto['Descricao']): ?>
                    <div class="product-description">
                        <h3>Descrição do Produto</h3>
                        <p><?php echo nl2br(htmlspecialchars($produto['Descricao'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <div class="product-features">
                        <h3>Informações do Produto</h3>
                        <ul class="features-list">
                            <li>Categoria: <?php echo htmlspecialchars($produto['categoria_nome'] ?? 'Não especificada'); ?></li>
                            <?php if ($produto['subcategoria_nome']): ?>
                            <li>Tipo: <?php echo htmlspecialchars($produto['subcategoria_nome']); ?></li>
                            <?php endif; ?>
                            <?php if ($produto['Modelo']): ?>
                            <li>Modelo: <?php echo htmlspecialchars($produto['Modelo']); ?></li>
                            <?php endif; ?>
                            <?php if ($produto['cor']): ?>
                            <li>Cor: <?php echo htmlspecialchars($produto['cor']); ?></li>
                            <?php endif; ?>
                            
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Related Products -->
            <?php if (!empty($produtos_relacionados)): ?>
            <section class="related-products">
                <h2 class="section-title">Produtos Relacionados</h2>
                <div class="products-grid">
                    <?php foreach ($produtos_relacionados as $produto_rel): ?>
                    <div class="product-card" onclick="window.location.href='produto.php?id=<?php echo $produto_rel['IdProduto']; ?>'" role="button" tabindex="0">
                        <div class="product-image" style="<?php echo !empty($produto_rel['imagem']) ? 'background-image: url(' . htmlspecialchars($produto_rel['imagem']) . ')' : 'background-color: var(--light-blue);'; ?>">
                            <?php if (empty($produto_rel['imagem'])): ?>
                                <i class="ri-image-line"></i>
                            <?php endif; ?>
                        </div>
                        <div class="product-info-small">
                            <h3 class="product-name"><?php echo htmlspecialchars($produto_rel['NomeProduto']); ?></h3>
                            <div class="product-price-small"><?php echo number_format($produto_rel['Preco'], 2, ',', ' '); ?> €</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Change main image when thumbnail is clicked
        function changeImage(imageSrc, element) {
            const mainImage = document.getElementById('mainImage');
            if (mainImage) {
                mainImage.style.backgroundImage = `url('${imageSrc}')`;
            }
            
            // Remove active class from all thumbnails
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            
            // Add active class to clicked thumbnail
            element.classList.add('active');
        }

        // Quantity controls
        function increaseQuantity() {
            const input = document.getElementById('quantidade');
            const max = parseInt(input.getAttribute('max')) || 99;
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        }

        function decreaseQuantity() {
            const input = document.getElementById('quantidade');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        }

        // Share product
        function shareProduct(platform) {
            const productName = encodeURIComponent("<?php echo htmlspecialchars($produto['NomeProduto']); ?>");
            const productUrl = encodeURIComponent(window.location.href);
            
            let shareUrl = '';
            
            switch(platform) {
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${productUrl}`;
                    break;
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?text=${productName}&url=${productUrl}`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${productName}%20${productUrl}`;
                    break;
            }
            
            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
            }
        }

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.opacity = '0';
                message.style.transition = 'opacity 0.5s';
                setTimeout(() => {
                    message.style.display = 'none';
                }, 500);
            });
        }, 5000);

        // Make product cards keyboard accessible
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    window.location.href = card.getAttribute('onclick').match(/href='([^']+)'/)[1];
                }
            });
        });

        // Initialize with first image
        document.addEventListener('DOMContentLoaded', function() {
            const firstThumbnail = document.querySelector('.thumbnail');
            if (firstThumbnail) {
                firstThumbnail.classList.add('active');
            }
        });
    </script>
</body>
</html>