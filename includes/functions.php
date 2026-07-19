<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function role_id(string $roleKey): ?int
{
    $row = db_fetch_one('SELECT id FROM roles WHERE role_key = :role_key', ['role_key' => $roleKey]);
    return $row ? (int)$row['id'] : null;
}

function generate_tracking_code(): string
{
    do {
        $code = 'SC' . strtoupper(bin2hex(random_bytes(4))) . date('His');
        $exists = db_fetch_one('SELECT id FROM packages WHERE tracking_code = :tracking_code', ['tracking_code' => $code]);
    } while ($exists);

    return $code;
}

function active_pricing_rule(): ?array
{
    return db_fetch_one(
        'SELECT * FROM pricing_rules
         WHERE is_active = 1
           AND effective_from <= CURDATE()
           AND (effective_to IS NULL OR effective_to >= CURDATE())
         ORDER BY effective_from DESC
         LIMIT 1'
    );
}

function calculate_delivery_fee(float $distanceKm, float $weightKg): array
{
    $rule = active_pricing_rule();
    if (!$rule) {
        return ['fee' => 0.0, 'rule' => null];
    }
    $fee = (float)$rule['base_fee'] + ((float)$rule['per_km_fee'] * $distanceKm) + ((float)$rule['per_kg_fee'] * $weightKg);
    $fee = max($fee, (float)$rule['min_fee']);
    return ['fee' => round($fee, 2), 'rule' => $rule];
}

function latest_package_location(int $packageId): ?array
{
    return db_fetch_one(
        'SELECT latitude, longitude, created_at
         FROM package_locations
         WHERE package_id = :package_id
         ORDER BY id DESC
         LIMIT 1',
        ['package_id' => $packageId]
    );
}

function latest_driver_location(int $driverId): ?array
{
    return db_fetch_one(
        'SELECT latitude, longitude, created_at, package_id
         FROM package_locations
         WHERE driver_id = :driver_id
         ORDER BY id DESC
         LIMIT 1',
        ['driver_id' => $driverId]
    );
}

/**
 * True when the driver has turned on Driver Mode (live share).
 * Stored on users.driver_live_sharing — set by update_location, cleared by driver_sharing_stop.php.
 */
function driver_is_live_sharing(int $driverId): bool
{
    if ($driverId <= 0) {
        return false;
    }
    $row = db_fetch_one(
        'SELECT driver_live_sharing FROM users WHERE id = :id LIMIT 1',
        ['id' => $driverId]
    );

    return $row !== null && (int)($row['driver_live_sharing'] ?? 0) === 1;
}

/** Default driver hub (Batticaloa) — used for live map and routing when no GPS rows exist yet. */
function driver_hub_location(): array
{
    return [
        'latitude' => '7.7102',
        'longitude' => '81.6924',
        'created_at' => null,
    ];
}

/**
 * True when coordinates match the fixed Batticaloa hub (Driver Mode posts this point from live share).
 */
function location_is_driver_hub(?array $location, float $epsilon = 0.00015): bool
{
    if ($location === null || !isset($location['latitude'], $location['longitude'])) {
        return false;
    }
    $hub = driver_hub_location();
    $lat = (float)$location['latitude'];
    $lng = (float)$location['longitude'];
    $hlat = (float)$hub['latitude'];
    $hlng = (float)$hub['longitude'];

    return abs($lat - $hlat) <= $epsilon && abs($lng - $hlng) <= $epsilon;
}
