<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['STAFF']);
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

$message = '';
$mailWarning = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_package'])) {
    $customerEmail = strtolower(v_trim($_POST, 'customer_email'));
    $customerId = 0;
    $distanceKm = v_positive_float(v_trim($_POST, 'distance_km'), 'Distance', $errors);
    $weightKg = v_positive_float(v_trim($_POST, 'weight_kg'), 'Weight', $errors);
    $offerCode = strtoupper(v_trim($_POST, 'offer_code'));
    $senderName = v_trim($_POST, 'sender_name');
    $senderPhone = v_trim($_POST, 'sender_phone');
    $senderAddress = v_trim($_POST, 'sender_address');
    $receiverName = v_trim($_POST, 'receiver_name');
    $receiverPhone = v_trim($_POST, 'receiver_phone');
    $receiverAddress = v_trim($_POST, 'receiver_address');

    v_required($customerEmail, 'Customer email', $errors);
    v_email($customerEmail, 'customer email', $errors);
    if (!$errors) {
        $customer = db_fetch_one(
            "SELECT u.id, u.full_name, u.email
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND r.role_key = 'CUSTOMER' AND u.is_active = 1
             LIMIT 1",
            ['email' => $customerEmail]
        );
        if (!$customer) {
            $errors[] = 'Customer account not found for this email.';
        } else {
            $customerId = (int)$customer['id'];
        }
    }
    v_required($senderName, 'Sender name', $errors);
    v_required($senderAddress, 'Sender address', $errors);
    v_required($receiverName, 'Receiver name', $errors);
    v_required($receiverAddress, 'Receiver address', $errors);

    if (!$errors) {
        $calc = calculate_delivery_fee((float)$distanceKm, (float)$weightKg);
        $fee = $calc['fee'];
        $offer = null;
        $discount = 0.0;
        if ($offerCode !== '') {
            $offer = db_fetch_one(
                "SELECT * FROM offers WHERE code = :code AND is_active = 1 AND NOW() BETWEEN starts_at AND ends_at",
                ['code' => $offerCode]
            );
            if ($offer) {
                $discount = $offer['discount_type'] === 'PERCENT' ? ($fee * ((float)$offer['discount_value'] / 100)) : (float)$offer['discount_value'];
            }
        }

        $final = max(0, $fee - $discount);
        $tracking = generate_tracking_code();
        db_query(
            'INSERT INTO packages
             (tracking_code, customer_id, staff_id, driver_id, sender_name, sender_phone, sender_address, receiver_name, receiver_phone, receiver_address,
              package_weight_kg, distance_km, fee_amount, discount_amount, final_amount, offer_id)
             VALUES
             (:tracking_code, :customer_id, :staff_id, :driver_id, :sender_name, :sender_phone, :sender_address, :receiver_name, :receiver_phone, :receiver_address,
              :weight, :distance, :fee, :discount, :final_amount, :offer_id)',
            [
                'tracking_code' => $tracking,
                'customer_id' => $customerId,
                'staff_id' => current_user()['id'],
                'driver_id' => null,
                'sender_name' => $senderName,
                'sender_phone' => $senderPhone !== '' ? $senderPhone : null,
                'sender_address' => $senderAddress,
                'receiver_name' => $receiverName,
                'receiver_phone' => $receiverPhone !== '' ? $receiverPhone : null,
                'receiver_address' => $receiverAddress,
                'weight' => $weightKg,
                'distance' => $distanceKm,
                'fee' => $fee,
                'discount' => $discount,
                'final_amount' => $final,
                'offer_id' => $offer['id'] ?? null
            ]
        );

        $packageId = (int)db()->lastInsertId();
        db_query(
            'INSERT INTO package_status_history (package_id, status, note, updated_by) VALUES (:package_id, :status, :note, :updated_by)',
            ['package_id' => $packageId, 'status' => 'CREATED', 'note' => 'Package created by staff.', 'updated_by' => current_user()['id']]
        );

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
            $mail->addAddress((string)$customer['email'], (string)$customer['full_name']);
            $mail->isHTML(true);
            $mail->Subject = 'Smart Courier - Package Registered, Payment Pending';

            $safeName = htmlspecialchars((string)$customer['full_name'], ENT_QUOTES, 'UTF-8');
            $safeTracking = htmlspecialchars($tracking, ENT_QUOTES, 'UTF-8');
            $safeAmount = htmlspecialchars(number_format((float)$final, 2), ENT_QUOTES, 'UTF-8');
            $loginLink = APP_URL . '/auth/login.php';
            $paymentLink = APP_URL . '/modules/customer/package_payment.php';

            $mail->Body = "
                <div style='font-family: Arial, Helvetica, sans-serif; color: #1d2a44; max-width: 720px; margin: 0 auto; border: 1px solid #dbe6ff; border-radius: 12px; overflow: hidden;'>
                    <div style='background: linear-gradient(90deg, #103174, #1e5aa5); color: #fff; padding: 18px 22px;'>
                        <h2 style='margin: 0; font-size: 20px;'>Smart Courier Payment Notification</h2>
                        <p style='margin: 7px 0 0; font-size: 13px; opacity: .9;'>Your package is registered and waiting for payment.</p>
                    </div>
                    <div style='padding: 18px 22px; background: #f8fbff;'>
                        <p style='margin: 0 0 12px;'>Hello {$safeName},</p>
                        <p style='margin: 0 0 14px;'>Your package has been created by staff. Please login and complete payment to continue delivery processing.</p>
                        <table style='width:100%; border-collapse: collapse; background: #fff; border: 1px solid #e4ecff; margin-bottom: 16px;'>
                            <tr><td style='padding: 10px; font-weight: bold; width: 180px;'>Tracking Code</td><td style='padding: 10px;'>{$safeTracking}</td></tr>
                            <tr><td style='padding: 10px; font-weight: bold;'>Payable Amount</td><td style='padding: 10px;'>LKR {$safeAmount}</td></tr>
                            <tr><td style='padding: 10px; font-weight: bold;'>Current Status</td><td style='padding: 10px;'>Waiting for customer payment</td></tr>
                        </table>
                        <div style='display: flex; gap: 10px; flex-wrap: wrap;'>
                            <a href='{$loginLink}' style='display:inline-block; padding:10px 15px; border-radius:8px; background:#173f8c; color:#fff; text-decoration:none; font-weight:600;'>Login Dashboard</a>
                            <a href='{$paymentLink}' style='display:inline-block; padding:10px 15px; border-radius:8px; background:#11a36a; color:#fff; text-decoration:none; font-weight:600;'>Pay Now</a>
                        </div>
                    </div>
                    <div style='padding: 12px 22px; background: #eef4ff; font-size: 12px; color: #617196;'>
                        This is an automated notification from Smart Courier.
                    </div>
                </div>
            ";
            $mail->AltBody = "Smart Courier Notification\n\nTracking: {$tracking}\nAmount: LKR {$final}\nStatus: Waiting for payment\n\nLogin: {$loginLink}\nPay Now: {$paymentLink}";
            $mail->send();
        } catch (Throwable $mailEx) {
            $mailWarning = 'Package created, but notification email failed: ' . $mailEx->getMessage();
        }

        $message = "Package created successfully. Tracking code: {$tracking}";
        $_POST = [];
    }
}

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'register';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Register Package</div>
            <h4 class="mb-0">Register Package</h4>
        </div>
        <div class="card portal-form-card">
            <div class="card-header">Create New Package</div>
            <div class="card-body">
                <?php if ($message): ?><div class="alert alert-success"><?php echo h($message); ?></div><?php endif; ?>
                <?php if ($mailWarning): ?><div class="alert alert-warning"><?php echo h($mailWarning); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert alert-danger"><?php echo h(implode(' ', $errors)); ?></div><?php endif; ?>
                <form method="post" class="row g-3">
                    <input type="hidden" name="create_package" value="1">
                    <div class="col-md-12"><label class="form-label">Customer Email</label><input type="email" name="customer_email" class="form-control" placeholder="customer@email.com" value="<?php echo h((string)($_POST['customer_email'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input name="sender_name" class="form-control" placeholder="Sender Name" value="<?php echo h((string)($_POST['sender_name'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input name="sender_phone" class="form-control" placeholder="Sender Phone" value="<?php echo h((string)($_POST['sender_phone'] ?? '')); ?>"></div>
                    <div class="col-12"><input name="sender_address" class="form-control" placeholder="Sender Address" value="<?php echo h((string)($_POST['sender_address'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input name="receiver_name" class="form-control" placeholder="Receiver Name" value="<?php echo h((string)($_POST['receiver_name'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input name="receiver_phone" class="form-control" placeholder="Receiver Phone" value="<?php echo h((string)($_POST['receiver_phone'] ?? '')); ?>"></div>
                    <div class="col-12"><input name="receiver_address" class="form-control" placeholder="Receiver Address" value="<?php echo h((string)($_POST['receiver_address'] ?? '')); ?>" required></div>
                    <div class="col-md-4"><input type="number" step="0.1" name="weight_kg" class="form-control" placeholder="Weight (kg)" value="<?php echo h((string)($_POST['weight_kg'] ?? '')); ?>" required></div>
                    <div class="col-md-4"><input type="number" step="0.1" name="distance_km" class="form-control" placeholder="Distance (km)" value="<?php echo h((string)($_POST['distance_km'] ?? '')); ?>" required></div>
                    <div class="col-md-4"><input name="offer_code" class="form-control" placeholder="Offer Code (optional)" value="<?php echo h((string)($_POST['offer_code'] ?? '')); ?>"></div>
                    <div class="col-12"><button class="btn btn-dark">Create Package</button></div>
                </form>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
