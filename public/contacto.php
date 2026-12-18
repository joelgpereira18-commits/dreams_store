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
    <title>Contacto | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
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
            line-height: 1.6;
        }

        /* Main Content */
        main {
            margin-top: 70px;
        }

        /* Hero Banner - MOBILE FIRST */
        .hero-banner {
            background: linear-gradient(rgba(0, 0, 0, 0.2), rgba(0, 0, 0, 0.2)),
                        url('https://images.unsplash.com/photo-1551836026-d5c8c2c4228d?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover no-repeat;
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
            margin-bottom: 50px;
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
            text-shadow: 1px 1px 4px rgba(0, 0, 0, 0.5);
            line-height: 1.4;
        }

        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 40px;
            padding: 0 20px 60px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Contact Form */
        .contact-form {
            background: var(--white);
            padding: 30px 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .contact-form h2 {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            margin-bottom: 30px;
            color: var(--black);
            text-align: center;
            position: relative;
        }

        .contact-form h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background-color: var(--gold);
            margin: 10px auto 0;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--brown);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--beige);
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: var(--white);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--light-blue);
            box-shadow: 0 0 0 3px rgba(208, 230, 255, 0.1);
        }

        .form-group textarea {
            height: 120px;
            resize: vertical;
        }

        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
            margin-top: 2px;
        }

        .submit-btn {
            background: var(--gold);
            color: var(--black);
            border: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .submit-btn:hover {
            background: #c19b2e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .required::after {
            content: '*';
            color: #e74c3c;
            margin-left: 4px;
        }

        /* Contact Info */
        .contact-info {
            flex: 1;
        }

        .info-card {
            background: var(--white);
            padding: 30px 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .info-card h2 {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            margin-bottom: 25px;
            color: var(--black);
            text-align: center;
            position: relative;
        }

        .info-card h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background-color: var(--gold);
            margin: 10px auto 0;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }

        .info-item:hover {
            background: var(--beige);
        }

        .info-item i {
            color: var(--gold);
            font-size: 20px;
            margin-right: 15px;
            margin-top: 2px;
        }

        .info-content h3 {
            font-weight: 500;
            font-size: 16px;
            margin-bottom: 5px;
            color: var(--black);
        }

        .info-content p {
            color: var(--brown);
            font-size: 14px;
        }

        .social-section {
            background: var(--white);
            padding: 30px 20px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .social-section h3 {
            font-weight: 500;
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--black);
        }

        /* FAQ Section */
        .faq-section {
            background: var(--beige);
            padding: 50px 20px;
            margin-top: 40px;
        }

        .faq-section h2 {
            font-family: 'AlimamaShuHeiTi', sans-serif;
            font-size: 24px;
            text-align: center;
            margin-bottom: 40px;
            color: var(--black);
            position: relative;
        }

        .faq-section h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background-color: var(--gold);
            margin: 10px auto 0;
        }

        .accordion {
            max-width: 800px;
            margin: 0 auto;
        }

        .accordion-item {
            background: var(--white);
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .accordion-item:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .accordion-header {
            padding: 20px 25px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            color: var(--black);
            transition: background-color 0.3s ease;
        }

        .accordion-header:hover {
            background: var(--beige);
        }

        .accordion-header i {
            color: var(--gold);
            transition: transform 0.3s ease;
        }

        .accordion-content {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background: var(--white);
        }

        .accordion-content p {
            padding: 0 0 20px 0;
            color: var(--brown);
        }

        .accordion-item.active .accordion-header {
            background: var(--beige);
        }

        .accordion-item.active .accordion-content {
            max-height: 200px;
            padding: 0 25px 20px;
        }

        .accordion-item.active .accordion-header i {
            transform: rotate(180deg);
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
            font-weight: 500;
            font-size: 18px;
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
            }

            /* Main Content para Tablet */
            .main-content {
                flex-direction: row;
                gap: 40px;
                padding: 0 40px 70px;
                max-width: 1200px;
            }

            /* Contact Form para Tablet */
            .contact-form {
                padding: 40px;
            }

            .contact-form h2 {
                font-size: 28px;
                text-align: left;
            }

            .contact-form h2::after {
                margin: 10px 0 0;
            }

            /* Contact Info para Tablet */
            .info-card {
                padding: 30px;
            }

            .info-card h2 {
                font-size: 28px;
                text-align: left;
            }

            .info-card h2::after {
                margin: 10px 0 0;
            }

            /* FAQ Section para Tablet */
            .faq-section {
                padding: 70px 40px;
            }

            .faq-section h2 {
                font-size: 32px;
                margin-bottom: 50px;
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

            /* Main Content para Desktop */
            .main-content {
                padding: 0 40px 80px;
                max-width: 1400px;
            }

            /* FAQ Section para Desktop */
            .faq-section {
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

            .contact-form h2 {
                font-size: 32px;
            }

            .info-card h2 {
                font-size: 32px;
            }

            .faq-section h2 {
                font-size: 36px;
            }

            .info-content h3 {
                font-size: 18px;
            }

            .info-content p {
                font-size: 16px;
            }
        }

        /* ============================================== */
        /* ANIMAÇÕES E EFECTOS PARA DESKTOP */
        /* ============================================== */

        @media (min-width: 768px) {
            .submit-btn:hover {
                background: var(--gold);
                color: var(--black);
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            }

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

<!-- Mostrar mensagens de sucesso/erro -->
<?php if (isset($_SESSION['mensagem_contacto'])): ?>
    <script>
        <?php if ($_SESSION['mensagem_contacto']['tipo'] === 'success'): ?>
            showCustomMessage('<?php echo $_SESSION['mensagem_contacto']['texto']; ?>', 'success');
        <?php else: ?>
            showCustomMessage('<?php echo $_SESSION['mensagem_contacto']['texto']; ?>', 'error');
        <?php endif; ?>
    </script>
    <?php unset($_SESSION['mensagem_contacto']); ?>
<?php endif; ?>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Contact Form -->
        <div class="contact-form">
            <h2>Envie a sua mensagem</h2>
<form id="contactForm" method="POST" action="../ajax/enviar_mensagem.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <div class="form-group">
                    <label for="nome" class="required">Nome Completo</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite o seu nome completo" required>
                </div>

                <div class="form-group">
                    <label for="email" class="required">E-mail</label>
                    <input type="email" id="email" name="email" placeholder="Digite o seu e-mail" required>
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone (opcional)</label>
                    <input type="tel" id="telefone" name="telefone" placeholder="+351 XXX XXX XXX">
                </div>

                <div class="form-group">
                    <label for="assunto" class="required">Assunto</label>
                    <select id="assunto" name="assunto" required>
                        <option value="" disabled selected>Selecione o assunto</option>
                        <option value="duvida">Dúvida</option>
                        <option value="sugestao">Sugestão</option>
                        <option value="reclamacao">Reclamação</option>
                        <option value="outros">Outros</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="mensagem" class="required">Mensagem</label>
                    <textarea id="mensagem" name="mensagem" placeholder="Digite a sua mensagem aqui..." required></textarea>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="newsletter" name="newsletter">
                        <label for="newsletter">Desejo receber novidades, promoções e ofertas exclusivas da Dreams.</label>
                    </div>
                </div>

                <button type="submit" class="submit-btn">Enviar Mensagem</button>
            </form>
        </div>

        <!-- Contact Info  geraldreams0313@gmail.com -->
        <div class="contact-info">
            <div class="info-card">
                <h2>Os Nossos Canais</h2>



                <div class="info-item">
                    <i class="ri-mail-line"></i>
                    <div class="info-content">
                        <h3>E-mail</h3>
                        <p>geraldreams0312@gmail.com</p>
                    </div>
                </div>




            </div>


        </div>
    </div>

    <!-- FAQ Section -->
    <div class="faq-section">
        <h2>Perguntas Frequentes</h2>
        <div class="accordion">
            <div class="accordion-item">
                <div class="accordion-header">
                    Qual o prazo de entrega dos produtos?
                    <i class="ri-arrow-down-s-line"></i>
                </div>
                <div class="accordion-content">
                    <p>O prazo de entrega varia de acordo com a sua localização. Após a confirmação do pagamento, o prazo médio é de 3-7 dias úteis para Portugal Continental e 4-5 dias úteis para as Ilhas.</p>
                </div>
            </div>

            <div class="accordion-item">
                <div class="accordion-header">
                    Como posso rastrear o meu pedido?
                    <i class="ri-arrow-down-s-line"></i>
                </div>
                <div class="accordion-content">
                    <p>Receberá um e-mail com o código de rastreamento assim que o seu pedido for despachado. Com esse código, poderá acompanhar a entrega através do site do transportador.</p>
                </div>
            </div>

            <div class="accordion-item">
                <div class="accordion-header">
                    Como funciona a política de trocas e devoluções?
                    <i class="ri-arrow-down-s-line"></i>
                </div>
                <div class="accordion-content">
                    <p>Tem até 30 dias após o recebimento do produto para solicitar a devolução por motivos de defeito. Os produtos devem conter fotos ou videos em perfeito estado para determinar o defeito de fabrica, e deve ser enviado com etiquetas e embalagem original.</p>
                </div>
            </div>

            <div class="accordion-item">
                <div class="accordion-header">
                    Quais são as formas de pagamento aceites?
                    <i class="ri-arrow-down-s-line"></i>
                </div>
                <div class="accordion-content">
                    <p>Por enquanto aceitamos apenas cartão de credito .</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script>
        // Accordion functionality
        document.querySelectorAll('.accordion-header').forEach(button => {
            button.addEventListener('click', () => {
                const accordionItem = button.parentElement;
                accordionItem.classList.toggle('active');
            });
        });


    </script>
</body>
</html>
