<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/autologin.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../admin/admin_functions.php';

// Session already initialized by including page via initSecureSession()

// Contar itens no carrinho
$cartCount = 0;
if (isset($_SESSION['cliente_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM carrinho WHERE cliente_id = ?");
    $stmt->execute([$_SESSION['cliente_id']]);
    $cartCount = $stmt->fetchColumn();
} elseif (isset($_SESSION['carrinho'])) {
    $cartCount = count($_SESSION['carrinho']);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dreams - Loja Online</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <?php if(file_exists('style_menssagens.php')) include 'style_menssagens.php'; ?>
    
    <style>
        /* Fontes */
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'MiSans', sans-serif;
        }

        body {
            width: 100%;
            margin: 0 auto;
            background-color: var(--white);
            color: var(--black);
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
        }
    </style>
</head>
<body>

<!-- Header -->
<header>
    <button class="mobile-menu-btn">
        <i class="ri-menu-line"></i>
    </button>

    <a href="../public/index.php" class="logo">Dreams<span>.</span></a>

    <!-- Menu de navegação DESKTOP -->
    <nav class="nav-menu">
        <a href="../public/colecao_f.php">Mulher</a>
        <a href="../public/colecao_m.php">Homem</a>
        <a href="../public/novidades.php">Novidades</a>
        <a href="../public/sobre_nos.php">Sobre</a>
        <a href="../public/contacto.php">Contacto</a>
    </nav>
    <div class="icons">
    <!-- Botão Admin APENAS para administradores logados -->
    <?php if (isAdmin()): ?>
    <a href="../admin/backoffice.php">
        <button class="icon-btn" title="Painel Administrativo">
            <i class="ri-dashboard-line"></i>
        </button>
    </a>
    <a href="../admin/logout_admin.php">
        <button class="icon-btn" title="Sair da conta admin" style="color: #dc3545;">
            <i class="ri-logout-box-line"></i>
        </button>
    </a>
    <?php endif; ?>
    
    <a href="../public/edit_perfil.php"><button class="icon-btn"><i class="ri-user-line"></i></button></a>
    <a href="../public/desejos.php"><button class="icon-btn"><i class="ri-heart-line"></i></button></a>
    <a href="../public/carrinho.php">
        <button class="icon-btn">
            <i class="ri-shopping-bag-line"></i>
            <?php if ($cartCount > 0): ?>
                <span class="cart-count"><?php echo $cartCount; ?></span>
            <?php endif; ?>
        </button>
    </a>
</div>
</header>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
    <ul class="mobile-nav">
        <li><a href="../public/colecao_f.php">Mulher</a></li>
        <li><a href="../public/colecao_m.php">Homem</a></li>
        <li><a href="../public/novidades.php">Novidades</a></li>
        <li><a href="../public/sobre_nos.php">Sobre</a></li>
        <li><a href="../public/contacto.php">Contacto</a></li>
        <?php if (isset($_SESSION['cliente_id'])): ?>
            <li><a href="../public/edit_perfil.php">Meu Perfil</a></li>
            <li><a href="../public/logout.php">Sair</a></li>
        <?php else: ?>
            <li><a href="../public/login.php">Entrar</a></li>
            <li><a href="../public/carrinho.php">Carrinho</a></li>
        <?php endif; ?>
    </ul>
</div>

<!-- Container para Notificações -->

<!-- Container para Notificações -->
<div class="dreams-notifications" id="notifications-container">
    <?php
    // Mostrar notificações da sessão
    if (isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        
        // 🔥 VERSÃO SIMPLES E SEGURA
        $icon = 'ℹ️'; // Padrão
        if ($notification['type'] === 'success') {
            $icon = '✅';
        } elseif ($notification['type'] === 'error') {
            $icon = '❌';
        } elseif ($notification['type'] === 'warning') {
            $icon = '⚠️';
        }
        
        echo "
        <div class='dreams-notification dreams-notification-show dreams-notification-{$notification['type']}'>
            <div class='dreams-notification-icon'>
                {$icon}
            </div>
            <div class='dreams-notification-content'>
                <p>{$notification['message']}</p>
            </div>
            <button class='dreams-notification-close' onclick=\"this.parentElement.remove()\">
                <i class='ri-close-line'></i>
            </button>
        </div>
        ";
        unset($_SESSION['notification']);
    }
    ?>
</div>

<script>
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
</script>

<main>
