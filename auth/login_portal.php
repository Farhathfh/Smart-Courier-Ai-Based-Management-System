<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}

$roleMap = [
    'CUSTOMER' => ['title' => 'Customer Login', 'icon' => 'bi-person-heart', 'desc' => 'Track packages, manage payments, and use chatbot support.'],
    'STAFF' => ['title' => 'Staff Login', 'icon' => 'bi-briefcase', 'desc' => 'Register packages, assign drivers, and manage operations.'],
    'DRIVER' => ['title' => 'Driver Login', 'icon' => 'bi-truck', 'desc' => 'View deliveries, update statuses, and share live GPS.'],
    'ADMIN' => ['title' => 'Admin Login', 'icon' => 'bi-shield-lock', 'desc' => 'Manage users, pricing rules, analytics, and offers.'],
];

$selectedRole = strtoupper((string)($forcedRole ?? ''));
if (!isset($roleMap[$selectedRole])) {
    http_response_code(400);
    exit('Invalid login portal.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $user = db_fetch_one(
        'SELECT u.id, u.full_name, u.email, u.password_hash, u.is_active, r.role_key
         FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.email = :email AND r.role_key = :role_key
         LIMIT 1',
        ['email' => $email, 'role_key' => $selectedRole]
    );

    if (!$user || !$user['is_active'] || !password_verify($password, $user['password_hash'])) {
        $error = 'Invalid credentials.';
    } else {
        login_user([
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role_key' => $user['role_key']
        ]);
        redirect_by_role($user['role_key']);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center login-page-center">
    <div class="col-xl-10 col-lg-10">
        <div class="card overflow-hidden">
            <div class="row g-0">
                <div class="col-lg-5 login-side-panel p-4 p-lg-5">
                    <span class="login-role-badge"><?php echo h($selectedRole); ?> PORTAL</span>
                    <h3 class="fw-bold mb-2 mt-3"><?php echo h($roleMap[$selectedRole]['title']); ?></h3>
                    <p class="mb-3 text-white-75"><?php echo h($roleMap[$selectedRole]['desc']); ?></p>
                    <ul class="small mb-0 ps-3 text-white-75">
                        <li>Protected role-based access</li>
                        <li>Real-time delivery updates</li>
                        <li>Fast and secure workflow</li>
                    </ul>
                </div>
                <div class="col-lg-7">
                    <div class="login-form-top text-center pt-4 px-4 pb-2">
                        <h5 class="fw-bold mb-1"><?php echo h($selectedRole); ?> Login</h5>
                        <p class="text-muted small mb-0">Enter your credentials to continue.</p>
                    </div>
                    <div class="text-center pb-3">
                        <div class="login-center-icon">
                            <i class="bi bi-person-circle"></i>
                        </div>
                    </div>
                    <div class="card-body pt-0 px-4 pb-4">
                        <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
                        <form method="post" class="modern-login-form">
                            <div class="mb-3">
                                <label class="form-label">Username / Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person-circle"></i></span>
                                    <input type="email" name="email" class="form-control" placeholder="Enter username/email" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" name="password" class="form-control js-password-field" placeholder="Enter your password" required>
                                    <button type="button" class="btn btn-outline-secondary js-toggle-password" aria-label="Toggle password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mb-3">
                                <a href="/Smart Courier/auth/forgot_password.php?role=<?php echo h($selectedRole); ?>" class="small text-decoration-none">Forgot password?</a>
                            </div>
                            <button class="btn btn-dark w-100 py-2">Login to <?php echo h($selectedRole); ?> Portal</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
