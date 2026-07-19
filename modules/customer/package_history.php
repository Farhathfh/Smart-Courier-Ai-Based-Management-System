<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);
require_once __DIR__ . '/../../includes/dashboard_header.php';

$customerId = (int)current_user()['id'];
$q = trim((string)($_GET['q'] ?? ''));
$deliveryFilter = (string)($_GET['delivery_status'] ?? '');
$paymentFilter = (string)($_GET['payment_status'] ?? '');

$deliveryAllowed = ['', 'CREATED', 'PICKED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];
$paymentAllowed = ['', 'UNPAID', 'PAID', 'REFUNDED'];
if (!in_array($deliveryFilter, $deliveryAllowed, true)) {
    $deliveryFilter = '';
}
if (!in_array($paymentFilter, $paymentAllowed, true)) {
    $paymentFilter = '';
}

$sql = 'SELECT p.id, p.tracking_code, p.sender_name, p.receiver_name, p.receiver_address,
               p.payment_status, p.delivery_status, p.final_amount, p.created_at,
               d.full_name AS driver_name, s.full_name AS staff_name
        FROM packages p
        LEFT JOIN users d ON d.id = p.driver_id
        LEFT JOIN users s ON s.id = p.staff_id
        WHERE p.customer_id = :customer_id';
$params = ['customer_id' => $customerId];

if ($q !== '') {
    $sql .= ' AND (
        p.tracking_code LIKE :q OR p.receiver_name LIKE :q OR p.receiver_address LIKE :q
        OR p.sender_name LIKE :q OR p.sender_address LIKE :q OR p.sender_phone LIKE :q
        OR p.receiver_phone LIKE :q
    )';
    $params['q'] = '%' . $q . '%';
}
if ($deliveryFilter !== '') {
    $sql .= ' AND p.delivery_status = :ds';
    $params['ds'] = $deliveryFilter;
}
if ($paymentFilter !== '') {
    $sql .= ' AND p.payment_status = :ps';
    $params['ps'] = $paymentFilter;
}
$sql .= ' ORDER BY p.id DESC';

$rows = db_fetch_all($sql, $params);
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
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Package History</div>
            <h4 class="mb-0">Package History</h4>
        </div>
        <div class="card mb-4">
            <div class="card-header">Search &amp; filter</div>
            <div class="card-body">
                <form method="get" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label">Search</label>
                        <input type="text" name="q" class="form-control" placeholder="Tracking code, names, phones, address…" value="<?php echo h($q); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Delivery status</label>
                        <select name="delivery_status" class="form-select">
                            <option value="">All</option>
                            <option value="CREATED" <?php echo $deliveryFilter === 'CREATED' ? 'selected' : ''; ?>>Created</option>
                            <option value="PICKED" <?php echo $deliveryFilter === 'PICKED' ? 'selected' : ''; ?>>Picked</option>
                            <option value="IN_TRANSIT" <?php echo $deliveryFilter === 'IN_TRANSIT' ? 'selected' : ''; ?>>In transit</option>
                            <option value="DELIVERED" <?php echo $deliveryFilter === 'DELIVERED' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="CANCELLED" <?php echo $deliveryFilter === 'CANCELLED' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Payment status</label>
                        <select name="payment_status" class="form-select">
                            <option value="">All</option>
                            <option value="UNPAID" <?php echo $paymentFilter === 'UNPAID' ? 'selected' : ''; ?>>Unpaid</option>
                            <option value="PAID" <?php echo $paymentFilter === 'PAID' ? 'selected' : ''; ?>>Paid</option>
                            <option value="REFUNDED" <?php echo $paymentFilter === 'REFUNDED' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Apply</button>
                        <a class="btn btn-outline-secondary" href="/Smart Courier/modules/customer/package_history.php">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Your packages (<?php echo count($rows); ?>)</span>
            </div>
            <div class="card-body p-0">
                <?php if (!$rows): ?>
                    <div class="p-4 text-muted">No packages match your search.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tracking</th>
                                    <th>Receiver</th>
                                    <th>Payment</th>
                                    <th>Delivery</th>
                                    <th>Amount (LKR)</th>
                                    <th>Created</th>
                                    <th class="text-end">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $row): ?>
                                    <tr>
                                        <td><strong><?php echo h((string)$row['tracking_code']); ?></strong></td>
                                        <td><?php echo h((string)$row['receiver_name']); ?></td>
                                        <td><span class="badge text-bg-secondary"><?php echo h((string)$row['payment_status']); ?></span></td>
                                        <td><span class="badge text-bg-info text-dark"><?php echo h((string)$row['delivery_status']); ?></span></td>
                                        <td><?php echo h((string)$row['final_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo h((string)$row['created_at']); ?></small></td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="/Smart Courier/modules/customer/package_history_detail.php?package_id=<?php echo (int)$row['id']; ?>">View</a>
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
