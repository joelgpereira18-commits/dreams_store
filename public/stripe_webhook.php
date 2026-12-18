<?php
/**
 * Stripe Webhook Handler
 * Recebe eventos do Stripe e atualiza pedidos conforme o estado do pagamento
 *
 * Configurar no Dashboard Stripe: https://dashboard.stripe.com/webhooks
 * URL: https://seudominio.com/stripe_webhook.php
 * Eventos a escutar: checkout.session.completed, checkout.session.expired, payment_intent.payment_failed
 */

require_once __DIR__ . '/../config/config.php';

// Inicializa sessão segura (necessário para CSRF se houver formulários, mas webhook é stateless)
initSecureSession();
addSecurityHeaders();

// Lê o payload bruto
$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

if (empty($payload) || empty($sig_header)) {
    http_response_code(400);
    error_log('Stripe Webhook: Payload ou assinatura ausentes');
    exit('Bad Request');
}

$stripe_config = stripeConfig();
$endpoint_secret = $stripe_config['webhook_secret'] ?? '';

if (empty($endpoint_secret)) {
    http_response_code(500);
    error_log('Stripe Webhook: STRIPE_WEBHOOK_SECRET não configurado no .env');
    exit('Server configuration error');
}

require_once __DIR__ . '/../vendor/autoload.php'; // Assumindo Stripe SDK instalado via Composer

use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

try {
    $event = Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    error_log('Stripe Webhook: Assinatura inválida - ' . $e->getMessage());
    exit('Invalid signature');
} catch (\Exception $e) {
    http_response_code(500);
    error_log('Stripe Webhook: Erro ao processar evento - ' . $e->getMessage());
    exit('Server error');
}

// Processa o evento
switch ($event->type) {
    case 'checkout.session.completed':
        handleCheckoutSessionCompleted($event->data->object);
        break;

    case 'checkout.session.expired':
        handleCheckoutSessionExpired($event->data->object);
        break;

    case 'payment_intent.payment_failed':
        handlePaymentIntentFailed($event->data->object);
        break;

    default:
        error_log('Stripe Webhook: Evento não tratado - ' . $event->type);
}

http_response_code(200);
echo 'OK';

/**
 * Processa checkout.session.completed
 * Atualiza pedido para 'pago' e limpa carrinho
 */
function handleCheckoutSessionCompleted($session) {
    $metadata = $session->metadata ?? [];
    $pedido_id = $metadata['pedido_id'] ?? null;
    $cliente_id = $metadata['cliente_id'] ?? null;
    $numero_pedido = $metadata['numero_pedido'] ?? null;

    if (!$pedido_id && !$numero_pedido) {
        error_log('Stripe Webhook: checkout.session.completed sem pedido_id ou numero_pedido no metadata');
        return;
    }

    try {
        $pdo = dbConnect();

        // Busca o pedido
        if ($pedido_id) {
            $stmt = $pdo->prepare("SELECT id, cliente_id, estado FROM pedidos WHERE id = ?");
            $stmt->execute([$pedido_id]);
        } else {
            $stmt = $pdo->prepare("SELECT id, cliente_id, estado FROM pedidos WHERE numero_pedido = ?");
            $stmt->execute([$numero_pedido]);
        }

        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            error_log('Stripe Webhook: Pedido não encontrado - ID: ' . ($pedido_id ?? 'N/A') . ', Número: ' . ($numero_pedido ?? 'N/A'));
            return;
        }

        // Verifica se já foi processado (idempotência)
        if ($pedido['estado'] === 'pago' || $pedido['estado'] === 'entregue') {
            error_log('Stripe Webhook: Pedido já processado - ID: ' . $pedido['id']);
            return;
        }

        // Verifica se o cliente corresponde (segurança extra)
        if ($cliente_id && (int)$pedido['cliente_id'] !== (int)$cliente_id) {
            error_log('Stripe Webhook: Cliente não corresponde - Pedido: ' . $pedido['cliente_id'] . ', Session: ' . $cliente_id);
            return;
        }

        // Atualiza pedido para 'pago'
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'pago', data_atualizacao = NOW() WHERE id = ?");
        $stmt->execute([$pedido['id']]);

        // Limpa carrinho do cliente
        $stmt = $pdo->prepare("DELETE FROM carrinho WHERE cliente_id = ?");
        $stmt->execute([$pedido['cliente_id']]);

        // TODO: Enviar email de confirmação de pagamento
        // sendPaymentConfirmationEmail($pedido['cliente_id'], $pedido['id']);

        error_log('Stripe Webhook: Pedido ' . $pedido['id'] . ' marcado como pago');

    } catch (PDOException $e) {
        error_log('Stripe Webhook: Erro BD em handleCheckoutSessionCompleted - ' . $e->getMessage());
    }
}

/**
 * Processa checkout.session.expired
 * Marca pedido como 'cancelado' se ainda estiver pendente
 */
function handleCheckoutSessionExpired($session) {
    $metadata = $session->metadata ?? [];
    $pedido_id = $metadata['pedido_id'] ?? null;
    $numero_pedido = $metadata['numero_pedido'] ?? null;

    if (!$pedido_id && !$numero_pedido) {
        return;
    }

    try {
        $pdo = dbConnect();

        if ($pedido_id) {
            $stmt = $pdo->prepare("SELECT id, estado FROM pedidos WHERE id = ?");
            $stmt->execute([$pedido_id]);
        } else {
            $stmt = $pdo->prepare("SELECT id, estado FROM pedidos WHERE numero_pedido = ?");
            $stmt->execute([$numero_pedido]);
        }

        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pedido && $pedido['estado'] === 'pendente') {
            $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'cancelado', data_atualizacao = NOW() WHERE id = ?");
            $stmt->execute([$pedido['id']]);
            error_log('Stripe Webhook: Pedido ' . $pedido['id'] . ' cancelado por sessão expirada');
        }

    } catch (PDOException $e) {
        error_log('Stripe Webhook: Erro BD em handleCheckoutSessionExpired - ' . $e->getMessage());
    }
}

/**
 * Processa payment_intent.payment_failed
 * Marca pedido como 'cancelado' se ainda estiver pendente
 */
function handlePaymentIntentFailed($payment_intent) {
    $metadata = $payment_intent->metadata ?? [];
    $pedido_id = $metadata['pedido_id'] ?? null;
    $numero_pedido = $metadata['numero_pedido'] ?? null;

    if (!$pedido_id && !$numero_pedido) {
        return;
    }

    try {
        $pdo = dbConnect();

        if ($pedido_id) {
            $stmt = $pdo->prepare("SELECT id, estado FROM pedidos WHERE id = ?");
            $stmt->execute([$pedido_id]);
        } else {
            $stmt = $pdo->prepare("SELECT id, estado FROM pedidos WHERE numero_pedido = ?");
            $stmt->execute([$numero_pedido]);
        }

        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pedido && $pedido['estado'] === 'pendente') {
            $stmt = $pdo->prepare("UPDATE pedidos SET estado = 'cancelado', data_atualizacao = NOW() WHERE id = ?");
            $stmt->execute([$pedido['id']]);
            error_log('Stripe Webhook: Pedido ' . $pedido['id'] . ' cancelado por falha no pagamento');
        }

    } catch (PDOException $e) {
        error_log('Stripe Webhook: Erro BD em handlePaymentIntentFailed - ' . $e->getMessage());
    }
}

/**
 * Conexão PDO reutilizando ../config/config.php
 */
function dbConnect() {
    $db = dbConfig();
    $dsn = "mysql:host={$db['host']};dbname={$db['dbname']};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    return new PDO($dsn, $db['user'], $db['pass'], $options);
}