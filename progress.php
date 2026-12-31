<?php
/**
 * progress.php - Log weight / body measurements and see charts
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];
$errors   = [];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'add') {
        $date   = post('record_date');
        $weight = (float)post('weight_kg');
        $nums = [];
        foreach (['body_fat_pct', 'chest_cm', 'waist_cm', 'arms_cm'] as $k) {
            $nums[$k] = post($k) === '' ? null : (float)post($k);
        }
        $notes = mb_substr(post('notes'), 0, 255);

        if (!strtotime($date) || $date > date('Y-m-d'))  $errors[] = 'Please choose a valid date (not in the future).';
        if ($weight < 20 || $weight > 400)               $errors[] = 'Weight must be between 20 and 400 kg.';
        if ($nums['body_fat_pct'] !== null && ($nums['body_fat_pct'] < 2 || $nums['body_fat_pct'] > 70)) $errors[] = 'Body fat must be between 2 and 70 %.';

        if (!$errors) {
            // One record per day: insert or update the existing one
            $pdo->prepare(
                'INSERT INTO progress_records (member_id, record_date, weight_kg, body_fat_pct, chest_cm, waist_cm, arms_cm, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg), body_fat_pct = VALUES(body_fat_pct), chest_cm = VALUES(chest_cm),
                                         waist_cm = VALUES(waist_cm), arms_cm = VALUES(arms_cm), notes = VALUES(notes)'
            )->execute([$memberId, $date, $weight, $nums['body_fat_pct'], $nums['chest_cm'], $nums['waist_cm'], $nums['arms_cm'], $notes ?: null]);

            // Keep the member's current weight = most recent record
            $pdo->prepare('UPDATE members SET current_weight_kg = (SELECT weight_kg FROM progress_records WHERE member_id = ? ORDER BY record_date DESC LIMIT 1) WHERE member_id = ?')
                ->execute([$memberId, $memberId]);
            set_flash('success', 'Progress saved! Your AI assistant will use it in your next recommendation.');
            redirect('progress.php');
        }
    }

    if ($action === 'delete') {
        // member_id in the WHERE clause = a member can only delete their own records
        $stmt = $pdo->prepare('DELETE FROM progress_records WHERE progress_id = ? AND member_id = ?');
        $stmt->execute([(int)post('progress_id'), $memberId]);
        $stmt->rowCount() ? set_flash('success', 'Record deleted.') : set_flash('error', 'Record not found.');
        redirect('progress.php');
    }
}

$stmt = $pdo->prepare('SELECT * FROM progress_records WHERE member_id = ? ORDER BY record_date DESC');
$stmt->execute([$memberId]);
$records = $stmt->fetchAll();
$chronological = array_reverse($records);

$weightChart = ['labels' => [], 'values' => []];
$waistChart  = ['labels' => [], 'values' => []];
foreach ($chronological as $r) {
    $weightChart['labels'][] = date('M d', strtotime($r['record_date']));
    $weightChart['values'][] = (float)$r['weight_kg'];
    if ($r['waist_cm'] !== null) {
        $waistChart['labels'][] = date('M d', strtotime($r['record_date']));
        $waistChart['values'][] = (float)$r['waist_cm'];
    }
}

$start  = $chronological[0]['weight_kg'] ?? null;
$latest = $records[0]['weight_kg'] ?? null;
$change = ($start !== null && $latest !== null) ? round($latest - $start, 1) : 0;
$lowest = $records ? min(array_column($records, 'weight_kg')) : null;
$bmi    = ($latest && $member['height_cm']) ? calculate_bmi((float)$latest, (float)$member['height_cm']) : null;

$layout = 'app';
$pageTitle = 'My Progress';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-flag-checkered"></i></div><div><span class="stat-label">Starting weight</span><strong class="stat-value"><?= $start !== null ? e($start) . ' kg' : '—' ?></strong></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-weight-scale"></i></div><div><span class="stat-label">Latest weight</span><strong class="stat-value"><?= $latest !== null ? e($latest) . ' kg' : '—' ?></strong></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-arrow-trend-<?= $change <= 0 ? 'down' : 'up' ?>"></i></div><div><span class="stat-label">Total change</span><strong class="stat-value <?= $change <= 0 ? 'trend-down' : 'trend-up' ?>"><?= $change > 0 ? '+' : '' ?><?= $change ?> kg</strong></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-heart-pulse"></i></div><div><span class="stat-label">Current BMI</span><strong class="stat-value"><?= $bmi ?: '—' ?></strong><small><?= $bmi ? e(bmi_category($bmi)) : '' ?></small></div></div>
</div>

<div class="dash-grid">
    <section class="panel glass span-2 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-line"></i> Weight over time</h3><small class="muted">Lowest: <?= $lowest ? e($lowest) . ' kg' : '—' ?></small></div>
        <?php if (count($weightChart['values']) > 1): ?>
            <canvas class="chart" data-chart="line" data-unit="kg" data-values='<?= e(json_encode($weightChart)) ?>' height="280"></canvas>
        <?php else: ?><p class="empty">Add at least two records to see your chart.</p><?php endif; ?>
        <?php if (count($waistChart['values']) > 1): ?>
            <h4 class="mt-2">Waist (cm)</h4>
            <canvas class="chart" data-chart="bar" data-unit="cm" data-values='<?= e(json_encode($waistChart)) ?>' height="200"></canvas>
        <?php endif; ?>
    </section>

    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-plus"></i> Add record</h3></div>
        <form method="post" class="form validate-form" novalidate>
            <?= csrf_field() ?><input type="hidden" name="action" value="add">
            <div class="form-group"><label>Date</label><input type="date" name="record_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
            <div class="form-row">
                <div class="form-group"><label>Weight (kg) *</label><input type="number" step="0.1" min="20" max="400" name="weight_kg" value="<?= e($member['current_weight_kg']) ?>" required></div>
                <div class="form-group"><label>Body fat %</label><input type="number" step="0.1" min="2" max="70" name="body_fat_pct"></div>
            </div>
            <div class="form-row three">
                <div class="form-group"><label>Chest</label><input type="number" step="0.1" min="30" max="250" name="chest_cm" placeholder="cm"></div>
                <div class="form-group"><label>Waist</label><input type="number" step="0.1" min="30" max="250" name="waist_cm" placeholder="cm"></div>
                <div class="form-group"><label>Arms</label><input type="number" step="0.1" min="10" max="100" name="arms_cm" placeholder="cm"></div>
            </div>
            <div class="form-group"><label>Notes</label><input type="text" name="notes" maxlength="255"></div>
            <button class="btn btn-primary btn-block btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save record</button>
        </form>
        <a href="nutrition.php?refresh=1" class="btn btn-outline btn-block btn-sm mt-1"><i class="fa-solid fa-rotate"></i> Update my AI plan with new weight</a>
    </section>

    <section class="panel glass span-3 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-table"></i> History</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Date</th><th>Weight</th><th>Change</th><th>Body fat</th><th>Chest</th><th>Waist</th><th>Arms</th><th>Notes</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($records as $i => $r):
                    $prev = $records[$i + 1]['weight_kg'] ?? null;
                    $diff = $prev !== null ? round($r['weight_kg'] - $prev, 1) : null; ?>
                    <tr>
                        <td><?= nice_date($r['record_date']) ?></td>
                        <td><strong><?= e($r['weight_kg']) ?> kg</strong></td>
                        <td class="<?= $diff !== null && $diff <= 0 ? 'trend-down' : 'trend-up' ?>"><?= $diff === null ? '—' : ($diff > 0 ? '+' : '') . $diff ?></td>
                        <td><?= $r['body_fat_pct'] !== null ? e($r['body_fat_pct']) . '%' : '—' ?></td>
                        <td><?= e($r['chest_cm'] ?? '—') ?></td><td><?= e($r['waist_cm'] ?? '—') ?></td><td><?= e($r['arms_cm'] ?? '—') ?></td>
                        <td><?= e($r['notes'] ?? '') ?></td>
                        <td>
                            <form method="post" class="inline-form" data-confirm="Delete this record?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="progress_id" value="<?= (int)$r['progress_id'] ?>">
                                <button class="icon-btn danger" aria-label="Delete"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?><tr><td colspan="9" class="empty">No records yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/footer.php'; ?>
