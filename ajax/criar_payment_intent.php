<?php
// criar_payment_intent.php - PRODUÇÃO FINAL
// Este arquivo deve retornar APENAS JSON, sem espaços antes do <?php

// Iniciar buffer para capturar qualquer output indesejado
if (ob_get_level()) ob_end_clean();
ob_start();

try {
    // 1. Verificar se é POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método não permitido. Use POST.');
    }

    // 2. Incluir configuração e iniciar sessão segura
    require_once __DIR__ . '/../config/config.php';
    initSecureSession();

    // 3. Verificar autenticação
    if (!isset($_SESSION['cliente_id'])) {
        throw new Exception('Sessão expirada. Faça login novamente.');
    }

    $cliente_id = $_SESSION['cliente_id'];

    // 4. Incluir configuração
    require_once __DIR__ . '/../config/payment_config.php';
    
    // 5. Ler dados JSON
    $json_input = file_get_contents('php://input');
    if (empty($json_input)) {
        throw new Exception('Nenhum dado recebido.');
    }
    
    $input = json_decode($json_input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON inválido: ' . json_last_error_msg());
    }
    
    // 6. Validar dados
    $amount = floatval($input['amount'] ?? 0);
    $pedido_ref = $input['pedido_ref'] ?? 'PED_' . date('YmdHis') . '_' . uniqid();
    
    if ($amount <= 0) {
        throw new Exception('Valor inválido: €' . $amount);
    }
    
    if ($amount > 100000) { // Máximo €1000
        throw new Exception('Valor muito alto.');
    }
    
    // 7. Limpar buffer e definir headers
    ob_end_clean();
    
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // 8. Criar metadata
    $metadata = [
        'cliente_id' => $cliente_id,
        'referencia' => $pedido_ref,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    ];
    
    // 9. Criar PaymentIntent
    $resultado = criarPaymentIntentStripe($amount, $metadata);
    
    // 10. Log
    if ($resultado['sucesso']) {
        error_log("💰 [PAYMENT] Sucesso - Cliente: $cliente_id, Valor: €$amount, Ref: $pedido_ref, ID: " . $resultado['payment_intent_id']);
    } else {
        error_log("❌ [PAYMENT] Erro - Cliente: $cliente_id, Valor: €$amount, Erro: " . ($resultado['erro'] ?? 'Desconhecido'));
    }
    
    // 11. Retornar JSON
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
    
} catch (Exception $e) {
    // Limpar qualquer output
    if (ob_get_length()) ob_end_clean();
    
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    
    error_log("🔥 [PAYMENT] Exception: " . $e->getMessage());
    
    echo json_encode([
        'sucesso' => false,
        'erro' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
?>