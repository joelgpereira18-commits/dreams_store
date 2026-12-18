<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';
require_once __DIR__ . '/../config/encryption.php';
require_once __DIR__ . '/../config/desencript.php';

initSecureSession();
addSecurityHeaders();

// Verificar se o usuário está logado
if (!isset($_SESSION['cliente_id'])) {
    header('Location: conta.php');
    exit;
}

// Buscar dados do cliente
$cliente_id = $_SESSION['cliente_id'];
$stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
$stmt->execute([$cliente_id]);
$cliente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    session_destroy();
    header('Location: conta.php');
    exit;
}

// Buscar cartões do cliente
$cartoes = [];
try {
    $cartoes_stmt = $conn->prepare("SELECT * FROM cartoescliente WHERE cliente_id = ? LIMIT 2");
    $cartoes_stmt->execute([$cliente_id]);
    $cartoes = $cartoes_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao buscar cartões: " . $e->getMessage());
}

// Buscar lista de desejos
$desejos = [];
try {
    $desejos_stmt = $conn->prepare("
        SELECT DISTINCT 
            p.*,
            p.imagem as imagem_correta
        FROM listadesejos ld 
        JOIN produtos p ON ld.produto_id = p.IdProduto 
        WHERE ld.cliente_id = ? 
        ORDER BY ld.data_adicionado DESC
        LIMIT 4
    ");
    $desejos_stmt->execute([$cliente_id]);
    $desejos = $desejos_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao buscar desejos: " . $e->getMessage());
}

// Buscar pedidos recentes
$pedidos = [];
try {
    $pedidos_stmt = $conn->prepare("SELECT * FROM vendas WHERE cliente_id = ? ORDER BY data_venda DESC LIMIT 3");
    $pedidos_stmt->execute([$cliente_id]);
    $pedidos = $pedidos_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erro ao buscar pedidos: " . $e->getMessage());
}

// Processar atualização de perfil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_perfil'])) {
    $nome = trim($_POST['nome']);

    try {
        $stmt = $conn->prepare("UPDATE clientes SET nome = ? WHERE id = ?");
        $stmt->execute([$nome, $cliente_id]);

        $_SESSION['cliente_nome'] = $nome;
        $_SESSION['mensagem'] = 'Perfil atualizado com sucesso!';
        $_SESSION['tipo'] = 'success';
        header('Location: edit_perfil.php');
        exit;

    } catch (Exception $e) {
        $_SESSION['mensagem'] = 'Erro ao atualizar perfil: ' . $e->getMessage();
        $_SESSION['tipo'] = 'error';
    }
}

