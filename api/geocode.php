<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');

try {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q === '') {
        throw new RuntimeException('Address is required.');
    }

    $query = $q;
    if (stripos($query, 'sri lanka') === false && stripos($query, 'lanka') === false) {
        $query .= ', Sri Lanka';
    }

    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'format' => 'json',
        'limit' => 1,
        'q' => $query,
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => [
            'User-Agent: SmartCourier/1.0 (delivery routing)',
            'Accept: application/json',
        ],
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $code >= 400) {
        throw new RuntimeException('Geocoding service unavailable.');
    }

    $rows = json_decode((string)$raw, true);
    if (!is_array($rows) || !isset($rows[0]['lat'], $rows[0]['lon'])) {
        throw new RuntimeException('Could not find that address on the map.');
    }

    echo json_encode([
        'success' => true,
        'lat' => (float)$rows[0]['lat'],
        'lng' => (float)$rows[0]['lon'],
        'label' => (string)($rows[0]['display_name'] ?? $q),
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
