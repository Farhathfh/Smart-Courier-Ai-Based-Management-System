<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/auth.php';
require_role(['ADMIN']);
require_once __DIR__ . '/../../includes/validation.php';

$notice = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_pricing'])) {
    $baseFee = v_positive_float(v_trim($_POST, 'base_fee'), 'Base fee', $errors);
    $perKmFee = v_positive_float(v_trim($_POST, 'per_km_fee'), 'Per km fee', $errors);
    $perKgFee = v_positive_float(v_trim($_POST, 'per_kg_fee'), 'Per kg fee', $errors);
    $minFee = v_positive_float(v_trim($_POST, 'min_fee'), 'Min fee', $errors);
    $effectiveFrom = v_trim($_POST, 'effective_from');
    v_date($effectiveFrom, 'effective date', $errors);

    if (!$errors) {
        db_query(
            'INSERT INTO pricing_rules (base_fee, per_km_fee, per_kg_fee, min_fee, effective_from, is_active, created_by)
             VALUES (:base_fee, :per_km_fee, :per_kg_fee, :min_fee, :effective_from, 1, :created_by)',
            [
                'base_fee' => $baseFee,
                'per_km_fee' => $perKmFee,
                'per_kg_fee' => $perKgFee,
                'min_fee' => $minFee,
                'effective_from' => $effectiveFrom,
                'created_by' => current_user()['id']
            ]
        );
        $notice = 'Pricing rule added.';
        $_POST = [];
    }
}

$rules = db_fetch_all("SELECT base_fee, per_km_fee, per_kg_fee, min_fee, effective_from, is_active FROM pricing_rules ORDER BY id DESC LIMIT 20");

require_once __DIR__ . '/../../includes/dashboard_header.php';
$activePage = 'pricing';
?>
<div class="dashboard-shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <section class="dashboard-content">
        <div class="dashboard-page-head">
            <div class="dashboard-page-path">Page/Pricing Rules</div>
            <h4 class="mb-0">Pricing Rules</h4>
        </div>
        <div class="card mb-4 portal-form-card">
            <div class="card-header">Add Pricing Rule</div>
            <div class="card-body">
                <?php if ($notice): ?><div class="alert alert-success py-2"><?php echo h($notice); ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="alert alert-danger py-2 mb-3"><?php echo h(implode(' ', $errors)); ?></div><?php endif; ?>
                <form method="post" class="row g-2">
                    <input type="hidden" name="add_pricing" value="1">
                    <div class="col-md-3"><input type="number" step="0.01" name="base_fee" class="form-control" placeholder="Base fee" value="<?php echo h((string)($_POST['base_fee'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="per_km_fee" class="form-control" placeholder="Per km" value="<?php echo h((string)($_POST['per_km_fee'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="per_kg_fee" class="form-control" placeholder="Per kg" value="<?php echo h((string)($_POST['per_kg_fee'] ?? '')); ?>" required></div>
                    <div class="col-md-3"><input type="number" step="0.01" name="min_fee" class="form-control" placeholder="Min fee" value="<?php echo h((string)($_POST['min_fee'] ?? '')); ?>" required></div>
                    <div class="col-md-4"><input type="date" name="effective_from" class="form-control" value="<?php echo h((string)($_POST['effective_from'] ?? '')); ?>" required></div>
                    <div class="col-md-4"><button class="btn btn-outline-dark">Add Rule</button></div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Recent Pricing Rules</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Base</th><th>Per KM</th><th>Per KG</th><th>Min</th><th>Effective From</th><th>Active</th></tr></thead>
                    <tbody>
                    <?php foreach ($rules as $rule): ?>
                        <tr>
                            <td><?php echo h((string)$rule['base_fee']); ?></td>
                            <td><?php echo h((string)$rule['per_km_fee']); ?></td>
                            <td><?php echo h((string)$rule['per_kg_fee']); ?></td>
                            <td><?php echo h((string)$rule['min_fee']); ?></td>
                            <td><?php echo h((string)$rule['effective_from']); ?></td>
                            <td><?php echo (int)$rule['is_active']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
<?php require_once __DIR__ . '/../../includes/dashboard_footer.php'; ?>
