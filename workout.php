<?php
/**
 * workout.php - AI weekly schedule + gym workout programs + exercise library
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];

// Latest AI weekly schedule
$stmt = $pdo->prepare('SELECT recommendation_json, source, created_at FROM ai_recommendations WHERE member_id = ? ORDER BY created_at DESC, recommendation_id DESC LIMIT 1');
$stmt->execute([$memberId]);
$latest   = $stmt->fetch();
$training = $latest ? (json_decode($latest['recommendation_json'], true)['training'] ?? null) : null;

// Gym programs: recommended (same goal) first
$stmt = $pdo->prepare(
    'SELECT w.*, c.full_name AS coach_name FROM workouts w LEFT JOIN coaches c ON c.coach_id = w.coach_id
     ORDER BY (w.fitness_goal = ?) DESC, w.workout_id'
);
$stmt->execute([$member['fitness_goal']]);
$workouts = $stmt->fetchAll();

// Selected program details (M:N workout_exercises)
$selectedId = (int)($_GET['program'] ?? ($workouts[0]['workout_id'] ?? 0));
$stmt = $pdo->prepare(
    'SELECT we.*, e.exercise_name, e.muscle_group, e.equipment, e.instructions
     FROM workout_exercises we JOIN exercises e ON e.exercise_id = we.exercise_id
     WHERE we.workout_id = ? ORDER BY we.day_number, e.muscle_group'
);
$stmt->execute([$selectedId]);
$programDays = [];
foreach ($stmt->fetchAll() as $row) {
    $programDays[$row['day_number']][] = $row;
}
$selected = null;
foreach ($workouts as $w) {
    if ((int)$w['workout_id'] === $selectedId) $selected = $w;
}

// Exercise library with optional muscle group filter
$group = allowed($_GET['group'] ?? '', ['chest', 'back', 'legs', 'shoulders', 'arms', 'core', 'full_body', 'cardio'], '');
if ($group) {
    $stmt = $pdo->prepare('SELECT * FROM exercises WHERE muscle_group = ? ORDER BY exercise_name');
    $stmt->execute([$group]);
} else {
    $stmt = $pdo->query('SELECT * FROM exercises ORDER BY muscle_group, exercise_name');
}
$exercises = $stmt->fetchAll();

$layout = 'app';
$pageTitle = 'Workout Programs';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<!-- ================= AI WEEKLY SCHEDULE ================= -->
<section class="panel glass reveal">
    <div class="panel-head">
        <h3><i class="fa-solid fa-calendar-week"></i> My AI weekly schedule</h3>
        <?php if ($latest): ?><span><?= badge($latest['source']) ?> <small class="muted"><?= nice_date($latest['created_at']) ?></small></span><?php endif; ?>
    </div>
    <?php if ($training): ?>
        <p class="muted"><?= (int)($training['days_per_week'] ?? 0) ?> training days · <?= (int)($training['session_minutes'] ?? 60) ?> min per session — <?= e($training['frequency_note'] ?? '') ?></p>
        <div class="week-grid">
            <?php foreach ($training['weekly_schedule'] ?? [] as $day):
                $isToday = strcasecmp($day['day'] ?? '', date('l')) === 0; ?>
            <article class="day-card type-<?= e($day['type'] ?? 'training') ?> <?= $isToday ? 'is-today' : '' ?>">
                <header><strong><?= e($day['day'] ?? '') ?></strong><?= $isToday ? '<span class="today-tag">Today</span>' : '' ?></header>
                <p class="day-focus"><?= e($day['focus'] ?? '') ?></p>
                <?php if (!empty($day['exercises'])): ?>
                <ul>
                    <?php foreach ($day['exercises'] as $ex): ?>
                        <li><span><?= e($ex['name'] ?? '') ?></span><small><?= e(($ex['sets'] ?? '') . '×' . ($ex['reps'] ?? '')) ?></small></li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="rest-icon"><i class="fa-solid fa-bed"></i></p><?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($training['recovery'])): ?>
            <h4 class="mt-2"><i class="fa-solid fa-spa"></i> Recovery recommendations</h4>
            <ul class="check-list"><?php foreach ($training['recovery'] as $tip): ?><li><i class="fa-solid fa-check"></i> <?= e($tip) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
    <?php else: ?>
        <p class="empty">You don't have an AI schedule yet. <a href="nutrition.php">Generate it with the AI assistant</a>.</p>
    <?php endif; ?>
</section>

<!-- ================= GYM PROGRAMS ================= -->
<section class="panel glass mt-3 reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-dumbbell"></i> Gym programs</h3></div>
    <div class="program-tabs">
        <?php foreach ($workouts as $w): ?>
            <a href="workout.php?program=<?= (int)$w['workout_id'] ?>#program" class="program-tab <?= (int)$w['workout_id'] === $selectedId ? 'active' : '' ?>">
                <?= e($w['workout_name']) ?>
                <?php if ($w['fitness_goal'] === $member['fitness_goal']): ?><span class="badge badge-gold">For you</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($selected): ?>
    <div id="program">
        <p class="muted"><?= e($selected['description']) ?> — <?= e(label($selected['level'])) ?> · <?= (int)$selected['days_per_week'] ?> days/week · <?= (int)$selected['duration_weeks'] ?> weeks<?= $selected['coach_name'] ? ' · by ' . e($selected['coach_name']) : '' ?></p>
        <div class="program-days">
            <?php foreach ($programDays as $dayNo => $rows): ?>
            <div class="program-day">
                <h4>Day <?= (int)$dayNo ?></h4>
                <div class="table-wrap">
                    <table class="table compact">
                        <thead><tr><th>Exercise</th><th>Muscle</th><th>Sets</th><th>Reps</th><th>Rest</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr><td title="<?= e($r['instructions']) ?>"><?= e($r['exercise_name']) ?></td><td><?= e(label($r['muscle_group'])) ?></td><td><?= (int)$r['sets'] ?></td><td><?= e($r['reps']) ?></td><td><?= (int)$r['rest_seconds'] ?>s</td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>

<!-- ================= EXERCISE LIBRARY ================= -->
<section class="panel glass mt-3 reveal" id="library">
    <div class="panel-head"><h3><i class="fa-solid fa-book-open"></i> Exercise library</h3>
        <input type="search" class="table-search" data-target="#exerciseGrid" placeholder="Search exercises..."></div>
    <div class="filter-chips">
        <a href="workout.php#library" class="chip <?= $group === '' ? 'active' : '' ?>">All</a>
        <?php foreach (['chest', 'back', 'legs', 'shoulders', 'arms', 'core', 'full_body', 'cardio'] as $g): ?>
            <a href="workout.php?group=<?= $g ?>#library" class="chip <?= $group === $g ? 'active' : '' ?>"><?= e(label($g)) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="exercise-grid" id="exerciseGrid">
        <?php foreach ($exercises as $ex): ?>
        <article class="exercise-card searchable">
            <img src="assets/images/exercises/<?= e($ex['muscle_group']) ?>.svg" alt="" loading="lazy">
            <div>
                <h4><?= e($ex['exercise_name']) ?></h4>
                <p class="muted small"><?= e(label($ex['muscle_group'])) ?> · <?= e($ex['equipment']) ?> · <?= e(label($ex['difficulty'])) ?></p>
                <p class="small"><?= e($ex['instructions']) ?></p>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
