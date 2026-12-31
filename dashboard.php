<?php
/**
 * dashboard.php - Member dashboard
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];

expire_old_subscriptions();
$subscription = get_active_subscription($memberId);

// Days left / progress of the current membership
$daysLeft = $totalDays = 0;
if ($subscription) {
    $daysLeft  = max(0, (int)((strtotime($subscription['end_date']) - strtotime('today')) / 86400));
    $totalDays = max(1, (int)((strtotime($subscription['end_date']) - strtotime($subscription['start_date'])) / 86400));
}
$planPercent = $subscription ? round($daysLeft / $totalDays * 100) : 0;

// Latest AI recommendation
$stmt = $pdo->prepare('SELECT * FROM ai_recommendations WHERE member_id = ? ORDER BY created_at DESC, recommendation_id DESC LIMIT 1');
$stmt->execute([$memberId]);
$latestAi = $stmt->fetch();
$aiPlan   = $latestAi ? json_decode($latestAi['recommendation_json'], true) : null;

// Today's session from the AI weekly schedule
$today = null;
if ($aiPlan) {
    foreach ($aiPlan['training']['weekly_schedule'] ?? [] as $day) {
        if (strcasecmp($day['day'] ?? '', date('l')) === 0) {
            $today = $day;
        }
    }
}

// Weight history for the chart
$stmt = $pdo->prepare('SELECT record_date, weight_kg FROM progress_records WHERE member_id = ? ORDER BY record_date DESC LIMIT 12');
$stmt->execute([$memberId]);
$history = array_reverse($stmt->fetchAll());
$chartData = [
    'labels' => array_map(fn($r) => date('M d', strtotime($r['record_date'])), $history),
    'values' => array_map(fn($r) => (float)$r['weight_kg'], $history),
];
$weightChange = count($history) > 1 ? round(end($history)['weight_kg'] - $history[0]['weight_kg'], 1) : 0;

// Coach and recent payments
$coach = null;
if ($member['coach_id']) {
    $c = $pdo->prepare('SELECT * FROM coaches WHERE coach_id = ?');
    $c->execute([$member['coach_id']]);
    $coach = $c->fetch();
}
$stmt = $pdo->prepare('SELECT p.*, mp.plan_name FROM payments p LEFT JOIN subscriptions s ON s.subscription_id = p.subscription_id LEFT JOIN membership_plans mp ON mp.plan_id = s.plan_id WHERE p.member_id = ? ORDER BY p.payment_date DESC LIMIT 4');
$stmt->execute([$memberId]);
$payments = $stmt->fetchAll();

$bmi = ($member['height_cm'] && $member['current_weight_kg']) ? calculate_bmi((float)$member['current_weight_kg'], (float)$member['height_cm']) : null;
$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

$layout = 'app';
$pageTitle = 'Dashboard';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<section class="welcome-card glass reveal">
    <div>
        <p class="muted"><?= $greeting ?>,</p>
        <h2><?= e($member['full_name']) ?> <span class="wave">👋</span></h2>
        <p class="muted">Goal: <strong class="text-gold"><?= e(label($member['fitness_goal'])) ?></strong> &middot; Level: <?= e(label($member['experience_level'])) ?></p>
        <div class="welcome-actions">
            <a href="nutrition.php" class="btn btn-primary btn-sm btn-glow"><i class="fa-solid fa-robot"></i> AI Assistant</a>
            <a href="progress.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-plus"></i> Log weight</a>
        </div>
    </div>
    <div class="ring" style="--p:<?= $planPercent ?>">
        <div class="ring-inner">
            <strong><?= $subscription ? $daysLeft : 0 ?></strong>
            <span>days left</span>
        </div>
    </div>
</section>

<div class="stat-grid">
    <div class="stat-card reveal">
        <div class="stat-icon"><i class="fa-solid fa-weight-scale"></i></div>
        <div><span class="stat-label">Current weight</span>
            <strong class="stat-value"><?= $member['current_weight_kg'] ? e($member['current_weight_kg']) . ' kg' : '—' ?></strong>
            <small class="<?= $weightChange <= 0 ? 'trend-down' : 'trend-up' ?>"><?= $weightChange > 0 ? '+' : '' ?><?= $weightChange ?> kg since start</small></div>
    </div>
    <div class="stat-card reveal">
        <div class="stat-icon"><i class="fa-solid fa-heart-pulse"></i></div>
        <div><span class="stat-label">BMI</span>
            <strong class="stat-value"><?= $bmi ?: '—' ?></strong>
            <small><?= $bmi ? e(bmi_category($bmi)) : 'Add height & weight' ?></small></div>
    </div>
    <div class="stat-card reveal">
        <div class="stat-icon"><i class="fa-solid fa-fire"></i></div>
        <div><span class="stat-label">Daily calories</span>
            <strong class="stat-value"><?= $latestAi ? (int)$latestAi['daily_calories'] : '—' ?></strong>
            <small><?= $latestAi ? 'P ' . (int)$latestAi['protein_g'] . 'g · C ' . (int)$latestAi['carbs_g'] . 'g · F ' . (int)$latestAi['fats_g'] . 'g' : 'Generate your AI plan' ?></small></div>
    </div>
    <div class="stat-card reveal">
        <div class="stat-icon"><i class="fa-solid fa-id-card"></i></div>
        <div><span class="stat-label">Membership</span>
            <strong class="stat-value"><?= $subscription ? e($subscription['plan_name']) : 'Inactive' ?></strong>
            <small><?= $subscription ? 'Until ' . nice_date($subscription['end_date']) : '<a href="renew.php">Renew now</a>' ?></small></div>
    </div>
</div>

<div class="dash-grid">
    <section class="panel glass span-2 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-line"></i> Weight progress</h3><a href="progress.php" class="link">Details</a></div>
        <?php if (count($history) > 1): ?>
            <canvas class="chart" data-chart="line" data-unit="kg" data-values='<?= e(json_encode($chartData)) ?>' height="260"></canvas>
        <?php else: ?>
            <p class="empty">Log at least two weights on the <a href="progress.php">Progress page</a> to see your chart.</p>
        <?php endif; ?>
    </section>

    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-dumbbell"></i> Today &middot; <?= date('l') ?></h3></div>
        <?php if ($today): ?>
            <p class="today-focus"><?= badge($today['type'] === 'rest' ? 'expired' : 'active') ?> <?= e($today['focus'] ?? '') ?></p>
            <ul class="mini-list">
                <?php foreach ($today['exercises'] ?? [] as $ex): ?>
                    <li><span><?= e($ex['name'] ?? '') ?></span><small><?= e(($ex['sets'] ?? '') . ' × ' . ($ex['reps'] ?? '')) ?></small></li>
                <?php endforeach; ?>
                <?php if (empty($today['exercises'])): ?><li><span>Recovery day – walk, stretch and sleep well.</span></li><?php endif; ?>
            </ul>
            <a href="workout.php" class="btn btn-outline btn-sm btn-block">Full weekly plan</a>
        <?php else: ?>
            <p class="empty">No AI training schedule yet.</p>
            <a href="nutrition.php" class="btn btn-primary btn-sm btn-block">Generate my plan</a>
        <?php endif; ?>
    </section>

    <section class="panel glass span-2 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-robot"></i> Latest AI insight</h3>
            <?php if ($latestAi): ?><?= badge($latestAi['source']) ?><?php endif; ?></div>
        <?php if ($aiPlan): ?>
            <p><?= e($aiPlan['summary'] ?? '') ?></p>
            <p class="muted"><i class="fa-solid fa-arrow-trend-up"></i> <?= e($aiPlan['progress_feedback'] ?? '') ?></p>
            <small class="muted">Generated <?= nice_date($latestAi['created_at'], 'M d, Y H:i') ?></small>
        <?php else: ?>
            <p class="empty">Your personalised analysis will appear here after you use the AI assistant.</p>
        <?php endif; ?>
    </section>

    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-user-tie"></i> My coach</h3></div>
        <?php if ($coach): ?>
            <div class="coach-mini">
                <img src="<?= e($coach['image'] ?: 'assets/images/coaches/default-coach.svg') ?>" alt="<?= e($coach['full_name']) ?>">
                <div><strong><?= e($coach['full_name']) ?></strong><small><?= e($coach['specialization']) ?></small></div>
            </div>
            <a href="coaches.php#coach-<?= (int)$coach['coach_id'] ?>" class="btn btn-outline btn-sm btn-block">Book a session</a>
        <?php else: ?>
            <p class="empty">No coach assigned yet.</p>
            <a href="coaches.php" class="btn btn-outline btn-sm btn-block">Meet our coaches</a>
        <?php endif; ?>
    </section>

    <section class="panel glass span-3 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-receipt"></i> Recent payments</h3><a href="payments.php" class="link">View all</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Reference</th><th>Plan</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr><td><?= e($p['reference_no']) ?></td><td><?= e($p['plan_name'] ?? '—') ?></td><td><?= nice_date($p['payment_date']) ?></td><td><?= money($p['amount']) ?></td><td><?= badge($p['status']) ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$payments): ?><tr><td colspan="5" class="empty">No payments yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include __DIR__ . '/footer.php'; ?>
