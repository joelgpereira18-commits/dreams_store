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
    <title>Política de Privacidade | Dreams</title>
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
            background: linear-gradient(rgba(42, 67, 101, 0.85), rgba(42, 67, 101, 0.90)), 
                        url('https://images.unsplash.com/photo-1551288049-bebda4e38f71?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;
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
            content: '📄';
            font-size: 20px;
            position: absolute;
            left: 50%;
            top: -10px;
            transform: translateX(-50%);
            background: var(--color-neutral-light);
            padding: 0 15px;
        }

        .policy-section {
            margin-bottom: 45px;
            padding: 30px;
            background: var(--color-neutral-light);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--color-primary);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .policy-section:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .policy-section h2 {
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

        .policy-section h2::before {
            content: '🔒';
            font-size: 20px;
        }

        .policy-section h3 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 19px;
            margin: 28px 0 18px 0;
            color: var(--color-neutral-dark);
            padding-left: 15px;
            border-left: 3px solid var(--color-secondary);
        }

        .policy-section p {
            margin-bottom: 18px;
            color: var(--color-neutral-dark);
            font-size: 15px;
        }

        .policy-section ul, .policy-section ol {
            margin: 18px 0 18px 35px;
        }

        .policy-section li {
            margin-bottom: 10px;
            color: var(--color-neutral-dark);
            position: relative;
            padding-left: 5px;
        }

        .policy-section li::before {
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
            <h1 class="hero-title">Política de Privacidade</h1>
            <p class="hero-subtitle">Transparência e segurança no tratamento dos seus dados pessoais</p>
        </div>
    </section>
    
    <!-- Content Section -->
    <section class="content-section">
        <div class="last-updated">
            <p><strong>Última atualização:</strong> <?php echo date('d/m/Y'); ?> | <strong>Versão:</strong> 2.1</p>
        </div>

        <!-- Table of Contents -->
        <div class="toc">
            <h3>📑 Índice</h3>
            <ul>
                <li><a href="#introducao">1. Introdução</a></li>
                <li><a href="#informacoes">2. Informações que Recolhemos</a></li>
                <li><a href="#utilizacao">3. Como Utilizamos as Suas Informações</a></li>
                <li><a href="#base-legal">4. Base Legal para o Tratamento</a></li>
                <li><a href="#partilha">5. Partilha de Dados</a></li>
                <li><a href="#retencao">6. Retenção de Dados</a></li>
                <li><a href="#direitos">7. Os Seus Direitos</a></li>
                <li><a href="#cookies">8. Cookies</a></li>
                <li><a href="#seguranca">9. Segurança</a></li>
                <li><a href="#alteracoes">10. Alterações</a></li>
                <li><a href="#contacto">11. Contacto</a></li>
            </ul>
        </div>
        
        <div class="policy-section" id="introducao">
            <h2>1. Introdução</h2>
            <p>A <strong>Dreams</strong> valoriza a sua privacidade e está comprometida em proteger os seus dados pessoais de acordo com o Regulamento Geral sobre a Proteção de Dados (RGPD) e legislação aplicável.</p>
            <div class="highlight-box">
                <h4>📋 Âmbito desta Política</h4>
                <p>Esta política aplica-se a todos os dados pessoais recolhidos através do nosso website, aplicações móveis, interações em redes sociais, e quaisquer outros pontos de contacto com a Dreams.</p>
            </div>
        </div>

        <div class="policy-section" id="informacoes">
            <h2>2. Informações que Recolhemos</h2>
            
            
            <ul>
                <li><strong>Dados de registo:</strong> Nome, email, telefone durante a criação de conta</li>
                <li><strong>Dados de encomenda:</strong> Morada de faturação e entrega, histórico de compras</li>
                <li><strong>Dados de pagamento:</strong> Processados de forma segura através de parceiros certificados PCI DSS</li>
                <li><strong>Comunicações:</strong> Mensagens de suporte, feedback, participações em promoções</li>
            </ul>

            
        </div>

        <div class="policy-section" id="utilizacao">
            <h2>3. Como Utilizamos as Suas Informações</h2>
            <p>Os seus dados são utilizados para as seguintes finalidades principais:</p>
            <ul>
                <li>🔐 <strong>Processamento de encomendas</strong> e gestão da relação contratual</li>
                <li>🛡️ <strong>Prevenção de fraudes</strong> e garantia da segurança da plataforma</li>
                <li>📞 <strong>Suporte ao cliente</strong> e resolução de questões</li>
                <li>📊 <strong>Análise e melhoria</strong> dos nossos serviços e experiência do utilizador</li>
                <li>📢 <strong>Marketing direto</strong> (apenas com consentimento explícito)</li>
                <li>⚖️ <strong>Cumprimento de obrigações</strong> legais e regulamentares</li>
            </ul>
        </div>

        <div class="policy-section" id="base-legal">
            <h2>4. Base Legal para o Tratamento</h2>
            <p>Cada tratamento de dados possui uma base legal específica conforme exigido pelo RGPD:</p>
            
            <div class="highlight-box">
                <h4>📜 Bases Legais Aplicáveis</h4>
                <ul>
                    <li><strong>Execução de contrato:</strong> Para processamento de encomendas e prestação de serviços</li>
                    <li><strong>Consentimento:</strong> Para marketing, cookies não essenciais e newsletters</li>
                    <li><strong>Interesse legítimo:</strong> Para análise de dados, segurança e melhorias</li>
                    <li><strong>Obrigação legal:</strong> Para cumprimento de requisitos fiscais e contabilísticos</li>
                </ul>
            </div>
        </div>

        <div class="policy-section" id="partilha">
            <h2>5. Partilha de Dados com Terceiros</h2>
            <p>Podemos partilhar os seus dados com os seguintes tipos de entidades:</p>
            <ul>
                <li>🏦 <strong>Instituições financeiras</strong> para processamento de pagamentos</li>
                <li>🚚 <strong>Operadores logísticos</strong> para entrega de encomendas</li>
                <li>☁️ <strong>Prestadores de serviços em nuvem</strong> para hospedagem e infraestrutura</li>
                <li>📈 <strong>Ferramentas de analytics</strong> para análise de desempenho</li>
                <li>⚖️ <strong>Autoridades competentes</strong> quando exigido por lei</li>
            </ul>
            <p><strong>Garantia de conformidade:</strong> Todos os subcontratantes são obrigados a cumprir com os mesmos padrões de proteção de dados que a Dreams.</p>
        </div>

        <div class="policy-section" id="retencao">
            <h2>6. Retenção de Dados</h2>
            <p>Mantemos os seus dados apenas pelo tempo estritamente necessário:</p>
            <ul>
                <li><strong>Dados de cliente:</strong> 5 anos após a última transação (obrigação legal fiscal)</li>
                <li><strong>Dados de prospecto:</strong> 2 anos após o último contacto</li>
                <li><strong>Dados de cookies:</strong> De acordo com a política de cookies específica</li>
                <li><strong>Registos de segurança:</strong> 1 ano para investigação de incidentes</li>
            </ul>
        </div>

        <div class="policy-section" id="direitos">
            <h2>7. Os Seus Direitos</h2>
            <p>De acordo com o RGPD, possui os seguintes direitos exercíveis a qualquer momento:</p>
            
            <div class="highlight-box">
                <h4>🎯 Direitos do Titular dos Dados</h4>
                <ul>
                    <li><strong>Direito de acesso</strong> - Obter confirmação do tratamento e cópia dos dados</li>
                    <li><strong>Direito de retificação</strong> - Corrigir dados inexatos ou incompletos</li>
                    <li><strong>Direito ao apagamento</strong> - Solicitar eliminação dos dados ("direito ao esquecimento")</li>
                    <li><strong>Direito de limitação</strong> - Restringir o tratamento em situações específicas</li>
                    <li><strong>Direito de oposição</strong> - Opor-se ao tratamento por motivos legítimos</li>
                    <li><strong>Direito à portabilidade</strong> - Receber dados num formato estruturado</li>
                    <li><strong>Direito de reclamação</strong> - Apresentar queixa junto da autoridade de controlo</li>
                </ul>
            </div>
        </div>

        <div class="policy-section" id="cookies">
            <h2>8. Cookies e Tecnologias Similares</h2>
            <p>Utilizamos diferentes categorias de cookies:</p>
            <ul>
                <li><strong>Cookies Essenciais:</strong> Necessários para funcionamento básico do site</li>
                <li><strong>Cookies de Performance:</strong> Para análise e melhoria da experiência</li>
                <li><strong>Cookies de Funcionalidade:</strong> Para personalização e preferências</li>
                <li><strong>Cookies de Marketing:</strong> Para publicidade personalizada (com consentimento)</li>
            </ul>
            <p>Pode gerir as suas preferências através do nosso <strong>Gestor de Cookies</strong> ou configurações do navegador.</p>
        </div>

        <div class="policy-section" id="seguranca">
            <h2>9. Segurança de Dados</h2>
            <p>Implementamos medidas robustas de segurança:</p>
            <ul>
                <li>🔐 <strong>Criptografia SSL/TLS</strong> em todas as transmissões de dados</li>
                <li>🏢 <strong>Controlos de acesso</strong> baseados no princípio do menor privilégio</li>
                <li>📊 <strong>Monitorização contínua</strong> e deteção de intrusões</li>
                <li>🛡️ <strong>Backups regulares</strong> e planos de recuperação de desastres</li>
                <li>👥 <strong>Formação regular</strong> em proteção de dados para a equipa</li>
            </ul>
        </div>

        <div class="policy-section" id="alteracoes">
            <h2>10. Alterações a Esta Política</h2>
            <p>Esta política pode ser atualizada para refletir:</p>
            <ul>
                <li>Mudanças nos nossos serviços ou processos</li>
                <li>Alterações na legislação aplicável</li>
                <li>Melhorias nas nossas práticas de privacidade</li>
            </ul>
            <p><strong>Notificação de alterações:</strong> Alterações significativas serão comunicadas por email e através de aviso destacado no nosso website 30 dias antes da sua entrada em vigor.</p>
        </div>

        <div class="policy-section" id="contacto">
            <h2>11. Contacto e Encarregado de Proteção de Dados</h2>
            <div class="contact-info">
                <h3>Encarregado de Proteção de Dados</h3>
                <p><strong>📧 Email:</strong> geraldreams0312@gmail.com</p>
                
                <p><strong>⏰ Horário de atendimento:</strong> Segunda a Sexta-feira, 9h00 - 18h00</p>
               
            </div>
            <p style="margin-top: 20px; text-align: center; font-style: italic;">Estamos comprometidos em responder a todos os pedidos no prazo máximo de 30 dias.</p>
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