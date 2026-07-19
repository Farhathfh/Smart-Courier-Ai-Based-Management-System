<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../includes/validation.php';

$notice = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_offer'])) {
    $title = v_trim($_POST, 'title');
    $code = strtoupper(v_trim($_POST, 'code'));
    $discountType = (string)($_POST['discount_type'] ?? '');
    $discountValue = v_positive_float(v_trim($_POST, 'discount_value'), 'Discount value', $errors);
    $startsAt = v_trim($_POST, 'starts_at');
    $endsAt = v_trim($_POST, 'ends_at');

    v_required($title, 'Offer title', $errors);
    v_required($code, 'Offer code', $errors);
    v_in_array($discountType, ['PERCENT', 'FLAT'], 'discount type', $errors);
    v_date($startsAt, 'start date', $errors);
    v_date($endsAt, 'end date', $errors);
    if ($startsAt !== '' && $endsAt !== '' && strtotime($startsAt) >= strtotime($endsAt)) {
        $errors[] = 'Offer end date must be after start date.';
    }

    if (!$errors) {
        db_query(
            'INSERT INTO offers (title, code, discount_type, discount_value, starts_at, ends_at, is_active, created_by)
             VALUES (:title, :code, :discount_type, :discount_value, :starts_at, :ends_at, 1, :created_by)',
            [
                'title' => $title,
                'code' => $code,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'created_by' => current_user()['id']
            ]
        );
        $notice = 'Offer created.';
        $_POST = [];
    }
}

$offers = db_fetch_all("SELECT title, code, discount_type, discount_value, starts_at, ends_at, is_active FROM offers ORDER BY id DESC LIMIT 20");

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'offers';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Offers</div>
            <h4 class="mb-0">Offers</h4>
        </div>
        <div class="card mb-4 portal-form-card">
            <div class="card-header">Create Offer</div>
            <div class="card-body">
                <?php if ($notice): ?><div class="alert alert-success py-2"><?php echo h($notice); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert alert-danger py-2 mb-3"><?php echo h(implode(' ', $errors)); ?></div><?php endif; ?>
                <form method="post" class="row g-2">
                    <input type="hidden" name="add_offer" value="1">
                    <div class="col-md-4"><input name="title" class="form-control" placeholder="Offer title" value="<?php echo h((string)($_POST['title'] ?? '')); ?>" required></div>
                    <div class="col-md-2"><input name="code" class="form-control" placeholder="Code" value="<?php echo h((string)($_POST['code'] ?? '')); ?>" required></div>
                    <div class="col-md-2"><select name="discount_type" class="form-select"><option <?php echo (($_POST['discount_type'] ?? '') === 'PERCENT') ? 'selected' : ''; ?>>PERCENT</option><option <?php echo (($_POST['discount_type'] ?? '') === 'FLAT') ? 'selected' : ''; ?>>FLAT</option></select></div>
                    <div class="col-md-2"><input type="number" step="0.01" name="discount_value" class="form-control" placeholder="Value" value="<?php echo h((string)($_POST['discount_value'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input type="datetime-local" name="starts_at" class="form-control" value="<?php echo h((string)($_POST['starts_at'] ?? '')); ?>" required></div>
                    <div class="col-md-6"><input type="datetime-local" name="ends_at" class="form-control" value="<?php echo h((string)($_POST['ends_at'] ?? '')); ?>" required></div>
                    <div class="col-12"><button class="btn btn-outline-primary">Create Offer</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Recent Offers</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Title</th><th>Code</th><th>Type</th><th>Value</th><th>Start</th><th>End</th><th>Active</th></tr></thead>
                    <tbody>
                    <?php foreach ($offers as $offer): ?>
                        <tr>
                            <td><?php echo h($offer['title']); ?></td>
                            <td><?php echo h($offer['code']); ?></td>
                            <td><?php echo h($offer['discount_type']); ?></td>
                            <td><?php echo h((string)$offer['discount_value']); ?></td>
                            <td><?php echo h((string)$offer['starts_at']); ?></td>
                            <td><?php echo h((string)$offer['ends_at']); ?></td>
                            <td><?php echo (int)$offer['is_active']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
