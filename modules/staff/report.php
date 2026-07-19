<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['STAFF']);

$staffId = (int)current_user()['id'];
$fromDate = trim((string)($_GET['from_date'] ?? ''));
$toDate = trim((string)($_GET['to_date'] ?? ''));

$where = " WHERE p.staff_id = :staff_id ";
$params = ['staff_id' => $staffId];
if ($fromDate !== '') {
    $where .= " AND DATE(p.created_at) >= :from_date ";
    $params['from_date'] = $fromDate;
}
if ($toDate !== '') {
    $where .= " AND DATE(p.created_at) <= :to_date ";
    $params['to_date'] = $toDate;
}

$reportRows = db_fetch_all(
    "SELECT p.tracking_code, p.delivery_status, p.payment_status, p.final_amount, p.created_at,
            u.full_name AS customer_name, d.full_name AS driver_name
     FROM packages p
     JOIN users u ON u.id = p.customer_id
     LEFT JOIN users d ON d.id = p.driver_id" .
     $where .
    " ORDER BY p.id DESC LIMIT 300",
    $params
);

$summary = db_fetch_one(
    "SELECT COUNT(*) AS total_packages,
            SUM(CASE WHEN p.payment_status = 'PAID' THEN 1 ELSE 0 END) AS paid_packages,
            SUM(CASE WHEN p.delivery_status = 'DELIVERED' THEN 1 ELSE 0 END) AS delivered_packages,
            COALESCE(SUM(p.final_amount), 0) AS total_amount
     FROM packages p" . $where,
    $params
);

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'report';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Report</div>
            <h4 class="mb-0">Staff Report</h4>
        </div>

        <div class="card portal-form-card mb-4">
            <div class="card-header">Generate Report</div>
            <div class="card-body">
                <form method="get" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        <input type="date" name="from_date" class="form-control" value="<?php echo h($fromDate); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        <input type="date" name="to_date" class="form-control" value="<?php echo h($toDate); ?>">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Generate</button>
                    </div>
                    <div class="col-md-3">
                        <button type="button" id="downloadReportPdf" class="btn btn-success w-100"><i class="bi bi-file-earmark-pdf-fill me-1"></i>Generate PDF</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card" id="reportContent">
            <div class="card-header">Report Details</div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-md-3"><div class="ai-metric-pill">Total Packages: <?php echo (int)($summary['total_packages'] ?? 0); ?></div></div>
                    <div class="col-md-3"><div class="ai-metric-pill">Paid Packages: <?php echo (int)($summary['paid_packages'] ?? 0); ?></div></div>
                    <div class="col-md-3"><div class="ai-metric-pill">Delivered: <?php echo (int)($summary['delivered_packages'] ?? 0); ?></div></div>
                    <div class="col-md-3"><div class="ai-metric-pill">Total Amount: LKR <?php echo h((string)($summary['total_amount'] ?? 0)); ?></div></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tracking</th>
                                <th>Customer</th>
                                <th>Driver</th>
                                <th>Delivery</th>
                                <th>Payment</th>
                                <th>Amount</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($reportRows as $r): ?>
                            <tr>
                                <td><?php echo h($r['tracking_code']); ?></td>
                                <td><?php echo h($r['customer_name']); ?></td>
                                <td><?php echo h((string)($r['driver_name'] ?? 'Not assigned')); ?></td>
                                <td><?php echo h($r['delivery_status']); ?></td>
                                <td><?php echo h($r['payment_status']); ?></td>
                                <td><?php echo h((string)$r['final_amount']); ?></td>
                                <td><?php echo h((string)$r['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script>
(() => {
    const btn = document.getElementById('downloadReportPdf');
    if (!btn || !window.jspdf) return;
    btn.addEventListener('click', () => {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'landscape' });
        doc.setFontSize(14);
        doc.text('Staff Report', 14, 14);
        doc.setFontSize(10);
        doc.text(`Generated: ${new Date().toLocaleString()}`, 14, 21);

        const body = [];
        document.querySelectorAll('#reportContent table tbody tr').forEach((tr) => {
            const row = [];
            tr.querySelectorAll('td').forEach((td) => row.push(td.innerText.trim()));
            body.push(row);
        });

        doc.autoTable({
            startY: 26,
            head: [['Tracking', 'Customer', 'Driver', 'Delivery', 'Payment', 'Amount', 'Created']],
            body
        });
        doc.save('staff-report.pdf');
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
