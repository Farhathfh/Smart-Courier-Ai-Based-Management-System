<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

if (is_logged_in()) {
    redirect_by_role(current_user()['role_key']);
}

$allowedRoles = ['CUSTOMER', 'STAFF', 'DRIVER', 'ADMIN'];
$selectedRole = strtoupper((string)($_GET['role'] ?? $_POST['role_key'] ?? ''));
if (!in_array($selectedRole, $allowedRoles, true)) {
    $selectedRole = 'CUSTOMER';
}

$message = '';
$error = '';
$mailIssue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        db_query(
            "CREATE TABLE IF NOT EXISTS password_resets (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT NOT NULL,
                token_hash CHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used_at DATETIME NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_password_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        );

        $user = db_fetch_one(
            'SELECT u.id, u.full_name, u.email, r.role_key
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND r.role_key = :role_key AND u.is_active = 1
             LIMIT 1',
            ['email' => $email, 'role_key' => $selectedRole]
        );

        if ($user) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            db_query('UPDATE password_resets SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL', ['user_id' => $user['id']]);
            db_query(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))',
                ['user_id' => $user['id'], 'token_hash' => $tokenHash]
            );

            $resetLink = APP_URL . '/auth/reset_password.php?token=' . urlencode($rawToken);

            try {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $smtpHost = trim((string)MAIL_HOST);
                $smtpUser = trim((string)MAIL_USERNAME);
                $smtpPass = preg_replace('/\s+/', '', (string)MAIL_PASSWORD);
                $mail->Host = $smtpHost;
                $mail->SMTPAuth = true;
                $mail->AuthType = 'LOGIN';
                $mail->Username = $smtpUser;
                $mail->Password = $smtpPass;
                $mail->SMTPSecure = strtolower((string)MAIL_ENCRYPTION) === 'ssl'
                    ? PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = MAIL_PORT;
                $mail->CharSet = 'UTF-8';
                $mail->Timeout = 25;
                $mail->SMTPAutoTLS = true;
                $mail->SMTPOptions = [
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    ]
                ];
                $mail->setFrom($smtpUser, MAIL_FROM_NAME);
                $mail->addAddress($user['email'], $user['full_name']);
                $mail->isHTML(true);
                $mail->Subject = 'Smart Courier Password Reset';
                $mail->Body = '<p>Hello ' . htmlspecialchars($user['full_name']) . ',</p>
                               <p>We received a request to reset your password for the ' . htmlspecialchars($selectedRole) . ' portal.</p>
                               <p><a href="' . htmlspecialchars($resetLink) . '">Click here to reset your password</a></p>
                               <p>This link expires in 30 minutes.</p>';
                $mail->AltBody = "Reset your Smart Courier password using this link: {$resetLink}\nThis link expires in 30 minutes.";
                $mail->send();
            } catch (Throwable $mailEx) {
                $logDir = __DIR__ . '/../storage/logs';
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0777, true);
                }
                $line = '[' . date('Y-m-d H:i:s') . '] forgot_password mail error for ' . $user['email'] . ': ' . $mailEx->getMessage() . PHP_EOL;
                @file_put_contents($logDir . '/mail_errors.log', $line, FILE_APPEND);
                $mailIssue = 'Password reset email could not be sent right now. Please check mail SMTP settings.';
            }
        }

        $message = 'If your account exists, a password reset link has been sent to your email.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center login-page-center">
    <div class="col-lg-6 col-xl-5">
        <div class="card p-4">
            <h4 class="fw-bold mb-2">Forgot Password</h4>
            <p class="text-muted mb-3">Enter your account email for the selected portal.</p>
            <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?php echo h($error); ?></div><?php endif; ?>
            <?php if ($mailIssue): ?><div class="alert alert-warning"><?php echo h($mailIssue); ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="role_key" value="<?php echo h($selectedRole); ?>">
                <div class="mb-2 small text-muted">Portal: <strong><?php echo h($selectedRole); ?></strong></div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <button class="btn btn-dark w-100">Send Reset Link</button>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
