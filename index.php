<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Courier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/Smart Courier/assets/css/style.css">
</head>
<body class="home-page">
<div id="pageLoader" class="page-loader">
    <div class="loader-orbit"></div>
    <h5 class="mt-3 mb-1 text-white">Smart Courier</h5>
    <small class="text-white-50">Preparing your dashboard experience...</small>
</div>
<div id="appToastHost" class="toast-container position-fixed top-0 end-0 p-3"></div>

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
                    <li class="nav-item"><a class="nav-link scroll-link active" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link scroll-link" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link scroll-link" href="#estimate">Quick Estimate</a></li>
                    <li class="nav-item"><a class="nav-link scroll-link" href="#contact">Contact</a></li>
                </ul>
                <div class="ms-lg-auto d-flex gap-2">
                    <a href="/Smart Courier/auth/login.php" class="btn btn-light btn-sm fw-semibold">Login</a>
                    <a href="/Smart Courier/auth/register.php" class="btn btn-outline-light btn-sm">Register</a>
                </div>
            </div>
        </div>
    </nav>
</header>

<section id="home" class="container py-5 mt-5 pt-5">
    <div class="row align-items-center g-4 reveal-up">
        <div class="col-lg-7">
            <span class="badge text-bg-primary mb-3">AI Powered Delivery Platform</span>
            <h1 class="display-5 fw-bold mb-3">Deliver Faster with Intelligent Courier Operations</h1>
            <p class="text-muted lead mb-4">A complete modern platform for customers, staff, drivers, and admins with live tracking, AI ETA prediction, payment integration, and operational insights.</p>
            <div class="d-flex gap-2 flex-wrap">
                <a href="/Smart Courier/auth/register.php" class="btn btn-dark btn-lg px-4">Create Customer Account</a>
                <a href="/Smart Courier/auth/login.php" class="btn btn-outline-dark btn-lg px-4">Portal Login</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card p-4 hero-stat-card">
                <h5 class="mb-3">Live Operations Overview</h5>
                <div class="row g-3">
                    <div class="col-6"><div class="metric-card"><small>Active Tracking</small><strong class="counter" data-target="1240">0</strong></div></div>
                    <div class="col-6"><div class="metric-card"><small>On-Time Rate</small><strong class="counter" data-target="98">0</strong><small>%</small></div></div>
                    <div class="col-6"><div class="metric-card"><small>Payments Secured</small><strong class="counter" data-target="876">0</strong></div></div>
                    <div class="col-6"><div class="metric-card"><small>Role Portals</small><strong>4 Roles</strong></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="features" class="container pb-5">
    <div class="section-heading reveal-up">
        <h2 class="fw-bold mb-2">Everything You Need in One Platform</h2>
        <p class="text-muted mb-4">Built for speed, clarity, and modern courier operations.</p>
    </div>
    <div class="row g-4 reveal-up">
        <div class="col-md-4">
            <div class="card p-4 h-100 feature-card">
                <h5>Customer Experience</h5>
                <p class="text-muted mb-0">Track every package, view ETA and live map updates, pay online, and chat with AI support instantly.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100 feature-card">
                <h5>Operational Control</h5>
                <p class="text-muted mb-0">Staff can register packages quickly, assign drivers, auto-calculate delivery fees, and generate daily summaries.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100 feature-card">
                <h5>Admin Intelligence</h5>
                <p class="text-muted mb-0">Manage users, pricing and offers, monitor deliveries, and observe live driver movement from one dashboard.</p>
            </div>
        </div>
    </div>
</section>

<section class="container pb-5">
    <div class="card p-4 p-lg-5 text-center cta-band reveal-up">
        <h3 class="fw-bold mb-2">Ready to modernize your courier service?</h3>
        <p class="text-muted mb-4">Start with customer signup or login as staff, driver, or admin to manage delivery operations efficiently.</p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="/Smart Courier/auth/register.php" class="btn btn-dark px-4">Register</a>
            <a href="/Smart Courier/auth/login.php" class="btn btn-outline-dark px-4">Login</a>
        </div>
    </div>
</section>

