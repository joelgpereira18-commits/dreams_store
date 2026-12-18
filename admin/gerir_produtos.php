<?php
require_once '../config/config.php';
require_once 'admin_functions.php';
require_once '../config/conexao.php';

// Iniciar sessão segura e adicionar headers de segurança
initSecureSession();
addSecurityHeaders();

requireAdmin();

$acao = $_GET['acao'] ?? 'listar';
$id = $_GET['id'] ?? null;
$search = $_GET['search'] ?? '';
$categoria_filter = $_GET['categoria'] ?? '';

// --- NOVA VERIFICAÇÃO POST PARA ELIMINAÇÃO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'eliminar' && isset($_POST['id'])) {
    // Validar CSRF
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem'] = 'Token CSRF inválido.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    // Rate limiting: max 10 eliminações por minuto
    if (!checkRateLimit('produto_eliminar_' . $_SESSION['admin_id'], 10, 60)) {
        $_SESSION['mensagem'] = 'Muitas tentativas. Tente novamente mais tarde.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    $id_eliminar = intval($_POST['id']);

    try {
        $pdo->beginTransaction();

        // 1. PRIMEIRO: Verificar se existem imagens associadas
        $stmt = $pdo->prepare("SELECT caminho FROM produto_imagens WHERE IdProduto = ?");
        $stmt->execute([$id_eliminar]);
        $imagens_para_eliminar = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 2. Remover referências em carrinhos e desejos ANTES de eliminar o produto (remoção forçada de dependências)
        // Isto evita erros de integridade referencial (FK) quando o produto ainda constar em carrinhos/listas de desejos
        try {
            // Tentar remover de possíveis tabelas comuns; ignore erros caso não existam
            $pdo->prepare("DELETE FROM carrinho WHERE IdProduto = ?")->execute([$id_eliminar]);
        } catch (Exception $e) { /* tabela pode não existir; ignorar */ }
        try {
            $pdo->prepare("DELETE FROM desejos WHERE IdProduto = ?")->execute([$id_eliminar]);
        } catch (Exception $e) { /* tabela pode não existir; ignorar */ }
        try {
            // Alguns projetos usam nomes alternativos
            $pdo->prepare("DELETE FROM wishlist WHERE IdProduto = ?")->execute([$id_eliminar]);
        } catch (Exception $e) { /* tabela pode não existir; ignorar */ }
        try {
            $pdo->prepare("DELETE FROM cart WHERE IdProduto = ?")->execute([$id_eliminar]);
        } catch (Exception $e) { /* tabela pode não existir; ignorar */ }

        // 3. Eliminar registos das imagens primeiro para satisfazer a FK de produto_imagens
        $pdo->prepare("DELETE FROM produto_imagens WHERE IdProduto = ?")->execute([$id_eliminar]);

        // 4. Agora eliminar o produto (sem dependências de imagens)
        $stmt = $pdo->prepare("DELETE FROM produtos WHERE IdProduto = ?");
        $stmt->execute([$id_eliminar]);

        // 4. Limpar subcategorias vazias
        $stmt = $pdo->query("SELECT s.id FROM subcategorias s LEFT JOIN produtos p ON s.id = p.id_subcategoria WHERE p.id_subcategoria IS NULL");
        $eliminadas = $stmt->rowCount();
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $sub_id) {
            $pdo->prepare("DELETE FROM subcategorias WHERE id = ?")->execute([$sub_id]);
        }

        $pdo->commit();

        // 5. SÓ AQUI E DEPOIS DO COMMIT: Eliminar fisicamente as imagens
        foreach ($imagens_para_eliminar as $img) {
            if (file_exists($img)) {
                @unlink($img);
            }
        }

        $_SESSION['mensagem'] = 'Produto eliminado com sucesso!' . ($eliminadas > 0 ? " $eliminadas subcategoria(s) removida(s)." : '');

    } catch (Exception $e) {
        $pdo->rollBack();

        // IMPORTANTE: Se houve erro, NÃO eliminamos as imagens físicas!
        // Após a remoção forçada de dependências, não deveria ocorrer 23000. Caso ocorra, registar mensagem genérica.
        $_SESSION['mensagem'] = 'Erro ao eliminar produto: ' . $e->getMessage();
        $_SESSION['tipo'] = 'error';
    }
    header('Location: gerir_produtos.php');
    exit;
}
// --- FIM DA VERIFICAÇÃO POST ---

