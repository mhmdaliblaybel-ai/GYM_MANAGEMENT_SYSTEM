<?php
/**
 * renew.php - Membership renewal / purchase (simulated payment)
 * No card numbers are collected: card / online payments are recorded as completed
 * (demo), cash and bank transfer stay "pending" until an admin confirms them.
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];
expire_old_subscriptions();

if (is_post()) {
    verify_csrf();
    $planId = (int)post('plan_id');
    $method = allowed(post('payment_method'), PAYMENT_METHODS, '');
    if (!$planId || $method === '') {
        set_flash('error', 'Please choose a plan and a payment method.');
    } else {
        try {
            $status = in_array($method, ['cash', 'bank_transfer'], true) ? 'pending' : 'completed';
            create_subscription($memberId, $planId, $method, $status);
            set_flash('success', $status === 'completed'
                ? 'Membership renewed successfully! Your receipt is in Payments.'
                : 'Renewal registered. Please complete the payment at reception to confirm it.');
            redirect('payments.php');
        } catch (Throwable $ex) {
            set_flash('error', 'Renewal failed: ' . $ex->getMessage());
        }
    }
    redirect('renew.php');
}

$plans    = $pdo->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY price')->fetchAll();
$active   = get_active_subscription($memberId);
$selected = (int)($_GET['plan'] ?? 0);

$layout = 'app';
$pageTitle = 'Renew Membership';
include __DIR__ . '/header.php';
?>
<section class="panel glass reveal">
    <?php if ($active): ?>
        <p><i class="fa-solid fa-circle-info text-gold"></i> Your <strong><?= e($active['plan_name']) ?></strong> plan is active until <strong><?= nice_date($active['end_date']) ?></strong>.
        A new plan will start automatically on that date, so you don't lose any days.</p>
    <?php else: ?>
        <p><i class="fa-solid fa-triangle-exclamation text-gold"></i> You have no active membership. Choose a plan to start today.</p>
    <?php endif; ?>
</section>

<form method="post" class="renew-form validate-form" novalidate>
    <?= csrf_field() ?>
    <div class="pricing-grid compact mt-3">
        <?php foreach ($plans as $plan): ?>
        <label class="price-card selectable <?= $plan['is_featured'] ? 'featured' : '' ?> reveal">
            <input type="radio" name="plan_id" value="<?= (int)$plan['plan_id'] ?>" <?= ($selected === (int)$plan['plan_id'] || (!$selected && $plan['is_featured'])) ? 'checked' : '' ?> required>
            <?php if ($plan['is_featured']): ?><span class="ribbon">Popular</span><?php endif; ?>
            <h3><?= e($plan['plan_name']) ?></h3>
            <div class="price"><span class="currency"><?= CURRENCY ?></span><?= e(number_format((float)$plan['price'], 0)) ?><small>/ <?= (int)$plan['duration_months'] ?> mo</small></div>
            <ul>
                <?php foreach (array_slice(array_filter(explode("\n", (string)$plan['features'])), 0, 4) as $feature): ?>
                    <li><i class="fa-solid fa-check"></i> <?= e(trim($feature)) ?></li>
                <?php endforeach; ?>
            </ul>
            <span class="select-indicator"><i class="fa-solid fa-circle-check"></i> Selected</span>
        </label>
        <?php endforeach; ?>
    </div>

    <section class="panel glass mt-3 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-wallet"></i> Payment method</h3></div>
        <div class="method-grid">
            <?php $icons = ['cash' => 'fa-money-bill-wave', 'card' => 'fa-credit-card', 'bank_transfer' => 'fa-building-columns', 'online' => 'fa-globe'];
            foreach (PAYMENT_METHODS as $i => $m): ?>
                <label class="method-option">
                    <input type="radio" name="payment_method" value="<?= $m ?>" <?= $i === 1 ? 'checked' : '' ?> required>
                    <span><i class="fa-solid <?= $icons[$m] ?>"></i> <?= e(label($m)) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <p class="disclaimer"><i class="fa-solid fa-lock"></i> Demo system: no card details are requested or stored. Card/online payments are recorded as completed; cash and bank transfers are confirmed by staff.</p>
        <button type="submit" class="btn btn-primary btn-lg btn-glow"><i class="fa-solid fa-check"></i> Confirm renewal</button>
    </section>
</form>
<?php include __DIR__ . '/footer.php'; ?>
