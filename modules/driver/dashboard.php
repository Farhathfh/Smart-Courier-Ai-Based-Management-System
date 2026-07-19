<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['DRIVER']);

$driverId = current_user()['id'];
$stats = db_fetch_one(
    "SELECT COUNT(*) AS assigned_total,
            SUM(CASE WHEN delivery_status = 'DELIVERED' THEN 1 ELSE 0 END) AS delivered_total,
            SUM(CASE WHEN delivery_status IN ('CREATED','PICKED','IN_TRANSIT') THEN 1 ELSE 0 END) AS active_total
     FROM packages
     WHERE driver_id = :driver_id",
    ['driver_id' => $driverId]
);
$driverChartLabels = ['Assigned', 'Active', 'Delivered'];
$driverChartValues = [
    (int)($stats['assigned_total'] ?? 0),
    (int)($stats['active_total'] ?? 0),
    (int)($stats['delivered_total'] ?? 0)
];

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
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">My Stats</div>
                    <div class="card-body">
                        <p class="mb-1">Assigned: <strong><?php echo (int)($stats['assigned_total'] ?? 0); ?></strong></p>
                        <p class="mb-1">Active: <strong><?php echo (int)($stats['active_total'] ?? 0); ?></strong></p>
                        <p class="mb-0">Delivered: <strong><?php echo (int)($stats['delivered_total'] ?? 0); ?></strong></p>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">Quick Actions</div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-md-6"><a class="btn btn-outline-dark w-100" href="/Smart Courier/modules/driver/deliveries.php"><i class="bi bi-list-check me-2"></i>Assigned Deliveries</a></div>
                            <div class="col-md-6"><a class="btn btn-outline-success w-100" href="/Smart Courier/modules/driver/live_share.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Location Share</a></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mt-4">
            <div class="card-header">Delivery Work Graph</div>
            <div class="card-body">
                <div class="dashboard-chart-box">
                    <canvas id="driverWorkChart"></canvas>
                </div>
            </div>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
    if (!window.Chart) return;
    const canvas = document.getElementById('driverWorkChart');
    if (!canvas) return;
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($driverChartLabels, JSON_UNESCAPED_SLASHES); ?>,
            datasets: [{
                label: 'Packages',
                data: <?php echo json_encode($driverChartValues, JSON_UNESCAPED_SLASHES); ?>,
                backgroundColor: ['#6366F1', '#F59E0B', '#10B981'],
                borderRadius: 8
            }]
        },
        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