$upload_dir = '../public/imagens_produtos/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// Funções básicas
function criarOuObterSubcategoriaBD($pdo, $nome, $categoria_id) {
    $stmt = $pdo->prepare("SELECT id FROM subcategorias WHERE nome = ? AND id_categoria = ?");
    $stmt->execute([$nome, $categoria_id]);
    if ($sub = $stmt->fetch()) return $sub['id'];
    
    $stmt = $pdo->prepare("INSERT INTO subcategorias (nome, id_categoria) VALUES (?, ?)");
    $stmt->execute([$nome, $categoria_id]);
    return $pdo->lastInsertId();
}

function obterOuCriarSubcategoria($pdo, $nome_produto, $categoria_id) {
    $dicionario = ['elastico'=>'Elásticos','brinco'=>'Brincos','anel'=>'Anéis','colar'=>'Colares','pulseira'=>'Pulseiras','relogio'=>'Relógios','oculos'=>'Óculos'];
    
    $nome_limpo = preg_replace('/[^a-zA-ZÀ-ÿ0-9\s]/u', ' ', $nome_produto);
    $palavras = preg_split('/\s+/', mb_strtolower($nome_limpo, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
    
    foreach ($palavras as $palavra) {
        if (mb_strlen($palavra, 'UTF-8') < 3) continue;
        if (isset($dicionario[$palavra])) {
            return criarOuObterSubcategoriaBD($pdo, $dicionario[$palavra], $categoria_id);
        }
    }
    
    return criarOuObterSubcategoriaBD($pdo, mb_strlen($nome_produto, 'UTF-8') > 50 ? mb_substr($nome_produto, 0, 47, 'UTF-8') . '...' : $nome_produto, $categoria_id);
}

// Processar ações (exceto eliminar que já foi tratado acima)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acao, ['adicionar', 'editar'])) {
    // Validar CSRF
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem'] = 'Token CSRF inválido.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    // Rate limiting: max 30 operações por minuto
    if (!checkRateLimit('produto_gestao_' . $_SESSION['admin_id'], 30, 60)) {
        $_SESSION['mensagem'] = 'Muitas tentativas. Tente novamente mais tarde.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        $nome = trim($_POST['nome']);
        $descricao = trim($_POST['descricao'] ?? '');
        $preco = floatval(str_replace(',', '.', $_POST['preco']));
        $stock = intval($_POST['stock']);
        $categoria_id = !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null;
        $cor = trim($_POST['cor'] ?? '');
        $modelo = trim($_POST['modelo'] ?? '');
        
        $subcategoria_id = null;
        if ($categoria_id) {
            $subcategoria_id = obterOuCriarSubcategoria($pdo, $nome, $categoria_id);
        }
        
        if ($acao === 'adicionar') {
            $stmt = $pdo->prepare("INSERT INTO produtos (NomeProduto, Descricao, Preco, Estoque, id_categoria, id_subcategoria, cor, Modelo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nome, $descricao, $preco, $stock, $categoria_id, $subcategoria_id, $cor, $modelo]);
            $produto_id = $pdo->lastInsertId();
            $_SESSION['mensagem'] = 'Produto adicionado!';
        } else {
            $stmt = $pdo->prepare("UPDATE produtos SET NomeProduto=?, Descricao=?, Preco=?, Estoque=?, id_categoria=?, id_subcategoria=?, cor=?, Modelo=? WHERE IdProduto=?");
            $stmt->execute([$nome, $descricao, $preco, $stock, $categoria_id, $subcategoria_id, $cor, $modelo, $id]);
            $produto_id = $id;
            $_SESSION['mensagem'] = 'Produto atualizado!';
        }
        
        // Upload imagens
        if (!empty($_FILES['imagens']['name'][0])) {
            $imagens_count = 0;
            foreach ($_FILES['imagens']['name'] as $key => $name) {
                if ($_FILES['imagens']['error'][$key] === UPLOAD_ERR_OK && $imagens_count < 5) {
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $nome_img = uniqid('prod_') . '.' . $ext;
                    $caminho = $upload_dir . $nome_img;
                    
                    if (move_uploaded_file($_FILES['imagens']['tmp_name'][$key], $caminho)) {
                        $stmt = $pdo->prepare("INSERT INTO produto_imagens (IdProduto, caminho) VALUES (?, ?)");
                        $stmt->execute([$produto_id, $caminho]);
                        $imagens_count++;
                        
                        // Definir primeira imagem como principal
                        if ($imagens_count === 1) {
                            $stmt = $pdo->prepare("UPDATE produtos SET imagem = ? WHERE IdProduto = ?");
                            $stmt->execute([$caminho, $produto_id]);
                        }
                    }
                }
            }
            if ($imagens_count > 0) $_SESSION['mensagem'] .= " $imagens_count imagem(ns) carregada(s).";
        }
        
        $pdo->commit();
        header('Location: gerir_produtos.php');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        // VERIFICAÇÃO DE ERRO DE INTEGRIDADE PARA ADICIONAR/EDITAR
        if ($e->getCode() === '23000') {
            $_SESSION['mensagem'] = 'Produto no carrinho de cliente ou nos desejos do cliente';
        } else {
            $_SESSION['mensagem'] = 'Erro: ' . $e->getMessage();
        }
        $_SESSION['tipo'] = 'error';
    }
}

// Outras ações (POST com CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    // Validar CSRF para todas as ações POST
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['mensagem'] = 'Token CSRF inválido.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    // Rate limiting: max 30 operações por minuto
    if (!checkRateLimit('produto_gestao_' . $_SESSION['admin_id'], 30, 60)) {
        $_SESSION['mensagem'] = 'Muitas tentativas. Tente novamente mais tarde.';
        $_SESSION['tipo'] = 'error';
        header('Location: gerir_produtos.php');
        exit;
    }

    if ($_POST['acao'] === 'eliminar_imagem' && isset($_POST['id'], $_POST['imagem_id'])) {
        $id = intval($_POST['id']);
        $imagem_id = intval($_POST['imagem_id']);
        $stmt = $pdo->prepare("SELECT caminho FROM produto_imagens WHERE id = ? AND IdProduto = ?");
        $stmt->execute([$imagem_id, $id]);
        if ($img = $stmt->fetchColumn()) {
            if (file_exists($img)) @unlink($img);
            $pdo->prepare("DELETE FROM produto_imagens WHERE id = ? AND IdProduto = ?")->execute([$imagem_id, $id]);
            $_SESSION['mensagem'] = 'Imagem eliminada!';
        }
        header("Location: gerir_produtos.php?acao=editar&id=$id");
        exit;
    }

    if ($_POST['acao'] === 'definir_imagem_principal' && isset($_POST['id'], $_POST['imagem_id'])) {
        $id = intval($_POST['id']);
        $imagem_id = intval($_POST['imagem_id']);
        $stmt = $pdo->prepare("SELECT caminho FROM produto_imagens WHERE id = ? AND IdProduto = ?");
        $stmt->execute([$imagem_id, $id]);
        if ($img = $stmt->fetchColumn()) {
            $pdo->prepare("UPDATE produtos SET imagem = ? WHERE IdProduto = ?")->execute([$img, $id]);
            $_SESSION['mensagem'] = 'Imagem principal definida!';
        }
        header("Location: gerir_produtos.php?acao=editar&id=$id");
        exit;
    }

    if ($_POST['acao'] === 'limpar_subcategorias') {
        $stmt = $pdo->query("SELECT s.id FROM subcategorias s LEFT JOIN produtos p ON s.id = p.id_subcategoria WHERE p.id_subcategoria IS NULL");
        $eliminadas = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $sub_id) {
            $pdo->prepare("DELETE FROM subcategorias WHERE id = ?")->execute([$sub_id]);
            $eliminadas++;
        }
        $_SESSION['mensagem'] = "$eliminadas subcategoria(s) removida(s).";
        header('Location: gerir_produtos.php');
        exit;
    }
}

