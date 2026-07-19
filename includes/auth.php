<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /Smart Courier/auth/login.php');
        exit;
    }
}

function require_role(array $allowedRoleKeys): void
{
    require_login();
    $user = current_user();
    if (!$user || !in_array($user['role_key'], $allowedRoleKeys, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

function login_user(array $user): void
{
    $_SESSION['user'] = $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function redirect_by_role(string $roleKey): void
{
    $routes = [
        'ADMIN' => '/Smart Courier/modules/admin/dashboard.php',
        'STAFF' => '/Smart Courier/modules/staff/dashboard.php',
        'DRIVER' => '/Smart Courier/modules/driver/dashboard.php',
        'CUSTOMER' => '/Smart Courier/modules/customer/dashboard.php',
    ];
    header('Location: ' . ($routes[$roleKey] ?? '/Smart Courier/index.php'));
    exit;
}
