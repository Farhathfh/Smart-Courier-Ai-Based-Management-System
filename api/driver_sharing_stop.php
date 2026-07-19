<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['DRIVER']);
header('Content-Type: application/json');

try {
    $driverId = (int)current_user()['id'];
    db_query(
        'UPDATE users SET driver_live_sharing = 0 WHERE id = :id',
        ['id' => $driverId]
    );
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
