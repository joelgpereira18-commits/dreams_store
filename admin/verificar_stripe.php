<?php
/**
 * Verificar configuração Stripe
 * Apenas acessível a admins autenticados
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';
initSecureSession();
addSecurityHeaders();

require_once __DIR__ . '/admin_functions.php';
requireAdmin();

$stripeConfig = stripeConfig();

echo "<h2>🔍 Verificação Stripe</h2>";

// 1. Verificar chaves
echo "<h3>1. Chaves Stripe</h3>";
echo "Chave Pública: " . substr($stripeConfig['public_key'], 0, 30) . "...<br>";
echo "Chave Secreta: " . substr($stripeConfig['secret_key'], 0, 30) . "...<br>";

if (!str_starts_with($stripeConfig['public_key'], 'pk_live_')) {
    echo "<p style='color: orange;'>⚠️ Chave pública NÃO é de produção (começa com pk_test_ ou similar)</p>";
} else {
    echo "<p style='color: green;'>✅ Chave pública OK (produção)</p>";
}

if (!str_starts_with($stripeConfig['secret_key'], 'sk_live_')) {
    echo "<p style='color: orange;'>⚠️ Chave secreta NÃO é de produção (começa com sk_test_ ou similar)</p>";
} else {
    echo "<p style='color: green;'>✅ Chave secreta OK (produção)</p>";
}

// 2. Testar conexão com Stripe
echo "<h3>2. Teste de Conexão Stripe</h3>";
try {
    \Stripe\Stripe::setApiKey($stripeConfig['secret_key']);
    $account = \Stripe\Account::retrieve();
    echo "<p style='color: green;'>✅ Conexão Stripe OK!</p>";
    echo "ID da Conta: " . $account->id . "<br>";
    echo "Email: " . ($account->email ?? 'N/A') . "<br>";
    echo "País: " . $account->country . "<br>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERRO STRIPE: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 3. Testar criar PaymentIntent
echo "<h3>3. Teste PaymentIntent</h3>";
try {
    $paymentIntent = \Stripe\PaymentIntent::create([
        'amount' => 1000,
        'currency' => 'eur',
        'metadata' => ['test' => 'verificação'],
        'automatic_payment_methods' => ['enabled' => true],
    ]);

    echo "<p style='color: green;'>✅ PaymentIntent criado com sucesso!</p>";
    echo "ID: " . $paymentIntent->id . "<br>";
    echo "Client Secret: " . substr($paymentIntent->client_secret, 0, 30) . "...<br>";
    echo "Status: " . $paymentIntent->status . "<br>";

} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERRO PaymentIntent: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 4. Verificar webhook
echo "<h3>4. Webhook</h3>";
echo "Endpoint recomendado: https://dreams-store.pt/../public/stripe_webhook.php<br>";
echo "<small>Configure em: https://dashboard.stripe.com/webhooks</small>";

echo "<hr>";
echo "<h3>🎯 Próximos passos:</h3>";
echo "1. Acesse <a href='https://dashboard.stripe.com/test/payments' target='_blank'>Stripe Dashboard</a><br>";
echo "2. Verifique se as chaves estão corretas<br>";
echo "3. Teste com cartão: 4242 4242 4242 4242";
?>