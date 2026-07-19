<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['DRIVER']);
header('Content-Type: application/json');

try {
    $driverId = current_user()['id'];
    $lat = (float)($_POST['latitude'] ?? 0);
    $lng = (float)($_POST['longitude'] ?? 0);

    if (abs($lat) > 90 || abs($lng) > 180) {
        throw new RuntimeException('Invalid location payload.');
    }

    $packages = db_fetch_all(
        "SELECT id FROM packages
         WHERE driver_id = :driver_id
           AND delivery_status IN ('CREATED','PICKED','IN_TRANSIT')",
        ['driver_id' => $driverId]
    );
    if (!$packages) {
        throw new RuntimeException('No active deliveries assigned to you.');
    }

    $speed = (float)($_POST['speed_kmph'] ?? 0);
    $heading = (float)($_POST['heading_deg'] ?? 0);

    foreach ($packages as $row) {
        db_query(
            'INSERT INTO package_locations (package_id, driver_id, latitude, longitude, speed_kmph, heading_deg)
             VALUES (:package_id, :driver_id, :latitude, :longitude, :speed, :heading)',
            [
                'package_id' => (int)$row['id'],
                'driver_id' => $driverId,
                'latitude' => $lat,
                'longitude' => $lng,
                'speed' => $speed,
                'heading' => $heading,
            ]
        );
    }

    db_query(
        'UPDATE users SET driver_live_sharing = 1 WHERE id = :id',
        ['id' => $driverId]
    );

    echo json_encode(['success' => true, 'updated' => count($packages)]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
