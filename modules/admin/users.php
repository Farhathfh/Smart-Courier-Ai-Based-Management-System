<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';

$notice = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $fullName = v_trim($_POST, 'full_name');
    $email = v_trim($_POST, 'email');
    $phone = v_trim($_POST, 'phone');
    $password = (string)($_POST['password'] ?? '');
    $roleKey = (string)($_POST['role_key'] ?? '');

    v_required($fullName, 'Full name', $errors);
    v_required($email, 'Email', $errors);
    v_email($email, 'email', $errors);
    v_required($password, 'Password', $errors);
    v_password($password, $errors);
    v_in_array($roleKey, ['STAFF', 'DRIVER', 'CUSTOMER'], 'role', $errors);

    if (!$errors) {
        $exists = db_fetch_one('SELECT id FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
        if ($exists) {
            $errors[] = 'Email already exists.';
        }
    }

    if (!$errors) {
        $roleId = role_id($roleKey);
        db_query(
            'INSERT INTO users (role_id, full_name, email, phone, password_hash, created_by) VALUES (:role_id, :full_name, :email, :phone, :password_hash, :created_by)',
            [
                'role_id' => $roleId,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'password_hash' => password_hash($password, PASSWORD_BCRYPT),
                'created_by' => current_user()['id']
            ]
        );
        $notice = 'User created successfully.';
        $_POST = [];
    }
}

$users = db_fetch_all("SELECT u.id, u.full_name, u.email, u.is_active, r.role_key FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.id DESC LIMIT 50");

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'users';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Create Users</div>
            <h4 class="mb-0">Create Users</h4>
        </div>
        <div class="card mb-4 portal-form-card">
            <div class="card-header">Create Staff/Driver/Customer</div>
            <div class="card-body">
                <?php if ($notice): ?><div class="alert alert-success py-2"><?php echo h($notice); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert alert-danger py-2 mb-3"><?php echo h(implode(' ', $errors)); ?></div><?php endif; ?>
                <form method="post" class="row g-2">
                    <input type="hidden" name="create_user" value="1">
                    <div class="col-md-6"><input class="form-control" name="full_name" placeholder="Full name" value="<?php echo h((string)($_POST['full_name'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input class="form-control" type="email" name="email" placeholder="Email" value="<?php echo h((string)($_POST['email'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone" value="<?php echo h((string)($_POST['phone'] ?? '')); ?>"></div>
                    <div class="col-md-6"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
                    <div class="col-md-6"><select class="form-select" name="role_key"><option <?php echo (($_POST['role_key'] ?? '') === 'STAFF') ? 'selected' : ''; ?>>STAFF</option><option <?php echo (($_POST['role_key'] ?? '') === 'DRIVER') ? 'selected' : ''; ?>>DRIVER</option><option <?php echo (($_POST['role_key'] ?? '') === 'CUSTOMER') ? 'selected' : ''; ?>>CUSTOMER</option></select></div>
                    <div class="col-md-6"><button class="btn btn-dark w-100">Create User</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Recent Users</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Active</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo (int)$u['id']; ?></td>
                            <td><?php echo h($u['full_name']); ?></td>
                            <td><?php echo h($u['email']); ?></td>
                            <td><?php echo h($u['role_key']); ?></td>
                            <td><?php echo (int)$u['is_active']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
