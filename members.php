<?php
/**
 * members.php - Admin: member management (Create / Read / Update / Delete)
 *   members.php            -> list
 *   members.php?add=1      -> add form
 *   members.php?edit=ID    -> edit form
 */
require_once __DIR__ . '/session.php';
require_admin();

$errors = [];
$coaches = $pdo->query('SELECT coach_id, full_name FROM coaches ORDER BY full_name')->fetchAll();
$plans   = $pdo->query('SELECT plan_id, plan_name, price FROM membership_plans WHERE is_active = 1 ORDER BY price')->fetchAll();

$empty = [
    'member_id' => 0, 'full_name' => '', 'email' => '', 'phone' => '', 'date_of_birth' => '', 'gender' => '',
    'height_cm' => '', 'current_weight_kg' => '', 'fitness_goal' => 'general_health', 'activity_level' => 'moderate',
    'experience_level' => 'beginner', 'dietary_preference' => 'no_preference', 'dietary_restrictions' => '',
    'coach_id' => '', 'is_active' => 1,
];

// =====================================================================
// POST: save or delete
// =====================================================================
if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'delete') {
        // Deleting the user cascades to members, subscriptions, payments, progress, AI records
        $stmt = $pdo->prepare('SELECT user_id FROM members WHERE member_id = ?');
        $stmt->execute([(int)post('member_id')]);
        $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role = 'member'")->execute([(int)$stmt->fetchColumn()]);
        set_flash('success', 'Member deleted.');
        redirect('members.php');
    }

    if ($action === 'save') {
        $id = (int)post('member_id');
        $f = [
            'full_name' => post('full_name'), 'email' => strtolower(post('email')), 'phone' => post('phone'),
            'date_of_birth' => post('date_of_birth'), 'gender' => allowed(post('gender'), GENDERS, ''),
            'height_cm' => post('height_cm'), 'current_weight_kg' => post('current_weight_kg'),
            'fitness_goal' => allowed(post('fitness_goal'), FITNESS_GOALS, 'general_health'),
            'activity_level' => allowed(post('activity_level'), ACTIVITY_LEVELS, 'moderate'),
            'experience_level' => allowed(post('experience_level'), EXPERIENCE_LEVELS, 'beginner'),
            'dietary_preference' => allowed(post('dietary_preference'), DIET_PREFERENCES, 'no_preference'),
            'dietary_restrictions' => mb_substr(post('dietary_restrictions'), 0, 255),
            'coach_id' => (int)post('coach_id') ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        $password = $_POST['password'] ?? '';

        if (mb_strlen($f['full_name']) < 3)                          $errors[] = 'Full name is too short.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL))         $errors[] = 'Invalid email.';
        if (!$id && strlen($password) < 8)                           $errors[] = 'Password must be at least 8 characters.';
        if ($id && $password !== '' && strlen($password) < 8)        $errors[] = 'New password must be at least 8 characters.';
        if ($f['height_cm'] !== '' && ((float)$f['height_cm'] < 50 || (float)$f['height_cm'] > 260)) $errors[] = 'Height must be 50-260 cm.';
        if ($f['current_weight_kg'] !== '' && ((float)$f['current_weight_kg'] < 20 || (float)$f['current_weight_kg'] > 400)) $errors[] = 'Weight must be 20-400 kg.';

        $userId = 0;
        if ($id) {
            $u = $pdo->prepare('SELECT user_id FROM members WHERE member_id = ?');
            $u->execute([$id]);
            $userId = (int)$u->fetchColumn();
            if (!$userId) $errors[] = 'Member not found.';
        }
        $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
        $dup->execute([$f['email'], $userId]);
        if ($dup->fetch()) $errors[] = 'Email already used by another account.';

        if (!$errors) {
            $memberValues = [
                $f['coach_id'], $f['date_of_birth'] ?: null, $f['gender'] ?: null,
                $f['height_cm'] !== '' ? (float)$f['height_cm'] : null,
                $f['current_weight_kg'] !== '' ? (float)$f['current_weight_kg'] : null,
                $f['fitness_goal'], $f['activity_level'], $f['experience_level'], $f['dietary_preference'], $f['dietary_restrictions'] ?: null,
            ];
            try {
                $pdo->beginTransaction();
                if ($id) {
                    // ----- UPDATE -----
                    $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, is_active = ? WHERE user_id = ?')
                        ->execute([$f['full_name'], $f['email'], $f['phone'] ?: null, $f['is_active'], $userId]);
                    if ($password !== '') {
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                    }
                    $pdo->prepare('UPDATE members SET coach_id = ?, date_of_birth = ?, gender = ?, height_cm = ?, current_weight_kg = ?, fitness_goal = ?,
                                   activity_level = ?, experience_level = ?, dietary_preference = ?, dietary_restrictions = ? WHERE member_id = ?')
                        ->execute(array_merge($memberValues, [$id]));
                    $pdo->commit();
                    set_flash('success', 'Member updated.');
                } else {
                    // ----- INSERT -----
                    $pdo->prepare('INSERT INTO users (full_name, email, password_hash, phone, role, is_active) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([$f['full_name'], $f['email'], password_hash($password, PASSWORD_DEFAULT), $f['phone'] ?: null, 'member', $f['is_active']]);
                    $newUser = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO members (coach_id, date_of_birth, gender, height_cm, current_weight_kg, fitness_goal, activity_level,
                                   experience_level, dietary_preference, dietary_restrictions, user_id, join_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())')
                        ->execute(array_merge($memberValues, [$newUser]));
                    $newMember = (int)$pdo->lastInsertId();
                    if ($f['current_weight_kg'] !== '') {
                        $pdo->prepare('INSERT INTO progress_records (member_id, record_date, weight_kg, notes) VALUES (?, CURDATE(), ?, ?)')
                            ->execute([$newMember, (float)$f['current_weight_kg'], 'Starting weight']);
                    }
                    $pdo->commit();
                    if ((int)post('plan_id') > 0) {
                        create_subscription($newMember, (int)post('plan_id'), allowed(post('payment_method'), PAYMENT_METHODS, 'cash'));
                    }
                    set_flash('success', 'Member added successfully.');
                }
                redirect('members.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Database error: ' . $ex->getMessage();
            }
        }
        $editing = array_merge($empty, $f, ['member_id' => $id]);
    }
}

// =====================================================================
// GET: which form to show
// =====================================================================
if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['add'])) {
        $editing = $empty;
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT m.*, u.full_name, u.email, u.phone, u.is_active FROM members m JOIN users u ON u.user_id = m.user_id WHERE m.member_id = ?');
        $stmt->execute([(int)$_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
    }
}

// List with search + filter (server side) - filters are optional
$q    = trim($_GET['q'] ?? '');
$goal = allowed($_GET['goal'] ?? '', FITNESS_GOALS, '');
$sql = "SELECT m.*, u.full_name, u.email, u.phone, u.is_active, c.full_name AS coach_name,
               (SELECT p.plan_name FROM subscriptions s JOIN membership_plans p ON p.plan_id = s.plan_id
                 WHERE s.member_id = m.member_id AND s.status = 'active' ORDER BY s.end_date DESC LIMIT 1) AS active_plan
        FROM members m JOIN users u ON u.user_id = m.user_id LEFT JOIN coaches c ON c.coach_id = m.coach_id
        WHERE (u.full_name LIKE ? OR u.email LIKE ?)";
$params = ["%$q%", "%$q%"];
if ($goal) {
    $sql .= ' AND m.fitness_goal = ?';
    $params[] = $goal;
}
$stmt = $pdo->prepare($sql . ' ORDER BY m.member_id DESC');
$stmt->execute($params);
$members = $stmt->fetchAll();

$layout = 'app';
$pageTitle = 'Member Management';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div><?php endif; ?>

<?php if ($editing): ?>
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-user-<?= $editing['member_id'] ? 'pen' : 'plus' ?>"></i> <?= $editing['member_id'] ? 'Edit member' : 'Add new member' ?></h3><a href="members.php" class="btn btn-ghost btn-sm">Cancel</a></div>
    <form method="post" class="form validate-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="member_id" value="<?= (int)$editing['member_id'] ?>">
        <div class="form-row three">
            <div class="form-group"><label>Full name *</label><input type="text" name="full_name" value="<?= e($editing['full_name']) ?>" required minlength="3"></div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" value="<?= e($editing['email']) ?>" required></div>
            <div class="form-group"><label><?= $editing['member_id'] ? 'New password (leave empty to keep)' : 'Password *' ?></label><input type="password" name="password" <?= $editing['member_id'] ? '' : 'required minlength="8"' ?>></div>
        </div>
        <div class="form-row three">
            <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($editing['phone']) ?>"></div>
            <div class="form-group"><label>Date of birth</label><input type="date" name="date_of_birth" value="<?= e($editing['date_of_birth']) ?>"></div>
            <div class="form-group"><label>Gender</label><select name="gender"><option value="">—</option><?= options(GENDERS, $editing['gender'] ?? '') ?></select></div>
        </div>
        <div class="form-row three">
            <div class="form-group"><label>Height (cm)</label><input type="number" step="0.1" name="height_cm" value="<?= e($editing['height_cm']) ?>"></div>
            <div class="form-group"><label>Weight (kg)</label><input type="number" step="0.1" name="current_weight_kg" value="<?= e($editing['current_weight_kg']) ?>"></div>
            <div class="form-group"><label>Coach</label><select name="coach_id"><option value="">No coach</option>
                <?php foreach ($coaches as $c): ?><option value="<?= (int)$c['coach_id'] ?>" <?= (int)$editing['coach_id'] === (int)$c['coach_id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-row three">
            <div class="form-group"><label>Goal</label><select name="fitness_goal"><?= options(FITNESS_GOALS, $editing['fitness_goal']) ?></select></div>
            <div class="form-group"><label>Activity</label><select name="activity_level"><?= options(ACTIVITY_LEVELS, $editing['activity_level']) ?></select></div>
            <div class="form-group"><label>Experience</label><select name="experience_level"><?= options(EXPERIENCE_LEVELS, $editing['experience_level']) ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Diet</label><select name="dietary_preference"><?= options(DIET_PREFERENCES, $editing['dietary_preference']) ?></select></div>
            <div class="form-group"><label>Restrictions</label><input type="text" name="dietary_restrictions" value="<?= e($editing['dietary_restrictions']) ?>"></div>
        </div>
        <?php if (!$editing['member_id']): ?>
        <div class="form-row">
            <div class="form-group"><label>Start with a plan (optional)</label><select name="plan_id"><option value="">No plan</option>
                <?php foreach ($plans as $p): ?><option value="<?= (int)$p['plan_id'] ?>"><?= e($p['plan_name']) ?> (<?= money($p['price']) ?>)</option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Payment method</label><select name="payment_method"><?= options(PAYMENT_METHODS, 'cash') ?></select></div>
        </div>
        <?php endif; ?>
        <label class="checkbox"><input type="checkbox" name="is_active" <?= $editing['is_active'] ? 'checked' : '' ?>> Account active (can log in)</label>
        <button class="btn btn-primary btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save member</button>
    </form>
</section>
<?php endif; ?>

<section class="panel glass <?= $editing ? 'mt-3' : '' ?> reveal">
    <div class="panel-head">
        <h3><i class="fa-solid fa-users"></i> Members (<?= count($members) ?>)</h3>
        <div class="panel-tools">
            <form method="get" class="filter-form">
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or email">
                <select name="goal" class="auto-submit"><option value="">All goals</option><?= options(FITNESS_GOALS, $goal) ?></select>
            </form>
            <a href="members.php?add=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add member</a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Member</th><th>Phone</th><th>Goal</th><th>Weight</th><th>Coach</th><th>Plan</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
                    <td><div class="cell-user"><div class="avatar"><?= e(initials($m['full_name'])) ?></div><div><strong><?= e($m['full_name']) ?></strong><small><?= e($m['email']) ?></small></div></div></td>
                    <td><?= e($m['phone'] ?? '—') ?></td>
                    <td><?= e(label($m['fitness_goal'])) ?></td>
                    <td><?= $m['current_weight_kg'] ? e($m['current_weight_kg']) . ' kg' : '—' ?></td>
                    <td><?= e($m['coach_name'] ?? '—') ?></td>
                    <td><?= $m['active_plan'] ? badge('active') . ' ' . e($m['active_plan']) : badge('expired') ?></td>
                    <td><?= $m['is_active'] ? '<span class="badge badge-success">Enabled</span>' : '<span class="badge badge-danger">Disabled</span>' ?></td>
                    <td class="actions">
                        <a href="members.php?edit=<?= (int)$m['member_id'] ?>" class="icon-btn" title="Edit"><i class="fa-solid fa-pen"></i></a>
                        <a href="admin.php?view=progress&amp;member=<?= (int)$m['member_id'] ?>" class="icon-btn" title="Progress"><i class="fa-solid fa-chart-line"></i></a>
                        <form method="post" class="inline-form" data-confirm="Delete <?= e($m['full_name']) ?> and ALL related data (payments, progress...)?">
                            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="member_id" value="<?= (int)$m['member_id'] ?>">
                            <button class="icon-btn danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$members): ?><tr><td colspan="8" class="empty">No members found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