<section id="estimate" class="container pb-5">
    <div class="card p-4 p-lg-5 reveal-up">
        <div class="row g-4 align-items-end">
            <div class="col-lg-6">
                <h4 class="fw-bold">Special Function: Quick Delivery Estimate</h4>
                <p class="text-muted mb-3">Get an instant estimated fee and delivery time using smart calculation before creating an order.</p>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label">Distance (km)</label>
                        <input type="number" step="0.1" id="estimateDistance" class="form-control" placeholder="e.g. 12.5">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Weight (kg)</label>
                        <input type="number" step="0.1" id="estimateWeight" class="form-control" placeholder="e.g. 2.0">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Traffic Level</label>
                        <select id="estimateTraffic" class="form-select">
                            <option value="LOW">Low</option>
                            <option value="MEDIUM" selected>Medium</option>
                            <option value="HIGH">High</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-primary w-100" onclick="runQuickEstimate()">Calculate Estimate</button>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div id="estimateResult" class="estimate-result">
                    <h6 class="mb-3">Result Panel</h6>
                    <p class="mb-1 text-muted">Estimated Fee: <strong id="feeText">LKR 0.00</strong></p>
                    <p class="mb-1 text-muted">Estimated ETA: <strong id="etaText">0 mins</strong></p>
                    <p class="mb-0 text-muted">Service Note: <strong id="noteText">Provide distance and weight to start.</strong></p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="contact" class="container pb-5">
    <div class="card p-4 p-lg-5 reveal-up">
        <div class="row g-4">
            <div class="col-lg-5">
                <h4 class="fw-bold mb-2">Contact Us</h4>
                <p class="text-muted mb-3">Need support, pricing details, or partnership info? Send us a message and our team will respond quickly.</p>
                <div class="contact-info-item mb-2"><strong>Email:</strong> support@smartcourier.local</div>
                <div class="contact-info-item mb-2"><strong>Phone:</strong> +94 11 000 0000</div>
                <div class="contact-info-item"><strong>Hours:</strong> Mon - Sat, 8:00 AM - 8:00 PM</div>
            </div>
            <div class="col-lg-7">
                <form id="contactForm" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary px-4">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<footer class="site-footer py-4">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
        <div>
            <strong>AI-Based Smart Courier</strong><br>
            <small class="text-muted">Professional courier and delivery management platform.</small>
        </div>
        <div class="text-md-end">
            <small class="text-muted">Live Tracking | AI ETA | Online Payments | Multi-Role Portals</small><br>
            <small class="text-muted">&copy; <?php echo date('Y'); ?> Smart Courier. All rights reserved.</small>
        </div>
    </div>
</footer>
<button id="aiChatFab" class="btn btn-primary ai-chat-fab" type="button" title="Open AI assistant" aria-label="Open AI assistant">
    <i class="bi bi-robot" aria-hidden="true"></i>
</button>
<template id="aiChatWelcomeTemplate">
    <div class="ai-msg ai-msg-bot">
        Hi! I can explain tracking, payments, and our portals. For <strong>your</strong> packages, log in as a customer — then use Package History or AI Track with your tracking ID (starts with SC).
    </div>
</template>
<div id="aiChatWidget" class="ai-chat-widget d-none" role="dialog" aria-label="AI assistant chat">
    <div class="ai-chat-header">
        <div class="flex-grow-1 min-w-0">
            <strong>Smart Courier Assistant</strong>
            <div class="ai-chat-sub">Ask how tracking, login, or estimates work</div>
        </div>
        <div class="ai-chat-header-actions d-flex align-items-start gap-1 flex-shrink-0">
            <button type="button" id="aiChatClear" class="btn btn-sm btn-outline-light py-0 px-2" title="Clear conversation" aria-label="Clear conversation">Clear</button>
            <button type="button" id="aiChatClose" class="btn btn-sm btn-light py-0 px-2" aria-label="Close chat">×</button>
        </div>
    </div>
    <div id="aiChatBody" class="ai-chat-body"></div>
    <div class="ai-chat-quick">
        <span class="ai-chat-quick-label">Quick questions</span>
        <div class="ai-chat-quick-btns">
            <button type="button" class="ai-quick-prompt" data-prompt="How do I track my package?">Track package</button>
            <button type="button" class="ai-quick-prompt" data-prompt="How do I register as a customer?">Register</button>
            <button type="button" class="ai-quick-prompt" data-prompt="How does the delivery estimate work?">ETA / estimate</button>
            <button type="button" class="ai-quick-prompt" data-prompt="How do payments work?">Payments</button>
        </div>
    </div>
    <div class="ai-chat-input-wrap">
        <input id="aiChatInput" class="form-control form-control-sm" type="text" placeholder="Ask anything…" maxlength="2000" autocomplete="off" aria-label="Message to assistant">
        <button id="aiChatSend" class="btn btn-primary btn-sm" type="button">Send</button>
    </div>
</div>
<script>
(function () {
    var b = document.getElementById("aiChatBody");
    var t = document.getElementById("aiChatWelcomeTemplate");
    if (b && t) b.innerHTML = t.innerHTML;
})();
</script>
<button id="backToTop" class="btn btn-primary back-to-top" type="button" title="Back to top">↑</button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/Smart Courier/assets/js/main.js"></script>
</body>
</html>
