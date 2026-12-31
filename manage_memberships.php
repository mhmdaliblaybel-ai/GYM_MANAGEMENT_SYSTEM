<?php
/**
 * manage_memberships.php - Admin: membership plans (CRUD) + subscription monitoring
 */
require_once __DIR__ . '/session.php';
require_admin();
expire_old_subscriptions();

$errors = [];
$empty = ['plan_id' => 0, 'plan_name' => '', 'description' => '', 'price' => '', 'duration_months' => 1, 'features' => '', 'is_featured' => 0, 'is_active' => 1];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'save_plan') {
        $id = (int)post('plan_id');
        $f = [
            'plan_name' => post('plan_name'), 'description' => mb_substr(post('description'), 0, 255),
            'price' => post('price'), 'duration_months' => (int)post('duration_months'), 'features' => post('features'),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0, 'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if (mb_strlen($f['plan_name']) < 2)                                  $errors[] = 'Plan name is required.';
        if (!is_numeric($f['price']) || (float)$f['price'] < 0)              $errors[] = 'Price must be a positive number.';
        if ($f['duration_months'] < 1 || $f['duration_months'] > 36)          $errors[] = 'Duration must be 1-36 months.';
        $dup = $pdo->prepare('SELECT 1 FROM membership_plans WHERE plan_name = ? AND plan_id <> ?');
        $dup->execute([$f['plan_name'], $id]);
        if ($dup->fetch()) $errors[] = 'A plan with this name already exists.';

        if (!$errors) {
            $values = [$f['plan_name'], $f['description'] ?: null, (float)$f['price'], $f['duration_months'], $f['features'] ?: null, $f['is_featured'], $f['is_active']];
            if ($id) {
                $pdo->prepare('UPDATE membership_plans SET plan_name = ?, description = ?, price = ?, duration_months = ?, features = ?, is_featured = ?, is_active = ? WHERE plan_id = ?')
                    ->execute(array_merge($values, [$id]));
                set_flash('success', 'Plan updated.');
            } else {
                $pdo->prepare('INSERT INTO membership_plans (plan_name, description, price, duration_months, features, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute($values);
                set_flash('success', 'Plan created.');
            }
            redirect('manage_memberships.php');
        }
        $editing = array_merge($empty, $f, ['plan_id' => $id]);
    }

    if ($action === 'delete_plan') {
        try {
            $pdo->prepare('DELETE FROM membership_plans WHERE plan_id = ?')->execute([(int)post('plan_id')]);
            set_flash('success', 'Plan deleted.');
        } catch (PDOException $ex) {
            // Foreign key RESTRICT: plan already sold -> cannot delete, only deactivate
            $pdo->prepare('UPDATE membership_plans SET is_active = 0 WHERE plan_id = ?')->execute([(int)post('plan_id')]);
            set_flash('info', 'This plan has subscriptions, so it was deactivated instead of deleted (keeps payment history intact).');
        }
        redirect('manage_memberships.php');
    }

    if ($action === 'sub_status') {
        $pdo->prepare('UPDATE subscriptions SET status = ? WHERE subscription_id = ?')
            ->execute([allowed(post('status'), ['active', 'expired', 'cancelled', 'pending'], 'active'), (int)post('subscription_id')]);
        set_flash('success', 'Subscription updated.');
        redirect('manage_memberships.php#subscriptions');
    }

    if ($action === 'add_sub') {
        try {
            create_subscription((int)post('member_id'), (int)post('plan_id'), allowed(post('payment_method'), PAYMENT_METHODS, 'cash'));
            set_flash('success', 'Subscription and payment recorded.');
        } catch (Throwable $ex) {
            set_flash('error', 'Could not add subscription: ' . $ex->getMessage());
        }
        redirect('manage_memberships.php#subscriptions');
    }
}

if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['add'])) {
        $editing = $empty;
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM membership_plans WHERE plan_id = ?');
        $stmt->execute([(int)$_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
    }
}

$plans = $pdo->query(
    "SELECT p.*, (SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id = p.plan_id AND s.status = 'active') AS active_subs,
            (SELECT COALESCE(SUM(pay.amount),0) FROM payments pay JOIN subscriptions s ON s.subscription_id = pay.subscription_id
              WHERE s.plan_id = p.plan_id AND pay.status = 'completed') AS revenue
     FROM membership_plans p ORDER BY p.price"
)->fetchAll();

$statusFilter = allowed($_GET['status'] ?? '', ['active', 'expired', 'cancelled', 'pending'], '');
$sql = 'SELECT s.*, u.full_name, p.plan_name, DATEDIFF(s.end_date, CURDATE()) AS days_left
        FROM subscriptions s JOIN members m ON m.member_id = s.member_id JOIN users u ON u.user_id = m.user_id
        JOIN membership_plans p ON p.plan_id = s.plan_id';
$stmt = $pdo->prepare($sql . ($statusFilter ? ' WHERE s.status = ?' : '') . ' ORDER BY s.end_date DESC');
$stmt->execute($statusFilter ? [$statusFilter] : []);
$subscriptions = $stmt->fetchAll();

$memberList = $pdo->query('SELECT m.member_id, u.full_name FROM members m JOIN users u ON u.user_id = m.user_id ORDER BY u.full_name')->fetchAll();

$layout = 'app';
$pageTitle = 'Plans & Subscriptions';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div><?php endif; ?>

<?php if ($editing): ?>
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-id-card"></i> <?= $editing['plan_id'] ? 'Edit plan' : 'New plan' ?></h3><a href="manage_memberships.php" class="btn btn-ghost btn-sm">Cancel</a></div>
    <form method="post" class="form validate-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save_plan"><input type="hidden" name="plan_id" value="<?= (int)$editing['plan_id'] ?>">
        <div class="form-row three">
            <div class="form-group"><label>Plan name *</label><input type="text" name="plan_name" value="<?= e($editing['plan_name']) ?>" required maxlength="60"></div>
            <div class="form-group"><label>Price (<?= CURRENCY ?>) *</label><input type="number" step="0.01" min="0" name="price" value="<?= e($editing['price']) ?>" required></div>
            <div class="form-group"><label>Duration (months) *</label><input type="number" min="1" max="36" name="duration_months" value="<?= (int)$editing['duration_months'] ?>" required></div>
        </div>
        <div class="form-group"><label>Short description</label><input type="text" name="description" maxlength="255" value="<?= e($editing['description']) ?>"></div>
        <div class="form-group"><label>Features (one per line)</label><textarea name="features" rows="5"><?= e($editing['features']) ?></textarea></div>
        <label class="checkbox"><input type="checkbox" name="is_featured" <?= $editing['is_featured'] ? 'checked' : '' ?>> Highlight as "most popular"</label>
        <label class="checkbox"><input type="checkbox" name="is_active" <?= $editing['is_active'] ? 'checked' : '' ?>> Available for sale</label>
        <button class="btn btn-primary btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save plan</button>
    </form>
</section>
<?php endif; ?>

<section class="panel glass <?= $editing ? 'mt-3' : '' ?> reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-layer-group"></i> Membership plans</h3><a href="manage_memberships.php?add=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> New plan</a></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Plan</th><th>Price</th><th>Duration</th><th>Active subs</th><th>Revenue</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($plans as $p): ?>
                <tr>
                    <td><strong><?= e($p['plan_name']) ?></strong> <?= $p['is_featured'] ? '<span class="badge badge-gold">Featured</span>' : '' ?><br><small class="muted"><?= e($p['description']) ?></small></td>
                    <td><?= money($p['price']) ?></td><td><?= (int)$p['duration_months'] ?> mo</td><td><?= (int)$p['active_subs'] ?></td><td><?= money($p['revenue']) ?></td>
                    <td><?= $p['is_active'] ? badge('active') : badge('cancelled') ?></td>
                    <td class="actions">
                        <a href="manage_memberships.php?edit=<?= (int)$p['plan_id'] ?>" class="icon-btn" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" class="inline-form" data-confirm="Delete plan <?= e($p['plan_name']) ?>?"><?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_plan"><input type="hidden" name="plan_id" value="<?= (int)$p['plan_id'] ?>">
                            <button class="icon-btn danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel glass mt-3 reveal" id="subscriptions">
    <div class="panel-head"><h3><i class="fa-solid fa-list-check"></i> Subscriptions monitor</h3>
        <div class="filter-chips">
            <a href="manage_memberships.php#subscriptions" class="chip <?= $statusFilter === '' ? 'active' : '' ?>">All</a>
            <?php foreach (['active', 'pending', 'expired', 'cancelled'] as $st): ?>
                <a href="manage_memberships.php?status=<?= $st ?>#subscriptions" class="chip <?= $statusFilter === $st ? 'active' : '' ?>"><?= label($st) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="post" class="form inline-add">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_sub">
        <select name="member_id" required><option value="">Member…</option><?php foreach ($memberList as $m): ?><option value="<?= (int)$m['member_id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select>
        <select name="plan_id" required><option value="">Plan…</option><?php foreach ($plans as $p): if (!$p['is_active']) continue; ?><option value="<?= (int)$p['plan_id'] ?>"><?= e($p['plan_name']) ?> (<?= money($p['price']) ?>)</option><?php endforeach; ?></select>
        <select name="payment_method"><?= options(PAYMENT_METHODS, 'cash') ?></select>
        <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-plus"></i> Add subscription</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Member</th><th>Plan</th><th>Start</th><th>End</th><th>Days left</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($subscriptions as $s): ?>
                <tr>
                    <td><?= e($s['full_name']) ?></td><td><?= e($s['plan_name']) ?></td><td><?= nice_date($s['start_date']) ?></td><td><?= nice_date($s['end_date']) ?></td>
                    <td><?= $s['status'] === 'active' ? '<span class="' . ($s['days_left'] <= 7 ? 'trend-up' : '') . '">' . (int)$s['days_left'] . '</span>' : '—' ?></td>
                    <td>
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="sub_status"><input type="hidden" name="subscription_id" value="<?= (int)$s['subscription_id'] ?>">
                            <select name="status" class="select-sm auto-submit"><?php foreach (['active', 'pending', 'expired', 'cancelled'] as $st): ?><option value="<?= $st ?>" <?= $st === $s['status'] ? 'selected' : '' ?>><?= label($st) ?></option><?php endforeach; ?></select>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$subscriptions): ?><tr><td colspan="6" class="empty">No subscriptions.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
