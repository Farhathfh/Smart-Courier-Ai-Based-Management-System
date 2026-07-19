<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h(APP_NAME); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/Smart Courier/assets/css/style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
<div class="page-bg"></div>
<div class="bg-animated-layer" aria-hidden="true">
    <span class="bg-blob blob-one"></span>
    <span class="bg-blob blob-two"></span>
    <span class="bg-blob blob-three"></span>
</div>
<div id="floatingParticles" class="floating-particles" aria-hidden="true"></div>
<header class="modern-nav fixed-top" id="mainHeader">
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container py-1">
            <a class="navbar-brand fw-bold" href="/Smart Courier/index.php">Smart Courier</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#homeNavbar" aria-controls="homeNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="homeNavbar">
                <ul class="navbar-nav nav-center mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="/Smart Courier/index.php#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="/Smart Courier/index.php#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="/Smart Courier/index.php#estimate">Quick Estimate</a></li>
                    <li class="nav-item"><a class="nav-link" href="/Smart Courier/index.php#contact">Contact</a></li>
                </ul>
                <div class="ms-lg-auto d-flex gap-2">
                <?php if ($user): ?>
                    <span class="user-chip"><?php echo h($user['full_name']); ?> (<?php echo h($user['role_key']); ?>)</span>
                    <a class="btn btn-light btn-sm fw-semibold" href="/Smart Courier/auth/logout.php">Logout</a>
                <?php else: ?>
                    <a href="/Smart Courier/auth/login.php" class="btn btn-light btn-sm fw-semibold">Login</a>
                    <a href="/Smart Courier/auth/register.php" class="btn btn-outline-light btn-sm">Register</a>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
<main class="container py-4 mt-5 pt-4">
<div id="appToastHost" class="toast-container position-fixed top-0 end-0 p-3"></div>
