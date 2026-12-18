<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/autologin.php';
require_once __DIR__ . '/../config/encryption.php';
require_once __DIR__ . '/../config/desencript.php';

initSecureSession();
addSecurityHeaders();

if (!isset($_SESSION['cliente_id'])) {
    header('Location: conta.php');
    exit;
}

$cliente_id = $_SESSION['cliente_id'];

// Buscar endereços do cliente
$enderecos = [];
try {
    $stmt = $conn->prepare("SELECT * FROM enderecos_cliente WHERE cliente_id = ? ORDER BY created_at DESC");
    $stmt->execute([$cliente_id]);
    $enderecos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ CORREÇÃO - Usar ../config/desencript.php para tudo
    $enderecos = decrypt_resultset($enderecos, 'enderecos_cliente');
    
} catch (PDOException $e) {
    error_log("Erro ao buscar endereços: " . $e->getMessage());
}


// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Adicionar novo endereço
    if (isset($_POST['adicionar_endereco'])) {
        // ✅ APENAS UMA ENCRIPTAÇÃO AES-256-CBC para cada campo
        $morada_encrypt = encrypt_data($_POST['morada'] ?? '');
        $codigo_postal_encrypt = encrypt_data($_POST['codigo_postal'] ?? '');
        $localidade_encrypt = encrypt_data($_POST['localidade'] ?? '');
        $pais_encrypt = encrypt_data($_POST['pais'] ?? '');
        // Telefone - sem encriptação (ou com se quiseres)
        $telefone_encrypt = $_POST['telefone'] ?? '';
        
        // Resto do código permanece igual...
        $dados = [
            $cliente_id,
            $_POST['tipo'],
            $_POST['nome'],
            $morada_encrypt,
            $codigo_postal_encrypt,
            $localidade_encrypt,
            $pais_encrypt,
            $telefone_encrypt,
            0,
            0
        ];
        
        try {
            $stmt = $conn->prepare("INSERT INTO enderecos_cliente 
                                  (cliente_id, tipo, nome, morada, codigo_postal, localidade, pais, telefone_contacto, principal, ponto_recolha) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute($dados);
            
            $_SESSION['mensagem'] = 'Endereço adicionado com sucesso!';
            $_SESSION['tipo'] = 'success';
            header('Location: enderecos.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = 'Erro ao adicionar endereço: ' . $e->getMessage();
            $_SESSION['tipo'] = 'error';
        }
    }
    
        
    // Eliminar endereço
    if (isset($_POST['eliminar_endereco'])) {
        $endereco_id = $_POST['endereco_id'];
        
        try {
            $stmt = $conn->prepare("DELETE FROM enderecos_cliente WHERE id = ? AND cliente_id = ?");
            $stmt->execute([$endereco_id, $cliente_id]);
            
            $_SESSION['mensagem'] = 'Endereço eliminado com sucesso!';
            $_SESSION['tipo'] = 'success';
            header('Location: enderecos.php');
            exit;
        } catch (PDOException $e) {
            $_SESSION['mensagem'] = 'Erro ao eliminar endereço';
            $_SESSION['tipo'] = 'error';
        }
    }
}

// Verificar se há mensagem para exibir
if (isset($_SESSION['mensagem'])) {
    $mensagem = $_SESSION['mensagem'];
    $tipo_mensagem = $_SESSION['tipo'];
    unset($_SESSION['mensagem']);
    unset($_SESSION['tipo']);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Endereços - Dreams</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
     <?php include '../includes/style_menssagens.php'; ?>
    <style>
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .account-container {
            display: flex;
            background-color: var(--white);
            margin: 30px 0;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            min-height: 800px;
        }
        
        /* Sidebar Styles */
        .account-sidebar {
            width: 280px;
            background-color: var(--beige);
            padding: 200px 20px 30px 20px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: var(--brown);
            padding: 15px 20px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
            border: 1px solid transparent;
        }
        
        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 20px;
            width: 24px;
            text-align: center;
        }
        
        .sidebar-menu li a:hover {
            background-color: var(--light-blue);
            color: var(--black);
            border-color: var(--gold);
        }
        
        .sidebar-menu li.active a {
            background-color: var(--gold);
            color: var(--white);
            font-weight: bold;
            border-color: var(--gold);
        }
        
        .sidebar-menu li.logout {
            margin-top: 30px;
            border-top: 1px solid var(--brown);
            padding-top: 20px;
        }
        
        .sidebar-menu li.logout a {
            color: #d95555;
            background-color: #fef0f0;
        }
        
        .sidebar-menu li.logout a:hover {
            background-color: #f8d7d7;
            color: #c53030;
        }
        
        /* Main Content Area Styles */
        .account-content {
            flex: 1;
            padding: 40px;
            background-color: var(--white);
        }
        
        /* Título centralizado */
        .page-header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--beige);
        }
        
        .page-header h1 {
            font-size: 32px;
            color: var(--black);
            margin: 0 0 10px 0;
            font-weight: 600;
        }
        
        .page-header .welcome {
            font-size: 18px;
            color: var(--brown);
            margin: 0;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-title {
            margin-bottom: 25px;
        }
        
        .section-title h3 {
            font-size: 22px;
            color: var(--black);
            margin: 0;
            font-weight: 600;
        }
        
        /* Address Grid Styles */
        .address-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .address-card {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 25px;
            border: 1px solid #e8dfca;
            transition: all 0.3s;
            position: relative;
        }
        
        .address-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .address-card.principal {
            border-left: 4px solid var(--gold);
            background: linear-gradient(135deg, var(--beige), #f0e9d8);
        }
        
        .address-type {
            display: inline-block;
            padding: 8px 16px;
            background: linear-gradient(135deg, var(--gold), #e6c158);
            color: white;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .address-card h4 {
            margin: 10px 0 12px;
            color: var(--black);
            font-weight: 600;
            font-size: 18px;
        }
        
        .address-card p {
            margin: 8px 0;
            color: var(--brown);
            font-size: 14px;
            line-height: 1.5;
        }
        
        .address-actions {
            margin-top: 20px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .btn-small {
            padding: 10px 20px;
            border: 2px solid var(--gold);
            background: transparent;
            border-radius: 25px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            color: var(--gold);
            font-weight: 500;
        }
        
        .btn-small:hover {
            background-color: var(--gold);
            color: var(--white);
            transform: translateY(-2px);
        }
        
        .btn-small.delete {
            color: #d95555;
            border-color: #d95555;
        }
        
        .btn-small.delete:hover {
            background: #d95555;
            color: white;
        }
        
        /* Add Address Form Styles */
        .add-address-form {
            background-color: var(--beige);
            border-radius: 12px;
            padding: 30px;
            border: 1px solid #e8dfca;
        }
        
        .add-address-form h3 {
            margin-top: 0;
            margin-bottom: 20px;
            color: var(--black);
            font-weight: 600;
            font-size: 22px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 25px;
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
            padding: 15px 20px;
            border: 2px solid #e8dfca;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background-color: var(--white);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        select.form-input {
            background: white;
            cursor: pointer;
        }
        
        textarea.form-input {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            transform: scale(1.2);
        }
        
        .checkbox-group label {
            margin: 0;
            font-weight: 500;
            color: var(--black);
        }
        
        .save-btn {
            background: linear-gradient(135deg, var(--black), #555);
            color: var(--white);
            border: none;
            padding: 15px 40px;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .save-btn:hover {
            background: linear-gradient(135deg, var(--gold), #e6c158);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.3);
        }
        
        /* Message Styles */
        .message {
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
            font-weight: 500;
            border-left: 4px solid;
        }

        .message.success {
            background-color: #f0f9f0;
            color: #2e8b57;
            border-left-color: #2e8b57;
        }

        .message.error {
            background-color: #fef0f0;
            color: #d95555;
            border-left-color: #d95555;
        }
        
        /* Empty States */
        .no-addresses {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 40px;
            color: var(--brown);
            background-color: var(--beige);
            border-radius: 12px;
            border: 2px dashed #e8dfca;
        }
        
        .no-addresses i {
            font-size: 48px;
            color: var(--gold);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .no-addresses p {
            font-size: 16px;
            margin: 0;
            color: var(--brown);
        }
        
        small {
            color: var(--brown);
            font-size: 12px;
            display: block;
            margin-top: 6px;
            opacity: 0.7;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .account-container {
                flex-direction: column;
            }
            
            .account-sidebar {
                width: 100%;
                padding: 100px 20px;
            }
            
            .address-grid {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .address-actions {
                flex-direction: column;
            }
            
            .btn-small {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="page-container">
        <div class="account-container">
            <!-- Sidebar -->
            <div class="account-sidebar">
                <ul class="sidebar-menu">
                    <li><a href="edit_perfil.php"><i class="ri-dashboard-line"></i> Visão Geral</a></li>
                    <li><a href="meus_pedidos.php"><i class="ri-shopping-bag-line"></i> Meus Pedidos</a></li>
                    <li class="active"><a href="enderecos.php"><i class="ri-map-pin-line"></i> Endereços</a></li>
                  
                    <li><a href="desejos.php"><i class="ri-heart-line"></i> Lista de Desejos</a></li>
                    <li class="logout"><a href="logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <div class="account-content">
                <!-- Cabeçalho centralizado -->
                <div class="page-header">
                    <h1>Meus Endereços</h1>
                    <p class="welcome">Gerir os seus endereços de entrega</p>
                </div>
                
                <!-- Mensagens -->
                <?php if (isset($mensagem)): ?>
                <div class="message <?php echo $tipo_mensagem; ?>">
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
                <?php endif; ?>
                
                <!-- Endereços Existentes -->
                <div class="section">
                    <div class="section-title">
                        <h3>Endereços Guardados</h3>
                    </div>
                    
                    <div class="address-grid">
                        <?php if (empty($enderecos)): ?>
                            <div class="no-addresses">
                                <i class="ri-map-pin-line"></i>
                                <p>Não tem endereços guardados. Adicione o seu primeiro endereço abaixo.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($enderecos as $endereco): ?>
                            <div class="address-card">
                                <span class="address-type">
                                    <?php echo '🏠 ' . ucfirst($endereco['tipo']); ?>
                                </span>
                                
                                <h4><?php echo htmlspecialchars($endereco['nome']); ?></h4>
                                <p><?php echo nl2br(htmlspecialchars($endereco['morada'])); ?></p>
                                <p><?php echo htmlspecialchars($endereco['codigo_postal'] . ' ' . $endereco['localidade']); ?></p>
                                <p><?php echo htmlspecialchars($endereco['pais']); ?></p>
                                
                                <?php if ($endereco['telefone_contacto']): ?>
                                <p>📞 <?php echo htmlspecialchars($endereco['telefone_contacto']); ?></p>
                                <?php endif; ?>
                                
                                <div class="address-actions">
                                                                        
                                   <!-- public/enderecos.php: troca o form do botão Eliminar por este -->
                                    <form method="POST" style="display:inline;" onsubmit="return confirmarEliminar();">
                                        <input type="hidden" name="endereco_id" value="<?php echo $endereco['id']; ?>">
                                        <button type="submit" name="eliminar_endereco" class="btn-small delete">Eliminar</button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Formulário Adicionar Endereço -->
                <div class="section">
                    <div class="section-title">
                        <h3>Adicionar Novo Endereço</h3>
                    </div>
                    
                    <div class="add-address-form">
                        <p style="color: var(--brown); margin-bottom: 25px; font-size: 14px;">
                            Adicione endereços para entrega. Pode ter vários endereços guardados.
                        </p>
                        
                        <form method="POST">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Tipo de Endereço:</label>
                                    <select name="tipo" class="form-input" required>
                                        <option value="casa">🏠 Casa</option>
                                        <option value="trabalho">💼 Trabalho</option>
                                        <option value="familia">👪 Casa da Família</option>
                                        <option value="outro">📦 Outro</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Nome do Endereço:</label>
                                    <input type="text" name="nome" class="form-input" placeholder="Ex: Minha Casa, Escritório, Casa dos Pais..." required>
                                    <small>Um nome para identificar facilmente este endereço</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Morada Completa:</label>
                                <textarea name="morada" class="form-input" rows="3" placeholder="Rua, número, andar, apartamento..." required></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Código Postal:</label>
                                    <input type="text" name="codigo_postal" class="form-input" pattern="[0-9]{4}-[0-9]{3}" placeholder="1234-567" required>
                                    <small>Formato: 1234-567</small>
                                </div>
                                <div class="form-group">
                                    <label>Localidade:</label>
                                    <input type="text" name="localidade" class="form-input" placeholder="Cidade" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>País:</label>
                                    <input type="text" name="pais" class="form-input" value="Portugal" required>
                                </div>
                                <div class="form-group">
                                    <label>Telefone de Contacto:</label>
                                    <input type="tel" name="telefone" class="form-input" pattern="[0-9]{9}" placeholder="912345678">
                                    <small>9 dígitos (opcional, para contacto da entrega)</small>
                                </div>
                            </div>
                            
                                                        
                            <button type="submit" name="adicionar_endereco" class="save-btn">Guardar Endereço</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    function confirmarEliminar() {
        const resposta = confirm('Tem a certeza que deseja eliminar este endereço?');
        if (resposta === true) {
            return true;   // OK: apaga
        }
        if (resposta === false) {
            return false;  // Cancelar: não apaga, caixa fecha
        }
    }
    </script>
</body>
</html>
