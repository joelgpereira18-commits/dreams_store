<?php
// ⚠️ SEMPRE session_start() PRIMEIRO - NO TOPO ABSOLUTO!
require_once __DIR__ . '/../config/config.php';

// Initialize secure session
initSecureSession();

// Add security headers
addSecurityHeaders();

// Load dependencies
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../admin/admin_functions.php';
require_once __DIR__ . '/../ajax/check_block.php';

// BUSCAR PRODUTOS MAIS VENDIDOS/POPULARES - CORRIGIDO PARA TUA BD
$produtos_populares_query = $conn->query("
    SELECT p.*,
           p.imagem as imagem_produto,
           COUNT(c.id) as total_vendas,
           (SELECT caminho FROM produto_imagens WHERE IdProduto = p.IdProduto LIMIT 1) as primeira_imagem
    FROM produtos p
    LEFT JOIN carrinho c ON p.IdProduto = c.produto_id
    WHERE (p.imagem IS NOT NULL AND p.imagem != '') OR
          EXISTS (SELECT 1 FROM produto_imagens WHERE IdProduto = p.IdProduto)
    GROUP BY p.IdProduto
    ORDER BY total_vendas DESC, p.data_submissao DESC
    LIMIT 8
");
$produtos_populares = $produtos_populares_query->fetchAll(PDO::FETCH_ASSOC);

// Se não houver produtos populares com imagem, buscar qualquer produto
if (empty($produtos_populares)) {
    $produtos_populares_query = $conn->query("
        SELECT p.*,
               p.imagem as imagem_produto,
               COUNT(c.id) as total_vendas,
               (SELECT caminho FROM produto_imagens WHERE IdProduto = p.IdProduto LIMIT 1) as primeira_imagem
        FROM produtos p
        LEFT JOIN carrinho c ON p.IdProduto = c.produto_id
        GROUP BY p.IdProduto
        ORDER BY p.data_submissao DESC
        LIMIT 8
    ");
    $produtos_populares = $produtos_populares_query->fetchAll(PDO::FETCH_ASSOC);
}

// BUSCAR NOVOS PRODUTOS - CORRIGIDO PARA TUA BD
$produtos_query = $conn->query("
    SELECT p.*,
           p.imagem as imagem_produto,
           (SELECT caminho FROM produto_imagens WHERE IdProduto = p.IdProduto LIMIT 1) as primeira_imagem
    FROM produtos p
    WHERE (p.imagem IS NOT NULL AND p.imagem != '') OR
          EXISTS (SELECT 1 FROM produto_imagens WHERE IdProduto = p.IdProduto)
    ORDER BY p.data_submissao DESC
    LIMIT 8
");
$produtos = $produtos_query->fetchAll(PDO::FETCH_ASSOC);

// Se não houver produtos novos com imagem, buscar qualquer produto
if (empty($produtos)) {
    $produtos_query = $conn->query("
        SELECT p.*,
               p.imagem as imagem_produto,
               (SELECT caminho FROM produto_imagens WHERE IdProduto = p.IdProduto LIMIT 1) as primeira_imagem
        FROM produtos p
        ORDER BY p.data_submissao DESC
        LIMIT 8
    ");
    $produtos = $produtos_query->fetchAll(PDO::FETCH_ASSOC);
}

// Contar itens no carrinho - CORRIGIDO PARA TUA BD
$cartCount = 0;
if (isset($_SESSION['cliente_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM carrinho WHERE cliente_id = ?");
    $stmt->execute([$_SESSION['cliente_id']]);
    $cartCount = $stmt->fetchColumn();
}

// Função para obter a imagem a ser exibida
function obterImagemProduto($produto) {
    if (!empty($produto['primeira_imagem'])) {
        return $produto['primeira_imagem'];
    }
    if (!empty($produto['imagem_produto'])) {
        return $produto['imagem_produto'];
    }
    return null;
}

// Função para mostrar mensagens
function mostrarMensagem() {
    if (!empty($_SESSION['mensagem'])) {
        $mensagem = $_SESSION['mensagem'];
        $tipo = $_SESSION['tipo_mensagem'] ?? 'success';
        echo "<div class='mensagem-flutuante $tipo'>$mensagem</div>";
        unset($_SESSION['mensagem']);
        unset($_SESSION['tipo_mensagem']);
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dreams - Loja Online</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <style>
        /* === MENSAGENS FLUTUANTES === */
        .mensagem-flutuante {
            position: fixed;
            top: 80px;
            right: 10px;
            left: 10px;
            background: white;
            border-left: 4px solid #38a169;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            z-index: 9999;
            animation: slideInRight 0.3s ease-out;
            font-size: 14px;
        }

        .mensagem-flutuante.success {
            border-left-color: #38a169;
        }

        .mensagem-flutuante.error {
            border-left-color: #e53e3e;
        }

        .mensagem-flutuante.info {
            border-left-color: #3182ce;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            width: 100%;
            margin: 0 auto;
            background-color: var(--white);
            color: var(--black);
            font-family: 'MiSans', sans-serif;
            overflow-x: hidden;
        }

        /* Header Styles - MOBILE FIRST */
        header {
            width: 100%;
            height: 70px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            position: fixed;
            top: 0;
            z-index: 1000;
        }

        .logo {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            font-weight: bold;
            color: var(--black);
            text-decoration: none;
        }

        .logo span {
            color: var(--gold);
        }

        /* Menu de navegação para DESKTOP - escondido no mobile */
        .nav-menu {
            display: none;
        }

        .mobile-menu-btn {
            display: block;
            background: none;
            border: none;
            font-size: 24px;
            color: var(--black);
            cursor: pointer;
        }

        .icons {
            display: flex;
            gap: 15px;
            position: relative;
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

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--gold);
            color: var(--black);
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Main Content */
        main {
            margin-top: 70px;
        }

        /* Hero Banner - MOBILE FIRST */
        .hero-banner {
            height: 400px;
            width: 100%;
            background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)), 
                        url('images/tiago_loja.jpg') center/cover no-repeat;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 0 20px;
            position: relative;
            overflow: hidden;
        }

        .hero-title {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 32px;
            margin-bottom: 15px;
            color: var(--white);
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        .hero-subtitle {
            font-size: 16px;
            margin-bottom: 25px;
            max-width: 100%;
            color: var(--white);
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.5);
            line-height: 1.4;
        }

        .btn-primary {
            padding: 12px 25px;
            background-color: var(--black);
            color: var(--white);
            border: none;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        /* Section Styles */
        .section {
            padding: 50px 20px;
        }

        .section-title {
            text-align: center;
            font-size: 24px;
            margin-bottom: 30px;
            color: var(--black);
            position: relative;
        }

        .section-title::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background-color: var(--gold);
            margin: 10px auto 0;
        }

        /* Categorias Section - MOBILE FIRST */
        .categorias-section {
            background-color: var(--white);
            padding: 40px 20px;
        }

        .categorias-grid {
            display: flex;
            flex-direction: column;
            gap: 20px;
            max-width: 100%;
            margin: 0 auto;
        }

        .categoria-card {
            background: var(--white);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }

        .categoria-image {
            height: 250px;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: flex-end;
        }

        .categoria-overlay {
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
            color: var(--white);
            padding: 20px;
            width: 100%;
            position: relative;
            z-index: 2;
        }

        .categoria-title {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
            color: var(--white);
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
        }

        .categoria-subtitle {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 3px;
            color: var(--gold);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        .categoria-source {
            font-size: 12px;
            opacity: 0.9;
            color: var(--white);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
        }

        /* Artigos Mais Famosos Section */
        .artigos-famosos {
            background-color: var(--beige);
            position: relative;
        }

        .artigos-famosos::before {
            content: '★';
            position: absolute;
            font-size: 50px;
            opacity: 0.1;
            top: 10px;
            right: 20px;
            color: var(--brown);
        }

        /* Product Cards - MOBILE FIRST */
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
            flex: 0 0 calc(85% - 10px);
            min-width: calc(85% - 10px);
            margin-right: 10px;
        }

        .product-image {
            height: 180px;
            background-color: var(--light-blue);
            display: flex;
            justify-content: center;
            align-items: center;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .product-info {
            padding: 15px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .product-price {
            font-size: 18px;
            font-weight: bold;
            color: var(--gold);
            margin-bottom: 12px;
        }

        .product-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }

        /* New Arrivals Section */
        .new-arrivals {
            background-color: var(--white);
            position: relative;
        }

        .new-arrivals::after {
            content: '♥';
            position: absolute;
            font-size: 50px;
            opacity: 0.1;
            bottom: 20px;
            left: 20px;
            color: var(--light-purple);
        }

        /* CSS PARA OS CAROUSELS - MOBILE FIRST */
        .products-carousel {
            display: flex;
            overflow-x: auto;
            scroll-behavior: smooth;
            scrollbar-width: none;
            padding: 10px 0 20px;
            gap: 15px;
            width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        .products-carousel::-webkit-scrollbar {
            display: none;
        }

        .carousel-controls {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }

        .carousel-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: var(--white);
            border: 1px solid var(--light-purple);
            color: var(--black);
            font-size: 18px;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        /* Footer - MOBILE FIRST */
        footer {
            background-color: var(--black);
            color: var(--white);
            padding: 50px 20px 30px;
        }

        .footer-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            margin-bottom: 30px;
        }

        .footer-column {
            flex: 1;
            padding: 0;
        }

        .footer-logo {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 22px;
            color: var(--white);
            margin-bottom: 15px;
        }

        .footer-logo span {
            color: var(--gold);
        }

        .footer-text {
            line-height: 1.6;
            margin-bottom: 15px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .footer-contact {
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .footer-title {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 15px;
            color: var(--white);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: color 0.3s;
            font-size: 14px;
        }

        .newsletter-form {
            display: flex;
            margin-bottom: 15px;
        }

        .newsletter-input {
            flex: 1;
            padding: 10px 12px;
            border: none;
            border-radius: 30px 0 0 30px;
            outline: none;
            font-size: 14px;
        }

        .newsletter-btn {
            padding: 10px 15px;
            background-color: var(--gold);
            color: var(--black);
            border: none;
            border-radius: 0 30px 30px 0;
            cursor: pointer;
            transition: background-color 0.3s;
            font-size: 14px;
        }

        .social-icons {
            display: flex;
            gap: 10px;
        }

        .social-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: center;
            align-items: center;
            color: var(--white);
            font-size: 16px;
            transition: all 0.3s;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }

        .add-to-cart {
            padding: 8px 12px;
            background-color: var(--black);
            color: var(--white);
            border: none;
            border-radius: 20px;
            font-size: 12px;
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            gap: 4px;
            flex: 1;
            justify-content: center;
        }

        .wishlist-btn {
            background: none;
            border: none;
            color: #ccc;
            font-size: 18px;
            cursor: pointer;
            transition: color 0.3s;
            padding: 5px;
        }

        .popular-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            background-color: var(--gold);
            color: var(--black);
            padding: 3px 6px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            z-index: 10;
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

        /* Mobile Menu */
        .mobile-menu {
            position: fixed;
            top: 70px;
            left: 0;
            width: 100%;
            background: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            z-index: 999;
            display: none;
        }

        .mobile-menu.active {
            display: block;
        }

        .mobile-nav {
            list-style: none;
            padding: 20px;
        }

        .mobile-nav li {
            margin-bottom: 15px;
        }

        .mobile-nav a {
            text-decoration: none;
            color: var(--black);
            font-weight: 500;
            font-size: 16px;
            display: block;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA DESKTOP (768px+) */
        /* ============================================== */
        
        @media (min-width: 768px) {
            /* Header para Tablet/Desktop */
            header {
                padding: 0 40px;
                height: 80px;
            }
            
            .logo {
                font-size: 28px;
            }
            
            /* Menu de navegação DESKTOP */
            .nav-menu {
                display: flex;
                gap: 30px;
                list-style: none;
                margin-left: 40px;
            }
            
            .nav-menu a {
                text-decoration: none;
                color: var(--black);
                font-weight: 500;
                font-size: 16px;
                transition: color 0.3s;
                padding: 5px 0;
                position: relative;
            }
            
            .nav-menu a:hover {
                color: var(--gold);
            }
            
            .nav-menu a::after {
                content: '';
                position: absolute;
                width: 0;
                height: 2px;
                bottom: 0;
                left: 0;
                background-color: var(--gold);
                transition: width 0.3s;
            }
            
            .nav-menu a:hover::after {
                width: 100%;
            }
            
            .mobile-menu-btn {
                display: none;
            }
            
            /* Hero Banner para Desktop */
            .hero-banner {
                height: 500px;
                margin-top: 80px;
            }
            
            .hero-title {
                font-size: 48px;
                margin-bottom: 20px;
            }
            
            .hero-subtitle {
                font-size: 20px;
                max-width: 800px;
                margin-bottom: 40px;
            }
            
            /* Categorias para Desktop */
            .categorias-grid {
                flex-direction: row;
                max-width: 1200px;
                gap: 30px;
            }
            
            .categoria-card {
                flex: 1;
                transition: transform 0.3s ease, box-shadow 0.3s ease;
            }
            
            .categoria-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            }
            
            /* Produtos para Desktop */
            .product-card {
                flex: 0 0 calc(45% - 15px);
                min-width: calc(45% - 15px);
            }
            
            .product-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            }
            
            /* Ajustar espaçamento das seções */
            .section {
                padding: 70px 40px;
            }
            
            /* Footer para Desktop */
            .footer-content {
                flex-direction: row;
                max-width: 1200px;
                margin: 0 auto 50px;
                gap: 50px;
            }
            
            .footer-column {
                padding: 0 15px;
            }
            
            .newsletter-form {
                max-width: 400px;
            }
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA DESKTOP GRANDE (1024px+) */
        /* ============================================== */
        
        @media (min-width: 1024px) {
            /* Layout geral para Desktop */
            body {
                max-width: 1400px;
                margin: 0 auto;
            }
            
            /* Header para Desktop Grande */
            header {
                max-width: 1400px;
                margin: 0 auto;
                left: 50%;
                transform: translateX(-50%);
            }
            
            /* Hero Banner para Desktop Grande */
            .hero-banner {
                height: 600px;
                border-radius: 15px;
                margin: 100px 40px 0;
                width: calc(100% - 80px);
            }
            
            /* Categorias para Desktop Grande */
            .categorias-grid {
                max-width: 1200px;
                margin: 0 auto;
            }
            
            /* Produtos para Desktop Grande - Mostrar 4 por linha */
            .products-carousel {
                flex-wrap: wrap;
                overflow-x: visible;
                justify-content: center;
                gap: 25px;
                max-width: 1200px;
                margin: 0 auto;
            }
            
            .product-card {
                flex: 0 0 calc(23% - 20px);
                min-width: calc(23% - 20px);
                margin-right: 0;
            }
            
            /* Esconder controles do carousel no desktop */
            .carousel-controls {
                display: none;
            }
            
            /* Ajustar seções */
            .section {
                padding: 80px 40px;
                max-width: 1400px;
                margin: 0 auto;
            }
            
            /* Footer para Desktop Grande */
            footer {
                max-width: 1400px;
                margin: 0 auto;
                border-radius: 20px 20px 0 0;
                margin-top: 50px;
            }
            
            .footer-content {
                max-width: 1200px;
            }
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA DESKTOP MUITO GRANDE (1200px+) */
        /* ============================================== */
        
        @media (min-width: 1200px) {
            .hero-title {
                font-size: 56px;
            }
            
            .hero-subtitle {
                font-size: 22px;
            }
            
            .section-title {
                font-size: 32px;
                margin-bottom: 50px;
            }
            
            .product-name {
                font-size: 18px;
            }
            
            .product-price {
                font-size: 20px;
            }
        }

        /* ============================================== */
        /* ANIMAÇÕES E EFECTOS PARA DESKTOP */
        /* ============================================== */
        
        @media (min-width: 768px) {
            /* Efeito parallax no hero banner apenas para desktop */
            .hero-banner {
                background-attachment: fixed;
            }
            
            /* Animações suaves */
            .btn-primary:hover {
                background-color: var(--gold);
                color: var(--black);
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }
            
            .add-to-cart:hover {
                background-color: var(--gold);
                color: var(--black);
            }
            
            .wishlist-btn:hover {
                color: var(--gold);
            }
            
            .social-icon:hover {
                background-color: var(--gold);
                color: var(--black);
                transform: translateY(-3px);
            }
            
            .carousel-btn:hover {
                background-color: var(--gold);
                border-color: var(--gold);
                color: var(--white);
            }
            
            /* Efeito de loading para imagens */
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
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <button class="mobile-menu-btn">
            <i class="ri-menu-line"></i>
        </button>
        
        <a href="index.php" class="logo">Dreams<span>.</span></a>
        
        <!-- Menu de navegação DESKTOP -->
        <nav class="nav-menu">
            <a href="colecao_f.php">Mulher</a>
            <a href="colecao_m.php">Homem</a>
            <a href="novidades.php">Novidades</a>
            <a href="sobre_nos.php">Sobre</a>
            <a href="contacto.php">Contacto</a>
        </nav>
        
        <div class="icons">
            <?php if (isset($_SESSION['cliente_id'])): ?>
                <a href="edit_perfil.php" class="icon-btn">
                    <i class="ri-user-line"></i>
                </a>
            <?php else: ?>
                <a href="login.php" class="icon-btn">
                    <i class="ri-user-line"></i>
                </a>
            <?php endif; ?>
            
            <a href="carrinho.php" class="icon-btn">
                <i class="ri-shopping-cart-line"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobileMenu">
        <ul class="mobile-nav">
            <li><a href="colecao_f.php">Mulher</a></li>
            <li><a href="colecao_m.php">Homem</a></li>
            <li><a href="novidades.php">Novidades</a></li>
            <li><a href="sobre.php">Sobre</a></li>
            <li><a href="contacto.php">Contacto</a></li>
            <?php if (isset($_SESSION['cliente_id'])): ?>
                <li><a href="edit_perfil.php">Meu Perfil</a></li>
                <li><a href="logout.php">Sair</a></li>
            <?php else: ?>
                <li><a href="login.php">Entrar</a></li>
                <li><a href="carrinho.php">Carrinho</a></li>
            <?php endif; ?>
        </ul>
    </div>

    <!-- Mensagens -->
    <?php mostrarMensagem(); ?>

    <!-- Main Content -->
    <main>
        <!-- Hero Banner -->
        <section class="hero-banner">
            <h1 class="hero-title">Descubra sua essência</h1>
            <p class="hero-subtitle">Acessórios exclusivos que expressam sua personalidade e elevam seu estilo para qualquer ocasião</p>
            <a href="novidades.php"><button class="btn-primary">Ver coleção</button></a>
        </section>

        <!-- Categorias Section -->
        <section class="section categorias-section">
            <h2 class="section-title">Explore por Categoria</h2>
            
            <div class="categorias-grid">
                <!-- Categoria Mulher -->
                <div class="categoria-card" onclick="window.location.href='colecao_f.php'">
                    <div class="categoria-image" style="background-image: url('images/colar_f.jpg')">
                        <div class="categoria-overlay">
                            <h3 class="categoria-title">Mulher</h3>
                            <p class="categoria-subtitle">Mais Produtos</p>
                            <p class="categoria-source">Source: Dreams</p>
                        </div>
                    </div>
                </div>

                <!-- Categoria Homem -->
                <div class="categoria-card" onclick="window.location.href='colecao_m.php'">
                    <div class="categoria-image" style="background-image: url('images/foto_relo.jpg')">
                        <div class="categoria-overlay">
                            <h3 class="categoria-title">Homem</h3>
                            <p class="categoria-subtitle">Mais Produtos</p>
                            <p class="categoria-source">Source: Dreams</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Artigos Mais Famosos Section -->
        <section class="section artigos-famosos">
            <h2 class="section-title">Artigos Mais Famosos</h2>
            
            <div class="products-carousel" id="famososCarousel">
                <?php foreach ($produtos_populares as $produto): 
                    $imagem_exibir = obterImagemProduto($produto);
                ?>
                <div class="product-card">
                    <?php if ($produto['total_vendas'] > 0): ?>
                    <div class="popular-badge">★ Popular</div>
                    <?php endif; ?>
                    
                    <div class="product-image" style="<?php echo !empty($imagem_exibir) ? 'background-image: url(' . htmlspecialchars($imagem_exibir) . ')' : 'background-color: var(--light-blue);'; ?>" 
                         onclick="window.location.href='produto.php?id=<?php echo $produto['IdProduto']; ?>'">
                        <?php if (empty($imagem_exibir)): ?>
                        <div class="no-image">
                            <i class="ri-image-line"></i>
                            <span>Sem imagem</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h3>
                        <p class="product-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</p>
                        <div class="product-actions">
                            <form method="POST" action="../ajax/adicionar_carrinho.php" style="display: inline; flex: 1;">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['IdProduto']; ?>">
                                <input type="hidden" name="quantidade" value="1">
                                <input type="hidden" name="current_url" value="<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">
                                <button type="submit" class="add-to-cart">
                                    <i class="ri-shopping-cart-line"></i> Adicionar
                                </button>
                            </form>
                            
                            <form method="POST" action="../ajax/adicionar_desejo.php" style="display: inline;">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['IdProduto']; ?>">
                                <input type="hidden" name="current_url" value="<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">
                                <button type="submit" class="wishlist-btn">
                                    <i class="ri-heart-line"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="carousel-controls">
                <button class="carousel-btn" onclick="prevFamosos()">
                    <i class="ri-arrow-left-s-line"></i>
                </button>
                <button class="carousel-btn" onclick="nextFamosos()">
                    <i class="ri-arrow-right-s-line"></i>
                </button>
            </div>
        </section>

        <!-- Novidades Section -->
        <section class="section new-arrivals">
            <h2 class="section-title">Novidades</h2>
            
            <div class="products-carousel" id="novidadesCarousel">
                <?php foreach ($produtos as $produto): 
                    $imagem_exibir = obterImagemProduto($produto);
                ?>
                <div class="product-card">
                    <div class="product-image" style="<?php echo !empty($imagem_exibir) ? 'background-image: url(' . htmlspecialchars($imagem_exibir) . ')' : 'background-color: var(--light-blue);'; ?>" 
                         onclick="window.location.href='produto.php?id=<?php echo $produto['IdProduto']; ?>'">
                        <?php if (empty($imagem_exibir)): ?>
                        <div class="no-image">
                            <i class="ri-image-line"></i>
                            <span>Sem imagem</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($produto['NomeProduto']); ?></h3>
                        <p class="product-price"><?php echo number_format($produto['Preco'], 2, ',', ' '); ?> €</p>
                        <div class="product-actions">
                            <form method="POST" action="../ajax/adicionar_carrinho.php" style="display: inline; flex: 1;">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['IdProduto']; ?>">
                                <input type="hidden" name="quantidade" value="1">
                                <input type="hidden" name="current_url" value="<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">
                                <button type="submit" class="add-to-cart">
                                    <i class="ri-shopping-cart-line"></i> Adicionar
                                </button>
                            </form>
                            
                            <form method="POST" action="../ajax/adicionar_desejo.php" style="display: inline;">
                                <input type="hidden" name="produto_id" value="<?php echo $produto['IdProduto']; ?>">
                                <input type="hidden" name="current_url" value="<?php echo urlencode($_SERVER['REQUEST_URI']); ?>">
                                <button type="submit" class="wishlist-btn">
                                    <i class="ri-heart-line"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="carousel-controls">
                <button class="carousel-btn" onclick="prevNovidades()">
                    <i class="ri-arrow-left-s-line"></i>
                </button>
                <button class="carousel-btn" onclick="nextNovidades()">
                    <i class="ri-arrow-right-s-line"></i>
                </button>
            </div>
        </section>
    </main>

    <!-- Footer -->
   <?php include '../includes/footer.php'; ?>

    <script>
    // Configuração do carousel para mobile
    const scrollAmount = 300;

    function prevFamosos() {
        const carousel = document.getElementById('famososCarousel');
        carousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
    }

    function nextFamosos() {
        const carousel = document.getElementById('famososCarousel');
        carousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
    }

    function prevNovidades() {
        const carousel = document.getElementById('novidadesCarousel');
        carousel.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
    }

    function nextNovidades() {
        const carousel = document.getElementById('novidadesCarousel');
        carousel.scrollBy({ left: scrollAmount, behavior: 'smooth' });
    }

    // Mobile Menu Toggle
    document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
        const mobileMenu = document.getElementById('mobileMenu');
        mobileMenu.classList.toggle('active');
    });

    // Fechar menu ao clicar fora
    document.addEventListener('click', function(event) {
        const mobileMenu = document.getElementById('mobileMenu');
        const menuBtn = document.querySelector('.mobile-menu-btn');
        
        if (!mobileMenu.contains(event.target) && !menuBtn.contains(event.target)) {
            mobileMenu.classList.remove('active');
        }
    });

    // Prevenir que o clique nos forms propague para o card
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.add-to-cart, .wishlist-btn').forEach(button => {
            button.addEventListener('click', function(event) {
                event.stopPropagation();
            });
        });
        
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(event) {
                event.stopPropagation();
            });
        });

        // Auto-remover mensagens após 5 segundos
        setTimeout(() => {
            const mensagens = document.querySelectorAll('.mensagem-flutuante');
            mensagens.forEach(msg => {
                msg.style.animation = 'slideInRight 0.3s ease-out reverse';
                setTimeout(() => msg.remove(), 300);
            });
        }, 5000);
        
        // Ajustar comportamento do carousel para desktop
        function adjustCarouselForDesktop() {
            const famososCarousel = document.getElementById('famososCarousel');
            const novidadesCarousel = document.getElementById('novidadesCarousel');
            
            if (window.innerWidth >= 1024) {
                // Para desktop, desativar scroll horizontal
                famososCarousel.style.overflowX = 'visible';
                novidadesCarousel.style.overflowX = 'visible';
                
                // Mostrar todos os produtos
                famososCarousel.style.flexWrap = 'wrap';
                novidadesCarousel.style.flexWrap = 'wrap';
                
                // Esconder controles
                document.querySelectorAll('.carousel-controls').forEach(control => {
                    control.style.display = 'none';
                });
            } else {
                // Para mobile, ativar scroll horizontal
                famososCarousel.style.overflowX = 'auto';
                novidadesCarousel.style.overflowX = 'auto';
                
                // Mostrar produtos em linha
                famososCarousel.style.flexWrap = 'nowrap';
                novidadesCarousel.style.flexWrap = 'nowrap';
                
                // Mostrar controles
                document.querySelectorAll('.carousel-controls').forEach(control => {
                    control.style.display = 'flex';
                });
            }
        }
        
        // Executar ao carregar e ao redimensionar
        adjustCarouselForDesktop();
        window.addEventListener('resize', adjustCarouselForDesktop);
    });
    </script>
</body>
</html>