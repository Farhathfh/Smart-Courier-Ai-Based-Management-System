<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);

$deliveries = db_fetch_all("SELECT tracking_code, delivery_status, expected_delivery_at, delivered_at, payment_status, final_amount FROM packages ORDER BY id DESC LIMIT 50");

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'deliveries';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Deliveries</div>
            <h4 class="mb-0">Deliveries</h4>
        </div>
        <div class="card">
            <div class="card-header">Recent Deliveries</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tracking</th><th>Status</th><th>Payment</th><th>Amount</th><th>ETA</th><th>Delivered</th></tr></thead>
                    <tbody>
                    <?php foreach ($deliveries as $d): ?>
                        <tr>
                            <td><?php echo h($d['tracking_code']); ?></td>
                            <td><?php echo h($d['delivery_status']); ?></td>
                            <td><?php echo h($d['payment_status']); ?></td>
                            <td><?php echo h((string)$d['final_amount']); ?></td>
                            <td><?php echo h((string)$d['expected_delivery_at']); ?></td>
                            <td><?php echo h((string)$d['delivered_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
