<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);
require_once __DIR__ . '/../../includes/dashboard_header.php';

$customerId = (int)current_user()['id'];
$statusRows = db_fetch_all(
    "SELECT delivery_status, COUNT(*) AS total_count
     FROM packages
     WHERE customer_id = :customer_id
     GROUP BY delivery_status",
    ['customer_id' => $customerId]
);
$paymentRows = db_fetch_all(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(amount) AS total_amount
     FROM payment_transactions
     WHERE customer_id = :customer_id
       AND status = 'SUCCESS'
       AND created_at >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
     GROUP BY ym
     ORDER BY ym ASC",
    ['customer_id' => $customerId]
);

$statusMap = [];
foreach ($statusRows as $row) {
    $statusMap[$row['delivery_status']] = (int)$row['total_count'];
}
$statusLabels = ['CREATED', 'PICKED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
$statusValues = [];
foreach ($statusLabels as $label) {
    $statusValues[] = $statusMap[$label] ?? 0;
}

$paymentMap = [];
foreach ($paymentRows as $row) {
    $paymentMap[$row['ym']] = (float)$row['total_amount'];
}
$monthlyLabels = [];
$monthlyTotals = [];
$monthCursor = new DateTime('first day of -5 months');
for ($i = 0; $i < 6; $i++) {
    $ym = $monthCursor->format('Y-m');
    $monthlyLabels[] = $monthCursor->format('M Y');
    $monthlyTotals[] = $paymentMap[$ym] ?? 0;
    $monthCursor->modify('+1 month');
}
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
        <div class="dashboard-role-title">Customer Dashboard</div>
        <a class="dashboard-nav-link active" href="/Smart Courier/modules/customer/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_payment.php"><i class="bi bi-credit-card-2-front-fill me-2"></i>Package Payment</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Package Tracking</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-clock-history me-2"></i>Package History</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/ai_track.php"><i class="bi bi-robot me-2"></i>AI Track</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/profile_management.php"><i class="bi bi-person-gear me-2"></i>Profile Management</a>
        <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </aside>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Dashboard</div>
            <h4 class="mb-0">Dashboard</h4>
        </div>
        <div class="row g-4" id="dashboard-home">
            <div class="col-12">
                <div class="card welcome-greeting-card">
                    <div class="card-body">
                        <div class="welcome-greeting-title">Hello, <?php echo h(current_user()['full_name']); ?> <span class="wave-emoji">👋</span></div>
                        <p class="welcome-greeting-text mb-3">Welcome back to Smart Courier. Manage your deliveries and account from this dashboard.</p>
                        <div class="welcome-chip-wrap">
                            <span class="welcome-chip"><i class="bi bi-person-check me-1"></i>Customer Portal</span>
                            <span class="welcome-chip"><i class="bi bi-shield-lock me-1"></i>Secure Account</span>
                            <span class="welcome-chip"><i class="bi bi-clock-history me-1"></i>Updated Today</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">My Delivery Status</div>
                    <div class="card-body">
                        <div class="customer-chart-box">
                            <canvas id="customerStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">My Payments (Last 6 Months)</div>
                    <div class="card-body">
                        <div class="customer-chart-box">
                            <canvas id="customerPaymentChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
    if (!window.Chart) return;

    const statusCtx = document.getElementById('customerStatusChart');
    const paymentCtx = document.getElementById('customerPaymentChart');

    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($statusLabels, JSON_UNESCAPED_SLASHES); ?>,
                datasets: [{
                    data: <?php echo json_encode($statusValues, JSON_UNESCAPED_SLASHES); ?>,
                    backgroundColor: ['#9CA3AF', '#3B82F6', '#F59E0B', '#10B981', '#EF4444'],
                    borderWidth: 1
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    if (paymentCtx) {
        new Chart(paymentCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthlyLabels, JSON_UNESCAPED_SLASHES); ?>,
                datasets: [{
                    label: 'Amount (LKR)',
                    data: <?php echo json_encode($monthlyTotals, JSON_UNESCAPED_SLASHES); ?>,
                    backgroundColor: '#2D67D6',
                    borderRadius: 8
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: true } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
