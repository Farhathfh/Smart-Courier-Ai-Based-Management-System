<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_login();
header('Content-Type: application/json');

try {
    $trackingCode = trim((string)($_GET['tracking_code'] ?? ''));
    if ($trackingCode === '') {
        throw new RuntimeException('Tracking code is required.');
    }

    $user = current_user();
    $sql = 'SELECT p.*, d.full_name AS driver_name
            FROM packages p
            LEFT JOIN users d ON d.id = p.driver_id
            WHERE p.tracking_code = :tracking_code';
    $params = ['tracking_code' => $trackingCode];
    if ($user['role_key'] === 'CUSTOMER') {
        $sql .= ' AND p.customer_id = :customer_id';
        $params['customer_id'] = $user['id'];
    }

    $package = db_fetch_one($sql, $params);
    if (!$package) {
        throw new RuntimeException('Package not found.');
    }

    $driverId = !empty($package['driver_id']) ? (int)$package['driver_id'] : 0;
    $driverModeActive = $driverId > 0 && driver_is_live_sharing($driverId);

    $location = null;
    $locationSource = null;
    if ($driverModeActive) {
        $location = latest_package_location((int)$package['id']);
        if ($location) {
            $locationSource = 'package';
        } elseif ($driverId > 0) {
            $location = latest_driver_location($driverId);
            if ($location) {
                $locationSource = 'driver';
            }
        }
        if (!$location && $driverId > 0) {
            $location = driver_hub_location();
            $locationSource = 'hub';
        }
        if ($location !== null && location_is_driver_hub($location)) {
            $locationSource = 'hub';
        }
    }

    echo json_encode([
        'success' => true,
        'package' => $package,
        'location' => $location,
        'location_source' => $locationSource,
        'driver_mode_active' => (bool)$driverModeActive,
    ]);
} catch (Throwable $e) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
