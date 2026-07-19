<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['DRIVER', 'STAFF', 'ADMIN']);
header('Content-Type: application/json');

try {
    $packageId = (int)($_POST['package_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    $note = trim((string)($_POST['note'] ?? ''));
    $allowed = ['PICKED', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'];

    if ($packageId <= 0 || !in_array($status, $allowed, true)) {
        throw new RuntimeException('Invalid payload.');
    }

    $user = current_user();
    if ($user['role_key'] === 'DRIVER') {
        $assigned = db_fetch_one('SELECT id FROM packages WHERE id = :id AND driver_id = :driver_id', [
            'id' => $packageId,
            'driver_id' => $user['id']
        ]);
        if (!$assigned) {
            throw new RuntimeException('Package not assigned to current driver.');
        }
    }

    db_query(
        'UPDATE packages
         SET delivery_status = :status, delivered_at = CASE WHEN :status_delivered = 1 THEN NOW() ELSE delivered_at END
         WHERE id = :id',
        [
            'status' => $status,
            'status_delivered' => $status === 'DELIVERED' ? 1 : 0,
            'id' => $packageId
        ]
    );

    db_query(
        'INSERT INTO package_status_history (package_id, status, note, updated_by)
         VALUES (:package_id, :status, :note, :updated_by)',
        [
            'package_id' => $packageId,
            'status' => $status,
            'note' => $note !== '' ? $note : null,
            'updated_by' => $user['id']
        ]
    );

    echo json_encode(['success' => true, 'message' => 'Status updated']);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
