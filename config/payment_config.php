<?php
/**
 * Stripe Payment Configuration
 * Uses environment variables - NO HARDCODED KEYS!
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

// Load Stripe configuration from environment
$stripeConfig = stripeConfig();

// Configure Stripe
try {
    \Stripe\Stripe::setApiKey($stripeConfig['secret_key']);
    \Stripe\Stripe::setAppInfo("Dreams Store", "1.0", "https://dreams-store.pt");
    error_log("✅ [STRIPE] Configured successfully");
} catch (Exception $e) {
    error_log("❌ [STRIPE] Configuration error: " . $e->getMessage());
    die("Problema nas configurações de pagamento.");
}

/**
 * Create Payment Intent for real payment
 *
 * @param float $valor Value in EUR (ex: 19.99)
 * @param array $metadata Additional metadata
 * @return array Operation result
 */
function criarPaymentIntentStripe(float $valor, array $metadata = []): array {
    try {
        error_log("💰 [PAYMENT_INTENT] Creating for: €{$valor}, Metadata: " . json_encode($metadata));

        // Validate value
        $valor = floatval($valor);
        if ($valor < 0.50) {
            return ['sucesso' => false, 'erro' => 'Valor mínimo: €0.50'];
        }
        if ($valor > 10000) {
            return ['sucesso' => false, 'erro' => 'Valor máximo: €10,000'];
        }

        // Convert to cents
        $valor_centavos = intval(round($valor * 100));

        // Create PaymentIntent
        $paymentIntent = \Stripe\PaymentIntent::create([
            'amount' => $valor_centavos,
            'currency' => 'eur',
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => array_merge([
                'site' => 'dreams-store.pt',
                'data_hora' => date('Y-m-d H:i:s'),
            ], $metadata),
        ]);

        error_log("✅ [PAYMENT_INTENT] Created: {$paymentIntent->id} - Cliente: " . ($metadata['cliente_id'] ?? 'N/A'));

        return [
            'sucesso' => true,
            'client_secret' => $paymentIntent->client_secret,
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $valor,
            'amount_centavos' => $valor_centavos,
        ];

    } catch (\Stripe\Exception\CardException $e) {
        error_log("❌ [PAYMENT_INTENT] Card error: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Problema com o cartão: ' . ($e->getError()->message ?? 'Cartão recusado')];

    } catch (\Stripe\Exception\RateLimitException $e) {
        error_log("⚠️ [PAYMENT_INTENT] Rate limit: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Muitas tentativas. Aguarde um momento.'];

    } catch (\Stripe\Exception\InvalidRequestException $e) {
        error_log("❌ [PAYMENT_INTENT] Invalid request: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Configuração incorreta do pagamento.'];

    } catch (\Stripe\Exception\AuthenticationException $e) {
        error_log("🔥 [PAYMENT_INTENT] AUTHENTICATION FAILED: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Problema de autenticação com o processador de pagamentos.'];

    } catch (\Stripe\Exception\ApiConnectionException $e) {
        error_log("🌐 [PAYMENT_INTENT] Connection error: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Problema de conexão. Tente novamente.'];

    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log("❌ [PAYMENT_INTENT] Stripe API error: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Erro no processamento: ' . $e->getMessage()];

    } catch (Exception $e) {
        error_log("💥 [PAYMENT_INTENT] General error: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Não foi possível processar o pagamento.'];
    }
}

/**
 * Confirm if payment was approved
 *
 * @param string $payment_intent_id PaymentIntent ID
 * @return array Payment status
 */
function confirmarPagamentoStripe(string $payment_intent_id): array {
    try {
        error_log("🔍 [CONFIRMAR_PAGAMENTO] Checking: {$payment_intent_id}");

        $paymentIntent = \Stripe\PaymentIntent::retrieve($payment_intent_id);

        error_log("📊 [CONFIRMAR_PAGAMENTO] Status: {$paymentIntent->status} - Valor: €" . ($paymentIntent->amount / 100));

        return [
            'sucesso' => true,
            'estado' => $paymentIntent->status,
            'valor' => $paymentIntent->amount / 100,
            'id' => $paymentIntent->id,
            'recibo_url' => $paymentIntent->charges->data[0]->receipt_url ?? null,
            'email_cliente' => $paymentIntent->charges->data[0]->billing_details->email ?? null,
        ];

    } catch (Exception $e) {
        error_log("❌ [CONFIRMAR_PAGAMENTO] Error: " . $e->getMessage());
        return ['sucesso' => false, 'erro' => 'Não foi possível verificar o pagamento.'];
    }
}

/**
 * Cancel pending payment
 *
 * @param string $payment_intent_id PaymentIntent ID
 * @return bool Success
 */
function cancelarPagamentoStripe(string $payment_intent_id): bool {
    try {
        $paymentIntent = \Stripe\PaymentIntent::retrieve($payment_intent_id);

        // Only cancel if still pending
        if (in_array($paymentIntent->status, ['requires_payment_method', 'requires_confirmation'], true)) {
            $paymentIntent->cancel();
            error_log("🗑️ [CANCELAR] Payment cancelled: {$payment_intent_id}");
            return true;
        }

        return false;

    } catch (Exception $e) {
        error_log("❌ [CANCELAR] Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get payment details
 *
 * @param string $payment_intent_id PaymentIntent ID
 * @return array Details
 */
function obterDetalhesPagamento(string $payment_intent_id): array {
    try {
        $paymentIntent = \Stripe\PaymentIntent::retrieve($payment_intent_id, [
            'expand' => ['charges.data.balance_transaction'],
        ]);

        $charge = $paymentIntent->charges->data[0] ?? null;

        return [
            'sucesso' => true,
            'id' => $paymentIntent->id,
            'status' => $paymentIntent->status,
            'valor' => $paymentIntent->amount / 100,
            'moeda' => $paymentIntent->currency,
            'criado_em' => date('Y-m-d H:i:s', $paymentIntent->created),
            'descricao' => $paymentIntent->description,
            'metadata' => $paymentIntent->metadata->toArray(),
            'email_cliente' => $charge?->billing_details->email,
            'recibo_url' => $charge?->receipt_url,
            'metodo_pagamento' => $paymentIntent->payment_method_types ?? [],
            'ultimos_4_digitos' => $charge?->payment_method_details->card->last4,
            'marca_cartao' => $charge?->payment_method_details->card->brand,
        ];

    } catch (Exception $e) {
        return ['sucesso' => false, 'erro' => $e->getMessage()];
    }
}