<?php
session_start();
include '../config/autologin.php';
require_once '../config/conexao.php';

if (!isset($_SESSION['cliente_id'])) {
    header('Location: ../public/conta.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Meus Produtos | RecyLover</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
:root {
--main-green: rgb(116, 66, 34);
--secondary-green: #5f6f52;
--text-color: #333;
--bg-color: #F0F0F0;
--accent-color: white;
--font-family: 'Open Sans', sans-serif;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body, html { font-family: var(--font-family); background-color: var(--bg-color); color: var(--text-color); height: 100%; }
header { background-color: var(--main-green); }
.navbar { display: flex; justify-content: space-between; align-items: center; padding: 1rem 2rem; }
.logo { font-size: 1.5rem; font-weight: bold; color: white; text-decoration: none; }
.nav-links { list-style: none; display: flex; gap: 1.5rem; }
.nav-links li a { color: white; text-decoration: none; font-weight: 500; }
.search-form { display: flex; justify-content: center; align-items: center; margin: 20px 0; }
.search-form input { padding: 12px 20px; border-radius: 4px; border: 1px solid #ccc; font-size: 1.1rem; width: 100%; max-width: 600px; }
.search-form button { padding: 12px 20px; background-color: var(--accent-color); border: none; border-radius: 4px; cursor: pointer; font-size: 1.1rem; }
.hero { background-color: var(--secondary-green); color: white; text-align: center; padding: 4rem 1rem; }
.main-content { display: flex; max-width: 1200px; margin: 3rem auto; padding: 0 1rem; gap: 2rem; }
.sidebar { width: 250px; background: #fff; border-radius: 14px; box-shadow: 0 4px 24px rgba(116,66,34,0.08); padding: 2rem 1.2rem 2rem 1.2rem; height: fit-content; margin-top: 1.5rem; display: flex; flex-direction: column; gap: 1.5rem; min-width: 220px; max-height: 80vh; overflow-y: auto; }
.sidebar-card { background: #f8f6f4; border-radius: 10px; box-shadow: 0 1px 6px rgba(116,66,34,0.04); padding: 1.1rem 1rem 0.7rem 1rem; margin-bottom: 0.5rem; }
.sidebar-card h3 { color: var(--main-green); font-size: 1.1rem; margin-bottom: 0.7rem; font-weight: bold; letter-spacing: 0.5px; }
.sidebar-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.3rem; }
.sidebar-list li label, .sidebar-list li a { display: flex; align-items: center; gap: 8px; color: var(--main-green); font-size: 1rem; padding: 6px 10px; border-radius: 6px; cursor: pointer; transition: background 0.18s, color 0.18s; text-decoration: none; }
.sidebar-list li label:hover, .sidebar-list li a:hover, .sidebar-list li a.active { background: #f0e6e0; color: #7a4a1a; font-weight: bold; }
.sidebar-list input[type="radio"] { accent-color: rgb(116,66,34); margin-right: 6px; transform: scale(1.1); }
.sidebar button[type="submit"] { margin-top: 1.5rem; width: 100%; background: var(--main-green); color: #fff; border: none; border-radius: 8px; padding: 12px 0; font-weight: bold; font-size: 1.08rem; letter-spacing: 0.5px; box-shadow: 0 2px 8px rgba(116,66,34,0.07); cursor: pointer; transition: background 0.18s; }
.sidebar button[type="submit"]:hover { background: #7a4a1a; }
.products { flex: 1; }
.products h2 { text-align: center; color: var(--main-green); font-size: 2rem; margin-bottom: 2rem; }
.product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 2rem; }
.product-card { background-color: #fff; border: 1px solid #ccc; padding: 1rem; border-radius: 6px; text-align: center; }
.product-card img { max-width: 100%; height: auto; margin-bottom: 1rem; }
.product-card h3 { color: var(--main-green); margin-bottom: 0.5rem; }
.add-to-cart { background-color: var(--main-green); color: white; padding: 10px 16px; border: none; border-radius: 4px; cursor: pointer; }
.cart-button { position: fixed; bottom: 20px; right: 20px; background-color: rgb(30, 138, 131); color: white; padding: 10px 20px; border-radius: 50%; font-size: 24px; text-decoration: none; display: flex; align-items: center; justify-content: center; box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
.cart-count { position: absolute; top: -5px; right: -5px; background-color: red; color: white; border-radius: 50%; padding: 5px 10px; font-size: 14px; }
.user-info { background-color: var(--main-brown); padding: 8px 16px; text-align: right; color: white; font-size: 14px; margin: 0; border-bottom: 1px solid transparent; }
.user-info a { color: white; margin-left: 10px; text-decoration: none; }
.user-info a:hover { text-decoration: underline; }
footer { background-color: #f0f0f0; text-align: center; padding: 1rem 0; margin-top: 3rem; }
</style>
</head>
<body>
<header>
<nav class="navbar">
<div class="navbar-left" style="display: flex; align-items: center; gap: 18px;">
<a href="index.php" class="logo">RecyLover</a>
<a href="submeter_produto.php" class="add-to-cart" style="background: rgb(116,66,34); font-size: 1rem; padding: 8px 18px; border-radius: 6px; margin-left: 8px; text-decoration: none;">Vender Produto</a>
</div>
<form class="search-form" action="pesquisa.php" method="GET">
<input type="text" name="q" placeholder="Pesquisar produtos..." />
<button type="submit"><i class="fas fa-search"></i></button>
</form>
<div class="navbar-right">
<ul class="nav-links">
<li><a href="../public/edit_perfil.php"><img src="edit_perfil.png" style="width: 36px; height: 36px;"></a></li>
<li><a href="index.php">Início</a></li>
<li><a href="../public/sobre_nos.php">Sobre</a></li>
<li><a href="../public/contacto.php">Contato</a></li>
</ul>
<a href="../public/carrinho.php" class="cart-button">
<i class="fas fa-shopping-cart"></i>
<span class="cart-count"><?php echo $_SESSION['cartCount'] ?? 0; ?></span>
</a>
<div class="user-info" style="background: none; padding: 0; color: white; border: none;">
<span>Bem-vindo, <?= htmlspecialchars($_SESSION['nome']) ?>!</span>
<a href="../public/logout.php">Sair</a>
</div>
</div>
</nav>
</header>
<section class="hero">
<div class="hero-content">
<h1>Meus Produtos</h1>
</div>
</section>
<?php
$stmtCat = $conn->query("SELECT ID_Categoria, Nome_Categoria FROM categorias");
$categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);
$categoriaSelecionada = isset($_GET['categoria']) ? $_GET['categoria'] : '';
$stmtTipos = $conn->query("SELECT DISTINCT SUBSTRING_INDEX(Nome_Produto, ' ', 1) as Tipo FROM Produtos WHERE ID_Cliente = " . intval($_SESSION['cliente_id']));
$tipos_roupa = $stmtTipos->fetchAll(PDO::FETCH_COLUMN);
$tamanhos = ['XS', 'S', 'M', 'L', 'XL'];
$estados = [ 'Novo' => 'Nova', 'Semiusado' => 'Semi', 'Usado' => 'usada' ];
$stmtCor = $conn->query("SELECT DISTINCT Cor FROM Produtos WHERE Cor IS NOT NULL AND Cor != '' AND ID_Cliente = " . intval($_SESSION['cliente_id']));
$cores = $stmtCor->fetchAll(PDO::FETCH_COLUMN);
$tipoSelecionado = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$tamanhoSelecionado = isset($_GET['tamanho']) ? $_GET['tamanho'] : '';
$estadoSelecionado = isset($_GET['estado']) ? $_GET['estado'] : '';
$corSelecionada = isset($_GET['cor']) ? $_GET['cor'] : '';
?>
<main>
<div class="main-content">
<aside class="sidebar">
<form method="get">
<div class="sidebar-card">
<h3>Categorias</h3>
<select name="categoria" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:6px;border:1.2px solid #ccc;margin-bottom:10px;">
<option value="">Todas</option>
<?php foreach ($categorias as $cat): ?>
<option value="<?= $cat['ID_Categoria'] ?>" <?= $categoriaSelecionada == $cat['ID_Categoria'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['Nome_Categoria']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="sidebar-card">
<h3>Tipo</h3>
<select name="tipo" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:6px;border:1.2px solid #ccc;margin-bottom:10px;">
<option value="">Qualquer</option>
<?php foreach ($tipos_roupa as $tipo): ?>
<option value="<?= htmlspecialchars($tipo) ?>" <?= $tipoSelecionado == $tipo ? 'selected' : '' ?>><?= htmlspecialchars($tipo) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="sidebar-card">
<h3>Tamanho</h3>
<select name="tamanho" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:6px;border:1.2px solid #ccc;margin-bottom:10px;">
<option value="">Qualquer</option>
<?php foreach ($tamanhos as $tam): ?>
<option value="<?= $tam ?>" <?= $tamanhoSelecionado == $tam ? 'selected' : '' ?>><?= $tam ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="sidebar-card">
<h3>Estado</h3>
<select name="estado" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:6px;border:1.2px solid #ccc;margin-bottom:10px;">
<option value="">Qualquer</option>
<?php foreach (array_keys($estados) as $estado): ?>
<option value="<?= $estado ?>" <?= $estadoSelecionado == $estado ? 'selected' : '' ?>><?= $estado ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="sidebar-card">
<h3>Cor</h3>
<select name="cor" onchange="this.form.submit()" style="width:100%;padding:8px 10px;border-radius:6px;border:1.2px solid #ccc;margin-bottom:10px;">
<option value="">Qualquer</option>
<?php foreach ($cores as $cor): ?>
<option value="<?= htmlspecialchars($cor) ?>" <?= $corSelecionada == $cor ? 'selected' : '' ?>><?= htmlspecialchars($cor) ?></option>
<?php endforeach; ?>
</select>
</div>
</form>
</aside>
<section class="products">
<h2>Meus Produtos</h2>
<div class="product-grid">
<?php
$where = ["ID_Cliente = ?"];
$params = [$_SESSION['cliente_id']];
if ($categoriaSelecionada) {
    $where[] = "ID_Categoria = ?";
    $params[] = $categoriaSelecionada;
}
if ($tipoSelecionado) {
    $where[] = "Nome_Produto LIKE ?";
    $params[] = "%$tipoSelecionado%";
}
if ($tamanhoSelecionado) {
    $where[] = "Tamanho = ?";
    $params[] = $tamanhoSelecionado;
}
if ($estadoSelecionado) {
    $like = $estados[$estadoSelecionado] ?? $estadoSelecionado;
    $where[] = "Descricao LIKE ?";
    $params[] = "%$like%";
}
if ($corSelecionada) {
    $where[] = "Cor = ?";
    $params[] = $corSelecionada;
}
$sql = "SELECT ID_Produto, Nome_Produto, Descricao, Preco, Imagem FROM Produtos";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($produtos as $produto): ?>
<div class="product-card">
<a href="../public/produto.php?id=<?php echo $produto['ID_Produto']; ?>">
<img src="<?php echo htmlspecialchars($produto['Imagem']); ?>" alt="<?php echo htmlspecialchars($produto['Nome_Produto']); ?>" class="product-image">
<h3><?php echo htmlspecialchars($produto['Nome_Produto']); ?></h3>
</a>
<p><strong>Estado:</strong> <?php echo htmlspecialchars($produto['Descricao']); ?></p>
<p><strong>Preço:</strong> €<?php echo number_format($produto['Preco'], 2); ?></p>
</div>
<?php endforeach; ?>
</div>
</section>
</div>
</main>
<footer>
<p>&copy; 2025 RecyLover. Todos os direitos reservados.</p>
</footer>
<script>
function atualizarContadorCarrinho() {
fetch('../ajax/obter_contador_carrinho.php', { cache: 'no-cache' })
.then(res => res.json())
.then(data => {
document.querySelectorAll('.cart-count').forEach(el => el.textContent = data.cartCount);
});
}
document.addEventListener('DOMContentLoaded', atualizarContadorCarrinho);
</script>
</body>
</html>

