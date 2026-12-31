<?php
/**
 * index.php - Main landing page
 */
require_once __DIR__ . '/session.php';

// Live statistics from the database
$stats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM members)                         AS members,
        (SELECT COUNT(*) FROM coaches WHERE is_active = 1)     AS coaches,
        (SELECT COUNT(*) FROM workouts)                        AS programs,
        (SELECT COUNT(*) FROM exercises)                       AS exercises,
        (SELECT ROUND(AVG(rating),1) FROM reviews WHERE status = 'approved') AS rating"
)->fetch();

$coaches  = $pdo->query('SELECT * FROM coaches WHERE is_active = 1 ORDER BY coach_id LIMIT 3')->fetchAll();
$plans    = $pdo->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY price')->fetchAll();
$programs = $pdo->query('SELECT w.*, c.full_name AS coach_name FROM workouts w LEFT JOIN coaches c ON c.coach_id = w.coach_id ORDER BY w.workout_id LIMIT 5')->fetchAll();
$reviews  = $pdo->query(
    "SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.user_id = r.user_id
     WHERE r.status = 'approved' ORDER BY r.created_at DESC LIMIT 3"
)->fetchAll();

$goalIcons = [
    'muscle_building' => 'fa-dumbbell', 'fat_loss' => 'fa-fire-flame-curved', 'weight_loss' => 'fa-weight-scale',
    'body_fitness' => 'fa-person-running', 'general_health' => 'fa-heart-pulse',
];

$pageTitle = 'Home';
include __DIR__ . '/header.php';
?>

<!-- ================= HERO ================= -->
<section class="hero">
    <div class="hero-bg" style="background-image:url('assets/images/hero.jpg')"></div>
    <div class="hero-overlay"></div>
    <div class="hero-lines" aria-hidden="true"><span></span><span></span><span></span></div>

    <div class="container hero-content">
        <span class="eyebrow reveal"><i class="fa-solid fa-bolt"></i> AI-powered premium fitness club</span>
        <h1 class="hero-title reveal">
            <?php $words = explode(' ', setting('hero_title', 'TRAIN LIKE AN ELITE ATHLETE'));
            foreach ($words as $i => $w): ?>
                <span class="word <?= $i >= count($words) - 2 ? 'text-gradient' : '' ?>" style="--i:<?= $i ?>"><?= e($w) ?></span>
            <?php endforeach; ?>
        </h1>
        <p class="hero-subtitle reveal"><?= e(setting('hero_subtitle')) ?></p>
        <div class="hero-cta reveal">
            <a href="register.php" class="btn btn-primary btn-lg btn-glow"><i class="fa-solid fa-fire"></i> Start Your Transformation</a>
            <a href="#ai" class="btn btn-outline btn-lg"><i class="fa-solid fa-robot"></i> Try the AI Assistant</a>
        </div>

        <div class="hero-stats reveal">
            <div class="hero-stat"><strong class="counter" data-target="<?= (int)$stats['members'] ?>">0</strong><span>Active Members</span></div>
            <div class="hero-stat"><strong class="counter" data-target="<?= (int)$stats['coaches'] ?>">0</strong><span>Expert Coaches</span></div>
            <div class="hero-stat"><strong class="counter" data-target="<?= (int)$stats['exercises'] ?>">0</strong><span>Exercises</span></div>
            <div class="hero-stat"><strong class="counter" data-target="<?= e($stats['rating'] ?? 5) ?>" data-decimals="1">0</strong><span>Average Rating</span></div>
        </div>
    </div>
    <a href="#features" class="scroll-indicator" aria-label="Scroll down"><span></span></a>
</section>

<!-- ================= MARQUEE ================= -->
<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        <?php for ($k = 0; $k < 2; $k++): ?>
        <span>STRENGTH</span><i class="fa-solid fa-bolt"></i><span>CONDITIONING</span><i class="fa-solid fa-bolt"></i>
        <span>NUTRITION</span><i class="fa-solid fa-bolt"></i><span>AI COACHING</span><i class="fa-solid fa-bolt"></i>
        <span>RECOVERY</span><i class="fa-solid fa-bolt"></i><span>DISCIPLINE</span><i class="fa-solid fa-bolt"></i>
        <?php endfor; ?>
    </div>
