<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = '';
$validReset = null;

if ($token !== '') {
    $tokenHash = hash('sha256', $token);
    $validReset = db_fetch_one(
        'SELECT pr.id, pr.user_id, u.email, u.full_name
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = :token_hash
           AND pr.used_at IS NULL
           AND pr.expires_at >= NOW()
         LIMIT 1',
        ['token_hash' => $tokenHash]
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!$validReset) {
        $error = 'This reset link is invalid or expired.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Password confirmation does not match.';
    } else {
        db_query('UPDATE users SET password_hash = :password_hash WHERE id = :id', [
            'password_hash' => password_hash($newPassword, PASSWORD_BCRYPT),
            'id' => $validReset['user_id']
        ]);
        db_query('UPDATE password_resets SET used_at = NOW() WHERE id = :id', ['id' => $validReset['id']]);
        db_query('UPDATE password_resets SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL', ['user_id' => $validReset['user_id']]);
        $success = 'Password has been reset successfully. You can now login.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center login-page-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card p-4">
            <h4 class="fw-bold mb-2">Reset Password</h4>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo h($success); ?></div>
                <a href="/Smart Courier/auth/login.php" class="btn btn-dark w-100">Go to Login</a>
            <?php else: ?>
                <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
                <?php if (!$validReset): ?>
                    <div class="alert alert-warning mb-0">This reset link is invalid or expired.</div>
                <?php else: ?>
                    <p class="text-muted mb-3">Reset password for: <strong><?php echo h($validReset['email']); ?></strong></p>
                    <form method="post" class="modern-login-form">
                        <input type="hidden" name="token" value="<?php echo h($token); ?>">
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="new_password" class="form-control js-password-field" required>
                                <button type="button" class="btn btn-outline-secondary js-toggle-password" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                                <input type="password" name="confirm_password" class="form-control js-password-field" required>
                                <button type="button" class="btn btn-outline-secondary js-toggle-password" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <button class="btn btn-dark w-100">Update Password</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
