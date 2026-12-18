<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';

initSecureSession();
addSecurityHeaders();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Nós | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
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

        /* Main Content */
        main {
            margin-top: 70px;
        }

        /* Hero Banner - MOBILE FIRST */
        .hero-banner {
            background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)),
                        url('https://assets-persist.lovart.ai/agent_images/d68050a6-1e72-4e5a-96df-4347f094d132.jpg') center/cover no-repeat;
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

        .hero-content {
            color: var(--white);
        }

        .hero-title {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 32px;
            margin-bottom: 15px;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.5);
        }

        .hero-subtitle {
            font-size: 16px;
            max-width: 100%;
            margin-bottom: 0;
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.5);
            line-height: 1.4;
        }

        /* About Section */
        .about-section {
            padding: 50px 20px;
        }

        .about-content {
            display: flex;
            flex-direction: column;
            gap: 30px;
            align-items: center;
            margin-bottom: 50px;
        }

        .about-image {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            height: 300px;
        }

        .about-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .about-text h2 {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            margin-bottom: 20px;
            color: var(--black);
            text-align: center;
        }

        .about-text p {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 15px;
            color: var(--brown);
            text-align: justify;
        }

        /* Values Section */
        .values-section {
            background-color: var(--beige);
            padding: 50px 20px;
            border-radius: 15px;
            margin-bottom: 50px;
        }

        .section-title {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            text-align: center;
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

        .values-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 20px;
        }

        .value-card {
            background-color: var(--white);
            padding: 25px 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .value-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .value-icon {
            width: 60px;
            height: 60px;
            background-color: var(--light-blue);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .value-icon i {
            font-size: 24px;
            color: var(--black);
        }

        .value-card h3 {
            font-family: 'MiSans', sans-serif;
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 15px;
            color: var(--black);
        }

        .value-card p {
            font-size: 14px;
            line-height: 1.6;
            color: var(--brown);
        }

        /* Footer Styles */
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

        .footer-section h4 {
            font-family: 'MiSans', sans-serif;
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 15px;
            color: var(--gold);
        }

        .footer-section p {
            margin-bottom: 15px;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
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

        .footer-links a:hover {
            color: var(--gold);
        }

        .newsletter-form {
            display: flex;
            margin-top: 15px;
        }

        .newsletter-form input {
            flex-grow: 1;
            padding: 10px 12px;
            border: none;
            border-radius: 30px 0 0 30px;
            outline: none;
            font-size: 14px;
        }

        .newsletter-form button {
            background-color: var(--gold);
            color: var(--black);
            border: none;
            padding: 10px 15px;
            border-radius: 0 30px 30px 0;
            cursor: pointer;
            transition: background-color 0.3s;
            font-size: 14px;
        }

        .newsletter-form button:hover {
            background-color: #c19b2e;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
        }

        .social-links {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .social-links a {
            color: var(--white);
            font-size: 16px;
            transition: all 0.3s;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .social-links a:hover {
            background-color: var(--gold);
            color: var(--black);
            transform: translateY(-3px);
        }

        /* ============================================== */
        /* MEDIA QUERIES PARA TABLET (768px+) */
        /* ============================================== */

        @media (min-width: 768px) {
            /* Hero Banner para Tablet */
            .hero-banner {
                height: 500px;
            }

            .hero-title {
                font-size: 48px;
                margin-bottom: 20px;
            }

            .hero-subtitle {
                font-size: 20px;
                max-width: 800px;
                margin-bottom: 0;
            }

            /* About Section para Tablet */
            .about-section {
                padding: 70px 40px;
            }

            .about-content {
                flex-direction: row;
                gap: 60px;
                max-width: 1200px;
                margin: 0 auto;
            }

            .about-image {
                max-width: 500px;
                height: 400px;
            }

            .about-text h2 {
                font-size: 32px;
                text-align: left;
            }

            .about-text p {
                text-align: left;
            }

            /* Values Section para Tablet */
            .values-section {
                padding: 70px 40px;
                max-width: 1200px;
                margin: 0 auto;
            }

            .section-title {
                font-size: 32px;
                margin-bottom: 50px;
            }

            .values-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 30px;
            }

            /* Footer para Tablet */
            .footer-content {
                flex-direction: row;
                max-width: 1200px;
                margin: 0 auto 50px;
                gap: 50px;
            }

            .footer-section {
                flex: 1;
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

            /* Hero Banner para Desktop */
            .hero-banner {
                height: 600px;
                border-radius: 15px;
                margin: 100px 40px 0;
                width: calc(100% - 80px);
                background-attachment: fixed;
            }

            /* About Section para Desktop */
            .about-section {
                padding: 80px 40px;
                max-width: 1400px;
                margin: 0 auto;
            }

            .about-content {
                max-width: 1200px;
            }

            /* Values Section para Desktop */
            .values-section {
                padding: 80px 40px;
                max-width: 1400px;
                margin: 0 auto;
            }

            /* Footer para Desktop */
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
        /* MEDIA QUERIES PARA DESKTOP GRANDE (1200px+) */
        /* ============================================== */

        @media (min-width: 1200px) {
            .hero-title {
                font-size: 56px;
            }

            .hero-subtitle {
                font-size: 22px;
            }

            .about-text h2 {
                font-size: 36px;
            }

            .section-title {
                font-size: 36px;
            }

            .value-card h3 {
                font-size: 20px;
            }

            .value-card p {
                font-size: 16px;
            }
        }

        /* ============================================== */
        /* ANIMAÇÕES E EFECTOS PARA DESKTOP */
        /* ============================================== */

        @media (min-width: 768px) {
            .newsletter-form button:hover {
                background-color: var(--gold);
                color: var(--black);
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>

    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="hero-content">
            <h1 class="hero-title">Sobre Nós</h1>
            <p class="hero-subtitle">Conheça a história por trás da Dreams e nossa paixão por acessórios únicos</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-section">
        <div class="about-content">
            <div class="about-image">
                <img src="https://assets-persist.lovart.ai/agent_images/bcc4a211-5944-4ce3-aa9c-8ec90fa66708.jpg" alt="Nossa história">
            </div>
            <div class="about-text">
                <h2>Nossa História</h2>
                <p>Tudo começou com um sonho — daqueles que nascem do coração e crescem com a vontade de não desistir.</p>

                <p>O Dreams nasceu da paixão, da coragem e da fé de duas pessoas que acreditaram que tudo é possível quando se luta com amor.</p>

                <p>A ideia começou simples, mas o que lhe deu força foi algo maior: acreditar.<br>
                Acreditar quando ninguém mais acreditava.<br>
                Continuar quando o caminho parecia difícil.<br>
                E, acima de tudo, nunca deixar de sonhar.</p>

                <p>As experiências do Tiago ensinaram-nos que o impossível é apenas aquilo que ainda não tentámos com todas as forças.<br>
                A determinação do Tiago inspirou-nos a transformar o medo em motivação e o sonho em realidade.</p>

                <p>Hoje, o Dreams é mais do que uma loja, é um símbolo de amor, coragem e persistência.<br>
                Cada detalhe, cada criação, carrega a fé de quem acredita que os sonhos não têm limites.<br>
                É a prova de que quando duas pessoas acreditam juntas, nenhum sonho é grande demais.</p>

                <p>✦ Dreams — porque o amor também constrói sonhos.</p>
            </div>
        </div>
    </section>

    <!-- Values Section -->
    <section class="values-section">
        <h2 class="section-title">Nossos Valores</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">
                    <i class="ri-star-line"></i>
                </div>
                <h3>Missão</h3>
                <p><p>Mais do que um site, somos uma comunidade onde a paixão e dedicação se sentem em cada detalhe. Valorizamos a autenticidade, o trabalho com propósito e a magia de transformar ideias em realidade. Queremos inspirar cada pessoa a conquistar os seus sonhos, passo a passo, com coragem e fé!</p></p>
            </div>
            <div class="value-card">
                <div class="value-icon">
                    <i class="ri-heart-line"></i>
                </div>
                <h3>Visão</h3>
                <p>Ser reconhecida como uma marca referência em acessórios e produtos delicados, levando beleza e qualidade para pessoas em todo  Portugal.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">
                    <i class="ri-leaf-line"></i>
                </div>
                <h3>Valores</h3>
                <p>Qualidade, atenção aos detalhes, transparência, sustentabilidade, respeito à individualidade e compromisso com a satisfação dos nossos clientes.</p>
            </div>
        </div>
    </section>


    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>
</body>
</html>