</div>

<!-- ================= FEATURES ================= -->
<section class="section" id="features">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Why <?= e(setting('gym_name')) ?></span>
            <h2 class="section-title">Everything you need to <span class="text-gradient">transform</span></h2>
            <p class="section-subtitle"><?= e(setting('about_text')) ?></p>
        </div>
        <div class="feature-grid">
            <article class="feature-card glass reveal">
                <div class="feature-icon"><i class="fa-solid fa-robot"></i></div>
                <h3>AI Fitness Assistant</h3>
                <p>Personalised calories, macros and a weekly training schedule generated from your body data and goals.</p>
            </article>
            <article class="feature-card glass reveal">
                <div class="feature-icon"><i class="fa-solid fa-user-tie"></i></div>
                <h3>Elite Coaches</h3>
                <p>Certified coaches specialised in bodybuilding, fat loss and functional training.</p>
            </article>
            <article class="feature-card glass reveal">
                <div class="feature-icon"><i class="fa-solid fa-chart-line"></i></div>
                <h3>Progress Tracking</h3>
                <p>Log weight and body measurements and watch your progress on interactive charts.</p>
            </article>
            <article class="feature-card glass reveal">
                <div class="feature-icon"><i class="fa-solid fa-id-card"></i></div>
                <h3>Smart Membership</h3>
                <p>Renew online, see your payment history and always know how many days are left.</p>
            </article>
        </div>
    </div>
</section>

<!-- ================= AI TEASER ================= -->
<section class="section section-dark" id="ai">
    <div class="container ai-teaser">
        <div class="ai-teaser-text reveal">
            <span class="eyebrow"><i class="fa-solid fa-microchip"></i> Smart Fitness Assistant</span>
            <h2 class="section-title">Your personal <span class="text-gradient">AI coach</span> is ready</h2>
            <p>Enter your age, weight, height, goal and diet. Our AI analyses your profile and builds:</p>
            <ul class="check-list">
                <li><i class="fa-solid fa-check"></i> BMI analysis with a clear explanation</li>
                <li><i class="fa-solid fa-check"></i> Daily calories, protein, carbs &amp; fats</li>
                <li><i class="fa-solid fa-check"></i> A weekly workout schedule with recovery days</li>
                <li><i class="fa-solid fa-check"></i> Meal ideas that respect your restrictions</li>
                <li><i class="fa-solid fa-check"></i> Updated advice every time your weight changes</li>
            </ul>
            <a href="<?= is_logged_in() && !is_admin() ? 'nutrition.php' : 'register.php' ?>" class="btn btn-primary btn-glow">
                <i class="fa-solid fa-wand-magic-sparkles"></i> Get my AI plan
            </a>
        </div>

        <!-- Quick BMI calculator (runs in the browser, see script.js) -->
        <div class="bmi-widget glass reveal" id="quickBmi">
            <h3><i class="fa-solid fa-calculator"></i> Quick BMI Check</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="qbWeight">Weight (kg)</label>
                    <input type="number" id="qbWeight" min="20" max="400" step="0.1" placeholder="75">
                </div>
                <div class="form-group">
                    <label for="qbHeight">Height (cm)</label>
                    <input type="number" id="qbHeight" min="50" max="260" step="0.1" placeholder="178">
                </div>
            </div>
            <div class="bmi-gauge">
                <div class="bmi-gauge-bar"><span class="bmi-pointer" id="qbPointer"></span></div>
                <div class="bmi-gauge-labels"><span>Under</span><span>Normal</span><span>Over</span><span>Obese</span></div>
            </div>
            <div class="bmi-result" id="qbResult">Enter your weight and height</div>
            <p class="disclaimer"><i class="fa-solid fa-circle-info"></i> BMI is a screening tool, not a medical diagnosis.</p>
        </div>
    </div>
</section>