// Buscar dados
$categorias = $pdo->query("SELECT id, nome FROM categorias ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

// Buscar produtos com filtros
$where = [];
$params = [];
if (!empty($search)) {
    $where[] = "(p.NomeProduto LIKE ? OR p.Modelo LIKE ? OR p.cor LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}
if (!empty($categoria_filter)) {
    $where[] = "c.id = ?";
    $params[] = $categoria_filter;
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT p.*, s.nome as subcategoria_nome, c.nome as categoria_nome 
        FROM produtos p 
        LEFT JOIN subcategorias s ON p.id_subcategoria = s.id 
        LEFT JOIN categorias c ON s.id_categoria = c.id 
        $where_sql 
        ORDER BY p.data_submissao DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Produto para edição
$produto_edicao = null;
$imagens_produto = [];
if ($acao === 'editar' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE IdProduto = ?");
    $stmt->execute([$id]);
    $produto_edicao = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($produto_edicao) {
        $stmt = $pdo->prepare("SELECT id, caminho FROM produto_imagens WHERE IdProduto = ? ORDER BY id");
        $stmt->execute([$id]);
        $imagens_produto = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Contar subcategorias vazias para o modal
$stmt = $pdo->query("SELECT COUNT(s.id) as total_vazias 
                     FROM subcategorias s 
                     LEFT JOIN produtos p ON s.id = p.id_subcategoria 
                     WHERE p.id_subcategoria IS NULL");
$subcategorias_vazias = $stmt->fetch(PDO::FETCH_ASSOC)['total_vazias'] ?? 0;

// Mensagens
if (isset($_SESSION['mensagem'])) {
    $mensagem = $_SESSION['mensagem'];
    $tipo_mensagem = $_SESSION['tipo'] ?? 'success';
    unset($_SESSION['mensagem'], $_SESSION['tipo']);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Produtos</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    
    <style>
        .page-container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        .admin-container { display: flex; background: white; margin: 30px 0; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); min-height: 800px; }
        
        .admin-sidebar { width: 280px; background: var(--beige); padding: 200px 20px 30px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu li a { display: flex; align-items: center; text-decoration: none; color: var(--brown); padding: 15px 20px; border-radius: 10px; transition: all 0.3s; border: 1px solid transparent; }
        .sidebar-menu li a i { margin-right: 12px; font-size: 20px; width: 24px; text-align: center; }
        .sidebar-menu li a:hover { background: var(--light-blue); color: var(--black); border-color: var(--gold); }
        .sidebar-menu li.active a { background: var(--gold); color: white; font-weight: bold; border-color: var(--gold); }
        
        .admin-content { flex: 1; padding: 40px; background: white; }
        .page-header { text-align: center; margin-bottom: 40px; padding-bottom: 20px; border-bottom: 2px solid var(--beige); }
        .page-header h1 { font-size: 32px; color: var(--black); margin: 0 0 10px; font-weight: 600; }
        
        .stats-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, var(--gold), #e6c158); color: white; padding: 20px; border-radius: 12px; text-align: center; }
        .stat-number { font-size: 32px; font-weight: bold; margin-bottom: 5px; }
        
        .filters-container { background: var(--beige); border-radius: 12px; padding: 25px; border: 1px solid #e8dfca; margin-bottom: 30px; }
        .filter-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end; }
        .filter-input { width: 100%; padding: 12px 15px; border: 2px solid #e8dfca; border-radius: 8px; font-size: 14px; background: white; }
        .filter-input:focus { outline: none; border-color: var(--gold); }
        
        .btn { padding: 12px 24px; border: 2px solid var(--gold); background: transparent; border-radius: 25px; cursor: pointer; font-size: 14px; color: var(--gold); text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn:hover { background: var(--gold); color: white; }
        .btn-primary { background: var(--gold); color: white; }
        .btn-danger { color: #d95555; border-color: #d95555; background: transparent; }
        .btn-danger:hover { background: #d95555; color: white; }
        .btn-warning { color: #f59e0b; border-color: #f59e0b; background: transparent; }
        .btn-warning:hover { background: #f59e0b; color: white; }
        .btn-small { padding: 8px 16px; font-size: 13px; }
        
        .table-container { background: white; border-radius: 12px; border: 1px solid #e8dfca; overflow: hidden; margin-bottom: 30px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px; text-align: left; border-bottom: 1px solid #e8dfca; }
        th { background: var(--beige); color: var(--black); font-weight: 600; font-size: 14px; text-transform: uppercase; }
        tr:hover { background: #f9f7f2; }
        
        .produto-imagem { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; border: 2px solid #e8dfca; }
        .produto-nome { font-weight: 600; color: var(--black); margin-bottom: 5px; }
        .produto-info { font-size: 13px; color: var(--brown); }
        .preco-formatado { font-weight: 700; color: #2e8b57; }
        
        .stock-badge { padding: 6px 12px; border-radius: 15px; font-weight: 600; font-size: 12px; display: inline-block; }
        .stock-high { background: #e8f5e8; color: #2e8b57; }
        .stock-medium { background: #fef3c7; color: #92400e; }
        .stock-low { background: #f8d7da; color: #721c24; }
        .stock-none { background: #f3f4f6; color: #6b7280; }
        
        .actions { display: flex; gap: 8px; }
        .actions .btn-small { min-width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; padding: 0; }
        .actions form { display: inline; }
        
        .form-container { background: var(--beige); border-radius: 12px; padding: 30px; border: 1px solid #e8dfca; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-input { width: 100%; padding: 12px 15px; border: 2px solid #e8dfca; border-radius: 8px; font-size: 14px; background: white; }
        .form-input:focus { outline: none; border-color: var(--gold); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        
        .image-upload-container { border: 2px dashed #e8dfca; border-radius: 8px; padding: 20px; background: white; }
        .image-preview-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 15px; margin-top: 20px; }
        .image-preview-item { position: relative; border-radius: 8px; overflow: hidden; border: 2px solid #e8dfca; height: 120px; }
        .image-preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .image-preview-actions { position: absolute; top: 5px; right: 5px; display: flex; flex-direction: column; gap: 5px; }
        .btn-remove-image, .btn-main-image { background: rgba(0,0,0,0.7); color: white; border: none; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 12px; padding: 0; }
        .btn-remove-image:hover { background: #d95555; }
        .btn-main-image:hover { background: var(--gold); }
        
        .message { padding: 20px; margin: 20px 0; border-radius: 10px; font-weight: 500; border-left: 4px solid; }
        .message.success { background: #f0f9f0; color: #2e8b57; border-left-color: #2e8b57; }
        .message.error { background: #fef0f0; color: #d95555; border-left-color: #d95555; }
        
        /* Modal para eliminar produto - AJUSTADO PARA FICAR MAIS ALTO */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }
        
        .modal-content {
            background-color: white;
            margin: 10vh auto; /* Alterado: mais perto do topo */
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.2);
            animation: modalSlideIn 0.3s ease-out;
            position: relative;
        }
        
        .modal-header {
            margin-bottom: 20px;
            text-align: center;
        }
        
        .modal-header h3 {
            margin: 0;
            color: var(--black);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .modal-body {
            margin-bottom: 25px;
            text-align: center;
        }
        
        .modal-body p {
            color: var(--brown);
            font-size: 16px;
            margin: 10px 0;
        }
        
        .modal-body strong {
            color: var(--black);
            font-size: 18px;
            display: block;
            margin: 15px 0;
        }
        
        .modal-warning {
            background: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            text-align: left;
        }
        
        .modal-warning p {
            margin: 5px 0;
            font-size: 14px;
            color: #92400e;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        
        .subcategoria-count {
            font-size: 24px;
            font-weight: bold;
            color: #f59e0b;
            margin: 15px 0;
        }
        
        /* Animação para o modal */
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .admin-container { flex-direction: column; }
            .admin-sidebar { width: 100%; padding: 100px 20px; }
            .filter-row, .form-row { grid-template-columns: 1fr; }
            .stats-bar { grid-template-columns: 1fr; }
            table { display: block; overflow-x: auto; }
            .modal-content { 
                margin: 15vh auto; /* Ajustado para mobile */
                padding: 20px;
            }
            .modal-actions { flex-direction: column; }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="page-container">
        <div class="admin-container">
            <div class="admin-sidebar">
                <ul class="sidebar-menu">
                    <li><a href="backoffice.php"><i class="ri-dashboard-line"></i> Dashboard</a></li>
                    <li class="active"><a href="gerir_produtos.php"><i class="ri-shopping-bag-line"></i> Gerir Produtos</a></li>
                    <li><a href="gerir_categorias.php"><i class="ri-folder-open-line"></i> Categorias</a></li>
                    <li><a href="gerir_cliente.php"><i class="ri-user-line"></i> Clientes</a></li>
                    <li><a href="Venda.php"><i class="ri-shopping-cart-line"></i> Vendas</a></li>
                    <li><a href="Relatorio.php"><i class="ri-bar-chart-line"></i> Relatórios</a></li>
                    <li><a href="../public/logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <div class="admin-content">
                <div class="page-header">
                    <h1>Gerir Produtos</h1>
                    <p>Visualize e gerencie o catálogo de produtos</p>
                </div>
                
                <?php if (!empty($mensagem)): ?>
                    <div class="message <?php echo $tipo_mensagem === 'error' ? 'error' : 'success'; ?>">
                        <?php echo htmlspecialchars($mensagem); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($acao === 'listar'): ?>
                    <!-- Lista -->
                    <div class="stats-bar">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count($produtos); ?></div>
                            <div>Total Produtos</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo array_sum(array_column($produtos, 'Estoque')); ?></div>
                            <div>Unidades Stock</div>
                        </div>
                        <div class="stat-card">
                            <?php $valor = 0; foreach($produtos as $p) $valor += $p['Preco'] * $p['Estoque']; ?>
                            <div class="stat-number">€<?php echo number_format($valor, 2, ',', ' '); ?></div>
                            <div>Valor Stock</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-number"><?php echo count(array_filter($produtos, fn($p) => $p['Estoque'] == 0)); ?></div>
                            <div>Sem Stock</div>
                        </div>
                    </div>
                    
                    <div class="filters-container">
                        <form method="GET" class="filter-row">
                            <div><input type="text" name="search" class="filter-input" placeholder="Pesquisar..." value="<?php echo htmlspecialchars($search); ?>"></div>
                            <div>
                                <select name="categoria" class="filter-input">
                                    <option value="">Todas Categorias</option>
                                    <?php foreach($categorias as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoria_filter == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary"><i class="ri-search-line"></i> Pesquisar</button>
                                <?php if($search || $categoria_filter): ?>
                                    <a href="gerir_produtos.php" class="btn btn-outline" style="margin-top:8px;"><i class="ri-close-line"></i> Limpar</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;">
                        <h3 style="margin:0;">Lista de Produtos</h3>
                        <div>
                            <a href="?acao=adicionar" class="btn btn-primary"><i class="ri-add-line"></i> Adicionar</a>
                            <button type="button" class="btn btn-warning" onclick="showCleanSubcategoriesModal(<?php echo $subcategorias_vazias; ?>)">
                                <i class="ri-delete-bin-line"></i> Limpar Subcategorias
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr><th>Imagem</th><th>Produto</th><th>Preço</th><th>Stock</th><th>Categoria</th><th>Data</th><th>Ações</th></tr>
                            </thead>
                            <tbody>
                                <?php if(empty($produtos)): ?>
                                    <tr><td colspan="7" style="text-align:center;padding:60px 20px;color:var(--brown);">
                                        <i class="ri-inbox-line" style="font-size:64px;color:var(--gold);opacity:0.5;margin-bottom:20px;"></i>
                                        <h3 style="margin:0 0 10px;">Nenhum produto</h3>
                                        <a href="?acao=adicionar" class="btn btn-primary" style="margin-top:12px;"><i class="ri-add-line"></i> Adicionar Produto</a>
                                    </td></tr>
                                <?php else: foreach($produtos as $p): 
                                    $estoque = intval($p['Estoque']);
                                    $stock_class = $estoque == 0 ? 'stock-none' : ($estoque <= 5 ? 'stock-low' : ($estoque <= 20 ? 'stock-medium' : 'stock-high'));
                                ?>
                                    <tr>
                                        <td>
                                            <?php if(!empty($p['imagem'])): ?>
                                                <img src="<?php echo htmlspecialchars($p['imagem']); ?>" class="produto-imagem">
                                            <?php else: ?>
                                                <div style="width:60px;height:60px;background:#fbfdff;border-radius:8px;display:flex;align-items:center;justify-content:center;border:2px dashed #e6eef8;color:#cbd5e1;">
                                                    <i class="ri-image-line" style="font-size:20px"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="produto-nome"><?php echo htmlspecialchars($p['NomeProduto']); ?></div>
                                            <?php if($p['Modelo']): ?><div class="produto-info">Modelo: <?php echo htmlspecialchars($p['Modelo']); ?></div><?php endif; ?>
                                            <?php if($p['cor']): ?><div class="produto-info">Cor: <?php echo htmlspecialchars($p['cor']); ?></div><?php endif; ?>
                                        </td>
                                        <td class="preco-formatado"><?php echo number_format($p['Preco'], 2, ',', ' '); ?> €</td>
                                        <td><span class="stock-badge <?php echo $stock_class; ?>"><?php echo $p['Estoque']; ?> unidades</span></td>
                                        <td>
                                            <?php if($p['categoria_nome']): ?>
                                                <div style="font-weight:600;"><?php echo htmlspecialchars($p['categoria_nome']); ?></div>
                                                <?php if($p['subcategoria_nome']): ?><div class="produto-info"><?php echo htmlspecialchars($p['subcategoria_nome']); ?></div><?php endif; ?>
                                            <?php else: ?>
                                                <em style="color:#9ca3af">Sem categoria</em>
                                            <?php endif; ?>
                                        </td>
                                        <td><div class="produto-info"><?php echo date('d/m/Y', strtotime($p['data_submissao'])); ?></div></td>
                                        <td>
                                            <div class="actions">
                                                <a href="gerir_produtos.php?acao=editar&id=<?php echo $p['IdProduto']; ?>" class="btn btn-outline btn-small" title="Editar">
                                                    <i class="ri-edit-line"></i>
                                                </a>
                                                
                                                <!-- Botão para abrir modal de eliminação -->
                                                <button type="button" class="btn btn-danger btn-small" title="Eliminar"
                                                        onclick="showDeleteModal(<?php echo $p['IdProduto']; ?>, '<?php echo addslashes($p['NomeProduto']); ?>', '<?php echo $p['Estoque']; ?>', '<?php echo $p['categoria_nome'] ?? 'Sem categoria'; ?>', '<?php echo date('d/m/Y', strtotime($p['data_submissao'])); ?>')">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                <?php elseif($acao === 'adicionar' || ($acao === 'editar' && $produto_edicao)): ?>
                    <!-- Formulário -->
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;">
                        <h2 style="margin:0;"><?php echo $acao === 'adicionar' ? 'Adicionar Produto' : 'Editar Produto'; ?></h2>
                        <a href="gerir_produtos.php" class="btn btn-outline"><i class="ri-arrow-left-line"></i> Voltar</a>
                    </div>
                    
                    <div class="form-container">
                        <form method="POST" enctype="multipart/form-data" action="gerir_produtos.php?acao=<?php echo $acao; ?><?php echo $acao === 'editar' ? '&id='.$id : ''; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                            <div class="form-group">
                                <label>Nome do Produto *</label>
                                <input type="text" name="nome" class="form-input" required value="<?php echo htmlspecialchars($produto_edicao['NomeProduto'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label>Descrição</label>
                                <textarea name="descricao" class="form-input" rows="5"><?php echo htmlspecialchars($produto_edicao['Descricao'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Preço (€) *</label>
                                    <input type="number" step="0.01" min="0.01" name="preco" class="form-input" required value="<?php echo htmlspecialchars($produto_edicao['Preco'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Stock *</label>
                                    <input type="number" min="0" name="stock" class="form-input" required value="<?php echo htmlspecialchars($produto_edicao['Estoque'] ?? 0); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Categoria *</label>
                                <select name="categoria_id" class="form-input" required>
                                    <option value="">Selecionar</option>
                                    <?php foreach($categorias as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo ($produto_edicao['id_categoria'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Modelo</label>
                                    <input type="text" name="modelo" class="form-input" value="<?php echo htmlspecialchars($produto_edicao['Modelo'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Cor</label>
                                    <input type="text" name="cor" class="form-input" value="<?php echo htmlspecialchars($produto_edicao['cor'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Imagens (Máx. 5)</label>
                                <div class="image-upload-container">
                                    <div style="text-align:center;padding:20px;">
                                        <i class="ri-image-add-line" style="font-size:48px;color:var(--gold);margin-bottom:10px;"></i>
                                        <p>Clique para selecionar imagens</p>
                                        <input type="file" name="imagens[]" multiple accept="image/*" class="form-input" style="margin-top:10px;">
                                    </div>

                                    <?php if($acao === 'editar' && !empty($imagens_produto)): ?>
                                        <div style="margin-top:20px;">
                                            <h4 style="margin-bottom:15px;">Imagens Atuais (<?php echo count($imagens_produto); ?>/5)</h4>
                                            <div class="image-preview-grid">
                                                <?php foreach($imagens_produto as $img):
                                                    $is_main = $produto_edicao['imagem'] === $img['caminho'];
                                                ?>
                                                    <div class="image-preview-item">
                                                        <img src="<?php echo htmlspecialchars($img['caminho']); ?>">
                                                        <?php if($is_main): ?><div style="position:absolute;bottom:5px;left:5px;background:var(--gold);color:white;padding:2px 6px;border-radius:10px;font-size:10px;font-weight:bold;">Principal</div><?php endif; ?>
                                                        <div class="image-preview-actions">
                                                            <?php if(!$is_main): ?>
                                                                <button type="button" class="btn-main-image" title="Definir principal" onclick="acaoImagem('definir_imagem_principal', <?php echo $img['id']; ?>)"><i class="ri-star-line"></i></button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn-remove-image" title="Eliminar imagem" onclick="acaoImagem('eliminar_imagem', <?php echo $img['id']; ?>)"><i class="ri-close-line"></i></button>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div style="display:flex;gap:12px;align-items:center;padding-top:20px;border-top:1px solid #e8dfca">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $acao === 'adicionar' ? '<i class="ri-save-line"></i> Adicionar' : '<i class="ri-save-line"></i> Atualizar'; ?>
                                </button>
                                <a href="gerir_produtos.php" class="btn btn-outline">Cancelar</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- Modal para eliminar produto -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="ri-delete-bin-line" style="color:#d95555;"></i> Eliminar Produto</h3>
            </div>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="acao" value="eliminar">
                <input type="hidden" name="id" id="modalProdutoId">

                <div class="modal-body">
                    <p>⚠️ <strong>Tem a certeza que deseja eliminar este produto?</strong></p>
                    
                    <div id="modalProdutoInfo">
                        <!-- As informações do produto serão inseridas aqui via JavaScript -->
                    </div>
                    
                    <div class="modal-warning">
                        <p><i class="ri-alert-line"></i> <strong>Atenção:</strong> Esta ação é irreversível!</p>
                        <p><i class="ri-alert-line"></i> Todas as imagens do produto serão eliminadas.</p>
                        <p><i class="ri-alert-line"></i> Subcategorias sem produtos serão removidas automaticamente.</p>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn" onclick="closeDeleteModal()">
                        <i class="ri-close-line"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="ri-delete-bin-line"></i> Sim, Eliminar Produto
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal para limpar subcategorias -->
    <div id="cleanSubcategoriesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="ri-delete-bin-line" style="color:#f59e0b;"></i> Limpar Subcategorias</h3>
            </div>

            <form method="POST" id="cleanSubcategoriesForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="acao" value="limpar_subcategorias">

                <div class="modal-body">
                    <p>⚠️ <strong>Tem a certeza que deseja limpar subcategorias vazias?</strong></p>

                    <div class="subcategoria-count" id="modalSubcategoriaCount">
                        <!-- O número de subcategorias vazias será inserido aqui via JavaScript -->
                    </div>

                    <p>Esta ação irá remover automaticamente todas as subcategorias que não têm produtos associados.</p>

                    <div class="modal-warning">
                        <p><i class="ri-alert-line"></i> <strong>Atenção:</strong> Esta ação é irreversível!</p>
                        <p><i class="ri-alert-line"></i> Apenas subcategorias vazias serão removidas.</p>
                        <p><i class="ri-alert-line"></i> Subcategorias com produtos não serão afetadas.</p>
                    </div>

                    <div id="noSubcategoriesMessage" style="display:none;">
                        <div style="text-align:center; padding:20px; background:#f0f9f0; border-radius:8px; margin:15px 0;">
                            <i class="ri-checkbox-circle-line" style="color:#2e8b57; font-size:24px;"></i>
                            <p style="color:#2e8b57; margin:10px 0 0 0;">Não existem subcategorias vazias para limpar.</p>
                        </div>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn" onclick="closeCleanSubcategoriesModal()">
                        <i class="ri-close-line"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-warning" id="confirmCleanButton">
                        <i class="ri-delete-bin-line"></i> Sim, Limpar Subcategorias
                    </button>
                </div>
            </form>
        </div>
    </div>
    
   <script>
        function acaoImagem(acao, imagemId) {
            if (!confirm('Tem a certeza?')) return;
            const dados = new FormData();
            dados.append('csrf_token', '<?php echo generateCsrfToken(); ?>');
            dados.append('acao', acao);
            dados.append('id', '<?php echo $id; ?>');
            dados.append('imagem_id', imagemId);
            fetch('gerir_produtos.php', { method: 'POST', body: dados })
                .then(() => location.reload());
        }

        // Função para mostrar o modal de eliminação de produto
        function showDeleteModal(produtoId, produtoNome, produtoStock, produtoCategoria, produtoData) {
            document.getElementById('modalProdutoId').value = produtoId;
            const produtoInfo = `
                <p><strong>Nome:</strong> ${produtoNome}</p>
                <p><strong>Stock:</strong> ${produtoStock} unidades</p>
                <p><strong>Categoria:</strong> ${produtoCategoria}</p>
                <p><strong>Data de criação:</strong> ${produtoData}</p>
            `;
            document.getElementById('modalProdutoInfo').innerHTML = produtoInfo;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            document.getElementById('modalProdutoInfo').innerHTML = '';
        }

        function showCleanSubcategoriesModal(subcategoriasVazias) {
            document.getElementById('modalSubcategoriaCount').innerHTML = `
                ${subcategoriasVazias} subcategoria(s) vazia(s)
            `;
            if (subcategoriasVazias === 0) {
                document.getElementById('noSubcategoriesMessage').style.display = 'block';
                document.getElementById('confirmCleanButton').style.display = 'none';
            } else {
                document.getElementById('noSubcategoriesMessage').style.display = 'none';
                document.getElementById('confirmCleanButton').style.display = 'inline-flex';
            }
            document.getElementById('cleanSubcategoriesModal').style.display = 'block';
        }

        function closeCleanSubcategoriesModal() {
            document.getElementById('cleanSubcategoriesModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const deleteModal = document.getElementById('deleteModal');
            const cleanModal = document.getElementById('cleanSubcategoriesModal');
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
            if (event.target === cleanModal) {
                closeCleanSubcategoriesModal();
            }
        }
    </script>
</body>
</html>