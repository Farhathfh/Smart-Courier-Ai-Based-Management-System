<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);

$driverPins = db_fetch_all(
    "SELECT p.tracking_code, pl.latitude, pl.longitude, pl.created_at
     FROM package_locations pl
     JOIN packages p ON p.id = pl.package_id
     WHERE pl.id IN (SELECT MAX(id) FROM package_locations GROUP BY package_id)
     ORDER BY pl.id DESC LIMIT 50"
);

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'live-map';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Live Driver Map</div>
            <h4 class="mb-0">Live Driver Map</h4>
        </div>
        <div class="card">
            <div class="card-header">Live Driver Locations</div>
            <div class="card-body">
                <div id="adminMap" class="map-box"></div>
                <script>window.ADMIN_DRIVER_PINS = <?php echo json_encode($driverPins, JSON_UNESCAPED_SLASHES); ?>;</script>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
