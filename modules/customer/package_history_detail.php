<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);

$customerId = (int)current_user()['id'];
$packageId = (int)($_GET['package_id'] ?? 0);

if ($packageId <= 0) {
    header('Location: /Smart Courier/modules/customer/package_history.php');
    exit;
}

$package = db_fetch_one(
    "SELECT p.*, d.full_name AS driver_name, s.full_name AS staff_name
     FROM packages p
     LEFT JOIN users d ON d.id = p.driver_id
     LEFT JOIN users s ON s.id = p.staff_id
     WHERE p.id = :id AND p.customer_id = :customer_id
     LIMIT 1",
    ['id' => $packageId, 'customer_id' => $customerId]
);

if (!$package) {
    header('Location: /Smart Courier/modules/customer/package_history.php');
    exit;
}

$history = db_fetch_all(
    "SELECT h.status, h.note, h.created_at, u.full_name AS updated_by_name
     FROM package_status_history h
     JOIN users u ON u.id = h.updated_by
     WHERE h.package_id = :package_id
     ORDER BY h.id ASC",
    ['package_id' => $packageId]
);

require_once __DIR__ . '/../../includes/dashboard_header.php';

function pkg_val(?string $v): string
{
    return $v !== null && $v !== '' ? h($v) : '—';
}
?>
<div class="dashboard-shell">
    <aside class="dashboard-sidebar">
        <div class="sidebar-user-icon"><i class="bi bi-person-circle"></i></div>
        <div class="dashboard-role-title">Customer Dashboard</div>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/dashboard.php"><i class="bi bi-grid-1x2-fill me-2"></i>Dashboard</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/package_payment.php"><i class="bi bi-credit-card-2-front-fill me-2"></i>Package Payment</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/live_tracking.php"><i class="bi bi-geo-alt-fill me-2"></i>Live Package Tracking</a>
        <a class="dashboard-nav-link active" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-clock-history me-2"></i>Package History</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/ai_track.php"><i class="bi bi-robot me-2"></i>AI Track</a>
        <a class="dashboard-nav-link" href="/Smart Courier/modules/customer/profile_management.php"><i class="bi bi-person-gear me-2"></i>Profile Management</a>
        <a class="dashboard-nav-link" href="/Smart Courier/auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </aside>
    <section class="dashboard-content">
        <div class="dashboard-page-head d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="dashboard-page-path">Page/Package History/Details</div>
                <h4 class="mb-0"><?php echo h((string)$package['tracking_code']); ?></h4>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="/Smart Courier/modules/customer/package_history.php"><i class="bi bi-arrow-left me-1"></i>Back to history</a>
                <?php if ((string)$package['payment_status'] === 'PAID'): ?>
                    <a class="btn btn-primary" href="/Smart Courier/modules/customer/track_package.php?package_id=<?php echo (int)$package['id']; ?>"><i class="bi bi-geo-alt me-1"></i>Live map</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">Shipment</div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-sm-4">Tracking</dt><dd class="col-sm-8"><?php echo h((string)$package['tracking_code']); ?></dd>
                            <dt class="col-sm-4">Payment</dt><dd class="col-sm-8"><span class="badge text-bg-secondary"><?php echo h((string)$package['payment_status']); ?></span></dd>
                            <dt class="col-sm-4">Delivery</dt><dd class="col-sm-8"><span class="badge text-bg-info text-dark"><?php echo h((string)$package['delivery_status']); ?></span></dd>
                            <dt class="col-sm-4">Weight (kg)</dt><dd class="col-sm-8"><?php echo h((string)$package['package_weight_kg']); ?></dd>
                            <dt class="col-sm-4">Distance (km)</dt><dd class="col-sm-8"><?php echo h((string)$package['distance_km']); ?></dd>
                            <dt class="col-sm-4">Fee</dt><dd class="col-sm-8">LKR <?php echo h((string)$package['fee_amount']); ?></dd>
                            <dt class="col-sm-4">Discount</dt><dd class="col-sm-8">LKR <?php echo h((string)$package['discount_amount']); ?></dd>
                            <dt class="col-sm-4">Total</dt><dd class="col-sm-8"><strong>LKR <?php echo h((string)$package['final_amount']); ?></strong></dd>
                            <dt class="col-sm-4">Staff</dt><dd class="col-sm-8"><?php echo pkg_val($package['staff_name'] ?? null); ?></dd>
                            <dt class="col-sm-4">Driver</dt><dd class="col-sm-8"><?php echo pkg_val($package['driver_name'] ?? null); ?></dd>
                            <dt class="col-sm-4">AI ETA (min)</dt><dd class="col-sm-8"><?php echo $package['ai_eta_minutes'] !== null ? h((string)$package['ai_eta_minutes']) : '—'; ?></dd>
                            <dt class="col-sm-4">AI confidence</dt><dd class="col-sm-8"><?php echo $package['ai_eta_confidence'] !== null ? h((string)$package['ai_eta_confidence']) : '—'; ?></dd>
                            <dt class="col-sm-4">Traffic</dt><dd class="col-sm-8"><?php echo pkg_val($package['ai_traffic_level'] ?? null); ?></dd>
                            <dt class="col-sm-4">Expected delivery</dt><dd class="col-sm-8"><?php echo pkg_val(isset($package['expected_delivery_at']) ? (string)$package['expected_delivery_at'] : null); ?></dd>
                            <dt class="col-sm-4">Delivered at</dt><dd class="col-sm-8"><?php echo pkg_val(isset($package['delivered_at']) ? (string)$package['delivered_at'] : null); ?></dd>
                            <dt class="col-sm-4">Registered</dt><dd class="col-sm-8"><small class="text-muted"><?php echo h((string)$package['created_at']); ?></small></dd>
                            <dt class="col-sm-4">Updated</dt><dd class="col-sm-8"><small class="text-muted"><?php echo h((string)$package['updated_at']); ?></small></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">Sender</div>
                    <div class="card-body small">
                        <p class="mb-1"><strong><?php echo h((string)$package['sender_name']); ?></strong></p>
                        <p class="mb-1"><?php echo pkg_val($package['sender_phone'] ?? null); ?></p>
                        <p class="mb-0 text-muted"><?php echo nl2br(h((string)$package['sender_address'])); ?></p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">Receiver</div>
                    <div class="card-body small">
                        <p class="mb-1"><strong><?php echo h((string)$package['receiver_name']); ?></strong></p>
                        <p class="mb-1"><?php echo pkg_val($package['receiver_phone'] ?? null); ?></p>
                        <p class="mb-0 text-muted"><?php echo nl2br(h((string)$package['receiver_address'])); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">Status timeline</div>
                    <div class="card-body">
                        <?php if (!$history): ?>
                            <p class="text-muted mb-0">No status history recorded yet.</p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($history as $hrow): ?>
                                    <li class="list-group-item d-flex flex-wrap justify-content-between gap-2">
                                        <div>
                                            <span class="badge text-bg-info text-dark me-2"><?php echo h((string)$hrow['status']); ?></span>
                                            <?php if (($hrow['note'] ?? '') !== ''): ?>
                                                <span><?php echo h((string)$hrow['note']); ?></span>
                                            <?php endif; ?>
                                            <div class="text-muted small mt-1">By <?php echo h((string)$hrow['updated_by_name']); ?></div>
                                        </div>
                                        <small class="text-muted"><?php echo h((string)$hrow['created_at']); ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
