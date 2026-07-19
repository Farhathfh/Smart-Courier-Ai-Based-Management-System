<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../includes/functions.php';

$users = db_fetch_all("SELECT u.id, u.full_name, u.email, u.is_active, r.role_key FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.id DESC LIMIT 20");
$analytics = db_fetch_one(
    "SELECT COUNT(*) AS total_packages,
            SUM(CASE WHEN delivery_status='DELIVERED' THEN 1 ELSE 0 END) AS delivered,
            SUM(CASE WHEN payment_status='PAID' THEN 1 ELSE 0 END) AS paid_orders
     FROM packages"
);
$statusRows = db_fetch_all(
    "SELECT delivery_status, COUNT(*) AS total_count
     FROM packages
     GROUP BY delivery_status
     ORDER BY delivery_status"
);
$adminStatusLabels = [];
$adminStatusValues = [];
foreach ($statusRows as $row) {
    $adminStatusLabels[] = $row['delivery_status'];
    $adminStatusValues[] = (int)$row['total_count'];
}

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'dashboard';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
<div class="dashboard-page-head">
    <div class="dashboard-page-path">Page/Dashboard</div>
    <h4 class="mb-0">Dashboard</h4>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4"><div class="card-header">Analytics</div><div class="card-body">
            <p class="mb-1">Total Packages: <strong><?php echo (int)$analytics['total_packages']; ?></strong></p>
            <p class="mb-1">Delivered: <strong><?php echo (int)$analytics['delivered']; ?></strong></p>
            <p class="mb-0">Paid Orders: <strong><?php echo (int)$analytics['paid_orders']; ?></strong></p>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-header">Admin Sections</div><div class="card-body">
            <div class="row g-3">
                <div class="col-md-6"><a class="btn btn-outline-primary w-100" href="/Smart Courier/modules/admin/users.php"><i class="bi bi-person-plus-fill me-2"></i>Create Users</a></div>
                <div class="col-md-6"><a class="btn btn-outline-primary w-100" href="/Smart Courier/modules/admin/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Driver Map</a></div>
                <div class="col-md-6"><a class="btn btn-outline-primary w-100" href="/Smart Courier/modules/admin/pricing.php"><i class="bi bi-cash-coin me-2"></i>Pricing Rules</a></div>
                <div class="col-md-6"><a class="btn btn-outline-primary w-100" href="/Smart Courier/modules/admin/offers.php"><i class="bi bi-tags-fill me-2"></i>Offers</a></div>
                <div class="col-md-6"><a class="btn btn-outline-primary w-100" href="/Smart Courier/modules/admin/deliveries.php"><i class="bi bi-truck me-2"></i>Deliveries</a></div>
            </div>
        </div></div>
    </div>
</div>
<div class="card mt-4">
    <div class="card-header">System Delivery Status Graph</div>
    <div class="card-body">
        <div class="dashboard-chart-box">
            <canvas id="adminStatusChart"></canvas>
        </div>
    </div>
</div>
<div class="card mt-4"><div class="card-header">Recent Users</div><div class="table-responsive">
    <table class="table table-sm mb-0"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Active</th></tr></thead><tbody>
    <?php foreach ($users as $u): ?><tr><td><?php echo (int)$u['id']; ?></td><td><?php echo h($u['full_name']); ?></td><td><?php echo h($u['email']); ?></td><td><?php echo h($u['role_key']); ?></td><td><?php echo (int)$u['is_active']; ?></td></tr><?php endforeach; ?>
    </tbody></table>
</div></div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
    if (!window.Chart) return;
    const canvas = document.getElementById('adminStatusChart');
    if (!canvas) return;
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($adminStatusLabels, JSON_UNESCAPED_SLASHES); ?>,
            datasets: [{
                label: 'Packages',
                data: <?php echo json_encode($adminStatusValues, JSON_UNESCAPED_SLASHES); ?>,
                backgroundColor: '#2D67D6',
                borderRadius: 8
            }]
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
