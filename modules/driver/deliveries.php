<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['DRIVER']);

$driverId = current_user()['id'];
$deliveries = db_fetch_all(
    "SELECT p.id, p.tracking_code, p.receiver_name, p.receiver_address, p.delivery_status
     FROM packages p
     WHERE p.driver_id = :driver_id
       AND p.delivery_status IN ('CREATED','PICKED','IN_TRANSIT')
     ORDER BY p.id DESC",
    ['driver_id' => $driverId]
);

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'deliveries';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Assigned Deliveries</div>
            <h4 class="mb-0">Assigned Deliveries</h4>
        </div>
        <div class="card">
            <div class="card-header">Assigned Deliveries</div>
            <div class="card-body">
                <?php if (!$deliveries): ?>
                    <p class="text-muted mb-0">No active assigned deliveries.</p>
                <?php else: ?>
                    <table class="table table-sm">
                        <thead><tr><th>Tracking</th><th>Receiver</th><th>Address</th><th>Status</th><th>Update</th></tr></thead>
                        <tbody>
                        <?php foreach ($deliveries as $d): ?>
                            <tr>
                                <td><?php echo h($d['tracking_code']); ?></td>
                                <td><?php echo h($d['receiver_name']); ?></td>
                                <td><?php echo h($d['receiver_address']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo h($d['delivery_status']); ?></span></td>
                                <td>
                                    <select class="form-select form-select-sm d-inline-block w-auto" onchange="updatePackageStatus(<?php echo (int)$d['id']; ?>, this.value)">
                                        <option value="">Choose</option>
                                        <option value="PICKED">Picked</option>
                                        <option value="IN_TRANSIT">In Transit</option>
                                        <option value="DELIVERED">Delivered</option>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="small text-muted mb-0">After status updates, customers can see progress in their tracking portal.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