<!-- ================= PROGRAMS ================= -->
<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Training Programs</span>
            <h2 class="section-title">Programs built for <span class="text-gradient">every goal</span></h2>
        </div>
        <div class="program-grid">
            <?php foreach ($programs as $p): ?>
            <article class="program-card reveal">
                <div class="program-icon"><i class="fa-solid <?= $goalIcons[$p['fitness_goal']] ?? 'fa-dumbbell' ?>"></i></div>
                <span class="program-goal"><?= e(label($p['fitness_goal'])) ?></span>
                <h3><?= e($p['workout_name']) ?></h3>
                <p><?= e($p['description']) ?></p>
                <div class="program-meta">
                    <span><i class="fa-regular fa-calendar"></i> <?= (int)$p['days_per_week'] ?> days/week</span>
                    <span><i class="fa-solid fa-signal"></i> <?= e(label($p['level'])) ?></span>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= COACHES PREVIEW ================= -->
<section class="section section-dark">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Meet the team</span>
            <h2 class="section-title">Train with the <span class="text-gradient">best</span></h2>
        </div>
        <div class="coach-grid">
            <?php foreach ($coaches as $c): ?>
            <article class="coach-card reveal">
                <div class="coach-photo">
                    <img src="<?= e($c['image'] ?: 'assets/images/coaches/default-coach.svg') ?>" alt="<?= e($c['full_name']) ?>" loading="lazy">
                    <span class="coach-exp"><?= (int)$c['experience_years'] ?>+ yrs</span>
                </div>
                <div class="coach-body">
                    <h3><?= e($c['full_name']) ?></h3>
                    <p class="coach-spec"><?= e($c['specialization']) ?></p>
                    <a href="coaches.php#coach-<?= (int)$c['coach_id'] ?>" class="btn btn-outline btn-sm">View profile</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= PLANS PREVIEW ================= -->
<section class="section">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Membership</span>
            <h2 class="section-title">Choose your <span class="text-gradient">plan</span></h2>
        </div>
        <div class="pricing-grid">
            <?php foreach ($plans as $plan): ?>
            <article class="price-card <?= $plan['is_featured'] ? 'featured' : '' ?> reveal">
                <?php if ($plan['is_featured']): ?><span class="ribbon">Most popular</span><?php endif; ?>
                <h3><?= e($plan['plan_name']) ?></h3>
                <div class="price"><span class="currency"><?= CURRENCY ?></span><?= e(number_format((float)$plan['price'], 0)) ?><small>/ <?= (int)$plan['duration_months'] ?> mo</small></div>
                <ul>
                    <?php foreach (array_filter(explode("\n", (string)$plan['features'])) as $feature): ?>
                        <li><i class="fa-solid fa-check"></i> <?= e(trim($feature)) ?></li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= is_logged_in() && !is_admin() ? 'renew.php?plan=' . (int)$plan['plan_id'] : 'register.php?plan=' . (int)$plan['plan_id'] ?>" class="btn <?= $plan['is_featured'] ? 'btn-primary btn-glow' : 'btn-outline' ?> btn-block">Choose <?= e($plan['plan_name']) ?></a>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= TESTIMONIALS ================= -->
<?php if ($reviews): ?>
<section class="section section-dark">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Testimonials</span>
            <h2 class="section-title">Real members, <span class="text-gradient">real results</span></h2>
        </div>
        <div class="review-grid">
            <?php foreach ($reviews as $r): ?>
            <article class="review-card glass reveal">
                <i class="fa-solid fa-quote-left quote-icon"></i>
                <?= stars((int)$r['rating']) ?>
                <h4><?= e($r['title']) ?></h4>
                <p><?= e($r['comment']) ?></p>
                <div class="review-author"><div class="avatar"><?= e(initials($r['full_name'])) ?></div><span><?= e($r['full_name']) ?></span></div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="center mt-3"><a href="reviews.php" class="btn btn-outline">Read all reviews</a></div>
    </div>
</section>
<?php endif; ?>

<!-- ================= CTA ================= -->
<section class="cta-band">
    <div class="container cta-inner reveal">
        <h2>Your strongest self starts <span class="text-gradient">today</span>.</h2>
        <p>Join now and get your AI-generated nutrition and training plan in less than a minute.</p>
        <a href="register.php" class="btn btn-primary btn-lg btn-glow">Join <?= e(setting('gym_name')) ?></a>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
