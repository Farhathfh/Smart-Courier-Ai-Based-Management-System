<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['STAFF']);

$notice = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_driver'])) {
    $packageId = (int)($_POST['package_id'] ?? 0);
    $driverId = (int)($_POST['driver_id'] ?? 0);
    if ($packageId <= 0 || $driverId <= 0) {
        $errors[] = 'Invalid package or driver selection.';
    } else {
        $pkg = db_fetch_one(
            "SELECT id, payment_status, delivery_status
             FROM packages
             WHERE id = :id AND staff_id = :staff_id
             LIMIT 1",
            ['id' => $packageId, 'staff_id' => current_user()['id']]
        );
        if (!$pkg) {
            $errors[] = 'Package not found.';
        } elseif ($pkg['payment_status'] !== 'PAID') {
            $errors[] = 'Cannot approve delivery before customer payment.';
        } elseif ($pkg['delivery_status'] === 'DELIVERED') {
            $errors[] = 'Delivered package cannot be reassigned.';
        } else {
            db_query(
                "UPDATE packages SET driver_id = :driver_id WHERE id = :id",
                ['driver_id' => $driverId, 'id' => $packageId]
            );
            db_query(
                "INSERT INTO package_status_history (package_id, status, note, updated_by)
                 VALUES (:package_id, :status, :note, :updated_by)",
                [
                    'package_id' => $packageId,
                    'status' => $pkg['delivery_status'],
                    'note' => 'Staff approved payment and assigned driver.',
                    'updated_by' => current_user()['id']
                ]
            );
            $notice = 'Package approved and assigned to driver.';
        }
    }
}

$drivers = db_fetch_all("SELECT id, full_name FROM users WHERE role_id = (SELECT id FROM roles WHERE role_key='DRIVER') AND is_active = 1 ORDER BY full_name");
$packages = db_fetch_all(
    "SELECT p.id, p.tracking_code, p.delivery_status, p.payment_status, p.final_amount,
            p.driver_id,
            u.full_name AS customer_name, d.full_name AS driver_name,
            drv_live.broadcast_tracking_code, drv_live.live_location_at
     FROM packages p
     JOIN users u ON u.id = p.customer_id
     LEFT JOIN users d ON d.id = p.driver_id
     LEFT JOIN (
         SELECT pl.driver_id, pl.created_at AS live_location_at,
                bp.tracking_code AS broadcast_tracking_code
         FROM package_locations pl
         INNER JOIN (
             SELECT driver_id, MAX(id) AS max_loc_id
             FROM package_locations
             GROUP BY driver_id
         ) t ON t.max_loc_id = pl.id
         LEFT JOIN packages bp ON bp.id = pl.package_id
     ) drv_live ON drv_live.driver_id = p.driver_id
     WHERE p.staff_id = :staff_id
     ORDER BY p.id DESC LIMIT 50",
    ['staff_id' => current_user()['id']]
);

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'packages';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Assign Driver</div>
            <h4 class="mb-0">Assign Driver</h4>
        </div>
        <div class="card portal-form-card">
            <div class="card-header">Assign Driver to Paid Packages</div>
            <div class="card-body p-0">
                <?php if ($notice): ?><div class="alert alert-success m-3 mb-0"><?php echo h($notice); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert alert-danger m-3 mb-0"><?php echo h(implode(' ', $errors)); ?></div><?php endif; ?>
                <div class="table-responsive mt-3 assign-driver-table-wrap">
                    <table class="table table-sm mb-0 assign-driver-table align-middle">
                        <thead>
                            <tr>
                                <th>Tracking</th>
                                <th>Customer</th>
                                <th>Delivery</th>
                                <th>Payment</th>
                                <th>Current Driver</th>
                                <th>Driver live</th>
                                <th>Amount</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $p): ?>
                                <tr>
                                    <td><strong><?php echo h($p['tracking_code']); ?></strong></td>
                                    <td><?php echo h($p['customer_name']); ?></td>
                                    <td><span class="status-badge status-delivery"><?php echo h($p['delivery_status']); ?></span></td>
                                    <td><span class="status-badge <?php echo $p['payment_status'] === 'PAID' ? 'status-paid' : 'status-unpaid'; ?>"><?php echo h($p['payment_status']); ?></span></td>
                                    <td><?php echo h((string)($p['driver_name'] ?? 'Not assigned')); ?></td>
                                    <td>
                                        <?php
                                        $liveAt = $p['live_location_at'] ?? null;
                                        $liveCode = $p['broadcast_tracking_code'] ?? '';
                                        $liveSeconds = $liveAt ? (time() - strtotime((string)$liveAt)) : null;
                                        $isLive = $liveSeconds !== null && $liveSeconds >= 0 && $liveSeconds <= 600 && !empty($p['driver_id']);
                                        if ($isLive && $liveCode !== ''): ?>
                                            <span class="badge bg-success">Live</span>
                                            <small class="text-muted d-block"><?php echo h($liveCode); ?></small>
                                        <?php elseif (!empty($p['driver_id'])): ?>
                                            <span class="text-muted small">Idle</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>LKR <?php echo h((string)$p['final_amount']); ?></td>
                                    <td class="text-end">
                                <?php if ($p['payment_status'] === 'PAID' && $p['delivery_status'] !== 'DELIVERED' && empty($p['driver_name'])): ?>
                                            <form method="post" class="assign-driver-form">
                                                <input type="hidden" name="assign_driver" value="1">
                                                <input type="hidden" name="package_id" value="<?php echo (int)$p['id']; ?>">
                                                <select name="driver_id" class="form-select form-select-sm" required>
                                                    <option value="">Select driver</option>
                                                    <?php foreach ($drivers as $driver): ?>
                                                        <option value="<?php echo (int)$driver['id']; ?>"><?php echo h($driver['full_name']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn btn-sm btn-success"><i class="bi bi-check2-circle me-1"></i>Approve</button>
                                            </form>
                                <?php elseif (!empty($p['driver_name']) && $p['delivery_status'] !== 'DELIVERED'): ?>
                                    <span class="status-badge status-paid">Driver Assigned</span>
                                <?php elseif ($p['payment_status'] !== 'PAID'): ?>
                                            <span class="status-badge status-wait">Waiting Payment</span>
                                        <?php else: ?>
                                            <span class="status-badge status-done">Completed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
