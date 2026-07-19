<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['CUSTOMER']);

$customerId = (int)current_user()['id'];
$packageId = (int)($_GET['package_id'] ?? 0);

if ($packageId <= 0) {
    header('Location: /Smart Courier/modules/customer/live_tracking.php');
    exit;
}

$package = db_fetch_one(
    "SELECT p.id, p.tracking_code, p.receiver_name, p.receiver_address, p.delivery_status, p.payment_status, p.final_amount, p.driver_id, u.full_name AS driver_name
     FROM packages p
     LEFT JOIN users u ON u.id = p.driver_id
     WHERE p.id = :id
       AND p.customer_id = :customer_id
       AND p.payment_status = 'PAID'
     LIMIT 1",
    ['id' => $packageId, 'customer_id' => $customerId]
);

if (!$package) {
    header('Location: /Smart Courier/modules/customer/live_tracking.php');
    exit;
}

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
            <div class="dashboard-page-path">Page/Live Package Tracking/Track Package</div>
            <h4 class="mb-0">Track <?php echo h($package['tracking_code']); ?></h4>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Live map &amp; route to delivery</span>
                <a href="/Smart Courier/modules/customer/live_tracking.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Back to Paid Packages
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-light border mb-3">
                    <strong>Tracking Code:</strong> <?php echo h($package['tracking_code']); ?><br>
                    <strong>Receiver:</strong> <?php echo h($package['receiver_name']); ?><br>
                    <strong>Delivery address:</strong> <?php echo h((string)($package['receiver_address'] ?? '')); ?><br>
                    <strong>Status:</strong> <span class="status-badge status-<?php echo strtolower((string)$package['delivery_status']); ?>"><?php echo h($package['delivery_status']); ?></span><br>
                    <strong>Driver:</strong> <?php echo h((string)($package['driver_name'] ?: 'Not assigned yet')); ?>
                </div>

                <?php if (empty($package['driver_id'])): ?>
                    <div class="alert alert-warning mb-0">Driver is not assigned yet. Live location will appear after assignment and Driver Mode activation.</div>
                <?php else: ?>
                    <input type="hidden" id="trackingCode" value="<?php echo h($package['tracking_code']); ?>">
                    <div id="trackingResult" class="mb-3"></div>
                    <div class="customer-map-frame" id="customerMapFrame">
                        <div class="customer-map-toolbar d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="customerMapFullscreenBtn" title="Full screen map">
                                <i class="bi bi-arrows-fullscreen me-1"></i>Full screen
                            </button>
                        </div>
                        <div id="customerMap" class="map-box"></div>
                    </div>
                    <div id="customerRouteInfo" class="alert alert-light border mt-2 mb-2 d-none persist-alert" role="status" aria-live="polite">                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<?php
if (!empty($package['driver_id'])) {
    $tcJs = json_encode((string)$package['tracking_code'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    $GLOBALS['SMART_COURIER_BODY_SCRIPTS'] = <<<HTML
<script>
(function () {
    var code = {$tcJs};
    if (typeof customerTrackPackage === 'function') {
        customerTrackPackage(code);
    }
})();
(function () {
    var frame = document.getElementById('customerMapFrame');
    var btn = document.getElementById('customerMapFullscreenBtn');
    if (!frame || !btn) return;

    var btnHtmlFs = '<i class="bi bi-arrows-fullscreen me-1"></i>Full screen';
    var btnHtmlExit = '<i class="bi bi-fullscreen-exit me-1"></i>Exit full screen';

    function refreshCustomerMapSize() {
        var m = window.smartCourierCustomerMap;
        if (m && typeof m.invalidateSize === 'function') {
            setTimeout(function () { m.invalidateSize(); }, 50);
            setTimeout(function () { m.invalidateSize(); }, 350);
        }
    }

    function setFullscreen(on) {
        if (on) {
            if (frame.parentNode === document.body) {
                frame.classList.add('is-fullscreen');
                document.body.classList.add('customer-map-fullscreen-open');
                btn.innerHTML = btnHtmlExit;
                refreshCustomerMapSize();
                return;
            }
            frame._fsParent = frame.parentNode;
            frame._fsPlaceholder = document.createComment('customer-map-frame-anchor');
            frame._fsParent.insertBefore(frame._fsPlaceholder, frame);
            document.body.appendChild(frame);
            frame.classList.add('is-fullscreen');
            document.body.classList.add('customer-map-fullscreen-open');
            btn.innerHTML = btnHtmlExit;
        } else {
            frame.classList.remove('is-fullscreen');
            document.body.classList.remove('customer-map-fullscreen-open');
            if (frame._fsParent && frame._fsPlaceholder && frame._fsPlaceholder.parentNode) {
                frame._fsParent.insertBefore(frame, frame._fsPlaceholder);
                frame._fsPlaceholder.remove();
            }
            frame._fsPlaceholder = null;
            frame._fsParent = null;
            btn.innerHTML = btnHtmlFs;
        }
        refreshCustomerMapSize();
    }

    btn.addEventListener('click', function () {
        setFullscreen(!frame.classList.contains('is-fullscreen'));
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && frame.classList.contains('is-fullscreen')) {
            setFullscreen(false);
        }
    });
})();
</script>
HTML;
}
?>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
