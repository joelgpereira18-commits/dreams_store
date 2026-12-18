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
    <title>Perguntas Frequentes | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        @font-face {
            font-family: 'AlibabaSans-Regular';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlibabaSans-Regular.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlibabaSans-Medium';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/AlibabaSans-Medium.otf') format('opentype');
            font-weight: 500;
            font-style: normal;
        }
        
        @font-face {
            font-family: 'AlibabaSans-Bold';
            src: url('https://assets-persist.lovart.ai/agent-static-assets/Alibaba-PuHuiTi-Bold.otf') format('opentype');
            font-weight: bold;
            font-style: normal;
        }

        :root {
            --color-primary: #a3c1e0;
            --color-secondary: #c8b6e2;
            --color-neutral-light: #ffffff;
            --color-neutral-medium: #f5f0e8;
            --color-neutral-dark: #4a3c30;
            --color-black: #222222;
            --color-accent: #d4af37;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
            --radius-sm: 4px;
            --radius-md: 8px;
            --radius-lg: 16px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'AlibabaSans-Regular', sans-serif;
            color: var(--color-black);
            background-color: var(--color-neutral-light);
            width: 1440px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Header Styles */
        header {
            background-color: var(--color-neutral-light);
            box-shadow: var(--shadow-sm);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            width: 100%;
        }

        .logo {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 32px;
            color: var(--color-black);
            text-decoration: none;
            letter-spacing: 1px;
        }

        .logo span {
            color: var(--color-accent);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        nav a {
            text-decoration: none;
            color: var(--color-black);
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            transition: color 0.3s;
            position: relative;
            padding: 5px 0;
        }

        nav a:hover {
            color: var(--color-accent);
        }

        nav a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: var(--color-accent);
            transition: width 0.3s;
        }

        nav a:hover::after {
            width: 100%;
        }

        .header-icons {
            display: flex;
            gap: 20px;
        }

        .header-icons a {
            color: var(--color-black);
            font-size: 22px;
            transition: color 0.3s;
            text-decoration: none;
        }

        .header-icons a:hover {
            color: var(--color-accent);
            text-decoration: none;
        }

        /* Hero Banner */
        .hero-banner {
            background: linear-gradient(rgba(139, 69, 19, 0.85), rgba(160, 82, 45, 0.90)), 
                        url('https://images.unsplash.com/photo-1441986300917-64674bd600d8?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;
            height: 300px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 50px;
            position: relative;
        }

        .hero-content {
            text-align: center;
            color: var(--color-neutral-light);
        }

        .hero-title {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 42px;
            margin-bottom: 15px;
            letter-spacing: 2px;
            text-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .hero-subtitle {
            font-size: 18px;
            text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.5;
        }

        /* Content Section */
        .content-section {
            padding: 0 40px 80px;
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Search Bar */
        .search-section {
            margin-bottom: 50px;
            text-align: center;
        }

        .search-box {
            position: relative;
            max-width: 500px;
            margin: 0 auto;
        }

        .search-box input {
            width: 100%;
            padding: 15px 50px 15px 20px;
            border: 2px solid var(--color-primary);
            border-radius: var(--radius-lg);
            font-size: 16px;
            background: var(--color-neutral-light);
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--color-accent);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }

        .search-box i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-neutral-dark);
            font-size: 20px;
        }

        /* Categories */
        .categories-section {
            margin-bottom: 40px;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .category-card {
            background: var(--color-neutral-light);
            padding: 20px;
            border-radius: var(--radius-md);
            text-align: center;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-sm);
        }

        .category-card:hover, .category-card.active {
            border-color: var(--color-accent);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .category-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--color-primary), var(--color-secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }

        .category-icon i {
            font-size: 20px;
            color: var(--color-neutral-light);
        }

        .category-card h3 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 14px;
            color: var(--color-black);
        }

        /* FAQ Sections */
        .faq-section {
            margin-bottom: 50px;
        }

        .section-title {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 28px;
            margin-bottom: 25px;
            color: var(--color-black);
            padding-bottom: 10px;
            border-bottom: 3px solid var(--color-accent);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title::before {
            font-size: 20px;
        }

        .faq-category .section-title::before {
            content: '❓';
        }

        .faq-grid {
            display: grid;
            gap: 15px;
        }

        .faq-item {
            background: var(--color-neutral-light);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            border: 1px solid #e8e4dc;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .faq-item:hover {
            box-shadow: var(--shadow-md);
        }

        .faq-question {
            padding: 20px 60px 20px 25px;
            cursor: pointer;
            position: relative;
            background: var(--color-neutral-light);
            border: none;
            width: 100%;
            text-align: left;
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            color: var(--color-black);
            transition: background-color 0.3s ease;
        }

        .faq-question:hover {
            background: var(--color-neutral-medium);
        }

        .faq-question::after {
            content: '\ea4e';
            font-family: 'remixicon';
            position: absolute;
            right: 25px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: var(--color-accent);
            transition: transform 0.3s ease;
        }

        .faq-item.active .faq-question::after {
            transform: translateY(-50%) rotate(180deg);
        }

        .faq-answer {
            padding: 0 25px;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
            background: var(--color-neutral-medium);
            border-top: 1px solid transparent;
        }

        .faq-item.active .faq-answer {
            padding: 20px 25px;
            max-height: 500px;
            border-top-color: #e8e4dc;
        }

        .faq-answer p {
            margin-bottom: 15px;
            color: var(--color-neutral-dark);
        }

        .faq-answer p:last-child {
            margin-bottom: 0;
        }

        .faq-answer ul, .faq-answer ol {
            margin: 15px 0 15px 25px;
        }

        .faq-answer li {
            margin-bottom: 8px;
            color: var(--color-neutral-dark);
            position: relative;
        }

        .faq-answer li::before {
            content: '•';
            color: var(--color-accent);
            font-weight: bold;
            position: absolute;
            left: -15px;
        }

        /* Contact CTA */
        .contact-cta {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            padding: 40px;
            border-radius: var(--radius-lg);
            text-align: center;
            color: var(--color-neutral-light);
            margin-top: 60px;
            box-shadow: var(--shadow-md);
        }

        .contact-cta h3 {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .contact-cta p {
            margin-bottom: 25px;
            opacity: 0.9;
        }

        .cta-button {
            background: var(--color-neutral-light);
            color: var(--color-primary);
            border: none;
            padding: 12px 30px;
            border-radius: var(--radius-lg);
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .cta-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 255, 255, 0.2);
        }

        /* Back to Top */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--color-accent);
            color: var(--color-neutral-light);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .back-to-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.4);
        }

        /* Footer Styles */
        footer {
            background-color: var(--color-neutral-dark);
            color: var(--color-neutral-light);
            padding: 60px 40px;
            margin-top: 60px;
        }

        .footer-content {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 40px;
        }

        .footer-section h4 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 20px;
            margin-bottom: 20px;
            color: var(--color-accent);
        }

        .footer-section p {
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            color: var(--color-neutral-light);
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links a:hover {
            color: var(--color-accent);
        }

        .newsletter-form {
            display: flex;
            margin-top: 15px;
        }

        .newsletter-form input {
            flex-grow: 1;
            padding: 12px;
            border: none;
            border-radius: var(--radius-sm) 0 0 var(--radius-sm);
        }

        .newsletter-form button {
            background-color: var(--color-accent);
            color: var(--color-neutral-light);
            border: none;
            padding: 0 20px;
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .newsletter-form button:hover {
            background-color: #c09c30;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 14px;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-links a {
            color: var(--color-neutral-light);
            font-size: 20px;
            transition: color 0.3s;
        }

        .social-links a:hover {
            color: var(--color-accent);
        }
    </style>
</head>
<body>
    <!-- Header -->
    <?php include '../includes/header.php'; ?>
    
    <!-- Hero Banner -->
    <section class="hero-banner">
        <div class="hero-content">
            <h1 class="hero-title">Perguntas Frequentes</h1>
            <p class="hero-subtitle">Encontre rapidamente respostas para as suas dúvidas mais comuns</p>
        </div>
    </section>
    
    <!-- Content Section -->
    <section class="content-section">
        <!-- Search Section -->
       

        <!-- Categories -->
        <div class="categories-section">
            <div class="categories-grid">
                <div class="category-card active" data-category="all">
                    <div class="category-icon">
                        <i class="ri-question-line"></i>
                    </div>
                    <h3>Todas</h3>
                </div>
                <div class="category-card" data-category="encomendas">
                    <div class="category-icon">
                        <i class="ri-shopping-bag-line"></i>
                    </div>
                    <h3>Encomendas</h3>
                </div>
                <div class="category-card" data-category="entregas">
                    <div class="category-icon">
                        <i class="ri-truck-line"></i>
                    </div>
                    <h3>Entregas</h3>
                </div>
                <div class="category-card" data-category="pagamentos">
                    <div class="category-icon">
                        <i class="ri-bank-card-line"></i>
                    </div>
                    <h3>Pagamentos</h3>
                </div>
                <div class="category-card" data-category="devolucoes">
                    <div class="category-icon">
                        <i class="ri-arrow-left-right-line"></i>
                    </div>
                    <h3>Devoluções</h3>
                </div>
                <div class="category-card" data-category="produtos">
                    <div class="category-icon">
                        <i class="ri-gem-line"></i>
                    </div>
                    <h3>Produtos</h3>
                </div>
                <div class="category-card" data-category="conta">
                    <div class="category-icon">
                        <i class="ri-user-line"></i>
                    </div>
                    <h3>Minha Conta</h3>
                </div>
                <div class="category-card" data-category="outros">
                    <div class="category-icon">
                        <i class="ri-information-line"></i>
                    </div>
                    <h3>Outros</h3>
                </div>
            </div>
        </div>

        <!-- FAQ Content -->
        <div class="faq-content">
            <!-- Encomendas -->
            <div class="faq-section faq-category" data-category="encomendas">
                <h2 class="section-title">📦 Encomendas</h2>
                <div class="faq-grid">
                    <div class="faq-item">
                        <button class="faq-question">Como posso fazer uma encomenda?</button>
                        <div class="faq-answer">
                            <p>Para fazer uma encomenda na Dreams:</p>
                            <ol>
                                <li>Navegue pelos nossos produtos e clique em "Adicionar ao carrinho"</li>
                                <li>Aceda ao seu carrinho de compras no canto superior direito</li>
                                <li>Clique em "Finalizar Compra"</li>
                                <li>Se não tem conta, crie uma e adicione seu metodo de pagamento</li>
                                <li>Preencha os dados de entrega e pagamento</li>
                                <li>Confirme a encomenda</li>
                            </ol>
                            <p>Receberá um email de confirmação imediatamente após a conclusão.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <button class="faq-question">Posso alterar ou cancelar a minha encomenda?</button>
                        <div class="faq-answer">
                            <p>Sim, é possível alterar ou cancelar a sua encomenda dentro de um período limitado:</p>
                            <ul>
                                <li><strong>Até 1 hora após a encomenda:</strong> Pode cancelar gratuitamente</li>
                                <li><strong>Após 1 hora:</strong> Contacte o nosso apoio ao cliente o mais rápido possível</li>
                                <li><strong>Após expedição:</strong> Já não é possível cancelar</li>
                            </ul>
                            <p>Para alterações, contacte-nos através do email <strong>geraldreams0312@gmail.com</strong> ou telefone.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <button class="faq-question">Como posso ver o estado da minha encomenda?</button>
                        <div class="faq-answer">
                            <p>Pode acompanhar o estado da sua encomenda de várias formas:</p>
                            <ul>
                                <li><strong>Na sua área de cliente:</strong> Aceda a "As Minhas Encomendas"</li>
                                <li><strong>Por email:</strong> Enviamos atualizações em cada fase do processo</li>
                                <li><strong>Por telefone:</strong> Contacte o nosso apoio ao cliente</li>
                                <li><strong>Tracking:</strong> Assim que for expedida, recebe um código de seguimento</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Entregas -->
            <div class="faq-section faq-category" data-category="entregas">
                <h2 class="section-title">🚚 Entregas</h2>
                <div class="faq-grid">
                    <div class="faq-item">
                        <button class="faq-question">Quais são os prazos de entrega?</button>
                        <div class="faq-answer">
                            <p>Os nossos prazos de entrega variam conforme a localização:</p>
                            <ul>
                                <li><strong>Portugal Continental:</strong> 2-3 dias úteis</li>
                                <li><strong>Ilhas (Açores e Madeira):</strong> 4-5 dias úteis</li>
                                <li><strong>Espanha:</strong> 3-4 dias úteis</li>
                                <li><strong>Restante Europa:</strong> 5-7 dias úteis</li>
                            </ul>
                            <p><strong>Nota:</strong> Estes prazos são após a expedição, que normalmente ocorre em 24h.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <button class="faq-question">Quais são os custos de envio?</button>
                        <div class="faq-answer">
                            <p>Temos várias opções de envio:</p>
                            <ul>
                                <li><strong>Envio Standard (Grátis):</strong> Para encomendas superiores a €50</li>
                                <li><strong>Envio Standard (Pago):</strong> €4,90 para encomendas abaixo de €50</li>
                                <li><strong>Envio Expresso:</strong> €8,90 (entrega em 24h para Portugal Continental)</li>
                                <li><strong>Envio Internacional:</strong> A partir de €12,90 (conforme destino)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagamentos -->
            <div class="faq-section faq-category" data-category="pagamentos">
                <h2 class="section-title">💳 Pagamentos</h2>
                <div class="faq-grid">
                    <div class="faq-item">
                        <button class="faq-question">Que métodos de pagamento aceitam?</button>
                        <div class="faq-answer">
                            <p>Aceitamos os seguintes métodos de pagamento:</p>
                            <ul>
                                <li><strong>Cartão de Crédito/Débito:</strong> Visa, Mastercard, American Express</li>
                                <li><strong>MB Way:</strong> Pagamento instantâneo e seguro</li>
                                <li><strong>Transferência Bancária:</strong> Para encomendas superiores a €100</li>
                                <li><strong>PayPal:</strong> Disponível para clientes internacionais</li>
                                <li><strong>Débito Direto:</strong> Apenas para clientes recorrentes</li>
                            </ul>
                            <p>Todos os pagamentos são processados de forma segura através de parceiros certificados.</p>
                        </div>
                    </div>

                    <div class="faq-item">
                        <button class="faq-question">Os meus dados de pagamento estão seguros?</button>
                        <div class="faq-answer">
                            <p>Sim, a segurança dos seus dados é a nossa prioridade:</p>
                            <ul>
                                <li><strong>Criptografia SSL:</strong> Todas as transações são encriptadas</li>
                                <li><strong>Certificação PCI DSS:</strong> Cumprimos os mais altos padrões de segurança</li>
                                <li><strong>Dados protegidos:</strong> Não armazenamos dados sensíveis de cartões</li>
                                <li><strong>Autenticação:</strong> Utilizamos 3D Secure para validação adicional</li>
                            </ul>
                            <p>Pode fazer compras connosco com total confiança e segurança.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mais seções podem ser adicionadas aqui -->
        </div>

        <!-- Contact CTA -->
        <div class="contact-cta">
            <h3>Não encontrou o que procurava?</h3>
            <p>A nossa equipa de apoio ao cliente está disponível para ajudar</p>
            <a href="contacto.php" class="cta-button">Contactar Apoio ao Cliente</a>
        </div>
    </section>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top" title="Voltar ao topo">
        <i class="ri-arrow-up-line"></i>
    </a>
    
    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script>
        // FAQ Accordion
        document.querySelectorAll('.faq-question').forEach(button => {
            button.addEventListener('click', () => {
                const faqItem = button.parentElement;
                const isActive = faqItem.classList.contains('active');
                
                // Close all items
                document.querySelectorAll('.faq-item').forEach(item => {
                    item.classList.remove('active');
                });
                
                // Open clicked item if it wasn't active
                if (!isActive) {
                    faqItem.classList.add('active');
                }
            });
        });

        // Category Filtering
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', () => {
                const category = card.getAttribute('data-category');
                
                // Update active category
                document.querySelectorAll('.category-card').forEach(c => {
                    c.classList.remove('active');
                });
                card.classList.add('active');
                
                // Show/hide FAQ sections
                document.querySelectorAll('.faq-section').forEach(section => {
                    if (category === 'all' || section.getAttribute('data-category') === category) {
                        section.style.display = 'block';
                    } else {
                        section.style.display = 'none';
                    }
                });
            });
        });

        // Search Functionality
        const searchInput = document.getElementById('faq-search');
        searchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            
            document.querySelectorAll('.faq-item').forEach(item => {
                const question = item.querySelector('.faq-question').textContent.toLowerCase();
                const answer = item.querySelector('.faq-answer').textContent.toLowerCase();
                
                if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                    item.style.display = 'block';
                    // Open matching items
                    if (searchTerm.length > 2) {
                        item.classList.add('active');
                    }
                } else {
                    item.style.display = 'none';
                }
            });
        });

        // Back to top functionality
        const backToTopButton = document.querySelector('.back-to-top');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTopButton.style.display = 'flex';
            } else {
                backToTopButton.style.display = 'none';
            }
        });

        backToTopButton.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    </script>
</body>
</html>