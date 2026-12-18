<?php
require_once '../config/config.php';
require_once '../config/conexao.php';
require_once 'admin_functions.php';
require_once '../config/encryption.php';
require_once '../config/desencript.php';

// Iniciar sessão segura e adicionar headers de segurança
initSecureSession();
addSecurityHeaders();

// Verificar autenticação de admin
requireAdmin();

// BUSCAR ESTATÍSTICAS COMPLETAS PARA RELATÓRIOS
try {
    // 📈 ESTATÍSTICAS GERAIS DE VENDAS
    $stats_gerais = $pdo->query("
        SELECT 
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita_total,
            COALESCE(AVG(total), 0) as ticket_medio,
            COUNT(CASE WHEN estado = 'pendente' THEN 1 END) as pendentes,
            COUNT(CASE WHEN estado = 'processando' THEN 1 END) as processando,
            COUNT(CASE WHEN estado = 'pago' THEN 1 END) as pago,
            COUNT(CASE WHEN estado = 'enviado' THEN 1 END) as enviado,
            COUNT(CASE WHEN estado = 'entregue' THEN 1 END) as entregue,
            COUNT(CASE WHEN estado = 'cancelado' THEN 1 END) as cancelado
        FROM pedidos
    ")->fetch(PDO::FETCH_ASSOC);

    // 💰 VENDAS HOJE
    $vendas_hoje = $pdo->query("
        SELECT 
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita_total,
            COALESCE(AVG(total), 0) as ticket_medio
        FROM pedidos 
        WHERE DATE(data_criacao) = CURDATE() 
        AND estado NOT IN ('cancelado')
    ")->fetch(PDO::FETCH_ASSOC);

    // 📊 VENDAS DO MÊS ATUAL
    $vendas_mes = $pdo->query("
        SELECT 
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita_total,
            COALESCE(AVG(total), 0) as ticket_medio
        FROM pedidos 
        WHERE MONTH(data_criacao) = MONTH(CURDATE())
        AND YEAR(data_criacao) = YEAR(CURDATE())
        AND estado NOT IN ('cancelado')
    ")->fetch(PDO::FETCH_ASSOC);

    // 💳 VENDAS POR MÉTODO DE PAGAMENTO
    $stmt_metodos = $pdo->query("
        SELECT 
            metodo_pagamento,
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita,
            ROUND((COUNT(*) * 100.0 / NULLIF((SELECT COUNT(*) FROM pedidos WHERE estado NOT IN ('cancelado')), 0)), 2) as percentagem
        FROM pedidos 
        WHERE estado NOT IN ('cancelado')
        AND metodo_pagamento != ''
        GROUP BY metodo_pagamento
        ORDER BY receita DESC
    ");
    $vendas_por_metodo = $stmt_metodos->fetchAll(PDO::FETCH_ASSOC);

    // 📅 VENDAS DOS ÚLTIMOS 30 DIAS (PARA GRÁFICO)
    $stmt_diario = $pdo->query("
        SELECT 
            DATE(data_criacao) as dia,
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita
        FROM pedidos 
        WHERE data_criacao >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        AND estado NOT IN ('cancelado')
        GROUP BY DATE(data_criacao)
        ORDER BY dia ASC
    ");
    $vendas_30_dias = $stmt_diario->fetchAll(PDO::FETCH_ASSOC);

    // 👥 TOP 10 CLIENTES (COM DESENCRIÇÃO)
    $stmt_top_clientes = $pdo->query("
        SELECT 
            c.id,
            c.nome,
            c.email,
            COUNT(p.id) as total_pedidos,
            COALESCE(SUM(p.total), 0) as total_gasto,
            MAX(p.data_criacao) as ultima_compra,
            c.verificado,
            c.bloqueado
        FROM pedidos p
        JOIN clientes c ON p.cliente_id = c.id
        WHERE p.estado NOT IN ('cancelado')
        GROUP BY c.id, c.nome, c.email, c.verificado, c.bloqueado
        ORDER BY total_gasto DESC
        LIMIT 10
    ");
    $top_clientes_temp = $stmt_top_clientes->fetchAll(PDO::FETCH_ASSOC);
    
    // 🎯 DESENCRIPTAR DADOS DOS CLIENTES
    $top_clientes = [];
    foreach ($top_clientes_temp as $cliente) {
        try {
            $cliente_desencriptado = decrypt_row($cliente, 'clientes');
            $cliente_desencriptado['id'] = $cliente['id'];
            $cliente_desencriptado['total_pedidos'] = $cliente['total_pedidos'];
            $cliente_desencriptado['total_gasto'] = $cliente['total_gasto'];
            $cliente_desencriptado['ultima_compra'] = $cliente['ultima_compra'];
            $cliente_desencriptado['verificado'] = $cliente['verificado'];
            $cliente_desencriptado['bloqueado'] = $cliente['bloqueado'];
            $cliente_desencriptado['email'] = $cliente['email']; // Email não está encriptado na BD
            $top_clientes[] = $cliente_desencriptado;
        } catch (Exception $e) {
            // Se houver erro na desencriptação, usar dados originais
            $top_clientes[] = $cliente;
        }
    }

    // 📦 TOP 10 PRODUTOS MAIS VENDIDOS
    $stmt_produtos = $pdo->query("
        SELECT 
            p.IdProduto,
            p.NomeProduto,
            p.Modelo,
            p.Preco,
            p.Estoque,
            COALESCE(SUM(ip.quantidade), 0) as total_vendido,
            COALESCE(SUM(ip.subtotal), 0) as receita_total,
            COUNT(DISTINCT ip.pedido_id) as num_pedidos
        FROM produtos p
        LEFT JOIN itens_pedido ip ON p.IdProduto = ip.produto_id
        LEFT JOIN pedidos ped ON ip.pedido_id = ped.id AND ped.estado NOT IN ('cancelado')
        GROUP BY p.IdProduto, p.NomeProduto, p.Modelo, p.Preco, p.Estoque
        ORDER BY total_vendido DESC
        LIMIT 10
    ");
    $produtos_mais_vendidos = $stmt_produtos->fetchAll(PDO::FETCH_ASSOC);

    // 📊 VENDAS POR CATEGORIA
    $stmt_categorias = $pdo->query("
        SELECT 
            cat.id,
            cat.nome as categoria,
            COALESCE(COUNT(DISTINCT ped.id), 0) as total_pedidos,
            COALESCE(SUM(ip.subtotal), 0) as receita_total,
            COALESCE(SUM(ip.quantidade), 0) as total_vendido,
            COUNT(DISTINCT p.IdProduto) as total_produtos
        FROM categorias cat
        LEFT JOIN subcategorias sub ON cat.id = sub.id_categoria
        LEFT JOIN produtos p ON sub.id = p.id_subcategoria
        LEFT JOIN itens_pedido ip ON p.IdProduto = ip.produto_id
        LEFT JOIN pedidos ped ON ip.pedido_id = ped.id AND ped.estado NOT IN ('cancelado')
        GROUP BY cat.id, cat.nome
        ORDER BY receita_total DESC
    ");
    $vendas_por_categoria = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

    // 📦 ESTATÍSTICAS DE ESTOQUE
    $stmt_estoque = $pdo->query("
        SELECT 
            COUNT(*) as total_produtos,
            COALESCE(SUM(Estoque), 0) as total_estoque,
            COALESCE(SUM(Preco * Estoque), 0) as valor_estoque,
            COUNT(CASE WHEN Estoque = 0 THEN 1 END) as sem_estoque,
            COUNT(CASE WHEN Estoque <= 5 AND Estoque > 0 THEN 1 END) as estoque_baixo,
            COUNT(CASE WHEN Estoque > 5 THEN 1 END) as estoque_normal,
            COALESCE(AVG(Preco), 0) as preco_medio
        FROM produtos
    ");
    $estatisticas_estoque = $stmt_estoque->fetch(PDO::FETCH_ASSOC);

    // 👥 ESTATÍSTICAS DE CLIENTES
    $stmt_clientes = $pdo->query("
        SELECT 
            COUNT(*) as total_clientes,
            COUNT(CASE WHEN verificado = 1 THEN 1 END) as clientes_verificados,
            COUNT(CASE WHEN bloqueado = 1 THEN 1 END) as clientes_bloqueados,
            COUNT(CASE WHEN DATE(data_registro) = CURDATE() THEN 1 END) as novos_hoje,
            COUNT(CASE WHEN DATE(data_registro) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as novos_7_dias,
            COUNT(CASE WHEN DATE(data_registro) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 END) as novos_30_dias
        FROM clientes
    ");
    $estatisticas_clientes = $stmt_clientes->fetch(PDO::FETCH_ASSOC);

    // 📈 EVOLUÇÃO MENSAL (ÚLTIMOS 6 MESES)
    $stmt_mensal = $pdo->query("
        SELECT 
            DATE_FORMAT(data_criacao, '%Y-%m') as mes,
            COUNT(*) as total_pedidos,
            COALESCE(SUM(total), 0) as receita_total,
            COALESCE(AVG(total), 0) as ticket_medio
        FROM pedidos 
        WHERE data_criacao >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        AND estado NOT IN ('cancelado')
        GROUP BY DATE_FORMAT(data_criacao, '%Y-%m')
        ORDER BY mes DESC
        LIMIT 6
    ");
    $evolucao_mensal = $stmt_mensal->fetchAll(PDO::FETCH_ASSOC);

    // 🛒 DADOS DO CARRINHO ATUAL
    $stmt_carrinho = $pdo->query("
        SELECT 
            COUNT(DISTINCT cliente_id) as clientes_carrinho,
            SUM(quantidade) as total_itens_carrinho,
            COUNT(*) as total_itens
        FROM carrinho
    ");
    $dados_carrinho = $stmt_carrinho->fetch(PDO::FETCH_ASSOC);

    // ❤️ LISTA DE DESEJOS
    $stmt_desejos = $pdo->query("
        SELECT 
            COUNT(DISTINCT cliente_id) as clientes_desejos,
            COUNT(*) as total_itens_desejos
        FROM listadesejos
    ");
    $dados_desejos = $stmt_desejos->fetchAll(PDO::FETCH_ASSOC);
    $dados_desejos = $dados_desejos[0] ?? ['clientes_desejos' => 0, 'total_itens_desejos' => 0];

    // 💰 TAXA DE CONVERSÃO (PEDIDOS / CLIENTES)
    $taxa_conversao = 0;
    if ($estatisticas_clientes['total_clientes'] > 0) {
        $taxa_conversao = round(($stats_gerais['total_pedidos'] / $estatisticas_clientes['total_clientes']) * 100, 2);
    }

    // 📊 MÉTODOS DE PAGAMENTO DOS CLIENTES
    $stmt_pagamento_clientes = $pdo->query("
        SELECT 
            'cartao' as metodo,
            COUNT(DISTINCT cliente_id) as total_clientes
        FROM cartoescliente
        WHERE ativo = 1
        UNION ALL
        SELECT 
            'mbway' as metodo,
            COUNT(DISTINCT cliente_id) as total_clientes
        FROM mbwaycliente
        WHERE ativo = 1
        UNION ALL
        SELECT 
            'paypal' as metodo,
            COUNT(DISTINCT cliente_id) as total_clientes
        FROM paypalcliente
        WHERE ativo = 1
    ");
    $metodos_cliente = $stmt_pagamento_clientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Erro ao buscar estatísticas para relatórios: " . $e->getMessage());
    // Valores padrão em caso de erro
    $stats_gerais = [
        'total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0,
        'pendentes' => 0, 'processando' => 0, 'pago' => 0,
        'enviado' => 0, 'entregue' => 0, 'cancelado' => 0
    ];
    $vendas_hoje = ['total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0];
    $vendas_mes = ['total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0];
    $vendas_por_metodo = [];
    $vendas_30_dias = [];
    $top_clientes = [];
    $produtos_mais_vendidos = [];
    $vendas_por_categoria = [];
    $estatisticas_estoque = [
        'total_produtos' => 0, 'total_estoque' => 0, 'valor_estoque' => 0,
        'sem_estoque' => 0, 'estoque_baixo' => 0, 'estoque_normal' => 0, 'preco_medio' => 0
    ];
    $estatisticas_clientes = [
        'total_clientes' => 0, 'clientes_verificados' => 0, 'clientes_bloqueados' => 0,
        'novos_hoje' => 0, 'novos_7_dias' => 0, 'novos_30_dias' => 0
    ];
    $evolucao_mensal = [];
    $dados_carrinho = ['clientes_carrinho' => 0, 'total_itens_carrinho' => 0, 'total_itens' => 0];
    $dados_desejos = ['clientes_desejos' => 0, 'total_itens_desejos' => 0];
    $taxa_conversao = 0;
    $metodos_cliente = [];
}

// Garantir que todas as chaves existem nos arrays
$defaults = [
    'stats_gerais' => ['total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0, 'pendentes' => 0, 'processando' => 0, 'pago' => 0, 'enviado' => 0, 'entregue' => 0, 'cancelado' => 0],
    'vendas_hoje' => ['total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0],
    'vendas_mes' => ['total_pedidos' => 0, 'receita_total' => 0, 'ticket_medio' => 0],
    'estatisticas_estoque' => ['total_produtos' => 0, 'total_estoque' => 0, 'valor_estoque' => 0, 'sem_estoque' => 0, 'estoque_baixo' => 0, 'estoque_normal' => 0, 'preco_medio' => 0],
    'estatisticas_clientes' => ['total_clientes' => 0, 'clientes_verificados' => 0, 'clientes_bloqueados' => 0, 'novos_hoje' => 0, 'novos_7_dias' => 0, 'novos_30_dias' => 0],
    'dados_carrinho' => ['clientes_carrinho' => 0, 'total_itens_carrinho' => 0, 'total_itens' => 0],
    'dados_desejos' => ['clientes_desejos' => 0, 'total_itens_desejos' => 0]
];

foreach ($defaults as $key => $values) {
    if (isset($$key)) {
        $$key = array_merge($values, $$key);
    }
}

// Função para formatar valores em euros
function formatarEuro($valor) {
    return '€' . number_format(floatval($valor), 2, ',', ' ');
}

// Função para formatar data em português
function formatarDataPortugues($data) {
    if (empty($data) || $data == '0000-00-00 00:00:00') {
        return 'N/A';
    }
    
    $meses = [
        'January' => 'Janeiro', 'February' => 'Fevereiro', 'March' => 'Março',
        'April' => 'Abril', 'May' => 'Maio', 'June' => 'Junho',
        'July' => 'Julho', 'August' => 'Agosto', 'September' => 'Setembro',
        'October' => 'Outubro', 'November' => 'Novembro', 'December' => 'Dezembro'
    ];
    
    $dataObj = new DateTime($data);
    $mesIngles = $dataObj->format('F');
    $mesPortugues = $meses[$mesIngles] ?? $mesIngles;
    
    return $dataObj->format('d') . ' de ' . $mesPortugues . ' de ' . $dataObj->format('Y');
}

// Função para obter nome do mês em português
function getMesPortugues($mesNum) {
    $meses = [
        1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
        4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
        7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
        10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
    ];
    return $meses[$mesNum] ?? $mesNum;
}

// Preparar dados para gráfico de vendas dos últimos 30 dias
$vendas_chart_labels = [];
$vendas_chart_data = [];
foreach ($vendas_30_dias as $dia) {
    $vendas_chart_labels[] = date('d/m', strtotime($dia['dia']));
    $vendas_chart_data[] = floatval($dia['receita']);
}

// Preparar dados para gráfico de evolução mensal
$evolucao_chart_labels = [];
$evolucao_chart_data = [];
foreach (array_reverse($evolucao_mensal) as $mes) {
    $data = explode('-', $mes['mes']);
    $evolucao_chart_labels[] = getMesPortugues(intval($data[1])) . ' ' . $data[0];
    $evolucao_chart_data[] = floatval($mes['receita_total']);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Dreams Admin</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #d4af37;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
            --info: #3498db;
            --purple: #9b59b6;
            --teal: #1abc9c;
            --dark: #2c3e50;
            --light: #ecf0f1;
            --text: #34495e;
            --text-light: #7f8c8d;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            background: #f8f9fa;
            color: var(--text);
            line-height: 1.6;
        }

        .page-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        .admin-container {
            display: flex;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            min-height: 100vh;
        }

        /* Sidebar */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 120px 20px 30px;
            flex-shrink: 0;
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
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            border-radius: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .sidebar-menu li a i {
            margin-right: 12px;
            font-size: 20px;
        }

        .sidebar-menu li a:hover {
            background: rgba(255,255,255,0.1);
            transform: translateX(5px);
        }

        .sidebar-menu li.active a {
            background: rgba(255,255,255,0.2);
            font-weight: 600;
        }

        /* Main Content */
        .admin-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            max-height: 100vh;
        }

        .page-header {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid var(--primary);
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: var(--dark);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header p {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.receita { border-left-color: var(--success); }
        .stat-card.pedidos { border-left-color: var(--info); }
        .stat-card.ticket { border-left-color: var(--warning); }
        .stat-card.pendentes { border-left-color: var(--danger); }
        .stat-card.estoque { border-left-color: var(--purple); }
        .stat-card.clientes { border-left-color: var(--teal); }
        .stat-card.carrinho { border-left-color: #e67e22; }
        .stat-card.desejos { border-left-color: #e84393; }

        .stat-value {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .stat-change {
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-change.positive { color: var(--success); }
        .stat-change.negative { color: var(--danger); }
        .stat-change.warning { color: var(--warning); }

        /* Charts & Reports */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .report-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .report-card h3 {
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .report-card h3 i {
            color: var(--primary);
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
            margin-top: 20px;
        }

        /* Métodos de Pagamento */
        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 15px;
        }

        .payment-method {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: var(--light);
            border-radius: 8px;
            transition: all 0.3s;
        }

        .payment-method:hover {
            background: #e8f4fd;
            transform: translateX(5px);
        }

        .method-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .method-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .method-icon.cartao { background: linear-gradient(135deg, #667eea, #764ba2); }
        .method-icon.mbway { background: linear-gradient(135deg, #ff2d55, #ff6b8b); }
        .method-icon.paypal { background: linear-gradient(135deg, #003087, #009cde); }

        .method-stats {
            text-align: right;
        }

        .method-value {
            font-weight: bold;
            color: var(--dark);
            font-size: 1.1rem;
        }

        .method-percent {
            color: var(--text-light);
            font-size: 0.8rem;
        }

        /* Tabelas */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light);
        }

        .data-table th {
            background: var(--light);
            color: var(--dark);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Estado Cards */
        .state-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
        }

        .state-card {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            transition: transform 0.3s;
        }

        .state-card:hover {
            transform: translateY(-2px);
        }

        .state-card.entregue { background: #e8f5e8; }
        .state-card.enviado { background: #fff3cd; }
        .state-card.pago { background: #d1ecf1; }
        .state-card.processando { background: #e8f4fd; }
        .state-card.pendente { background: #fff8e1; }
        .state-card.cancelado { background: #f8d7da; }

        .state-value {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .state-card.entregue .state-value { color: var(--success); }
        .state-card.enviado .state-value { color: var(--warning); }
        .state-card.pago .state-value { color: var(--info); }
        .state-card.processando .state-value { color: #3498db; }
        .state-card.pendente .state-value { color: #f1c40f; }
        .state-card.cancelado .state-value { color: var(--danger); }

        .state-label {
            font-size: 0.8rem;
            color: var(--text-light);
            font-weight: 500;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 5px;
        }

        .badge-success { background: #e8f5e8; color: #27ae60; }
        .badge-warning { background: #fff3cd; color: #f39c12; }
        .badge-danger { background: #f8d7da; color: #e74c3c; }
        .badge-info { background: #d1ecf1; color: #17a2b8; }
        .badge-primary { background: #e8f4fd; color: #3498db; }

        /* Product Status */
        .product-status {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stock-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .stock-high { background: var(--success); }
        .stock-medium { background: var(--warning); }
        .stock-low { background: var(--danger); }
        .stock-none { background: var(--text-light); }

        /* Responsive */
        @media (max-width: 1200px) {
            .reports-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                padding: 100px 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .state-cards {
                grid-template-columns: 1fr;
            }
            
            .reports-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-container {
                height: 250px;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
        }

        /* Scrollbar */
        .admin-content::-webkit-scrollbar {
            width: 8px;
        }

        .admin-content::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .admin-content::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .admin-content::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* Loading Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="page-container">
        <div class="admin-container">
            <!-- Sidebar -->
            <div class="admin-sidebar">
                <ul class="sidebar-menu">
                    <li><a href="backoffice.php"><i class="ri-dashboard-line"></i> Dashboard</a></li>
                    <li><a href="gerir_produtos.php"><i class="ri-shopping-bag-line"></i> Gerir Produtos</a></li>
                    <li><a href="gerir_categorias.php"><i class="ri-folder-open-line"></i> Categorias</a></li>
                    <li><a href="gerir_cliente.php"><i class="ri-user-line"></i> Clientes</a></li>
                    <li><a href="Venda.php"><i class="ri-shopping-cart-line"></i> Vendas</a></li>
                    <li class="active"><a href="Relatorio.php"><i class="ri-bar-chart-line"></i> Relatórios</a></li>
                    <li><a href="../public/logout.php"><i class="ri-logout-box-line"></i> Sair</a></li>
                </ul>
            </div>
            
            <div class="admin-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1><i class="ri-bar-chart-line"></i> Relatórios Analytics</h1>
                    <p>Estatísticas detalhadas e análises do desempenho da loja Dreams</p>
                </div>

                <!-- 📊 ESTATÍSTICAS PRINCIPAIS -->
                <div class="stats-grid">
                    <!-- Receita Total -->
                    <div class="stat-card receita fade-in">
                        <div class="stat-value"><?php echo formatarEuro($stats_gerais['receita_total']); ?></div>
                        <div class="stat-label">Receita Total</div>
                        <div class="stat-change positive">
                            <i class="ri-arrow-up-line"></i> Todas as vendas
                        </div>
                    </div>
                    
                    <!-- Pedidos Totais -->
                    <div class="stat-card pedidos fade-in">
                        <div class="stat-value"><?php echo number_format($stats_gerais['total_pedidos']); ?></div>
                        <div class="stat-label">Total de Pedidos</div>
                        <div class="stat-change positive">
                            <i class="ri-shopping-cart-line"></i> Desde o início
                        </div>
                    </div>
                    
                    <!-- Ticket Médio -->
                    <div class="stat-card ticket fade-in">
                        <div class="stat-value"><?php echo formatarEuro($stats_gerais['ticket_medio']); ?></div>
                        <div class="stat-label">Ticket Médio</div>
                        <div class="stat-change <?php echo $stats_gerais['ticket_medio'] > 0 ? 'positive' : 'warning'; ?>">
                            <i class="ri-money-euro-circle-line"></i> Por pedido
                        </div>
                    </div>
                    
                    <!-- Clientes -->
                    <div class="stat-card clientes fade-in">
                        <div class="stat-value"><?php echo number_format($estatisticas_clientes['total_clientes']); ?></div>
                        <div class="stat-label">Total Clientes</div>
                        <div class="stat-change <?php echo $estatisticas_clientes['novos_30_dias'] > 0 ? 'positive' : 'warning'; ?>">
                            <i class="ri-user-add-line"></i> <?php echo number_format($estatisticas_clientes['novos_30_dias']); ?> novos (30 dias)
                        </div>
                    </div>

                    <!-- Vendas Hoje -->
                    <div class="stat-card receita fade-in">
                        <div class="stat-value"><?php echo formatarEuro($vendas_hoje['receita_total']); ?></div>
                        <div class="stat-label">Vendas Hoje</div>
                        <div class="stat-change <?php echo $vendas_hoje['total_pedidos'] > 0 ? 'positive' : 'warning'; ?>">
                            <i class="ri-calendar-line"></i> <?php echo $vendas_hoje['total_pedidos']; ?> pedidos
                        </div>
                    </div>
                    
                    <!-- Vendas Mês -->
                    <div class="stat-card pedidos fade-in">
                        <div class="stat-value"><?php echo formatarEuro($vendas_mes['receita_total']); ?></div>
                        <div class="stat-label">Vendas Mês Atual</div>
                        <div class="stat-change <?php echo $vendas_mes['total_pedidos'] > 0 ? 'positive' : 'warning'; ?>">
                            <i class="ri-calendar-2-line"></i> <?php echo $vendas_mes['total_pedidos']; ?> pedidos
                        </div>
                    </div>
                    
                    <!-- Estoque -->
                    <div class="stat-card estoque fade-in">
                        <div class="stat-value"><?php echo number_format($estatisticas_estoque['total_estoque']); ?></div>
                        <div class="stat-label">Itens em Estoque</div>
                        <div class="stat-change <?php echo $estatisticas_estoque['estoque_baixo'] > 0 ? 'warning' : 'positive'; ?>">
                            <i class="ri-store-2-line"></i> <?php echo $estatisticas_estoque['sem_estoque']; ?> sem estoque
                        </div>
                    </div>
                    
                    <!-- Taxa de Conversão -->
                    <div class="stat-card clientes fade-in">
                        <div class="stat-value"><?php echo $taxa_conversao; ?>%</div>
                        <div class="stat-label">Taxa de Conversão</div>
                        <div class="stat-change <?php echo $taxa_conversao > 20 ? 'positive' : ($taxa_conversao > 5 ? 'warning' : 'negative'); ?>">
                            <i class="ri-exchange-dollar-line"></i> Pedidos/Clientes
                        </div>
                    </div>
                </div>

                <!-- 📊 PRIMEIRA LINHA DE RELATÓRIOS -->
                <div class="reports-grid">
                    <!-- GRÁFICO: VENDAS ÚLTIMOS 30 DIAS -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-line-chart-line"></i> Vendas - Últimos 30 Dias</h3>
                        <div class="chart-container">
                            <canvas id="vendasChart"></canvas>
                        </div>
                    </div>

                    <!-- ESTADOS DOS PEDIDOS -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-list-check-2"></i> Estados dos Pedidos</h3>
                        <div class="state-cards">
                            <div class="state-card entregue">
                                <div class="state-value"><?php echo $stats_gerais['entregue']; ?></div>
                                <div class="state-label">Entregues</div>
                            </div>
                            <div class="state-card enviado">
                                <div class="state-value"><?php echo $stats_gerais['enviado']; ?></div>
                                <div class="state-label">Enviados</div>
                            </div>
                            <div class="state-card pago">
                                <div class="state-value"><?php echo $stats_gerais['pago']; ?></div>
                                <div class="state-label">Pagos</div>
                            </div>
                            <div class="state-card processando">
                                <div class="state-value"><?php echo $stats_gerais['processando']; ?></div>
                                <div class="state-label">Processando</div>
                            </div>
                            <div class="state-card pendente">
                                <div class="state-value"><?php echo $stats_gerais['pendentes']; ?></div>
                                <div class="state-label">Pendentes</div>
                            </div>
                            <div class="state-card cancelado">
                                <div class="state-value"><?php echo $stats_gerais['cancelado']; ?></div>
                                <div class="state-label">Cancelados</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 📊 SEGUNDA LINHA DE RELATÓRIOS -->
                <div class="reports-grid">
                    <!-- MÉTODOS DE PAGAMENTO -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-bank-card-line"></i> Métodos de Pagamento</h3>
                        <div class="payment-methods">
                            <?php if (!empty($vendas_por_metodo)): ?>
                                <?php foreach ($vendas_por_metodo as $metodo): ?>
                                    <div class="payment-method">
                                        <div class="method-info">
                                            <div class="method-icon <?php echo $metodo['metodo_pagamento']; ?>">
                                                <?php if ($metodo['metodo_pagamento'] == 'cartao'): ?>
                                                    <i class="ri-bank-card-line"></i>
                                                <?php elseif ($metodo['metodo_pagamento'] == 'mbway'): ?>
                                                    <i class="ri-smartphone-line"></i>
                                                <?php elseif ($metodo['metodo_pagamento'] == 'paypal'): ?>
                                                    <i class="ri-paypal-line"></i>
                                                <?php else: ?>
                                                    <i class="ri-money-euro-circle-line"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <strong><?php echo ucfirst($metodo['metodo_pagamento']); ?></strong>
                                                <div><?php echo $metodo['total_pedidos']; ?> pedidos</div>
                                            </div>
                                        </div>
                                        <div class="method-stats">
                                            <div class="method-value"><?php echo formatarEuro($metodo['receita']); ?></div>
                                            <div class="method-percent"><?php echo $metodo['percentagem']; ?>%</div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="empty-state">
                                    <i class="ri-money-euro-circle-line"></i>
                                    <p>Sem dados de pagamento disponíveis</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TOP PRODUTOS MAIS VENDIDOS -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-trophy-line"></i> Top 10 Produtos Mais Vendidos</h3>
                        <?php if (!empty($produtos_mais_vendidos)): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Produto</th>
                                        <th>Modelo</th>
                                        <th>Preço</th>
                                        <th>Vendidos</th>
                                        <th>Receita</th>
                                        <th>Estoque</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos_mais_vendidos as $produto): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($produto['NomeProduto']); ?></td>
                                            <td><?php echo htmlspecialchars($produto['Modelo']); ?></td>
                                            <td><?php echo formatarEuro($produto['Preco']); ?></td>
                                            <td><?php echo $produto['total_vendido']; ?></td>
                                            <td><?php echo formatarEuro($produto['receita_total']); ?></td>
                                            <td>
                                                <div class="product-status">
                                                    <div class="stock-indicator <?php 
                                                        echo $produto['Estoque'] == 0 ? 'stock-none' : 
                                                             ($produto['Estoque'] <= 5 ? 'stock-low' : 
                                                             ($produto['Estoque'] <= 10 ? 'stock-medium' : 'stock-high')); 
                                                    ?>"></div>
                                                    <?php echo $produto['Estoque']; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="ri-shopping-bag-line"></i>
                                <p>Sem dados de produtos vendidos</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 📊 TERCEIRA LINHA DE RELATÓRIOS -->
                <div class="reports-grid">
                    <!-- TOP CLIENTES -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-user-star-line"></i> Top 10 Clientes</h3>
                        <?php if (!empty($top_clientes)): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Cliente</th>
                                        <th>Email</th>
                                        <th>Pedidos</th>
                                        <th>Total Gasto</th>
                                        <th>Última Compra</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_clientes as $cliente): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cliente['nome'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($cliente['email'] ?? 'N/A'); ?></td>
                                            <td><?php echo $cliente['total_pedidos']; ?></td>
                                            <td><?php echo formatarEuro($cliente['total_gasto']); ?></td>
                                            <td><?php echo $cliente['ultima_compra'] ? date('d/m/Y', strtotime($cliente['ultima_compra'])) : 'N/A'; ?></td>
                                            <td>
                                                <?php if ($cliente['bloqueado']): ?>
                                                    <span class="badge badge-danger">Bloqueado</span>
                                                <?php elseif ($cliente['verificado']): ?>
                                                    <span class="badge badge-success">Verificado</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Não Verificado</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="ri-user-line"></i>
                                <p>Sem dados de clientes disponíveis</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- VENDAS POR CATEGORIA -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-folder-chart-line"></i> Vendas por Categoria</h3>
                        <?php if (!empty($vendas_por_categoria)): ?>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Categoria</th>
                                        <th>Produtos</th>
                                        <th>Pedidos</th>
                                        <th>Itens Vendidos</th>
                                        <th>Receita</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vendas_por_categoria as $categoria): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($categoria['categoria']); ?></td>
                                            <td><?php echo $categoria['total_produtos']; ?></td>
                                            <td><?php echo $categoria['total_pedidos']; ?></td>
                                            <td><?php echo $categoria['total_vendido']; ?></td>
                                            <td><?php echo formatarEuro($categoria['receita_total']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="ri-folder-line"></i>
                                <p>Sem dados de categorias disponíveis</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 📊 QUARTA LINHA DE RELATÓRIOS -->
                <div class="reports-grid">
                    <!-- ESTATÍSTICAS DE CLIENTES -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-team-line"></i> Estatísticas de Clientes</h3>
                        <div class="state-cards">
                            <div class="state-card" style="background: #e8f4fd;">
                                <div class="state-value"><?php echo $estatisticas_clientes['total_clientes']; ?></div>
                                <div class="state-label">Total Clientes</div>
                            </div>
                            <div class="state-card" style="background: #e8f5e8;">
                                <div class="state-value"><?php echo $estatisticas_clientes['clientes_verificados']; ?></div>
                                <div class="state-label">Verificados</div>
                            </div>
                            <div class="state-card" style="background: #f8d7da;">
                                <div class="state-value"><?php echo $estatisticas_clientes['clientes_bloqueados']; ?></div>
                                <div class="state-label">Bloqueados</div>
                            </div>
                            <div class="state-card" style="background: #fff3cd;">
                                <div class="state-value"><?php echo $estatisticas_clientes['novos_hoje']; ?></div>
                                <div class="state-label">Novos Hoje</div>
                            </div>
                            <div class="state-card" style="background: #d1ecf1;">
                                <div class="state-value"><?php echo $estatisticas_clientes['novos_7_dias']; ?></div>
                                <div class="state-label">Últimos 7 Dias</div>
                            </div>
                            <div class="state-card" style="background: #e8f4fd;">
                                <div class="state-value"><?php echo $estatisticas_clientes['novos_30_dias']; ?></div>
                                <div class="state-label">Últimos 30 Dias</div>
                            </div>
                        </div>
                    </div>

                    <!-- ESTATÍSTICAS DO SISTEMA -->
                    <div class="report-card fade-in">
                        <h3><i class="ri-dashboard-line"></i> Estatísticas do Sistema</h3>
                        <div class="state-cards">
                            <div class="state-card" style="background: #e8f4fd;">
                                <div class="state-value"><?php echo $estatisticas_estoque['total_produtos']; ?></div>
                                <div class="state-label">Produtos</div>
                            </div>
                            <div class="state-card" style="background: #e8f5e8;">
                                <div class="state-value"><?php echo formatarEuro($estatisticas_estoque['valor_estoque']); ?></div>
                                <div class="state-label">Valor Estoque</div>
                            </div>
                            <div class="state-card" style="background: #fff3cd;">
                                <div class="state-value"><?php echo $dados_carrinho['clientes_carrinho']; ?></div>
                                <div class="state-label">Carrinhos Ativos</div>
                            </div>
                            <div class="state-card" style="background: #f8d7da;">
                                <div class="state-value"><?php echo $dados_desejos['clientes_desejos']; ?></div>
                                <div class="state-label">Lista Desejos</div>
                            </div>
                            <div class="state-card" style="background: #d1ecf1;">
                                <div class="state-value"><?php echo $estatisticas_estoque['sem_estoque']; ?></div>
                                <div class="state-label">Sem Estoque</div>
                            </div>
                            <div class="state-card" style="background: #fff8e1;">
                                <div class="state-value"><?php echo $estatisticas_estoque['estoque_baixo']; ?></div>
                                <div class="state-label">Estoque Baixo</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 📊 GRÁFICO DE VENDAS ÚLTIMOS 30 DIAS
        const vendasCtx = document.getElementById('vendasChart').getContext('2d');
        const vendasChart = new Chart(vendasCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($vendas_chart_labels); ?>,
                datasets: [{
                    label: 'Receita (€)',
                    data: <?php echo json_encode($vendas_chart_data); ?>,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return 'Receita: €' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '€' + value.toFixed(2);
                            }
                        }
                    }
                }
            }
        });

        // 📊 GRÁFICO DE EVOLUÇÃO MENSAL
        if (document.getElementById('evolucaoChart')) {
            const evolucaoCtx = document.getElementById('evolucaoChart').getContext('2d');
            const evolucaoChart = new Chart(evolucaoCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($evolucao_chart_labels); ?>,
                    datasets: [{
                        label: 'Receita Mensal (€)',
                        data: <?php echo json_encode($evolucao_chart_data); ?>,
                        backgroundColor: '#3498db',
                        borderColor: '#2980b9',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Receita: €' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '€' + value.toFixed(2);
                                }
                            }
                        }
                    }
                }
            });
        }

        // Atualizar automaticamente a cada 30 segundos
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>