<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_role(['DRIVER']);
header('Content-Type: application/json');

echo json_encode(['success' => true]);
