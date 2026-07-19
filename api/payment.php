<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['CUSTOMER']);
header('Content-Type: application/json');

try {
    if (!defined('ENABLE_STRIPE') || !ENABLE_STRIPE) {
        throw new RuntimeException('Stripe payment is disabled.');
    }

    $customerId = current_user()['id'];
    $packageId = (int)($_POST['package_id'] ?? 0);
    if ($packageId <= 0) {
        throw new RuntimeException('Invalid package.');
    }

    $package = db_fetch_one(
        'SELECT id, final_amount, payment_status FROM packages WHERE id = :id AND customer_id = :customer_id',
        ['id' => $packageId, 'customer_id' => $customerId]
    );
    if (!$package) {
        throw new RuntimeException('Package not available for this customer.');
    }
    if ($package['payment_status'] === 'PAID') {
        throw new RuntimeException('Package already paid.');
    }

    $appUrlForStripe = rtrim((string)APP_URL, '/');
    $appUrlForStripe = str_replace(' ', '%20', $appUrlForStripe);

    $sessionPayload = http_build_query([
        'mode' => 'payment',
        'success_url' => $appUrlForStripe . '/modules/customer/package_payment.php?payment=success&session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $appUrlForStripe . '/modules/customer/package_payment.php?payment=cancelled',
        'line_items[0][price_data][currency]' => 'lkr',
        'line_items[0][price_data][product_data][name]' => 'Courier Package ' . ($package['tracking_code'] ?? ('#' . $package['id'])),
        'line_items[0][price_data][unit_amount]' => (int)round(((float)$package['final_amount']) * 100),
        'line_items[0][quantity]' => 1,
        'metadata[package_id]' => $package['id'],
        'metadata[customer_id]' => $customerId
    ]);

    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $sessionPayload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . STRIPE_SECRET_KEY,
            'Content-Type: application/x-www-form-urlencoded'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30
    ]);
    $stripeRaw = curl_exec($ch);
    $stripeCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);
    if ($stripeRaw === false || $curlErr) {
        throw new RuntimeException('Stripe connection failed.');
    }

    $stripeData = json_decode($stripeRaw, true);
    if ($stripeCode >= 400 || !$stripeData || empty($stripeData['id']) || empty($stripeData['url'])) {
        $stripeMsg = $stripeData['error']['message'] ?? 'Stripe checkout creation failed.';
        throw new RuntimeException($stripeMsg);
    }

    $reference = (string)$stripeData['id'];
    db_query(
        'INSERT INTO payment_transactions (package_id, customer_id, provider, provider_reference, amount, currency, status)
         VALUES (:package_id, :customer_id, :provider, :provider_reference, :amount, :currency, :status)',
        [
            'package_id' => $packageId,
            'customer_id' => $customerId,
            'provider' => 'STRIPE',
            'provider_reference' => $reference,
            'amount' => $package['final_amount'],
            'currency' => 'LKR',
            'status' => 'PENDING'
        ]
    );

    echo json_encode([
        'success' => true,
        'message' => 'Redirecting to Stripe checkout.',
        'checkout_url' => $stripeData['url']
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
