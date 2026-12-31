<?php
/**
 * admin.php - Administration dashboard
 * Views (admin.php?view=...):
 *   overview (default) | payments | progress | reviews | inbox | settings
 */
require_once __DIR__ . '/session.php';
require_admin();
expire_old_subscriptions();

$view = allowed($_GET['view'] ?? 'overview', ['overview', 'payments', 'progress', 'reviews', 'inbox', 'settings'], 'overview');

// =====================================================================
// POST actions
// =====================================================================
if (is_post()) {
    verify_csrf();
    $action = post('action');
    $id     = (int)post('id');

    switch ($action) {
        case 'review_status':
            $pdo->prepare('UPDATE reviews SET status = ? WHERE review_id = ?')
                ->execute([allowed(post('status'), ['pending', 'approved', 'rejected'], 'pending'), $id]);
            set_flash('success', 'Review status updated.');
            break;
        case 'review_delete':
            $pdo->prepare('DELETE FROM reviews WHERE review_id = ?')->execute([$id]);
            set_flash('success', 'Review deleted.');
            break;
        case 'payment_status':
            $pdo->prepare('UPDATE payments SET status = ? WHERE payment_id = ?')
                ->execute([allowed(post('status'), ['completed', 'pending', 'refunded', 'failed'], 'pending'), $id]);
            set_flash('success', 'Payment status updated.');
            break;
        case 'booking_status':
            $pdo->prepare('UPDATE coach_bookings SET status = ? WHERE booking_id = ?')
                ->execute([allowed(post('status'), ['pending', 'confirmed', 'cancelled'], 'pending'), $id]);
            set_flash('success', 'Booking updated.');
            break;
        case 'message_read':
            $pdo->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE message_id = ?')->execute([$id]);
            break;
        case 'message_delete':
            $pdo->prepare('DELETE FROM contact_messages WHERE message_id = ?')->execute([$id]);
            set_flash('success', 'Message deleted.');
            break;
        case 'settings_save':
            $keys = ['gym_name', 'tagline', 'hero_title', 'hero_subtitle', 'about_text', 'address', 'phone', 'email', 'opening_hours'];
            $stmt = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            foreach ($keys as $k) {
                $stmt->execute([$k, mb_substr(post($k), 0, 1000)]);
            }
            set_flash('success', 'Website information saved.');
            break;
    }
    redirect('admin.php?view=' . $view);
}

