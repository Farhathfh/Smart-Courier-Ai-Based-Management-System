<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullName === '' || $email === '' || $password === '') {
        $error = 'All required fields must be filled.';
    } else {
        $existing = db_fetch_one('SELECT id FROM users WHERE email = :email', ['email' => $email]);
        if ($existing) {
            $error = 'Email already registered.';
        } else {
            $customerRoleId = role_id('CUSTOMER');
            $hash = password_hash($password, PASSWORD_BCRYPT);
            db_query(
                'INSERT INTO users (role_id, full_name, email, phone, password_hash, created_by) VALUES (:role_id, :full_name, :email, :phone, :password_hash, NULL)',
                [
                    'role_id' => $customerRoleId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'password_hash' => $hash
                ]
            );
            header('Location: /Smart Courier/auth/login.php?registered=1');
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center login-page-center">
    <div class="col-xl-8 col-lg-9">
        <div class="card overflow-hidden">
            <div class="row g-0">
                <div class="col-lg-5 register-side-panel p-4 p-lg-5">
                    <span class="login-role-badge">CUSTOMER ACCESS</span>
                    <h3 class="fw-bold mb-2 mt-3">Create Account</h3>
                    <p class="mb-3 text-white-75">Join Smart Courier to track packages, get ETA updates, and manage payments online.</p>
                    <ul class="small mb-0 ps-3 text-white-75">
                        <li>Live package tracking</li>
                        <li>AI ETA visibility</li>
                        <li>Fast online payments</li>
                    </ul>
                </div>
                <div class="col-lg-7">
                    <div class="card-header d-flex justify-content-between align-items-center bg-transparent border-0 pt-4 px-4">
                        <span class="fw-semibold">Customer Registration</span>
                        <a href="/Smart Courier/auth/login.php" class="btn btn-sm btn-outline-secondary py-0 px-2">Login</a>
                    </div>
                    <div class="card-body pt-0 px-4 pb-4">
                        <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
                        <form method="post" class="modern-login-form">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input name="full_name" class="form-control" placeholder="Enter full name" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" placeholder="Enter email address" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Phone</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input name="phone" class="form-control" placeholder="Enter phone number (optional)">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" name="password" class="form-control js-password-field" placeholder="Create password" required>
                                    <button type="button" class="btn btn-outline-secondary js-toggle-password" aria-label="Toggle password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <small class="text-muted">Use at least 8 characters for better security.</small>
                            </div>
                            <button class="btn btn-dark w-100 py-2">Create Customer Account</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
