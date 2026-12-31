<?php
/**
 * payments.php - Member payment history & subscriptions
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];
expire_old_subscriptions();

$stmt = $pdo->prepare(
    'SELECT p.*, mp.plan_name, s.start_date, s.end_date
     FROM payments p
     LEFT JOIN subscriptions s     ON s.subscription_id = p.subscription_id
     LEFT JOIN membership_plans mp ON mp.plan_id = s.plan_id
     WHERE p.member_id = ? ORDER BY p.payment_date DESC'
);
$stmt->execute([$memberId]);
$payments = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT s.*, mp.plan_name FROM subscriptions s JOIN membership_plans mp ON mp.plan_id = s.plan_id WHERE s.member_id = ? ORDER BY s.start_date DESC');
$stmt->execute([$memberId]);
$subscriptions = $stmt->fetchAll();

$totalPaid = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'completed') $totalPaid += $p['amount'];
}
$active = get_active_subscription($memberId);

$layout = 'app';
$pageTitle = 'Payments';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<div class="stat-grid">
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div><div><span class="stat-label">Total paid</span><strong class="stat-value"><?= money($totalPaid) ?></strong></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-receipt"></i></div><div><span class="stat-label">Payments</span><strong class="stat-value"><?= count($payments) ?></strong></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-id-card"></i></div><div><span class="stat-label">Current plan</span><strong class="stat-value"><?= $active ? e($active['plan_name']) : 'None' ?></strong><small><?= $active ? 'Ends ' . nice_date($active['end_date']) : '' ?></small></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-rotate"></i></div><div><span class="stat-label">Renew</span><a href="renew.php" class="btn btn-primary btn-sm mt-1">Renew now</a></div></div>
</div>

<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-receipt"></i> Payment history</h3>
        <div class="panel-tools"><input type="search" class="table-search" data-target="#payTable" placeholder="Search..."><button class="btn btn-ghost btn-sm" data-print><i class="fa-solid fa-print"></i> Print</button></div></div>
    <div class="table-wrap">
        <table class="table" id="payTable">
            <thead><tr><th>Reference</th><th>Date</th><th>Plan</th><th>Period</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr class="searchable">
                    <td><code><?= e($p['reference_no']) ?></code></td>
                    <td><?= nice_date($p['payment_date'], 'M d, Y H:i') ?></td>
                    <td><?= e($p['plan_name'] ?? '—') ?></td>
                    <td><?= $p['start_date'] ? nice_date($p['start_date']) . ' → ' . nice_date($p['end_date']) : '—' ?></td>
                    <td><?= e(label($p['payment_method'])) ?></td>
                    <td><strong><?= money($p['amount']) ?></strong></td>
                    <td><?= badge($p['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="7" class="empty">No payments yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel glass mt-3 reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-id-card"></i> Subscriptions</h3></div>
    <div class="timeline">
        <?php foreach ($subscriptions as $s): ?>
            <div class="timeline-item status-<?= e($s['status']) ?>">
                <span class="timeline-dot"></span>
                <div><strong><?= e($s['plan_name']) ?></strong> <?= badge($s['status']) ?><br>
                    <small class="muted"><?= nice_date($s['start_date']) ?> → <?= nice_date($s['end_date']) ?></small></div>
            </div>
        <?php endforeach; ?>
        <?php if (!$subscriptions): ?><p class="empty">No subscriptions yet.</p><?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
