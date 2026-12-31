<?php
/**
 * api/ai_recommendations.php
 * JSON endpoint used by assets/js/ai-assistant.js
 *
 *   GET  ?action=latest   -> latest saved recommendation of the logged-in member
 *   POST (JSON body)      -> validate input, update profile, generate & save a new plan
 *
 * The AI API key is only used here, on the server. The browser never sees it.
 */
require_once __DIR__ . '/../session.php';
require_once __DIR__ . '/ai_engine.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/** Send a JSON response and stop. */
function json_out(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Access control: members only ----------
if (!is_logged_in() || is_admin()) {
    json_out(['success' => false, 'error' => 'Please log in as a member to use the AI assistant.'], 401);
}
$member = get_member_by_user(current_user_id());
if (!$member) {
    json_out(['success' => false, 'error' => 'Member profile not found.'], 404);
}
$memberId = (int)$member['member_id'];

/** Formats a stored DB row into the response structure used by the front-end. */
function format_recommendation(array $row): array
{
    return [
        'id'         => (int)$row['recommendation_id'],
        'source'     => $row['source'],
        'model'      => $row['model_used'],
        'created_at' => nice_date($row['created_at'], 'M d, Y H:i'),
        'metrics'    => [
            'bmi' => (float)$row['bmi'], 'bmi_category' => $row['bmi_category'],
            'daily_calories' => (int)$row['daily_calories'], 'protein_g' => (int)$row['protein_g'],
            'carbs_g' => (int)$row['carbs_g'], 'fats_g' => (int)$row['fats_g'],
        ],
        'plan'       => json_decode($row['recommendation_json'], true),
    ];
}

// =====================================================================
// GET : latest recommendation
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare('SELECT * FROM ai_recommendations WHERE member_id = ? ORDER BY created_at DESC, recommendation_id DESC LIMIT 1');
    $stmt->execute([$memberId]);
    $row = $stmt->fetch();
    json_out(['success' => true, 'recommendation' => $row ? format_recommendation($row) : null]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['success' => false, 'error' => 'Method not allowed'], 405);
}

// =====================================================================
// POST : generate a new recommendation
// =====================================================================
$input = json_decode(file_get_contents('php://input'), true) ?: [];

// CSRF check (token sent in the X-CSRF-Token header)
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!hash_equals(csrf_token(), (string)$token)) {
    json_out(['success' => false, 'error' => 'Security token expired. Please refresh the page.'], 419);
}

// ---------- Validation ----------
$profile = [
    'age'                  => (int)($input['age'] ?? 0),
    'gender'               => allowed((string)($input['gender'] ?? ''), GENDERS, 'prefer_not'),
    'weight_kg'            => round((float)($input['weight_kg'] ?? 0), 1),
    'height_cm'            => round((float)($input['height_cm'] ?? 0), 1),
    'fitness_goal'         => allowed((string)($input['fitness_goal'] ?? ''), FITNESS_GOALS, ''),
    'activity_level'       => allowed((string)($input['activity_level'] ?? ''), ACTIVITY_LEVELS, ''),
    'experience_level'     => allowed((string)($input['experience_level'] ?? ''), EXPERIENCE_LEVELS, ''),
    'dietary_preference'   => allowed((string)($input['dietary_preference'] ?? ''), DIET_PREFERENCES, 'no_preference'),
    'dietary_restrictions' => mb_substr(trim(strip_tags((string)($input['dietary_restrictions'] ?? ''))), 0, 255),
];

$errors = [];
if ($profile['age'] < 14 || $profile['age'] > 100)               $errors[] = 'Age must be between 14 and 100.';
if ($profile['weight_kg'] < 20 || $profile['weight_kg'] > 400)   $errors[] = 'Weight must be between 20 and 400 kg.';
if ($profile['height_cm'] < 100 || $profile['height_cm'] > 260)  $errors[] = 'Height must be between 100 and 260 cm.';
if ($profile['fitness_goal'] === '')                              $errors[] = 'Please choose a fitness goal.';
if ($profile['activity_level'] === '')                            $errors[] = 'Please choose an activity level.';
if ($profile['experience_level'] === '')                          $errors[] = 'Please choose your training experience.';
if ($errors) {
    json_out(['success' => false, 'error' => implode(' ', $errors)], 422);
}

// ---------- Keep the member profile up to date ----------
$pdo->prepare(
    'UPDATE members SET gender = ?, height_cm = ?, current_weight_kg = ?, fitness_goal = ?, activity_level = ?,
            experience_level = ?, dietary_preference = ?, dietary_restrictions = ? WHERE member_id = ?'
)->execute([
    $profile['gender'], $profile['height_cm'], $profile['weight_kg'], $profile['fitness_goal'], $profile['activity_level'],
    $profile['experience_level'], $profile['dietary_preference'], $profile['dietary_restrictions'] ?: null, $memberId,
]);

// Weight changed? -> log it as today's progress record (tracks weight changes automatically)
if ((float)$member['current_weight_kg'] !== $profile['weight_kg']) {
    $pdo->prepare(
        'INSERT INTO progress_records (member_id, record_date, weight_kg, notes) VALUES (?, CURDATE(), ?, ?)
         ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg)'
    )->execute([$memberId, $profile['weight_kg'], 'Updated from AI assistant']);
}

// ---------- Calculations + AI ----------
@set_time_limit(150);
$metrics = calculate_fitness_metrics($profile);
$trend   = get_weight_trend($pdo, $memberId);

$aiResult = ask_ai_for_plan($profile, $metrics, $trend);
if (isset($aiResult['plan'])) {
    $plan   = $aiResult['plan'];
    $source = 'ai';
    $model  = $aiResult['model'];
    $notice = null;
} else {
    $plan   = build_fallback_plan($pdo, $profile, $metrics, $trend);
    $source = 'fallback';
    $model  = 'rule-based engine';
    $notice = 'Smart fallback mode: ' . $aiResult['error'] . '. Recommendations were generated by the built-in rule-based engine.';
}

// Always attach the exact numbers, trend and disclaimer
$plan['metrics']    = $metrics;
$plan['trend']      = array_diff_key($trend, ['history' => 1]);
$plan['disclaimer'] = ai_disclaimer();
if (empty($plan['bmi_explanation'])) {
    $plan['bmi_explanation'] = explain_bmi($metrics['bmi'], $metrics['bmi_category'], $metrics['healthy_weight_range']);
}

// ---------- Save to the database ----------
$stmt = $pdo->prepare(
    'INSERT INTO ai_recommendations (member_id, age, gender, weight_kg, height_cm, fitness_goal, activity_level, experience_level,
        dietary_preference, dietary_restrictions, bmi, bmi_category, daily_calories, protein_g, carbs_g, fats_g,
        recommendation_json, source, model_used)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $memberId, $profile['age'], $profile['gender'], $profile['weight_kg'], $profile['height_cm'], $profile['fitness_goal'],
    $profile['activity_level'], $profile['experience_level'], $profile['dietary_preference'], $profile['dietary_restrictions'] ?: null,
    $metrics['bmi'], $metrics['bmi_category'], $metrics['daily_calories'], $metrics['protein_g'], $metrics['carbs_g'], $metrics['fats_g'],
    json_encode($plan, JSON_UNESCAPED_UNICODE), $source, $model,
]);

$row = $pdo->prepare('SELECT * FROM ai_recommendations WHERE recommendation_id = ?');
$row->execute([(int)$pdo->lastInsertId()]);

json_out(['success' => true, 'notice' => $notice, 'recommendation' => format_recommendation($row->fetch())]);
