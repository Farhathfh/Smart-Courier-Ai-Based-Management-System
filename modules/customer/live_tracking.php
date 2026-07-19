<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);
$customerId = current_user()['id'];
$paidPackages = db_fetch_all(
    "SELECT id, tracking_code, receiver_name, delivery_status, final_amount, created_at
     FROM packages
     WHERE customer_id = :customer_id
       AND payment_status = 'PAID'
     ORDER BY id DESC",
    ['customer_id' => $customerId]
);
require_once __DIR__ . '/../../includes/dashboard_header.php';
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
        <div class="dashboard-role-title">Customer Dashboard</div>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_payment.php"><i class="bi bi-credit-card-2-front-fill me-2"></i>Package Payment</a>
        <a class="dashboard-nav-link active" href="/Smart Courier/modules/customer/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Package Tracking</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-clock-history me-2"></i>Package History</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/ai_track.php"><i class="bi bi-robot me-2"></i>AI Track</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/profile_management.php"><i class="bi bi-person-gear me-2"></i>Profile Management</a>
        <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </aside>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Live Package Tracking</div>
            <h4 class="mb-0">Paid Packages Live Tracking</h4>
        </div>
        <div class="card">
            <div class="card-header">Choose Paid Package to Track</div>
            <div class="card-body">
                <?php if (!$paidPackages): ?>
                    <div class="alert alert-warning mb-0">No paid packages found yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tracking Code</th>
                                    <th>Receiver</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                    <th>Created</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($paidPackages as $pp): ?>
                                    <tr>
                                        <td><strong><?php echo h($pp['tracking_code']); ?></strong></td>
                                        <td><?php echo h($pp['receiver_name']); ?></td>
                                        <td><span class="status-badge status-<?php echo strtolower((string)$pp['delivery_status']); ?>"><?php echo h($pp['delivery_status']); ?></span></td>
                                        <td>LKR <?php echo number_format((float)$pp['final_amount'], 2); ?></td>
                                        <td><?php echo h((string)$pp['created_at']); ?></td>
                                        <td class="text-end">
                                            <a class="btn btn-primary btn-sm" href="/Smart Courier/modules/customer/track_package.php?package_id=<?php echo (int)$pp['id']; ?>">
                                                <i class="bi bi-geo-alt-fill me-1"></i>Track
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
