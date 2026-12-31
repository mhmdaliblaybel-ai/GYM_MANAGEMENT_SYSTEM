<?php
/**
 * membership.php - Membership plans (public)
 */
require_once __DIR__ . '/session.php';

$plans = $pdo->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY price')->fetchAll();

$pageTitle = 'Membership Plans';
include __DIR__ . '/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow reveal">Membership</span>
        <h1 class="page-title reveal">Invest in your <span class="text-gradient">strength</span></h1>
        <p class="page-subtitle reveal">Transparent pricing. No hidden fees. Every plan includes the AI Fitness Assistant.</p>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="pricing-grid">
            <?php foreach ($plans as $plan):
                $perMonth = $plan['price'] / max(1, $plan['duration_months']); ?>
            <article class="price-card <?= $plan['is_featured'] ? 'featured' : '' ?> reveal">
                <?php if ($plan['is_featured']): ?><span class="ribbon">Most popular</span><?php endif; ?>
                <h3><?= e($plan['plan_name']) ?></h3>
                <p class="price-desc"><?= e($plan['description']) ?></p>
                <div class="price"><span class="currency"><?= CURRENCY ?></span><?= e(number_format((float)$plan['price'], 0)) ?><small>/ <?= (int)$plan['duration_months'] ?> month<?= $plan['duration_months'] > 1 ? 's' : '' ?></small></div>
                <p class="price-per-month">≈ <?= money($perMonth) ?> per month</p>
                <ul>
                    <?php foreach (array_filter(explode("\n", (string)$plan['features'])) as $feature): ?>
                        <li><i class="fa-solid fa-check"></i> <?= e(trim($feature)) ?></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= is_logged_in() && !is_admin() ? 'renew.php?plan=' . (int)$plan['plan_id'] : 'register.php?plan=' . (int)$plan['plan_id'] ?>"
                   class="btn <?= $plan['is_featured'] ? 'btn-primary btn-glow' : 'btn-outline' ?> btn-block">
                    <?= is_logged_in() ? 'Subscribe' : 'Join with ' . e($plan['plan_name']) ?>
                </a>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Comparison table -->
        <div class="compare glass reveal">
            <h2 class="section-title small">Compare <span class="text-gradient">plans</span></h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Feature</th><?php foreach ($plans as $p): ?><th><?= e($p['plan_name']) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                        <tr><td>Duration</td><?php foreach ($plans as $p): ?><td><?= (int)$p['duration_months'] ?> month(s)</td><?php endforeach; ?></tr>
                        <tr><td>Price</td><?php foreach ($plans as $p): ?><td><?= money($p['price']) ?></td><?php endforeach; ?></tr>
                        <tr><td>Monthly cost</td><?php foreach ($plans as $p): ?><td><?= money($p['price'] / max(1, $p['duration_months'])) ?></td><?php endforeach; ?></tr>
                        <tr><td>AI fitness assistant</td><?php foreach ($plans as $p): ?><td><i class="fa-solid fa-check text-gold"></i></td><?php endforeach; ?></tr>
                        <tr><td>Progress dashboard</td><?php foreach ($plans as $p): ?><td><i class="fa-solid fa-check text-gold"></i></td><?php endforeach; ?></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FAQ (accordion in script.js) -->
        <div class="faq reveal">
            <h2 class="section-title small">Frequently asked <span class="text-gradient">questions</span></h2>
            <div class="accordion">
                <div class="accordion-item"><button class="accordion-head">Can I renew before my plan ends?<i class="fa-solid fa-plus"></i></button>
                    <div class="accordion-body"><p>Yes. The new period starts automatically the day your current plan ends, so you never lose days.</p></div></div>
                <div class="accordion-item"><button class="accordion-head">How does the AI Fitness Assistant work?<i class="fa-solid fa-plus"></i></button>
                    <div class="accordion-body"><p>It calculates your BMI and energy needs, then an AI model writes a personalised nutrition and weekly training plan. It updates whenever your data changes.</p></div></div>
                <div class="accordion-item"><button class="accordion-head">Which payment methods are accepted?<i class="fa-solid fa-plus"></i></button>
                    <div class="accordion-body"><p>Cash and card at reception, bank transfer and online payment. Cash and bank transfers are confirmed by staff.</p></div></div>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
