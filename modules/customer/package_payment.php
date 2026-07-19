<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);
require_once __DIR__ . '/../../includes/dashboard_header.php';

$customerId = (int)current_user()['id'];
$paymentFlash = '';

if (isset($_GET['payment']) && (string)$_GET['payment'] === 'cancelled') {
    $paymentFlash = 'Payment was cancelled.';
}

if (isset($_GET['payment'], $_GET['session_id']) && (string)$_GET['payment'] === 'success') {
    $sessionId = trim((string)$_GET['session_id']);
    if ($sessionId !== '') {
        $txn = db_fetch_one(
            "SELECT pt.id, pt.package_id, pt.status, p.payment_status
             FROM payment_transactions pt
             JOIN packages p ON p.id = pt.package_id
             WHERE pt.provider = 'STRIPE'
               AND pt.provider_reference = :session_id
               AND pt.customer_id = :customer_id
             LIMIT 1",
            ['session_id' => $sessionId, 'customer_id' => $customerId]
        );

        if ($txn) {
            if ($txn['status'] === 'SUCCESS' && $txn['payment_status'] === 'PAID') {
                $paymentFlash = 'Payment already completed successfully.';
            } else {
                $ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . rawurlencode($sessionId));
                curl_setopt_array($ch, [
                    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . STRIPE_SECRET_KEY],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30
                ]);
                $stripeRaw = curl_exec($ch);
                $stripeCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                $stripeData = json_decode((string)$stripeRaw, true);
                $isPaid = $stripeCode < 400
                    && is_array($stripeData)
                    && (($stripeData['payment_status'] ?? '') === 'paid')
                    && (($stripeData['status'] ?? '') === 'complete');

                if ($isPaid) {
                    db_query(
                        "UPDATE payment_transactions
                         SET status = 'SUCCESS', paid_at = NOW()
                         WHERE id = :id",
                        ['id' => $txn['id']]
                    );
                    db_query(
                        "UPDATE packages
                         SET payment_status = 'PAID'
                         WHERE id = :id",
                        ['id' => $txn['package_id']]
                    );
                    $paymentFlash = 'Payment successful. Your package is now ready for staff approval.';
                } else {
                    $paymentFlash = 'Payment verification is pending. Please refresh in a moment.';
                }
            }
        } else {
            $paymentFlash = 'Payment session not found for this account.';
        }
    }
}

$pendingPackages = db_fetch_all(
    "SELECT id, tracking_code, final_amount, delivery_status, payment_status, created_at
     FROM packages
     WHERE customer_id = :customer_id
       AND payment_status = 'UNPAID'
     ORDER BY id DESC",
    ['customer_id' => $customerId]
);
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
        <div class="dashboard-role-title">Customer Dashboard</div>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
        <a class="dashboard-nav-link active" href="/Smart Courier/modules/customer/package_payment.php"><i class="bi bi-credit-card-2-front-fill me-2"></i>Package Payment</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Package Tracking</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-clock-history me-2"></i>Package History</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/ai_track.php"><i class="bi bi-robot me-2"></i>AI Track</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/profile_management.php"><i class="bi bi-person-gear me-2"></i>Profile Management</a>
        <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </aside>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Package Payment</div>
            <h4 class="mb-0">Package Payment</h4>
        </div>
        <?php if ($paymentFlash): ?>
            <div class="alert alert-info mx-3 mb-0"><?php echo h($paymentFlash); ?></div>
        <?php endif; ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card portal-form-card">
                    <div class="card-header">Pending Package Payments</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php if (!$pendingPackages): ?>
                                <li class="list-group-item text-muted">No pending payments. All packages are paid.</li>
                            <?php else: foreach ($pendingPackages as $pkg): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <strong><?php echo h($pkg['tracking_code']); ?></strong><br>
                                        <small>Status: <?php echo h($pkg['delivery_status']); ?> | Amount: LKR <?php echo h((string)$pkg['final_amount']); ?></small>
                                    </div>
                                    <button class="btn btn-success btn-sm" onclick="payNow(<?php echo (int)$pkg['id']; ?>)">
                                        <i class="bi bi-credit-card-2-front me-1"></i>Pay Now
                                    </button>
                                </li>
                            <?php endforeach; endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
