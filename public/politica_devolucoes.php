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
    <title>Política de Devoluções | Dreams</title>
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
            background: linear-gradient(rgba(101, 67, 33, 0.85), rgba(101, 67, 33, 0.90)), 
                        url('https://images.unsplash.com/photo-1607082349566-187342175e2f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80') center/cover;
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
            content: '📦';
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
            content: '🔄';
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

        .warning-box {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 1px solid #ffd351;
            border-radius: var(--radius-md);
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #ffc107;
        }

        .warning-box h4 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            margin-bottom: 10px;
            color: #856404;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .warning-box h4::before {
            content: '⚠️';
        }

        .info-box {
            background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
            border: 1px solid #b6d7e3;
            border-radius: var(--radius-md);
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #17a2b8;
        }

        .info-box h4 {
            font-family: 'AlibabaSans-Medium', sans-serif;
            font-size: 16px;
            margin-bottom: 10px;
            color: #0c5460;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box h4::before {
            content: '💡';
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
            <h1 class="hero-title">Política de Devoluções</h1>
            <p class="hero-subtitle">Conheça as condições para trocas e devoluções dos nossos produtos</p>
        </div>
    </section>
    
    <!-- Content Section -->
    <section class="content-section">
        <div class="last-updated">
            <p><strong>Última atualização:</strong> <?php echo date('d/m/Y'); ?> | <strong>Versão:</strong> 1.0</p>
        </div>

        <!-- Table of Contents -->
        <div class="toc">
            <h3>📑 Índice</h3>
            <ul>
                <li><a href="#condicoes">1. Condições para Devolução</a></li>
                <li><a href="#excecoes">2. Situações Não Aceites</a></li>
                <li><a href="#processo">3. Processo de Devolução</a></li>
                <li><a href="#prazos">4. Prazos e Reembolsos</a></li>
                <li><a href="#garantia">5. Garantia do Produto</a></li>
                <li><a href="#contacto">6. Contacto</a></li>
            </ul>
        </div>
        
        <div class="policy-section" id="condicoes">
            <h2>1. Condições para Devolução</h2>
            <p>A <strong>Dreams</strong> aceita devoluções apenas em casos específicos de problemas com os produtos:</p>
            
            <h3>1.1 Produtos Danificados</h3>
            <p>Aceitamos devoluções quando o produto apresenta danos físicos visíveis:</p>
            <ul>
                <li>🔴 <strong>Quebras ou fissuras</strong> na estrutura do produto</li>
                <li>🎨 <strong>Defeitos na pintura</strong> ou acabamento</li>
                <li>🔗 <strong>Componentes soltos</strong> ou que não funcionam corretamente</li>
                <li>📦 <strong>Embalagem danificada</strong> que comprometa o produto</li>
            </ul>

            <h3>1.2 Defeitos de Fabrico</h3>
            <p>Consideramos defeitos de fabrico que justificam devolução:</p>
            <ul>
                <li>⚙️ <strong>Mecanismos que não funcionam</strong> conforme especificado</li>
                <li>🔧 <strong>Peças em falta</strong> na embalagem original</li>
                <li>🎯 <strong>Erros de montagem</strong> que impossibilitem a utilização</li>
                <li>📏 <strong>Dimensões incorretas</strong> em relação ao especificado</li>
            </ul>

            <div class="info-box">
                <h4>Informação Importante</h4>
                <p>Todas as devoluções devem ser solicitadas dentro do prazo de 30 dias após a receção do produto e acompanhadas de fotos/vídeos que comprovem o defeito ou dano.</p>
            </div>
        </div>

        <div class="policy-section" id="excecoes">
            <h2>2. Situações Não Aceites</h2>
            <p>Não aceitamos devoluções nas seguintes situações:</p>
            
            <div class="warning-box">
                <h4>🚫 Devoluções Não Permitidas</h4>
                <ul>
                    <li><strong>Arrependimento da compra</strong> - Não aceitamos devoluções por mudança de opinião</li>
                    <li><strong>Produtos usados</strong> - Itens que apresentem sinais de utilização</li>
                    <li><strong>Danos por uso inadequado</strong> - Produtos danificados por má utilização</li>
                    <li><strong>Embalagem aberta</strong> - Produtos com embalagem violada sem justificação</li>
                    <li><strong>Produtos personalizados</strong> - Itens feitos sob medida ou personalizados</li>
                    <li><strong>Produtos em promoção</strong> - Itens adquiridos em campanhas promocionais especiais</li>
                </ul>
            </div>

            <h3>2.1 Produtos de Higiene Pessoal</h3>
            <p>Por questões de higiene e segurança, não aceitamos devoluções de:</p>
            <ul>
                <li>💎 <strong>Jóias corporais</strong> que tenham sido usadas</li>
                <li>👒 <strong>Acessórios de cabeça</strong> em contacto direto com a pele</li>
                <li>👂 <strong>Brincos</strong> que tenham sido experimentados</li>
                <li>📿 <strong>Colares e pulseiras</strong> que mostrem sinais de uso</li>
            </ul>
        </div>

        <div class="policy-section" id="processo">
            <h2>3. Processo de Devolução</h2>
            <p>Siga estes passos para solicitar uma devolução:</p>
            
            <h3>3.1 Solicitação Inicial</h3>
            <ul>
                <li>📧 <strong>Contacte-nos</strong> em até 30 dias após receber o produto</li>
                <li>📸 <strong>Envie fotos/vídeos</strong> claros que mostrem o defeito ou dano</li>
                <li>📋 <strong>Forneça o número</strong> da encomenda e dados do produto</li>
                <li>📝 <strong>Descreva detalhadamente</strong> o problema encontrado</li>
            </ul>

            <h3>3.2 Análise e Aprovação</h3>
            <ul>
                <li>⏱️ <strong>Análise em 48h</strong> - Nossa equipa analisa o seu pedido</li>
                <li>✅ <strong>Aprovação</strong> - Caso aprovado, enviaremos instruções de envio</li>
                <li>📦 <strong>Embalagem original</strong> - Produto deve ser enviado na embalagem original</li>
                <li>🚚 <strong>Custos de envio</strong> - Serão por nossa conta em casos aprovados</li>
            </ul>

            <div class="info-box">
                <h4>💡 Dica Importante</h4>
                <p>Mantenha a embalagem original e todos os acessórios do produto até que a devolução seja processada. Isso agiliza todo o processo.</p>
            </div>
        </div>

        <div class="policy-section" id="prazos">
            <h2>4. Prazos e Reembolsos</h2>
            
            <h3>4.1 Prazos de Processamento</h3>
            <ul>
                <li>📅 <strong>Solicitação:</strong> Até 30 dias após receção do produto</li>
                <li>🔍 <strong>Análise:</strong> 2 dias úteis após receção da documentação</li>
                <li>🔄 <strong>Processamento:</strong> 5-7 dias úteis após receção do produto</li>
                <li>💳 <strong>Reembolso:</strong> 3-5 dias úteis após aprovação</li>
            </ul>

            <h3>4.2 Métodos de Reembolso</h3>
            <p>O reembolso será efetuado conforme o método de pagamento original:</p>
            <ul>
                <li>💳 <strong>Cartão de crédito/débito:</strong> Estorno na mesma conta</li>
                <li>📱 <strong>MB Way:</strong> Transferência para o mesmo número</li>
                <li>🔵 <strong>PayPal:</strong> Reembolso para a mesma conta PayPal</li>
                <li>🏦 <strong>Transferência bancária:</strong> Para a mesma conta bancária</li>
            </ul>
        </div>

        <div class="policy-section" id="garantia">
            <h2>5. Garantia do Produto</h2>
            
            <h3>5.1 Período de Garantia</h3>
            <p>Todos os nossos produtos têm garantia contra defeitos de fabrico:</p>
            <ul>
                <li>⏰ <strong>Duração:</strong> 30 dias a partir da data de compra</li>
                <li>🛡️ <strong>Cobertura:</strong> Defeitos de material e mão-de-obra</li>
                <li>🔧 <strong>Exclusões:</strong> Desgaste normal, danos acidentais ou mau uso</li>
                <li>📞 <strong>Ativação:</strong> Contacte o nosso apoio ao cliente, geraldreams0312@gmail.com</li>
            </ul>

            <h3>5.2 Produtos com Garantia Estendida</h3>
            <p>Alguns produtos podem ter garantia estendida:</p>
            <ul>
                
                <li>💎 <strong>Peças especiais:</strong> Condições específicas conforme o produto</li>
            </ul>

            <div class="info-box">
                <h4>📋 Documentação Necessária</h4>
                <p>Para acionar a garantia, mantenha sempre a fatura/recibo de compra e a embalagem original do produto.</p>
            </div>
        </div>

        <div class="policy-section" id="contacto">
            <h2>6. Contacto</h2>
            <div class="contact-info">
                <h3>Serviço de Apoio ao Cliente - Devoluções</h3>
                <p><strong>📧 Email:</strong> geraldreams0312@gmail.com</p>
                
                <p><strong>⏰ Horário de atendimento:</strong> Segunda a Sexta-feira, 9h00 - 18h00</p>
              
            </div>
            
            <div class="warning-box" style="margin-top: 20px;">
                <h4>⚠️ Atenção</h4>
                <p><strong>Não envie produtos sem autorização prévia.</strong> Devoluções não autorizadas serão recusadas e os custos de reenvio serão suportados pelo cliente. Sempre contacte-nos primeiro para obter instruções específicas.</p>
            </div>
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