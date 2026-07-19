<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['STAFF', 'ADMIN']);
header('Content-Type: application/json');

try {
    $distanceKm = (float)($_POST['distance_km'] ?? 0);
    $historicalFactor = (float)($_POST['historical_factor'] ?? 1.0);
    $traffic = $_POST['traffic_level'] ?? 'MEDIUM';
    $packageId = (int)($_POST['package_id'] ?? 0);

    if ($distanceKm <= 0 || !in_array($traffic, ['LOW', 'MEDIUM', 'HIGH'], true)) {
        throw new RuntimeException('Invalid ETA request payload');
    }

    $trafficMultiplier = ['LOW' => 0.9, 'MEDIUM' => 1.1, 'HIGH' => 1.35][$traffic];
    $baseMinutes = ($distanceKm / 28) * 60;
    $predicted = (int)max(20, round($baseMinutes * $trafficMultiplier * max(0.8, $historicalFactor)));
    $confidence = $traffic === 'LOW' ? 90.00 : ($traffic === 'MEDIUM' ? 80.00 : 72.00);

    if ($packageId > 0) {
        db_query(
            'INSERT INTO package_eta_predictions (package_id, distance_km, simulated_traffic_level, historical_factor, predicted_minutes, confidence_score, model_source)
             VALUES (:package_id, :distance_km, :traffic, :historical_factor, :predicted_minutes, :confidence_score, :model_source)',
            [
                'package_id' => $packageId,
                'distance_km' => $distanceKm,
                'traffic' => $traffic,
                'historical_factor' => $historicalFactor,
                'predicted_minutes' => $predicted,
                'confidence_score' => $confidence,
                'model_source' => 'RULE_BASED'
            ]
        );

        db_query(
            'UPDATE packages
             SET ai_eta_minutes = :eta, ai_eta_confidence = :confidence, ai_traffic_level = :traffic,
                 expected_delivery_at = DATE_ADD(NOW(), INTERVAL :eta_minutes MINUTE)
             WHERE id = :package_id',
            [
                'eta' => $predicted,
                'confidence' => $confidence,
                'traffic' => $traffic,
                'eta_minutes' => $predicted,
                'package_id' => $packageId
            ]
        );
    }

    echo json_encode([
        'success' => true,
        'predicted_minutes' => $predicted,
        'confidence_score' => $confidence,
        'traffic_level' => $traffic,
        'model_source' => 'RULE_BASED'
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
