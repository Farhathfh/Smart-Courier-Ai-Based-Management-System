<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['DRIVER']);

$driverId = current_user()['id'];
$deliveries = db_fetch_all(
    "SELECT p.id, p.tracking_code, p.receiver_name, p.delivery_status
     FROM packages p
     WHERE p.driver_id = :driver_id
       AND p.delivery_status IN ('CREATED','PICKED','IN_TRANSIT')
     ORDER BY p.id DESC",
    ['driver_id' => $driverId]
);
$deliveryCount = count($deliveries);

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'live-share';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Live Location Share</div>
            <h4 class="mb-0">Live Location Share</h4>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Live share — Batticaloa operations hub</span>
                <div class="d-flex align-items-center gap-2">
                    <span id="gpsStatusBadge" class="badge bg-secondary">GPS OFF</span>
                    <button
                        type="button"
                        class="btn btn-success btn-sm"
                        id="driver-mode"
                        onclick="toggleDriverMode()"
                        <?php echo $deliveryCount === 0 ? 'disabled' : ''; ?>
                    >Activate Driver Mode</button>
                </div>
            </div>
            <div class="card-body">
                <?php if (!$deliveries): ?>
                    <p class="text-muted mb-0">No active assigned deliveries. Staff must assign you to paid packages first.</p>
                <?php else: ?>
                    <div id="driverLiveMeta" class="row g-2 mb-3 d-none">
                        <div class="col-md-4">
                            <div class="metric-card">
                                <small>Latitude</small>
                                <strong id="driverLat">-</strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="metric-card">
                                <small>Longitude</small>
                                <strong id="driverLng">-</strong>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="metric-card">
                                <small>Accuracy</small>
                                <strong id="driverAccuracy">-</strong>
                            </div>
                        </div>
                    </div>
                    <div class="driver-map-frame" id="driverMapFrame">
                        <div class="driver-map-toolbar d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="driverMapFullscreenBtn" title="Toggle full screen map">
                                <i class="bi bi-arrows-fullscreen me-1"></i>Full screen
                            </button>
                        </div>
                        <div id="driverMap" class="map-box d-none"></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
<script>
(function () {
    const frame = document.getElementById('driverMapFrame');
    const btn = document.getElementById('driverMapFullscreenBtn');
    if (!frame || !btn) return;

    const btnHtmlFs = '<i class="bi bi-arrows-fullscreen me-1"></i>Full screen';
    const btnHtmlExit = '<i class="bi bi-fullscreen-exit me-1"></i>Exit full screen';

    function refreshDriverMapSize() {
        const m = window.smartCourierDriverMap;
        if (m && typeof m.invalidateSize === 'function') {
            setTimeout(function () { m.invalidateSize(); }, 50);
            setTimeout(function () { m.invalidateSize(); }, 350);
        }
    }

    function setFullscreen(on) {
        if (on) {
            if (frame.parentNode === document.body) {
                frame.classList.add('is-fullscreen');
                document.body.classList.add('driver-map-fullscreen-open');
                btn.innerHTML = btnHtmlExit;
                refreshDriverMapSize();
                return;
            }
            frame._fsParent = frame.parentNode;
            frame._fsPlaceholder = document.createComment('driver-map-frame-anchor');
            frame._fsParent.insertBefore(frame._fsPlaceholder, frame);
            document.body.appendChild(frame);
            frame.classList.add('is-fullscreen');
            document.body.classList.add('driver-map-fullscreen-open');
            btn.innerHTML = btnHtmlExit;
        } else {
            frame.classList.remove('is-fullscreen');
            document.body.classList.remove('driver-map-fullscreen-open');
            if (frame._fsParent && frame._fsPlaceholder && frame._fsPlaceholder.parentNode) {
                frame._fsParent.insertBefore(frame, frame._fsPlaceholder);
                frame._fsPlaceholder.remove();
            }
            frame._fsPlaceholder = null;
            frame._fsParent = null;
            btn.innerHTML = btnHtmlFs;
        }
        refreshDriverMapSize();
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
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
