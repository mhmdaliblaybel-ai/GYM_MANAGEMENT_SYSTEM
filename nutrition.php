<?php
/**
 * nutrition.php - Smart AI Fitness Assistant + nutrition recommendations
 * The form is sent by assets/js/ai-assistant.js to api/ai_recommendations.php
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];

$age = age_from_dob($member['date_of_birth']) ?? '';

// Nutrition template that matches the member's goal (from the database)
$stmt = $pdo->prepare('SELECT * FROM nutrition_plans WHERE fitness_goal = ? LIMIT 1');
$stmt->execute([$member['fitness_goal']]);
$template = $stmt->fetch();

// History of previous recommendations
$stmt = $pdo->prepare('SELECT recommendation_id, created_at, weight_kg, bmi, daily_calories, fitness_goal, source FROM ai_recommendations WHERE member_id = ? ORDER BY created_at DESC LIMIT 6');
$stmt->execute([$memberId]);
$history = $stmt->fetchAll();

$aiEnabled = AI_API_KEY !== '';

$layout = 'app';
$pageTitle = 'AI Fitness Assistant';
$pageScripts = ['assets/js/ai-assistant.js'];
include __DIR__ . '/header.php';
?>
<section class="ai-header glass reveal">
    <div class="ai-orb" aria-hidden="true"><span></span><span></span><span></span><i class="fa-solid fa-brain"></i></div>
    <div>
        <h2>Smart Fitness <span class="text-gradient">Assistant</span></h2>
        <p class="muted">Enter your details: the system calculates your BMI, calories and macros, then <?= $aiEnabled ? 'the AI model (' . e(AI_MODEL) . ')' : 'the built-in recommendation engine' ?> writes your personalised nutrition and weekly training plan.</p>
        <span class="badge <?= $aiEnabled ? 'badge-gold' : 'badge-info' ?>"><i class="fa-solid <?= $aiEnabled ? 'fa-bolt' : 'fa-gears' ?>"></i>
            <?= $aiEnabled ? 'AI mode: connected' : 'Fallback mode: no API key configured (see README)' ?></span>
    </div>
</section>

<div class="ai-layout">
    <!-- ================= INPUT FORM ================= -->
    <form class="panel glass ai-form reveal" id="aiForm" novalidate data-autorun="<?= isset($_GET['refresh']) ? '1' : '0' ?>">
        <input type="hidden" id="csrfToken" value="<?= e(csrf_token()) ?>">
        <div class="panel-head"><h3><i class="fa-solid fa-sliders"></i> Your data</h3></div>
        <div class="form-row">
            <div class="form-group"><label for="age">Age *</label><input type="number" id="age" name="age" min="14" max="100" value="<?= e($age) ?>" required></div>
            <div class="form-group"><label for="gender">Gender (optional)</label><select id="gender" name="gender"><option value="prefer_not">Prefer not to say</option><?= options(['male', 'female', 'other'], $member['gender'] ?? '') ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label for="weight_kg">Weight (kg) *</label><input type="number" id="weight_kg" name="weight_kg" step="0.1" min="20" max="400" value="<?= e($member['current_weight_kg']) ?>" required></div>
            <div class="form-group"><label for="height_cm">Height (cm) *</label><input type="number" id="height_cm" name="height_cm" step="0.1" min="100" max="260" value="<?= e($member['height_cm']) ?>" required></div>
        </div>
        <div class="live-bmi" id="liveBmi"><span>Live BMI</span><strong>—</strong><em></em></div>
        <div class="form-group"><label for="fitness_goal">Fitness goal *</label><select id="fitness_goal" name="fitness_goal" required><?= options(FITNESS_GOALS, $member['fitness_goal']) ?></select></div>
        <div class="form-row">
            <div class="form-group"><label for="activity_level">Activity level *</label><select id="activity_level" name="activity_level"><?= options(ACTIVITY_LEVELS, $member['activity_level']) ?></select></div>
            <div class="form-group"><label for="experience_level">Training experience *</label><select id="experience_level" name="experience_level"><?= options(EXPERIENCE_LEVELS, $member['experience_level']) ?></select></div>
        </div>
        <div class="form-group"><label for="dietary_preference">Dietary preference</label><select id="dietary_preference" name="dietary_preference"><?= options(DIET_PREFERENCES, $member['dietary_preference']) ?></select></div>
        <div class="form-group"><label for="dietary_restrictions">Dietary restrictions / allergies</label><input type="text" id="dietary_restrictions" name="dietary_restrictions" maxlength="255" value="<?= e($member['dietary_restrictions']) ?>" placeholder="e.g. lactose intolerant, nut allergy, gluten free"></div>
        <div class="form-error" id="aiError" hidden></div>
        <button type="submit" class="btn btn-primary btn-block btn-glow" id="aiSubmit"><i class="fa-solid fa-wand-magic-sparkles"></i> Generate my plan</button>
        <p class="disclaimer"><i class="fa-solid fa-shield-heart"></i> Your profile is updated with these values. AI advice is educational, not medical.</p>
    </form>

    <!-- ================= RESULTS (filled by ai-assistant.js) ================= -->
    <div class="ai-results" id="aiResults">
        <div class="ai-loading glass" id="aiLoading" hidden>
            <div class="dna"><span></span><span></span><span></span><span></span><span></span><span></span></div>
            <h3>Analysing your profile…</h3>
            <p class="muted" id="aiLoadingStep">Calculating BMI and energy needs</p>
        </div>
        <div class="ai-empty glass" id="aiEmpty">
            <i class="fa-solid fa-robot"></i>
            <h3>No plan yet</h3>
            <p class="muted">Fill in the form and press <strong>Generate my plan</strong>.</p>
        </div>
        <div id="aiOutput" hidden></div>
    </div>
</div>

<div class="dash-grid mt-3">
    <?php if ($template): ?>
    <section class="panel glass span-2 reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-bowl-food"></i> Gym nutrition template: <?= e($template['plan_name']) ?></h3><?= badge('approved') ?></div>
        <p class="muted"><?= e($template['description']) ?></p>
        <div class="macro-pills">
            <span><strong><?= (int)$template['daily_calories'] ?></strong> kcal</span>
            <span><strong><?= (int)$template['protein_g'] ?>g</strong> protein</span>
            <span><strong><?= (int)$template['carbs_g'] ?>g</strong> carbs</span>
            <span><strong><?= (int)$template['fats_g'] ?>g</strong> fats</span>
        </div>
        <ul class="meal-list">
            <?php foreach (array_filter(explode("\n", (string)$template['sample_meals'])) as $meal):
                [$name, $foods] = array_pad(explode(':', $meal, 2), 2, ''); ?>
                <li><strong><?= e($name) ?></strong><span><?= e(trim($foods)) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <small class="muted">Reference template for a typical member; your AI plan above is calculated for your own body.</small>
    </section>
    <?php endif; ?>

    <section class="panel glass reveal">
        <div class="panel-head"><h3><i class="fa-solid fa-clock-rotate-left"></i> Recommendation history</h3></div>
        <ul class="mini-list">
            <?php foreach ($history as $h): ?>
                <li><span><?= nice_date($h['created_at'], 'M d, H:i') ?> · <?= e($h['weight_kg']) ?> kg · BMI <?= e($h['bmi']) ?></span><small><?= (int)$h['daily_calories'] ?> kcal <?= badge($h['source']) ?></small></li>
            <?php endforeach; ?>
            <?php if (!$history): ?><li><span class="muted">No history yet.</span></li><?php endif; ?>
        </ul>
    </section>
</div>
<?php include __DIR__ . '/footer.php'; ?>