// =====================================================================
// Data for each view
// =====================================================================
if ($view === 'overview') {
    $stats = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM members) AS members,
            (SELECT COUNT(*) FROM members WHERE join_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS new_members,
            (SELECT COUNT(*) FROM subscriptions WHERE status = 'active') AS active_subs,
            (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed') AS revenue,
            (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'completed' AND payment_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS revenue_month,
            (SELECT COUNT(*) FROM coaches WHERE is_active = 1) AS coaches,
            (SELECT COUNT(*) FROM reviews WHERE status = 'pending') AS pending_reviews,
            (SELECT COUNT(*) FROM payments WHERE status = 'pending') AS pending_payments,
            (SELECT COUNT(*) FROM ai_recommendations) AS ai_plans,
            (SELECT COUNT(*) FROM contact_messages WHERE is_read = 0) AS unread"
    )->fetch();

    // Revenue for the last 6 months
    $revenue = ['labels' => [], 'values' => []];
    $rows = $pdo->query(
        "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS m, SUM(amount) AS total FROM payments
         WHERE status = 'completed' AND payment_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
         GROUP BY m"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = 5; $i >= 0; $i--) {
        $key = date('Y-m', strtotime("first day of -$i month"));
        $revenue['labels'][] = date('M', strtotime($key . '-01'));
        $revenue['values'][] = round((float)($rows[$key] ?? 0), 2);
    }

    $goals = ['labels' => [], 'values' => []];
    foreach ($pdo->query('SELECT fitness_goal, COUNT(*) AS n FROM members GROUP BY fitness_goal') as $r) {
        $goals['labels'][] = label($r['fitness_goal']);
        $goals['values'][] = (int)$r['n'];
    }
    $plansChart = ['labels' => [], 'values' => []];
    foreach ($pdo->query("SELECT p.plan_name, COUNT(s.subscription_id) AS n FROM membership_plans p LEFT JOIN subscriptions s ON s.plan_id = p.plan_id AND s.status = 'active' GROUP BY p.plan_id, p.plan_name") as $r) {
        $plansChart['labels'][] = $r['plan_name'];
        $plansChart['values'][] = (int)$r['n'];
    }

    $expiring = $pdo->query(
        "SELECT u.full_name, p.plan_name, s.end_date, DATEDIFF(s.end_date, CURDATE()) AS days_left
         FROM subscriptions s JOIN members m ON m.member_id = s.member_id JOIN users u ON u.user_id = m.user_id
         JOIN membership_plans p ON p.plan_id = s.plan_id
         WHERE s.status = 'active' ORDER BY s.end_date LIMIT 6"
    )->fetchAll();
    $recentMembers = $pdo->query('SELECT u.full_name, u.email, m.fitness_goal, m.join_date FROM members m JOIN users u ON u.user_id = m.user_id ORDER BY m.member_id DESC LIMIT 5')->fetchAll();
}

if ($view === 'payments') {
    $payments = $pdo->query(
        'SELECT pay.*, u.full_name, mp.plan_name FROM payments pay
         JOIN members m ON m.member_id = pay.member_id JOIN users u ON u.user_id = m.user_id
         LEFT JOIN subscriptions s ON s.subscription_id = pay.subscription_id
         LEFT JOIN membership_plans mp ON mp.plan_id = s.plan_id
         ORDER BY pay.payment_date DESC'
    )->fetchAll();
    $totals = $pdo->query("SELECT status, COUNT(*) AS n, SUM(amount) AS total FROM payments GROUP BY status")->fetchAll(PDO::FETCH_UNIQUE);
}

if ($view === 'progress') {
    $progressMembers = $pdo->query(
        'SELECT m.member_id, u.full_name, m.fitness_goal, m.height_cm, m.current_weight_kg,
                (SELECT weight_kg FROM progress_records pr WHERE pr.member_id = m.member_id ORDER BY record_date ASC LIMIT 1)  AS start_weight,
                (SELECT weight_kg FROM progress_records pr WHERE pr.member_id = m.member_id ORDER BY record_date DESC LIMIT 1) AS latest_weight,
                (SELECT MAX(record_date) FROM progress_records pr WHERE pr.member_id = m.member_id) AS last_record,
                (SELECT COUNT(*) FROM progress_records pr WHERE pr.member_id = m.member_id) AS records
         FROM members m JOIN users u ON u.user_id = m.user_id ORDER BY u.full_name'
    )->fetchAll();
    $focusId = (int)($_GET['member'] ?? ($progressMembers[0]['member_id'] ?? 0));
    $stmt = $pdo->prepare('SELECT record_date, weight_kg FROM progress_records WHERE member_id = ? ORDER BY record_date');
    $stmt->execute([$focusId]);
    $focusChart = ['labels' => [], 'values' => []];
    foreach ($stmt->fetchAll() as $r) {
        $focusChart['labels'][] = date('M d', strtotime($r['record_date']));
        $focusChart['values'][] = (float)$r['weight_kg'];
    }
    $focusName = '';
    foreach ($progressMembers as $pm) {
        if ((int)$pm['member_id'] === $focusId) $focusName = $pm['full_name'];
    }
}

if ($view === 'reviews') {
    $reviews = $pdo->query(
        "SELECT r.*, u.full_name, c.full_name AS coach_name FROM reviews r
         JOIN users u ON u.user_id = r.user_id LEFT JOIN coaches c ON c.coach_id = r.coach_id
         ORDER BY FIELD(r.status, 'pending', 'approved', 'rejected'), r.created_at DESC"
    )->fetchAll();
}

if ($view === 'inbox') {
    $bookings = $pdo->query('SELECT b.*, c.full_name AS coach_name FROM coach_bookings b JOIN coaches c ON c.coach_id = b.coach_id ORDER BY b.booking_date DESC, b.booking_time')->fetchAll();
    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY is_read, created_at DESC')->fetchAll();
}

/** Small reusable status form (select + auto submit). */
function status_form(string $action, int $id, string $current, array $options): string
{
    $html = '<form method="post" class="inline-form">' . csrf_field()
          . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
          . '<select name="status" class="select-sm auto-submit">';
    foreach ($options as $o) {
        $html .= '<option value="' . e($o) . '"' . ($o === $current ? ' selected' : '') . '>' . e(label($o)) . '</option>';
    }
    return $html . '</select></form>';
}

function delete_form(string $action, int $id, string $question): string
{
    return '<form method="post" class="inline-form" data-confirm="' . e($question) . '">' . csrf_field()
         . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
         . '<button class="icon-btn danger" aria-label="Delete"><i class="fa-solid fa-trash"></i></button></form>';
}

$titles = ['overview' => 'Admin Dashboard', 'payments' => 'Payments Monitor', 'progress' => "Members' Fitness Progress",
           'reviews' => 'Manage Reviews', 'inbox' => 'Bookings & Messages', 'settings' => 'Website Settings'];
$layout = 'app';
$pageTitle = $titles[$view];
$activePage = $view === 'overview' ? 'admin.php' : 'admin.php?view=' . $view;
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>

<?php if ($view === 'overview'): ?>
<!-- ======================= OVERVIEW ======================= -->
<div class="stat-grid">
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-users"></i></div><div><span class="stat-label">Members</span><strong class="stat-value counter" data-target="<?= (int)$stats['members'] ?>">0</strong><small>+<?= (int)$stats['new_members'] ?> this month</small></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-id-card"></i></div><div><span class="stat-label">Active subscriptions</span><strong class="stat-value counter" data-target="<?= (int)$stats['active_subs'] ?>">0</strong><small><?= (int)$stats['pending_payments'] ?> payments pending</small></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div><div><span class="stat-label">Total revenue</span><strong class="stat-value"><?= money($stats['revenue']) ?></strong><small><?= money($stats['revenue_month']) ?> this month</small></div></div>
    <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid fa-robot"></i></div><div><span class="stat-label">AI plans generated</span><strong class="stat-value counter" data-target="<?= (int)$stats['ai_plans'] ?>">0</strong><small><?= (int)$stats['coaches'] ?> active coaches</small></div></div>
</div>

<?php if ($stats['pending_reviews'] || $stats['unread']): ?>
<div class="alert alert-info reveal">
    <?php if ($stats['pending_reviews']): ?><p><i class="fa-solid fa-star"></i> <?= (int)$stats['pending_reviews'] ?> review(s) waiting for approval — <a href="admin.php?view=reviews">moderate</a></p><?php endif; ?>
    <?php if ($stats['unread']): ?><p><i class="fa-solid fa-envelope"></i> <?= (int)$stats['unread'] ?> unread message(s) — <a href="admin.php?view=inbox">open inbox</a></p><?php endif; ?>
</div>
<?php endif; ?>

<div class="dash-grid">
    <section class="panel glass span-2 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-column"></i> Revenue (last 6 months)</h3></div>
        <canvas class="chart" data-chart="bar" data-unit="<?= e(CURRENCY) ?>" data-prefix="1" data-values='<?= e(json_encode($revenue)) ?>' height="260"></canvas>
    </section>
    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-bullseye"></i> Members by goal</h3></div>
        <canvas class="chart" data-chart="doughnut" data-values='<?= e(json_encode($goals)) ?>' height="260"></canvas>
    </section>
    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-layer-group"></i> Active plans</h3></div>
        <canvas class="chart" data-chart="doughnut" data-values='<?= e(json_encode($plansChart)) ?>' height="240"></canvas>
    </section>
    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-hourglass-half"></i> Subscriptions ending soon</h3><a class="link" href="manage_memberships.php">All</a></div>
        <ul class="mini-list">
            <?php foreach ($expiring as $s): ?>
                <li><span><?= e($s['full_name']) ?> · <?= e($s['plan_name']) ?></span><small class="<?= $s['days_left'] <= 7 ? 'trend-up' : '' ?>"><?= (int)$s['days_left'] ?> days</small></li>
            <?php endforeach; ?>
            <?php if (!$expiring): ?><li class="muted">No active subscriptions.</li><?php endif; ?>
        </ul>
    </section>
    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-user-plus"></i> Newest members</h3><a class="link" href="members.php">Manage</a></div>
        <ul class="mini-list">
            <?php foreach ($recentMembers as $m): ?>
                <li><span><?= e($m['full_name']) ?></span><small><?= e(label($m['fitness_goal'])) ?> · <?= nice_date($m['join_date']) ?></small></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<?php elseif ($view === 'payments'): ?>
<!-- ======================= PAYMENTS ======================= -->
<div class="stat-grid">
    <?php foreach (['completed' => 'fa-circle-check', 'pending' => 'fa-clock', 'refunded' => 'fa-rotate-left', 'failed' => 'fa-circle-xmark'] as $st => $icon): ?>
        <div class="stat-card reveal"><div class="stat-icon"><i class="fa-solid <?= $icon ?>"></i></div><div><span class="stat-label"><?= label($st) ?></span><strong class="stat-value"><?= money($totals[$st]['total'] ?? 0) ?></strong><small><?= (int)($totals[$st]['n'] ?? 0) ?> payment(s)</small></div></div>
    <?php endforeach; ?>
</div>
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-credit-card"></i> All payments</h3>
        <div class="panel-tools"><input type="search" class="table-search" data-target="#paymentsTable" placeholder="Search member, reference..."><button class="btn btn-ghost btn-sm" data-print><i class="fa-solid fa-print"></i></button></div></div>
    <div class="table-wrap">
        <table class="table" id="paymentsTable">
            <thead><tr><th>Reference</th><th>Member</th><th>Plan</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr class="searchable">
                    <td><code><?= e($p['reference_no']) ?></code></td><td><?= e($p['full_name']) ?></td><td><?= e($p['plan_name'] ?? '—') ?></td>
                    <td><?= nice_date($p['payment_date'], 'M d, Y H:i') ?></td><td><?= e(label($p['payment_method'])) ?></td><td><strong><?= money($p['amount']) ?></strong></td>
                    <td><?= status_form('payment_status', (int)$p['payment_id'], $p['status'], ['completed', 'pending', 'refunded', 'failed']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php elseif ($view === 'progress'): ?>
<!-- ======================= MEMBERS PROGRESS ======================= -->
<div class="dash-grid">
    <section class="panel glass span-3 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-line"></i> Weight trend: <?= e($focusName) ?></h3></div>
        <?php if (count($focusChart['values']) > 1): ?>
            <canvas class="chart" data-chart="line" data-unit="kg" data-values='<?= e(json_encode($focusChart)) ?>' height="240"></canvas>
        <?php else: ?><p class="empty">This member has fewer than two progress records.</p><?php endif; ?>
    </section>
    <section class="panel glass span-3 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-users"></i> All members</h3><input type="search" class="table-search" data-target="#progressTable" placeholder="Search..."></div>
        <div class="table-wrap">
            <table class="table" id="progressTable">
                <thead><tr><th>Member</th><th>Goal</th><th>Start</th><th>Latest</th><th>Change</th><th>BMI</th><th>Records</th><th>Last update</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($progressMembers as $pm):
                    $chg = ($pm['start_weight'] !== null) ? round($pm['latest_weight'] - $pm['start_weight'], 1) : null;
                    $pmBmi = ($pm['height_cm'] && $pm['current_weight_kg']) ? calculate_bmi((float)$pm['current_weight_kg'], (float)$pm['height_cm']) : null; ?>
                    <tr class="searchable <?= (int)$pm['member_id'] === $focusId ? 'row-active' : '' ?>">
                        <td><?= e($pm['full_name']) ?></td><td><?= e(label($pm['fitness_goal'])) ?></td>
                        <td><?= $pm['start_weight'] !== null ? e($pm['start_weight']) . ' kg' : '—' ?></td>
                        <td><?= $pm['latest_weight'] !== null ? e($pm['latest_weight']) . ' kg' : '—' ?></td>
                        <td class="<?= $chg !== null && $chg <= 0 ? 'trend-down' : 'trend-up' ?>"><?= $chg === null ? '—' : ($chg > 0 ? '+' : '') . $chg . ' kg' ?></td>
                        <td><?= $pmBmi ? $pmBmi . ' <small class="muted">' . e(bmi_category($pmBmi)) . '</small>' : '—' ?></td>
                        <td><?= (int)$pm['records'] ?></td><td><?= nice_date($pm['last_record']) ?></td>
                        <td><a class="btn btn-ghost btn-sm" href="admin.php?view=progress&amp;member=<?= (int)$pm['member_id'] ?>">Chart</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php elseif ($view === 'reviews'): ?>
<!-- ======================= REVIEWS ======================= -->
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-star"></i> Customer reviews</h3><input type="search" class="table-search" data-target="#reviewsTable" placeholder="Search..."></div>
    <div class="table-wrap">
        <table class="table" id="reviewsTable">
            <thead><tr><th>Author</th><th>Rating</th><th>Review</th><th>Coach</th><th>Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr class="searchable">
                    <td><?= e($r['full_name']) ?></td><td><?= stars((int)$r['rating']) ?></td>
                    <td class="wrap"><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e($r['comment']) ?></small></td>
                    <td><?= e($r['coach_name'] ?? '—') ?></td><td><?= nice_date($r['created_at']) ?></td>
                    <td><?= status_form('review_status', (int)$r['review_id'], $r['status'], ['pending', 'approved', 'rejected']) ?></td>
                    <td><?= delete_form('review_delete', (int)$r['review_id'], 'Delete this review permanently?') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reviews): ?><tr><td colspan="7" class="empty">No reviews.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php elseif ($view === 'inbox'): ?>
<!-- ======================= BOOKINGS & MESSAGES ======================= -->
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-regular fa-calendar-check"></i> Coach session bookings</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Client</th><th>Coach</th><th>Date</th><th>Time</th><th>Message</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr><td><?= e($b['client_name']) ?><br><small class="muted"><?= e($b['client_email']) ?></small></td><td><?= e($b['coach_name']) ?></td>
                    <td><?= nice_date($b['booking_date']) ?></td><td><?= e(substr($b['booking_time'], 0, 5)) ?></td><td class="wrap"><small><?= e($b['message']) ?></small></td>
                    <td><?= status_form('booking_status', (int)$b['booking_id'], $b['status'], ['pending', 'confirmed', 'cancelled']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?><tr><td colspan="6" class="empty">No bookings.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel glass mt-3 reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-inbox"></i> Contact messages</h3></div>
    <div class="message-list">
        <?php foreach ($messages as $m): ?>
            <article class="message <?= $m['is_read'] ? '' : 'unread' ?>">
                <header><strong><?= e($m['subject']) ?></strong><small class="muted"><?= e($m['full_name']) ?> &lt;<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>&gt; · <?= nice_date($m['created_at'], 'M d, H:i') ?></small></header>
                <p><?= nl2br(e($m['message'])) ?></p>
                <div class="message-actions">
                    <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="message_read"><input type="hidden" name="id" value="<?= (int)$m['message_id'] ?>">
                        <button class="btn btn-ghost btn-sm"><?= $m['is_read'] ? 'Mark unread' : 'Mark as read' ?></button></form>
                    <?= delete_form('message_delete', (int)$m['message_id'], 'Delete this message?') ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$messages): ?><p class="empty">Inbox is empty.</p><?php endif; ?>
    </div>
</section>

<?php else: ?>
<!-- ======================= WEBSITE SETTINGS ======================= -->
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-gear"></i> Website information</h3></div>
    <form method="post" class="form validate-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="settings_save">
        <div class="form-row">
            <div class="form-group"><label>Gym name</label><input type="text" name="gym_name" value="<?= e(setting('gym_name')) ?>" required maxlength="60"></div>
            <div class="form-group"><label>Tagline</label><input type="text" name="tagline" value="<?= e(setting('tagline')) ?>"></div>
        </div>
        <div class="form-group"><label>Hero title (home page)</label><input type="text" name="hero_title" value="<?= e(setting('hero_title')) ?>" required></div>
        <div class="form-group"><label>Hero subtitle</label><textarea name="hero_subtitle" rows="2"><?= e(setting('hero_subtitle')) ?></textarea></div>
        <div class="form-group"><label>About text</label><textarea name="about_text" rows="3"><?= e(setting('about_text')) ?></textarea></div>
        <div class="form-row">
            <div class="form-group"><label>Address</label><input type="text" name="address" value="<?= e(setting('address')) ?>"></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= e(setting('phone')) ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e(setting('email')) ?>"></div>
            <div class="form-group"><label>Opening hours</label><input type="text" name="opening_hours" value="<?= e(setting('opening_hours')) ?>"></div>
        </div>
        <button class="btn btn-primary btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save settings</button>
    </form>
</section>
<section class="panel glass mt-3 reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-robot"></i> AI integration status</h3></div>
    <p><?= AI_API_KEY !== '' ? badge('active') . ' Connected to <strong>' . e(AI_MODEL) . '</strong> through the secure PHP backend.' : badge('pending') . ' No API key configured – the assistant runs in <strong>fallback mode</strong> (rule-based engine). Set <code>ANTHROPIC_API_KEY</code> or edit <code>config.php</code>.' ?></p>
</section>
<?php endif; ?>

<?php include __DIR__ . '/footer.php'; ?>