// Obter iniciais para o avatar
$iniciais = strtoupper(substr($cliente['nome'], 0, 2));
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Conta | Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <?php include '../includes/style_menssagens.php'; ?>
    <style>
        /* ===== VARIÁVEIS DE CORES ===== */
        :root {
            --light-blue: #d8e6f3;
            --beige: #f5f2e9;
            --brown: #8c7566;
            --gold: #d4af37;
            --black: #333333;
            --white: #ffffff;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
            --success: #28a745;
            --danger: #dc3545;
        }
        
        /* ===== RESET ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--black);
            line-height: 1.6;
        }
        
        /* ===== LAYOUT PRINCIPAL ===== */
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-title {
            text-align: center;
            padding: 40px 0;
            margin-bottom: 20px;
        }
        
        .page-title h1 {
            font-size: 32px;
            color: var(--black);
            font-weight: bold;
        }
        
        /* ===== CONTAINER DA CONTA ===== */
        .account-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }
        
        @media (min-width: 992px) {
            .account-container {
                flex-direction: row;
            }
        }
        
        /* ===== SIDEBAR ===== */
        .sidebar {
            width: 100%;
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 25px;
        }
        
        @media (min-width: 992px) {
            .sidebar {
                width: 280px;
                flex-shrink: 0;
            }
        }
        
        .user-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--beige);
        }
        
        .avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--gold), #e6c158);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 28px;
            font-weight: bold;
            margin: 0 auto 15px;
            box-shadow: 0 4px 10px rgba(212, 175, 55, 0.3);
        }
        
        .user-info h3 {
            font-size: 18px;
            color: var(--black);
            margin-bottom: 5px;
        }
        
        .user-info p {
            color: var(--dark-gray);
            font-size: 14px;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: var(--brown);
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .sidebar-menu li a:hover {
            background-color: var(--light-blue);
            color: var(--black);
            border-color: var(--gold);
        }
        
        .sidebar-menu li.active a {
            background-color: var(--gold);
            color: var(--white);
            font-weight: 500;
            border-color: var(--gold);
        }
        
        .sidebar-menu li a i {
            margin-right: 10px;
            font-size: 18px;
            width: 24px;
        }
        
        /* ===== CONTEÚDO PRINCIPAL ===== */
        .main-content {
            flex: 1;
            background: var(--white);
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
        }
        
        /* ===== MENSAGENS ===== */
        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: 500;
            border-left: 4px solid;
        }
        
        .message.success {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
            border-left-color: var(--success);
        }
        
        .message.error {
            background-color: rgba(220, 53, 69, 0.1);
            color: var(--danger);
            border-left-color: var(--danger);
        }
        
        /* ===== SEÇÕES ===== */
        .section {
            margin-bottom: 40px;
        }
        
        .section:last-child {
            margin-bottom: 0;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--beige);
        }
        
        .section-header h2 {
            font-size: 22px;
            color: var(--black);
            font-weight: 600;
        }
        
        /* ===== FORMULÁRIO ===== */
        .form-card {
            background: var(--beige);
            padding: 25px;
            border-radius: 8px;
            border: 1px solid #e8dfca;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--brown);
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--medium-gray);
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--white);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .form-input:read-only {
            background-color: #f9f9f9;
            color: var(--dark-gray);
        }
        
        /* ===== BOTÕES ===== */
        .btn {
            padding: 10px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-edit {
            background: transparent;
            color: var(--gold);
            border-color: var(--gold);
        }
        
        .btn-edit:hover {
            background: var(--gold);
            color: var(--white);
        }
        
        .btn-save {
            background: var(--black);
            color: var(--white);
            border: none;
        }
        
        .btn-save:hover {
            background: var(--gold);
            transform: translateY(-2px);
        }
        
        .btn-link {
            background: transparent;
            color: var(--gold);
            border-color: var(--gold);
            text-decoration: none;
        }
        
        .btn-link:hover {
            background: var(--gold);
            color: var(--white);
        }
        
        /* ===== TABELA DE PEDIDOS ===== */
        .table-responsive {
            overflow-x: auto;
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--white);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .orders-table thead {
            background: var(--beige);
        }
        
        .orders-table th {
            padding: 15px;
            text-align: left;
            color: var(--brown);
            font-weight: 600;
            font-size: 14px;
            border-bottom: 2px solid #e8dfca;
        }
        
        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid var(--beige);
        }
        
        .orders-table tbody tr:hover {
            background-color: rgba(216, 230, 243, 0.2);
        }
        
        .order-number {
            color: var(--gold);
            font-weight: 600;
        }
        
        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status.delivered {
            background-color: rgba(40, 167, 69, 0.1);
            color: var(--success);
        }
        
        /* ===== GRID DE DESEJOS ===== */
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(1, 1fr);
            gap: 20px;
        }
        
        @media (min-width: 576px) {
            .wishlist-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (min-width: 768px) {
            .wishlist-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        .wishlist-item {
            background: var(--beige);
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            border: 1px solid #e8dfca;
            transition: transform 0.3s;
        }
        
        .wishlist-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .wishlist-img {
            width: 100%;
            height: 140px;
            border-radius: 6px;
            margin-bottom: 15px;
            background-color: var(--light-blue);
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        
        .wishlist-img i {
            font-size: 40px;
            color: var(--brown);
            opacity: 0.5;
        }
        
        .wishlist-item h4 {
            font-size: 14px;
            margin-bottom: 10px;
            color: var(--black);
            font-weight: 500;
            line-height: 1.4;
            height: 40px;
            overflow: hidden;
        }
        
        .wishlist-item .price {
            color: var(--gold);
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 15px;
        }
        
        .wishlist-item .btn-add {
            width: 100%;
            background: var(--black);
            color: var(--white);
            border: none;
            padding: 10px;
            border-radius: 25px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .wishlist-item .btn-add:hover {
            background: var(--gold);
        }
        
        /* ===== ESTADOS VAZIOS ===== */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--brown);
        }
        
        .empty-state i {
            font-size: 60px;
            color: var(--gold);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .empty-state p {
            font-size: 16px;
            margin-bottom: 20px;
        }
        
        /* ===== RESPONSIVIDADE ===== */
        @media (max-width: 768px) {
            .page-container {
                padding: 15px;
            }
            
            .main-content {
                padding: 20px;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .orders-table {
                font-size: 14px;
            }
            
            .orders-table th,
            .orders-table td {
                padding: 10px;
            }
        }
        
        @media (max-width: 576px) {
            .wishlist-grid {
                grid-template-columns: 1fr;
            }
            
            .wishlist-img {
                height: 120px;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="page-container">
        <!-- Título da página -->
        <div class="page-title">
            <h1>Minha Conta</h1>
        </div>
        
        <div class="account-container">
            <!-- Sidebar -->
            <aside class="sidebar">
                <div class="user-info">
                    <div class="avatar"><?php echo $iniciais; ?></div>
                    <h3><?php echo htmlspecialchars($cliente['nome']); ?></h3>
                    <p>Membro Dreams</p>
                </div>
                
                <ul class="sidebar-menu">
                    <li class="active"><a href="edit_perfil.php"><i class="ri-dashboard-line"></i> Visão Geral</a></li>
                    <li><a href="meus_pedidos.php"><i class="ri-shopping-bag-line"></i> Meus Pedidos</a></li>
                    <li><a href="enderecos.php"><i class="ri-map-pin-line"></i> Endereços</a></li>
                    <li><a href="desejos.php"><i class="ri-heart-line"></i> Lista de Desejos</a></li>
                    <li><a href="logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </aside>
            
            <!-- Conteúdo principal -->
            <main class="main-content">
                <!-- Mensagens -->
                <?php if (isset($_SESSION['mensagem'])): ?>
                <div class="message <?php echo $_SESSION['tipo']; ?>">
                    <?php echo $_SESSION['mensagem']; ?>
                    <?php unset($_SESSION['mensagem']); unset($_SESSION['tipo']); ?>
                </div>
                <?php endif; ?>
                
                <!-- Informações pessoais -->
                <section class="section">
                    <div class="section-header">
                        <h2>Informações Pessoais</h2>
                        <button class="btn btn-edit" onclick="toggleEdit()">
                            <i class="ri-edit-line"></i> Editar
                        </button>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-card">
                            <div class="form-group">
                                <label>Nome Completo</label>
                                <input type="text" class="form-input" name="nome" 
                                       value="<?php echo htmlspecialchars($cliente['nome']); ?>" 
                                       id="nomeInput" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>E-mail</label>
                                <input type="email" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['email']); ?>" 
                                       readonly>
                            </div>
                            
                            <div id="saveButton" style="display: none;">
                                <button type="submit" name="atualizar_perfil" class="btn btn-save">
                                    <i class="ri-save-line"></i> Salvar Alterações
                                </button>
                            </div>
                        </div>
                    </form>
                </section>
                
                <!-- Pedidos recentes -->
                <section class="section">
                    <div class="section-header">
                        <h2>Pedidos Recentes</h2>
                        <a href="meus_pedidos.php" class="btn btn-link">Ver Todos</a>
                    </div>
                    
                    <?php if (!empty($pedidos)): ?>
                    <div class="table-responsive">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    <th>Data</th>
                                    <th>Valor</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pedidos as $pedido): ?>
                                <tr>
                                    <td class="order-number">#DR<?php echo $pedido['id']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($pedido['data_venda'])); ?></td>
                                    <td><?php echo number_format($pedido['valor_total'], 2, ',', ' '); ?> €</td>
                                    <td><span class="status delivered">Concluído</span></td>
                                    <td>
                                        <a href="detalhes_pedido.php?id=<?php echo $pedido['id']; ?>" 
                                           class="btn btn-link" style="font-size: 12px; padding: 5px 10px;">
                                            Detalhes
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="ri-shopping-bag-line"></i>
                        <p>Nenhum pedido encontrado</p>
                        <a href="index.php" class="btn btn-save">Começar a Comprar</a>
                    </div>
                    <?php endif; ?>
                </section>
                
                <!-- Lista de desejos -->
                <section class="section">
                    <div class="section-header">
                        <h2>Lista de Desejos</h2>
                        <a href="desejos.php" class="btn btn-link">Ver Todos</a>
                    </div>
                    
                    <?php if (!empty($desejos)): ?>
                    <div class="wishlist-grid">
                        <?php foreach ($desejos as $desejo): ?>
                        <div class="wishlist-item">
                            <div class="wishlist-img" style="<?php 
                                $imageUrl = 'imagens_produtos/' . basename($desejo['imagem_correta'] ?? '');
                                if (!empty($desejo['imagem_correta']) && file_exists($desejo['imagem_correta'])) {
                                    echo "background-image: url('" . htmlspecialchars($desejo['imagem_correta']) . "');";
                                } elseif (!empty($imageUrl) && file_exists($imageUrl)) {
                                    echo "background-image: url('" . htmlspecialchars($imageUrl) . "');";
                                }
                            ?>">
                                <?php if (empty($desejo['imagem_correta'])): ?>
                                    <i class="ri-shirt-line"></i>
                                <?php endif; ?>
                            </div>
                            <h4><?php echo htmlspecialchars($desejo['NomeProduto']); ?></h4>
                            <p class="price">€ <?php echo number_format($desejo['Preco'], 2, ',', '.'); ?></p>
                            <button class="btn-add" onclick="addToCart(<?php echo $desejo['IdProduto']; ?>)">
                                Adicionar ao Carrinho
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="ri-heart-line"></i>
                        <p>Sua lista de desejos está vazia</p>
                        <a href="index.php" class="btn btn-save">Explorar Produtos</a>
                    </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>

    <script>
    function toggleEdit() {
        const nomeInput = document.getElementById('nomeInput');
        const saveButton = document.getElementById('saveButton');
        const editButton = document.querySelector('.btn-edit');
        
        const isEditing = nomeInput.readOnly;
        
        // Toggle edit mode
        nomeInput.readOnly = !isEditing;
        nomeInput.style.backgroundColor = isEditing ? '#fff' : '#f9f9f9';
        nomeInput.style.borderColor = isEditing ? '#d4af37' : '#e9ecef';
        
        // Show/hide save button
        saveButton.style.display = isEditing ? 'block' : 'none';
        
        // Change button text and style
        if (isEditing) {
            editButton.innerHTML = '<i class="ri-close-line"></i> Cancelar';
            editButton.classList.add('btn-danger');
            editButton.classList.remove('btn-edit');
            editButton.style.background = '#dc3545';
            editButton.style.borderColor = '#dc3545';
            nomeInput.focus();
        } else {
            editButton.innerHTML = '<i class="ri-edit-line"></i> Editar';
            editButton.classList.remove('btn-danger');
            editButton.classList.add('btn-edit');
            editButton.style.background = 'transparent';
            editButton.style.borderColor = '#d4af37';
        }
    }
    
    function addToCart(productId) {
        // Usa o endpoint correto e os nomes de parâmetros esperados pelo backend
        const body = new URLSearchParams();
        body.append('produto_id', productId);
        body.append('quantidade', 1);
        body.append('ajax', 1); // força resposta JSON no backend

        fetch('../ajax/adicionar_carrinho.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: body.toString()
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Produto adicionado ao carrinho!');
                const cartCountEl = document.getElementById('cart-count');
                if (cartCountEl && typeof data.cart_count !== 'undefined') {
                    cartCountEl.textContent = data.cart_count;
                }
            } else {
                alert('Erro: ' + (data.message || 'Não foi possível adicionar ao carrinho'));
            }
        })
        .catch(() => {
            alert('Erro ao adicionar produto');
        });
    }
    
    // Auto-hide messages after 5 seconds
    setTimeout(() => {
        const messages = document.querySelectorAll('.message');
        messages.forEach(message => {
            message.style.opacity = '0';
            message.style.transition = 'opacity 0.5s';
            setTimeout(() => message.remove(), 500);
        });
    }, 5000);
    </script>
</body>
</html>