# Dreams Store

Plataforma de e-commerce em produção, desenvolvida por Joel Gomes Pereira.

## Tecnologias
- PHP (PDO com prepared statements) e MySQL
- HTML/CSS/JavaScript
- Stripe (pagamentos e webhooks) e PHPMailer (emails)

## Funcionalidades
- Loja, coleções, produto, carrinho, lista de desejos e checkout
- Autenticação com `password_hash`, verificação de email e recuperação de password
- Proteção CSRF e sessões seguras
- Backoffice/admin: produtos, categorias, clientes, vendas e relatórios
- Fotos fixas do site em `public/images/`; fotos carregadas pelo admin em `public/imagens_produtos/`

## Estrutura
- `public/` — páginas da loja (início, produto, carrinho, compra, conta)
- `admin/` — backoffice e gestão
- `ajax/` — endpoints pequenos (carrinho, desejos, contador, pagamento)
- `includes/` — header, footer e mensagens
- `config/` — configuração, ligação à base de dados e pagamentos
- `src/` — Controllers, Models e Services (MVC)
- `assets/` — CSS
- `storage/` — logs e cache (conteúdo não versionado)

## Como correr localmente (XAMPP)
1. Copiar `.env.example` para `.env` na raiz e preencher os dados locais (incluindo `CSRF_SECRET`).
2. Correr `composer install` (cria a pasta `vendor/`).
3. Importar a base de dados MySQL local.
4. Copiar as fotos para `public/images/` e `public/imagens_produtos/`, se existirem.
5. Abrir a pasta do projeto no browser através do servidor local.

> Credenciais reais, `.env`, `vendor/`, uploads e dados de clientes não fazem parte deste repositório — o `.gitignore` bloqueia-os. Quem clonar cria o seu próprio `.env` a partir do `.env.example`.

## Autor
Joel Gomes Pereira — Vila Nova de Gaia
CTeSP em Desenvolvimento e Aplicação de Inteligência Artificial, ISLA Gaia
