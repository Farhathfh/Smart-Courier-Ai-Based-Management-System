<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['STAFF']);
$stats = db_fetch_one(
    "SELECT COUNT(*) AS total_packages,
            SUM(CASE WHEN delivery_status = 'DELIVERED' THEN 1 ELSE 0 END) AS delivered_count,
            SUM(CASE WHEN delivery_status IN ('CREATED','PICKED','IN_TRANSIT') THEN 1 ELSE 0 END) AS in_progress_count
     FROM packages
     WHERE staff_id = :staff_id",
    ['staff_id' => current_user()['id']]
);
$todaySummary = db_fetch_one(
    "SELECT total_packages, delivered_count, pending_count, ai_summary_text, model_source, created_at
     FROM staff_daily_summaries
     WHERE staff_id = :staff_id AND summary_date = CURDATE()
     LIMIT 1",
    ['staff_id' => current_user()['id']]
);
$chartLabels = ['Delivered', 'In Progress', 'Other'];
$chartValues = [
    (int)($stats['delivered_count'] ?? 0),
    (int)($stats['in_progress_count'] ?? 0),
    max(0, (int)($stats['total_packages'] ?? 0) - (int)($stats['delivered_count'] ?? 0) - (int)($stats['in_progress_count'] ?? 0))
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
    <div class="col-12">
        <div class="card portal-form-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>AI Daily Summary (Gemini)</span>
                <button class="btn btn-primary btn-sm" onclick="generateStaffSummary()">Generate Summary</button>
            </div>
            <div class="card-body">
                <div class="small text-muted mb-2">
                    Today: Total <?php echo (int)($todaySummary['total_packages'] ?? 0); ?> |
                    Delivered <?php echo (int)($todaySummary['delivered_count'] ?? 0); ?> |
                    Pending <?php echo (int)($todaySummary['pending_count'] ?? 0); ?> |
                    Source: <?php echo h((string)($todaySummary['model_source'] ?? 'N/A')); ?>
                </div>
                <div id="staffSummary" class="mb-0 persist-alert">
                    <div class="ai-summary-card">
                        <div class="ai-summary-top">
                            <div class="ai-summary-title">AI Performance Insight</div>
                            <span class="ai-model-badge"><?php echo h((($todaySummary['model_source'] ?? '') === 'GEMINI') ? 'Gemini AI' : 'Rule Based AI'); ?></span>
                        </div>
                        <div class="ai-summary-metrics">
                            <span class="ai-metric-pill">Total: <?php echo (int)($todaySummary['total_packages'] ?? 0); ?></span>
                            <span class="ai-metric-pill">Delivered: <?php echo (int)($todaySummary['delivered_count'] ?? 0); ?></span>
                            <span class="ai-metric-pill">Pending: <?php echo (int)($todaySummary['pending_count'] ?? 0); ?></span>
                        </div>
                        <p class="ai-summary-text"><?php echo h((string)($todaySummary['ai_summary_text'] ?? 'No summary generated today.')); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="card mt-4">
    <div class="card-header">Package Status Graph</div>
    <div class="card-body">
        <div class="dashboard-chart-box">
            <canvas id="staffStatsChart"></canvas>
        </div>
    </div>
</div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
    if (!window.Chart) return;
    const canvas = document.getElementById('staffStatsChart');
    if (!canvas) return;
    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($chartLabels, JSON_UNESCAPED_SLASHES); ?>,
            datasets: [{
                data: <?php echo json_encode($chartValues, JSON_UNESCAPED_SLASHES); ?>,
                backgroundColor: ['#10B981', '#3B82F6', '#9CA3AF'],
                borderWidth: 1
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
