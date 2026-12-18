<?php
/**
 * Submit Product - Admin Only
 * Uses unified admin authentication
 */

require_once __DIR__ . '/../config/config.php';
initSecureSession();
addSecurityHeaders();

require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/admin_functions.php';

// Require admin authentication
requireAdmin();

// Buscar categorias e subcategorias
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nome")->fetchAll();
$subcategorias = $pdo->query("SELECT sc.*, c.nome as categoria_nome
                             FROM subcategorias sc
                             LEFT JOIN categorias c ON sc.id_categoria = c.id
                             ORDER BY c.nome, sc.nome")->fetchAll();

$mensagem = '';
$erro = '';

// Processar o formulário de submissão
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $erro = 'Token de segurança inválido.';
    } else {
        try {
            $pdo->beginTransaction();

            // Dados básicos do produto
            $nome = trim($_POST['nome'] ?? '');
            $modelo = trim($_POST['modelo'] ?? '');
            $preco = floatval(str_replace(',', '.', $_POST['preco'] ?? 0));
            $estoque = intval($_POST['estoque'] ?? 0);
            $id_subcategoria = !empty($_POST['id_subcategoria']) ? intval($_POST['id_subcategoria']) : NULL;
            $cor = trim($_POST['cor'] ?? '');
            $descricao = trim($_POST['descricao'] ?? '');
            $material = trim($_POST['material'] ?? '');
            $tamanho = trim($_POST['tamanho'] ?? '');
            $peso = floatval(str_replace(',', '.', $_POST['peso'] ?? 0));

            // Validate required fields
            if (empty($nome)) {
                throw new Exception('Nome do produto é obrigatório.');
            }
            if ($preco <= 0) {
                throw new Exception('Preço deve ser maior que zero.');
            }
            if ($estoque < 0) {
                throw new Exception('Estoque não pode ser negativo.');
            }

            // Inserir o produto
            $stmt = $pdo->prepare("INSERT INTO produtos
                                  (NomeProduto, Modelo, Preco, Estoque, id_subcategoria, cor, Descricao, material, tamanho, peso)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->execute([$nome, $modelo, $preco, $estoque, $id_subcategoria, $cor, $descricao, $material, $tamanho, $peso]);

            $id_produto = $pdo->lastInsertId();

            // Processar imagens com validação segura
            if (!empty($_FILES['imagens']['name'][0])) {
                $upload_dir = '../public/imagens_produtos/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB
                $uploaded_count = 0;

                for ($i = 0; $i < count($_FILES['imagens']['name']); $i++) {
                    if ($_FILES['imagens']['error'][$i] === UPLOAD_ERR_OK) {
                        // Validate file size
                        if ($_FILES['imagens']['size'][$i] > $max_size) {
                            continue; // Skip oversized files
                        }

                        // Validate MIME type
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_file($finfo, $_FILES['imagens']['tmp_name'][$i]);
                        finfo_close($finfo);

                        if (!in_array($mime, $allowed_types, true)) {
                            continue; // Skip invalid file types
                        }

                        // Generate secure filename
                        $ext = match($mime) {
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/gif' => 'gif',
                            'image/webp' => 'webp',
                            default => 'jpg'
                        };
                        $nome_arquivo = bin2hex(random_bytes(16)) . '.' . $ext;
                        $caminho_completo = $upload_dir . $nome_arquivo;

                        if (move_uploaded_file($_FILES['imagens']['tmp_name'][$i], $caminho_completo)) {
                            // Primeira imagem é definida como principal
                            $principal = ($uploaded_count === 0) ? 1 : 0;
                            $ordem = $uploaded_count + 1;

                            $stmt_img = $pdo->prepare("INSERT INTO produto_imagens
                                                    (IdProduto, caminho, principal, ordem)
                                                    VALUES (?, ?, ?, ?)");
                            $stmt_img->execute([$id_produto, $caminho_completo, $principal, $ordem]);
                            $uploaded_count++;
                        }
                    }
                }
            }

            $pdo->commit();
            $mensagem = 'Produto cadastrado com sucesso!';

        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = 'Erro ao cadastrar produto: ' . $e->getMessage();
        }
    }
}

// Generate CSRF token for form
$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Produto - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 20px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #333333, #d4af37); color: white; padding: 30px; text-align: center; }
        .header h1 { font-size: 2.5em; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 1.1em; }
        .form-container { padding: 40px; }
        .mensagem { padding: 15px; margin-bottom: 20px; border-radius: 8px; text-align: center; font-weight: 500; }
        .sucesso { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .erro { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full-width { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        input, select, textarea { width: 100%; padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 16px; transition: all 0.3s; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #d4af37; box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        textarea { height: 100px; resize: vertical; }
        .file-upload { border: 2px dashed #d4af37; padding: 30px; text-align: center; border-radius: 8px; background: #fafafa; cursor: pointer; transition: all 0.3s; }
        .file-upload:hover { background: #f0f0f0; }
        .file-upload i { font-size: 48px; color: #d4af37; margin-bottom: 10px; }
        .file-list { margin-top: 10px; font-size: 14px; color: #666; }
        .btn-submit { background: linear-gradient(135deg, #333333, #000000); color: white; border: none; padding: 15px 30px; font-size: 18px; border-radius: 8px; cursor: pointer; transition: all 0.3s; font-weight: 600; width: 100%; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .voltar-link { display: inline-block; margin-top: 20px; color: #d4af37; text-decoration: none; font-weight: 600; transition: color 0.3s; }
        .voltar-link:hover { color: #b8941f; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .form-container { padding: 20px; } .header h1 { font-size: 2em; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="ri-add-circle-line"></i> Cadastrar Produto</h1>
            <p>Adicione novos produtos à loja Dreams</p>
        </div>

        <div class="form-container">
            <?php if ($mensagem): ?>
                <div class="mensagem sucesso"><i class="ri-checkbox-circle-line"></i> <?php echo htmlspecialchars($mensagem); ?></div>
            <?php endif; ?>
            <?php if ($erro): ?>
                <div class="mensagem erro"><i class="ri-error-warning-line"></i> <?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="formProduto">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nome">Nome do Produto *</label>
                        <input type="text" id="nome" name="nome" required>
                    </div>
                    <div class="form-group">
                        <label for="modelo">Modelo/Referência</label>
                        <input type="text" id="modelo" name="modelo">
                    </div>
                    <div class="form-group">
                        <label for="preco">Preço (€) *</label>
                        <input type="number" id="preco" name="preco" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="estoque">Estoque *</label>
                        <input type="number" id="estoque" name="estoque" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="id_categoria">Categoria</label>
                        <select id="id_categoria" name="id_categoria">
                            <option value="">Selecione uma categoria</option>
                            <?php foreach ($categorias as $categoria): ?>
                                <option value="<?php echo $categoria['id']; ?>"><?php echo htmlspecialchars($categoria['nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_subcategoria">Subcategoria</label>
                        <select id="id_subcategoria" name="id_subcategoria">
                            <option value="">Selecione uma subcategoria</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cor">Cor</label>
                        <input type="text" id="cor" name="cor" placeholder="Ex: Preto, Vermelho, Prata...">
                    </div>
                    <div class="form-group">
                        <label for="material">Material</label>
                        <input type="text" id="material" name="material" placeholder="Ex: Ouro 18k, Prata, Aço...">
                    </div>
                    <div class="form-group">
                        <label for="tamanho">Tamanho</label>
                        <input type="text" id="tamanho" name="tamanho" placeholder="Ex: P, M, G, Único...">
                    </div>
                    <div class="form-group">
                        <label for="peso">Peso (kg)</label>
                        <input type="number" id="peso" name="peso" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="form-group full-width">
                        <label for="descricao">Descrição do Produto</label>
                        <textarea id="descricao" name="descricao" placeholder="Descreva as características do produto..."></textarea>
                    </div>
                    <div class="form-group full-width">
                        <label>Imagens do Produto *</label>
                        <div class="file-upload" onclick="document.getElementById('imagens').click()">
                            <i class="ri-image-add-line"></i>
                            <p>Clique para selecionar imagens</p>
                            <small>Formatos: JPG, PNG, GIF, WebP | Máx. 5MB por imagem</small>
                            <div class="file-list" id="fileList">Nenhum arquivo selecionado</div>
                        </div>
                        <input type="file" id="imagens" name="imagens[]" multiple accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;" onchange="updateFileList()" required>
                    </div>
                </div>
                <button type="submit" class="btn-submit"><i class="ri-save-line"></i> Cadastrar Produto</button>
            </form>
            <a href="admin_painel.php" class="voltar-link"><i class="ri-arrow-left-line"></i> Voltar ao Painel Admin</a>
        </div>
    </div>

    <script>
        // Atualizar subcategorias quando categoria for selecionada
        document.getElementById('id_categoria').addEventListener('change', function() {
            const categoriaId = this.value;
            const subcategoriaSelect = document.getElementById('id_subcategoria');
            subcategoriaSelect.innerHTML = '<option value="">Selecione uma subcategoria</option>';
            if (categoriaId) {
                fetch('buscar_subcategorias.php?categoria_id=' + categoriaId)
                    .then(response => response.json())
                    .then(data => {
                        data.forEach(subcat => {
                            const option = document.createElement('option');
                            option.value = subcat.id;
                            option.textContent = subcat.nome;
                            subcategoriaSelect.appendChild(option);
                        });
                    });
            }
        });

        // Atualizar lista de arquivos selecionados
        function updateFileList() {
            const input = document.getElementById('imagens');
            const fileList = document.getElementById('fileList');
            if (input.files.length > 0) {
                fileList.innerHTML = `${input.files.length} arquivo(s) selecionado(s)`;
            } else {
                fileList.innerHTML = 'Nenhum arquivo selecionado';
            }
        }

        // Validação do formulário
        document.getElementById('formProduto').addEventListener('submit', function(e) {
            const preco = document.getElementById('preco').value;
            const estoque = document.getElementById('estoque').value;
            if (preco <= 0) { alert('O preço deve ser maior que zero!'); e.preventDefault(); return false; }
            if (estoque < 0) { alert('O estoque não pode ser negativo!'); e.preventDefault(); return false; }
        });
    </script>
</body>
</html>