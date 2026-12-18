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
    <title>Termos e Condições | Dreams</title>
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
            background: linear-gradient(rgba(74, 107, 147, 0.85), rgba(74, 107, 147, 0.90)), 
                        url('https://images.unsplash.com/photo-1560472354-b33ff0c44a43?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2069&q=80') center/cover;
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

        .last-updated {
            text-align: center;
            color: var(--color-neutral-dark);
            margin-bottom: 50px;
            font-size: 14px;
            border-bottom: 1px solid var(--color-neutral-medium);
            padding-bottom: 25px;
            position: relative;
        }

        .last-updated::before {
            content: '📝';
            font-size: 20px;
            position: absolute;
            left: 50%;
            top: -10px;
            transform: translateX(-50%);
            background: var(--color-neutral-light);
            padding: 0 15px;
        }

        .terms-section {
            margin-bottom: 45px;
            padding: 30px;
            background: var(--color-neutral-light);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--color-primary);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .terms-section:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .terms-section h2 {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 26px;
            margin-bottom: 25px;
            color: var(--color-black);
            padding-bottom: 12px;
            border-bottom: 2px solid var(--color-accent);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .terms-section h2::before {
            content: '⚖️';
            font-size: 20px;
        }

        .terms-section h3 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 19px;
            margin: 28px 0 18px 0;
            color: var(--color-neutral-dark);
            padding-left: 15px;
            border-left: 3px solid var(--color-secondary);
        }

        .terms-section p {
            margin-bottom: 18px;
            color: var(--color-neutral-dark);
            font-size: 15px;
        }

        .terms-section ul, .terms-section ol {
            margin: 18px 0 18px 35px;
        }

        .terms-section li {
            margin-bottom: 10px;
            color: var(--color-neutral-dark);
            position: relative;
            padding-left: 5px;
        }

        .terms-section li::before {
            content: '•';
            color: var(--color-accent);
            font-weight: bold;
            position: absolute;
            left: -15px;
        }

        .highlight-box {
            background: linear-gradient(135deg, var(--color-neutral-medium) 0%, #f8f6f2 100%);
            border: 1px solid #e8e4dc;
            border-radius: var(--radius-md);
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid var(--color-accent);
        }

        .highlight-box h4 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--color-black);
        }

        .contact-info {
            background: linear-gradient(135deg, #2a4365 0%, #1a365d 100%);
            color: var(--color-neutral-light);
            padding: 35px;
            border-radius: var(--radius-lg);
            margin-top: 40px;
            box-shadow: var(--shadow-md);
        }

        .contact-info h3 {
            font-family: 'AlibabaSans-Bold', sans-serif;
            font-size: 22px;
            margin-bottom: 20px;
            color: var(--color-neutral-light);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contact-info h3::before {
            content: '📧';
        }

        .contact-info p {
            margin-bottom: 12px;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .contact-info strong {
            color: var(--color-neutral-light);
            min-width: 120px;
            display: inline-block;
        }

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

        /* Table of Contents */
        .toc {
            background: var(--color-neutral-medium);
            padding: 25px;
            border-radius: var(--radius-md);
            margin-bottom: 40px;
            border-left: 4px solid var(--color-primary);
        }

        .toc h3 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 18px;
            margin-bottom: 15px;
            color: var(--color-black);
        }

        .toc ul {
            list-style: none;
            margin: 0;
        }

        .toc li {
            margin-bottom: 8px;
        }

        .toc a {
            color: var(--color-neutral-dark);
            text-decoration: none;
            transition: color 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .toc a:hover {
            color: var(--color-primary);
        }

        .toc a::before {
            content: '→';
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
            <h1 class="hero-title">Termos e Condições</h1>
            <p class="hero-subtitle">Conheça os termos que regem a utilização dos nossos serviços e produtos</p>
        </div>
    </section>
    
    <!-- Content Section -->
    <section class="content-section">
        <div class="last-updated">
            <p><strong>Última atualização:</strong> <?php echo date('d/m/Y'); ?> | <strong>Versão:</strong> 1.2</p>
        </div>

        <!-- Table of Contents -->
        <div class="toc">
            <h3>📑 Índice</h3>
            <ul>
                <li><a href="#aceitacao">1. Aceitação dos Termos</a></li>
                <li><a href="#conta">2. Conta de Utilizador</a></li>
                <li><a href="#encomendas">3. Encomendas e Pagamentos</a></li>
                <li><a href="#entregas">4. Entregas e Devoluções</a></li>
                <li><a href="#propriedade">5. Propriedade Intelectual</a></li>
                <li><a href="#garantias">6. Garantias e Responsabilidades</a></li>
                <li><a href="#cancelamento">7. Cancelamento e Suspensão</a></li>
                <li><a href="#alteracoes">8. Alterações aos Termos</a></li>
                <li><a href="#jurisdicao">9. Jurisdição e Lei Aplicável</a></li>
         
            </ul>
        </div>
        
        <div class="terms-section" id="aceitacao">
            <h2>1. Aceitação dos Termos</h2>
            <p>Ao aceder e utilizar o website da <strong>Dreams</strong>, bem como os nossos serviços e produtos, reconhece que leu, compreendeu e aceita integralmente estes Termos e Condições.</p>
            <div class="highlight-box">
                <h4>📋 Âmbito de Aplicação</h4>
                <p>Estes termos aplicam-se a todas as compras efetuadas através do nosso website, aplicações móveis, redes sociais e quaisquer outros canais de venda da Dreams.</p>
            </div>
        </div>

        <div class="terms-section" id="conta">
            <h2>2. Conta de Utilizador</h2>
            
            <h3>2.1 Registo e Segurança</h3>
            <p>Para efetuar compras, poderá necessitar de criar uma conta de utilizador:</p>
            <ul>
                <li><strong>Informações verídicas:</strong> Compromete-se a fornecer informações exatas e completas</li>
                <li><strong>Confidencialidade:</strong> É responsável pela confidencialidade da sua palavra-passe</li>
                <li><strong>Atividade da conta:</strong> É responsável por toda a atividade realizada na sua conta</li>
                <li><strong>Maioridade:</strong> Confirma que tem pelo menos 18 anos ou idade legal no seu país</li>
            </ul>

            <h3>2.2 Suspensão de Conta</h3>
            <p>Reservamo-nos o direito de suspender ou terminar contas que:</p>
            <ul>
                <li>Violarem estes termos e condições</li>
                <li>Apresentarem comportamento fraudulento</li>
                <li>Fornecerem informações falsas ou enganosas</li>
                <li>Praticarem atividades ilegais através dos nossos serviços</li>
            </ul>
        </div>

        <div class="terms-section" id="encomendas">
            <h2>3. Encomendas e Pagamentos</h2>
            
            <h3>3.1 Processo de Encomenda</h3>
            <p>O processo de compra inclui as seguintes etapas:</p>
            <ul>
                <li>🛒 <strong>Seleção de produtos</strong> e adição ao carrinho</li>
                <li>📋 <strong>Revisão da encomenda</strong> e confirmação dos dados</li>
                <li>💳 <strong>Processamento de pagamento</strong> através de gateways seguros</li>
                <li>📧 <strong>Confirmação por email</strong> com detalhes da encomenda</li>
                <li>🚚 <strong>Preparação e envio</strong> conforme prazos estabelecidos</li>
            </ul>

            <h3>3.2 Preços e Pagamentos</h3>
            <p>Informações importantes sobre preços e métodos de pagamento:</p>
            <ul>
                <li><strong>Moeda:</strong> Todos os preços são apresentados em Euro (€)</li>
                <li><strong>IVA incluído:</strong> Todos os preços incluem IVA à taxa legal</li>
                <li><strong>Métodos de pagamento:</strong> Aceitamos cartão de crédito/débito, MB Way, PayPal</li>
                <li><strong>Segurança:</strong> Todas as transações são processadas de forma segura e encriptada</li>
            </ul>

            <div class="highlight-box">
                <h4>💡 Informação Importante</h4>
                <p>A confirmação da encomenda está sujeita à validação do pagamento e disponibilidade do stock. Reservamo-nos o direito de cancelar encomendas em caso de erro de preço ou indisponibilidade de produtos.</p>
            </div>
        </div>

        <div class="terms-section" id="entregas">
            <h2>4. Entregas e Devoluções</h2>
            
            <h3>4.1 Prazos de Entrega</h3>
            <p>Os prazos de entrega variam consoante:</p>
            <ul>
                <li><strong>Localização:</strong> Portugal Continental, Ilhas ou Internacional</li>
                <li><strong>Disponibilidade:</strong> Produtos em stock vs. encomenda especial</li>
                <li><strong>Transportadora:</strong> Opção de envio selecionada</li>
                <li><strong>Períodos festivos:</strong> Prazos podem ser afetados em épocas específicas</li>
            </ul>

            <h3>4.2 Política de Devoluções</h3>
            <p>Direito de arrependimento nos termos da lei:</p>
            <ul>
                <li>⏰ <strong>Prazo:</strong> 14 dias a partir da receção do produto</li>
                <li>📦 <strong>Condições:</strong> Produto na embalagem original, sem sinais de uso</li>
                <li>🔄 <strong>Processo:</strong> Contacte-nos para obter autorização de devolução</li>
                <li>💶 <strong>Reembolso:</strong> Processado em 14 dias após receção e verificação</li>
            </ul>
        </div>

        <div class="terms-section" id="propriedade">
            <h2>5. Propriedade Intelectual</h2>
            <p>Todos os conteúdos presentes no website da Dreams são protegidos por direitos de autor e propriedade intelectual:</p>
            <ul>
                <li>🎨 <strong>Design e logótipo:</strong> Propriedade exclusiva da Dreams</li>
                <li>📷 <strong>Imagens e fotografias:</strong> Direitos reservados</li>
                <li>📝 <strong>Conteúdo textual:</strong> Protegido por direitos de autor</li>
                <li>💎 <strong>Design de produtos:</strong> Modelos e designs originais</li>
            </ul>
            <p><strong>Utilização proibida:</strong> É expressamente proibida a reprodução, distribuição ou modificação de qualquer conteúdo sem autorização prévia por escrito.</p>
        </div>

        <div class="terms-section" id="garantias">
            <h2>6. Garantias e Responsabilidades</h2>
            
            <h3>6.1 Garantia dos Produtos</h3>
            <p>Todos os nossos produtos beneficiam de:</p>
            <ul>
                <li>🛡️ <strong>Garantia legal:</strong> Conforme estabelecido na lei de defesa do consumidor</li>
                <li>⏱️ <strong>Duração:</strong> 2 anos para bens novos a partir da data de entrega</li>
                <li>🔧 <strong>Cobertura:</strong> Defeitos de fabrico e vícios ocultos</li>
                <li>📞 <strong>Processo:</strong> Contacte o nosso serviço de apoio para ativação da garantia</li>
            </ul>

            <h3>6.2 Limitação de Responsabilidade</h3>
            <p>A Dreams não será responsável por:</p>
            <ul>
                <li>Danos resultantes de utilização inadequada dos produtos</li>
                <li>Perdas indiretas ou lucros cessantes</li>
                <li>Atrasos de entrega fora do nosso controlo</li>
                <li>Modificações não autorizadas nos produtos</li>
            </ul>
        </div>

        <div class="terms-section" id="cancelamento">
            <h2>7. Cancelamento e Suspensão</h2>
            <p>Circunstâncias em que podemos cancelar encomendas ou suspender serviços:</p>
            <ul>
                <li>❌ <strong>Indisponibilidade de stock</strong> não prevista</li>
                <li>🚫 <strong>Erros de preço</strong> evidentes no website</li>
                <li>⚠️ <strong>Suspeita de fraude</strong> ou atividade ilegal</li>
                <li>📧 <strong>Dados incorretos</strong> ou incompletos do cliente</li>
            </ul>
            <p>Em caso de cancelamento por nossa iniciativa, será efetuado o reembolso integral do valor pago.</p>
        </div>

        <div class="terms-section" id="alteracoes">
            <h2>8. Alterações aos Termos</h2>
            <p>A Dreams reserva-se o direito de atualizar estes Termos e Condições periodicamente:</p>
            <ul>
                <li>📅 <strong>Notificação:</strong> Alterações significativas serão comunicadas por email</li>
                <li>🌐 <strong>Disponibilização:</strong> Versão atual sempre disponível no website</li>
                <li>⏳ <strong>Prazo:</strong> 30 dias para objeções após notificação</li>
                <li>✅ <strong>Aceitação:</strong> Utilização continuada implica aceitação das alterações</li>
            </ul>
        </div>

        <div class="terms-section" id="jurisdicao">
            <h2>9. Jurisdição e Lei Aplicável</h2>
            <p>Estes Termos e Condições são regidos pelas leis portuguesas:</p>
            <ul>
                <li>⚖️ <strong>Legislação:</strong> Lei Portuguesa aplicável</li>
                <li>🏛️ <strong>Foro:</strong> Tribunal da Comarca de Lisboa para resolução de litígios</li>
                <li>🔄 <strong>Resolução alternativa:</strong> Centro de Arbitragem de Conflitos de Consumo</li>
                <li>🌍 <strong>Clientes internacionais:</strong> Aplicam-se os termos de jurisdição específicos</li>
            </ul>
        </div>

       
    </section>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top" title="Voltar ao topo">
        <i class="ri-arrow-up-line"></i>
    </a>
    
    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <script>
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

        // Smooth scrolling for table of contents links
        document.querySelectorAll('.toc a').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                
                window.scrollTo({
                    top: targetElement.offsetTop - 100,
                    behavior: 'smooth'
                });
            });
        });
    </script>
</body>
</html>