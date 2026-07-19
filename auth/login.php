<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center login-page-center">
    <div class="col-xl-11 col-lg-11">
        <div class="card p-4 p-lg-5 login-role-wrap">
            <div class="text-center mb-4">
                <h3 class="fw-bold mb-2">Select Login Portal</h3>
                <p class="text-muted mb-0">Choose your role to continue to the correct secure login.</p>
                <?php if (isset($_GET['registered'])): ?><div class="alert alert-success mt-3 mb-0">Registration successful. Please select your portal and login.</div><?php endif; ?>
            </div>
            <div class="row g-3">
                <div class="col-md-6 col-lg-3"><a href="/Smart Courier/auth/login_customer.php" class="text-decoration-none"><div class="login-role-card h-100"><div class="role-icon"><i class="bi bi-person-heart"></i></div><h5>Customer</h5><p class="mb-0 text-muted small">Track packages, payments, and chatbot support.</p></div></a></div>
                <div class="col-md-6 col-lg-3"><a href="/Smart Courier/auth/login_staff.php" class="text-decoration-none"><div class="login-role-card h-100"><div class="role-icon"><i class="bi bi-briefcase"></i></div><h5>Staff</h5><p class="mb-0 text-muted small">Create shipments, assign drivers, and summaries.</p></div></a></div>
                <div class="col-md-6 col-lg-3"><a href="/Smart Courier/auth/login_driver.php" class="text-decoration-none"><div class="login-role-card h-100"><div class="role-icon"><i class="bi bi-truck"></i></div><h5>Driver</h5><p class="mb-0 text-muted small">Update statuses and share live GPS location.</p></div></a></div>
                <div class="col-md-6 col-lg-3"><a href="/Smart Courier/auth/login_admin.php" class="text-decoration-none"><div class="login-role-card h-100"><div class="role-icon"><i class="bi bi-shield-lock"></i></div><h5>Admin</h5><p class="mb-0 text-muted small">Manage users, pricing, analytics, and offers.</p></div></a></div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
