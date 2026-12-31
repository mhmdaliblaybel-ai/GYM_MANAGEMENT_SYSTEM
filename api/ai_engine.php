<?php
/**
 * api/ai_engine.php
 * The "brain" of the Smart Fitness Assistant.
 *
 *  1. calculate_fitness_metrics()  -> exact maths (BMI, BMR, TDEE, calories, macros)
 *  2. get_weight_trend()           -> analyses the member's progress records
 *  3. ask_ai_for_plan()            -> sends the profile to the Claude API (server side only)
 *  4. build_fallback_plan()        -> rule-based plan used when no API key / API error
 *
 * The numbers are always calculated in PHP so they are reliable and explainable;
 * the AI model then writes the personalised analysis, meals and weekly schedule.
 */

const ACTIVITY_FACTORS = ['sedentary' => 1.2, 'light' => 1.375, 'moderate' => 1.55, 'active' => 1.725, 'very_active' => 1.9];
const PROTEIN_PER_KG   = ['muscle_building' => 2.0, 'fat_loss' => 2.2, 'weight_loss' => 1.8, 'body_fitness' => 1.6, 'general_health' => 1.2];
const WEEK_DAYS        = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

/* =====================================================================
 * 1. METRICS
 * ===================================================================*/
function calculate_fitness_metrics(array $p): array
{
    $weight = (float)$p['weight_kg'];
    $height = (float)$p['height_cm'];
    $age    = (int)$p['age'];

    $bmi      = calculate_bmi($weight, $height);
    $category = bmi_category($bmi);

    // Mifflin-St Jeor equation (most accurate common BMR formula)
    $genderConstant = ['male' => 5, 'female' => -161][$p['gender']] ?? -78; // unknown -> average
    $bmr  = 10 * $weight + 6.25 * $height - 5 * $age + $genderConstant;
    $tdee = $bmr * (ACTIVITY_FACTORS[$p['activity_level']] ?? 1.55);

    // Calorie target depending on the goal
    switch ($p['fitness_goal']) {
        case 'weight_loss':     $target = $tdee - 500;  $goalNote = '≈500 kcal daily deficit (≈0.5 kg loss per week)'; break;
        case 'fat_loss':        $target = $tdee * 0.80; $goalNote = '20% deficit with very high protein to keep muscle'; break;
        case 'muscle_building': $target = $tdee + 300;  $goalNote = 'small surplus of ≈300 kcal for lean muscle gain'; break;
        default:                $target = $tdee;        $goalNote = 'maintenance calories for performance and health';
    }
    $minimum = ($p['gender'] === 'female') ? 1200 : 1500;   // safety floor
    $target  = max($minimum, $target);
    $calories = (int)(round($target / 10) * 10);

    // Protein: g per kg; for BMI >= 30 use the weight at BMI 25 (avoids unrealistic values)
    $proteinWeight = $bmi >= 30 ? 25 * pow($height / 100, 2) : $weight;
    $protein = (int)round($proteinWeight * (PROTEIN_PER_KG[$p['fitness_goal']] ?? 1.6));

    // Fats 25-30 % of calories, carbs = the rest. Keto: low carb / high fat.
    if (($p['dietary_preference'] ?? '') === 'keto') {
        $carbs = 40;
        $fats  = (int)round(($calories - $protein * 4 - $carbs * 4) / 9);
    } else {
        $fatShare = in_array($p['fitness_goal'], ['fat_loss', 'weight_loss'], true) ? 0.28 : 0.25;
        $fats  = (int)round($calories * $fatShare / 9);
        $carbs = (int)max(50, round(($calories - $protein * 4 - $fats * 9) / 4));
    }

    // Training frequency from experience + goal
    $days = ['beginner' => 3, 'intermediate' => 4, 'advanced' => 5][$p['experience_level']] ?? 3;
    if ($p['fitness_goal'] === 'general_health') {
        $days = min($days, 4);
    }

    return [
        'bmi'            => $bmi,
        'bmi_category'   => $category,
        'bmr'            => (int)round($bmr),
        'tdee'           => (int)round($tdee),
        'daily_calories' => $calories,
        'protein_g'      => $protein,
        'carbs_g'        => $carbs,
        'fats_g'         => max(30, $fats),
        'water_liters'   => round(max(2, $weight * 0.035), 1),
        'training_days'  => $days,
        'calorie_note'   => $goalNote,
        'healthy_weight_range' => [
            round(18.5 * pow($height / 100, 2), 1),
            round(24.9 * pow($height / 100, 2), 1),
        ],
    ];
}

/** Plain-language explanation of the BMI result. */
function explain_bmi(float $bmi, string $category, array $range): string
{
    $text = "Your BMI is $bmi, which is in the \"$category\" range (healthy range 18.5–24.9). ";
    $text .= "For your height, a BMI-healthy weight is roughly {$range[0]}–{$range[1]} kg. ";
    switch ($category) {
        case 'Underweight':
            return $text . 'Focus on a moderate calorie surplus, enough protein and strength training to build healthy mass.';
        case 'Normal weight':
            return $text . 'You are in a healthy range – the focus is on performance, body composition and consistency.';
        case 'Overweight':
            return $text . 'A gradual calorie deficit combined with strength training will improve body composition. Note: BMI does not distinguish muscle from fat, so muscular people can score higher.';
        default:
            return $text . 'Reducing body weight gradually will lower health risks. Start with low-impact training and consider checking in with a doctor before intense exercise.';
    }
}

/* =====================================================================
 * 2. WEIGHT TREND (from progress_records)
 * ===================================================================*/
function get_weight_trend(PDO $pdo, int $memberId): array
{
    $stmt = $pdo->prepare('SELECT record_date, weight_kg FROM progress_records WHERE member_id = ? ORDER BY record_date');
    $stmt->execute([$memberId]);
    $rows = $stmt->fetchAll();

    if (count($rows) < 2) {
        return ['records' => count($rows), 'summary' => 'Not enough weight records yet to analyse a trend.', 'history' => $rows];
    }
    $first = $rows[0];
    $last  = end($rows);
    $change = round($last['weight_kg'] - $first['weight_kg'], 1);
    $weeks  = max(1, (strtotime($last['record_date']) - strtotime($first['record_date'])) / (7 * 86400));
    $perWeek = round($change / $weeks, 2);

    return [
        'records'        => count($rows),
        'start_weight'   => (float)$first['weight_kg'],
        'latest_weight'  => (float)$last['weight_kg'],
        'total_change'   => $change,
        'weekly_change'  => $perWeek,
        'period_weeks'   => round($weeks, 1),
        'summary'        => sprintf('%s%.1f kg over %.1f weeks (%s%.2f kg/week), from %.1f kg to %.1f kg.',
            $change >= 0 ? '+' : '', $change, $weeks, $perWeek >= 0 ? '+' : '', $perWeek, $first['weight_kg'], $last['weight_kg']),
        'history'        => array_slice($rows, -8),
    ];
}

/** Feedback about the trend compared with the goal (used by the fallback plan). */
function trend_feedback(array $trend, string $goal): string
{
    if (!isset($trend['weekly_change'])) {
        return 'Log your weight every week on the Progress page so the assistant can track your results and adapt your plan.';
    }
    $w = $trend['weekly_change'];
    $losing = in_array($goal, ['weight_loss', 'fat_loss'], true);
    if ($losing) {
        if ($w <= -1.0) return "You are losing {$w} kg/week – faster than recommended. Add ~150 kcal to protect muscle and energy.";
        if ($w < -0.2)  return "Excellent: {$w} kg/week is a healthy, sustainable rate of loss. Keep going!";
        return "Your weight is stable ({$w} kg/week). Reduce calories by ~150 kcal or add 2 cardio sessions to restart progress.";
    }
    if ($goal === 'muscle_building') {
        if ($w > 0.5)  return "You gain {$w} kg/week – a bit fast; part may be fat. Reduce the surplus by ~150 kcal.";
        if ($w >= 0.1) return "Great: +{$w} kg/week is ideal for lean muscle gain.";
        return "Weight is not increasing ({$w} kg/week). Add ~200 kcal per day, mainly from carbohydrates.";
    }
    return abs($w) < 0.3 ? "Your weight is stable ({$w} kg/week), which fits your goal." : "Your weight changes by {$w} kg/week; adjust calories slightly if this is not intended.";
}

/* =====================================================================
 * 3. AI REQUEST (Anthropic Claude Messages API via cURL)
 * ===================================================================*/

/**
 * Returns ['plan' => array] on success or ['error' => string] on failure.
 * The API key never leaves the server.
 */
function ask_ai_for_plan(array $profile, array $metrics, array $trend): array
{
    if (AI_API_KEY === '') {
        return ['error' => 'No AI API key configured'];
    }
    if (!function_exists('curl_init')) {
        return ['error' => 'PHP cURL extension is not enabled'];
    }

    $system = <<<TXT
You are the Smart Fitness Assistant of a premium gym. You give practical, personalised, encouraging
fitness and nutrition guidance. You are NOT a doctor: never diagnose, and recommend a medical check-up
when the data suggests a risk (BMI >= 35 or < 17, age > 60 with no training experience, etc.).
Respect every dietary preference and restriction strictly (allergies, intolerances, vegan, halal...).
Use the calorie and macro targets you are given exactly - they were calculated by the gym's system.
Reply with ONE valid JSON object only. No markdown, no code fences, no text before or after it.
TXT;

    $schema = <<<JSON
{
  "summary": "2-3 sentence personalised overview",
  "bmi_explanation": "plain-language explanation of the BMI for this person",
  "analysis": ["3-5 short observations about this profile"],
  "nutrition": {
    "strategy": "1-2 sentences",
    "meals": [{"name": "Breakfast", "foods": "specific foods and portions", "calories": 600}],
    "tips": ["3-5 tips"],
    "foods_to_limit": ["2-4 items"]
  },
  "training": {
    "days_per_week": 4,
    "session_minutes": 60,
    "frequency_note": "why this frequency",
    "weekly_schedule": [
      {"day": "Monday", "type": "training", "focus": "Upper body strength",
       "exercises": [{"name": "Bench Press", "sets": 4, "reps": "8-10", "rest": "90 s"}]}
    ],
    "recovery": ["2-4 recovery recommendations"]
  },
  "goal_tips": ["3-5 goal-specific recommendations"],
  "progress_feedback": "comment on the weight trend and what to adjust"
}
JSON;

    $userMessage = "Create a personalised plan for this gym member.\n\n"
        . "PROFILE\n" . json_encode($profile, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n"
        . "CALCULATED TARGETS (use exactly)\n" . json_encode($metrics, JSON_PRETTY_PRINT) . "\n\n"
        . "WEIGHT HISTORY\n" . json_encode($trend, JSON_PRETTY_PRINT) . "\n\n"
        . "Rules: weekly_schedule must contain all 7 days (Monday to Sunday); type is \"training\", \"cardio\" or \"rest\"; "
        . "exactly {$metrics['training_days']} days are \"training\"; rest days have an empty exercises array; "
        . "4-6 exercises per training day adapted to the experience level; 4-5 meals whose calories add up to about "
        . "{$metrics['daily_calories']} kcal.\n\nReturn JSON with exactly this shape:\n" . $schema;

    $body = [
        'model'         => AI_MODEL,
        'max_tokens'    => 8000,
        'system'        => $system,
        'messages'      => [['role' => 'user', 'content' => $userMessage]],
        'output_config' => ['effort' => 'low'],   // fast response, enough for this task
        'fallbacks'     => 'default',             // server-side fallback model if a request is declined
    ];

    $response = send_claude_request($body, ['anthropic-beta: server-side-fallback-2026-07-01']);
    // If the account does not support the fallback beta, retry once without it
    if (isset($response['http']) && $response['http'] === 400) {
        unset($body['fallbacks']);
        $response = send_claude_request($body, []);
    }
    if (isset($response['error'])) {
        return $response;
    }

    $data = $response['data'];
    if (($data['stop_reason'] ?? '') === 'refusal') {
        return ['error' => 'The AI declined this request'];
    }

    // Join all text blocks (thinking blocks are ignored)
    $text = '';
    foreach ($data['content'] ?? [] as $block) {
        if (($block['type'] ?? '') === 'text') {
            $text .= $block['text'];
        }
    }

    // Extract the JSON object even if the model added extra characters
    $start = strpos($text, '{');
    $end   = strrpos($text, '}');
    $plan  = ($start !== false && $end !== false) ? json_decode(substr($text, $start, $end - $start + 1), true) : null;

    if (!is_array($plan) || empty($plan['training']['weekly_schedule']) || empty($plan['nutrition'])) {
        return ['error' => 'The AI response could not be read'];
    }
    return ['plan' => $plan, 'model' => $data['model'] ?? AI_MODEL];
}

/** Low-level HTTP call. Returns ['data'=>array] or ['error'=>string,'http'=>int]. */
function send_claude_request(array $body, array $extraHeaders): array
{
    $ch = curl_init(AI_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => AI_TIMEOUT_SECONDS,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER     => array_merge([
            'Content-Type: application/json',
            'x-api-key: ' . AI_API_KEY,
            'anthropic-version: 2026-10-21',
        ], $extraHeaders),
        CURLOPT_POSTFIELDS     => json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $raw    = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['error' => 'Connection to the AI service failed: ' . $curlError, 'http' => 0];
    }
    $data = json_decode($raw, true);
    if ($status !== 200 || !is_array($data)) {
        $msg = $data['error']['message'] ?? ('HTTP ' . $status);
        return ['error' => 'AI service error: ' . $msg, 'http' => $status];
    }
    return ['data' => $data];
}

/* =====================================================================
 * 4. FALLBACK RULE-BASED PLAN (works offline, clearly labelled)
 * ===================================================================*/
function build_fallback_plan(PDO $pdo, array $p, array $m, array $trend): array
{
    $goal = $p['fitness_goal'];
    $restrictions = strtolower((string)$p['dietary_restrictions']);

    return [
        'summary' => sprintf(
            'As a %d-year-old %s with a goal of %s, you need about %d kcal per day (%s). Train %d days per week and track your weight weekly.',
            $p['age'], $p['experience_level'] . ' trainee', strtolower(label($goal)), $m['daily_calories'], $m['calorie_note'], $m['training_days']
        ),
        'bmi_explanation' => explain_bmi($m['bmi'], $m['bmi_category'], $m['healthy_weight_range']),
        'analysis' => array_values(array_filter([
            "Basal metabolic rate (BMR): {$m['bmr']} kcal – energy your body uses at rest.",
            "Total daily energy expenditure (TDEE): {$m['tdee']} kcal with a " . label($p['activity_level']) . ' activity level.',
            "Protein target {$m['protein_g']} g/day supports " . ($goal === 'muscle_building' ? 'muscle growth.' : 'muscle retention and satiety.'),
            $m['bmi'] >= 30 ? 'Start with low-impact cardio (bike, rower, incline walk) to protect your joints.' : null,
            $p['age'] >= 50 ? 'Include balance and mobility work, and warm up longer before heavy sets.' : null,
            $p['experience_level'] === 'beginner' ? 'Focus on learning technique with moderate weights for the first 4–6 weeks.' : null,
        ])),
        'nutrition' => [
            'strategy'       => 'Eat mostly whole foods, spread protein over every meal and keep carbohydrates around your training sessions.',
            'meals'          => fallback_meals($p['dietary_preference'], $restrictions, $m['daily_calories']),
            'tips'           => [
                "Drink about {$m['water_liters']} L of water per day.",
                'Include a protein source (≈' . (int)round($m['protein_g'] / 4) . ' g) in every main meal.',
                'Fill half of your plate with vegetables for fibre and micronutrients.',
                'Sleep 7–9 hours – recovery and appetite control depend on it.',
            ],
            'foods_to_limit' => ['Sugary drinks and juices', 'Deep-fried foods', 'Ultra-processed snacks', 'Alcohol'],
        ],
        'training' => [
            'days_per_week'   => $m['training_days'],
            'session_minutes' => $p['experience_level'] === 'beginner' ? 45 : 60,
            'frequency_note'  => "{$m['training_days']} sessions per week fit a " . $p['experience_level'] . ' level and leave enough time for recovery.',
            'weekly_schedule' => fallback_schedule($pdo, $m['training_days'], $goal, $p['experience_level']),
            'recovery'        => [
                'Keep at least one full rest day per week.',
                'Light walking or stretching on rest days improves recovery.',
                'Avoid training the same muscle group hard on consecutive days.',
                'If you feel joint pain (not muscle soreness), stop and consult a coach.',
            ],
        ],
        'goal_tips' => goal_tips($goal),
        'progress_feedback' => trend_feedback($trend, $goal),
    ];
}

/** Builds 4 meals adapted to the diet and restrictions, scaled to the calorie target. */
function fallback_meals(string $diet, string $restrictions, int $calories): array
{
    $protein = ['Grilled chicken breast', 'Lean beef', 'Salmon fillet', 'Eggs', 'Greek yogurt'];
    if (in_array($diet, ['vegetarian'], true))  $protein = ['Eggs', 'Greek yogurt', 'Lentils', 'Chickpeas', 'Cottage cheese'];
    if (in_array($diet, ['vegan'], true))       $protein = ['Tofu', 'Tempeh', 'Lentils', 'Chickpeas', 'Soy yogurt'];
    if ($diet === 'pescatarian')                $protein = ['Salmon fillet', 'Tuna', 'Shrimp', 'Eggs', 'Greek yogurt'];

    $dairyFree = str_contains($restrictions, 'lactose') || str_contains($restrictions, 'dairy') || $diet === 'vegan';
    $nutFree   = str_contains($restrictions, 'nut');
    $glutenFree = str_contains($restrictions, 'gluten') || str_contains($restrictions, 'celiac');
    $keto      = $diet === 'keto';

    $grain = $glutenFree ? 'gluten-free oats' : 'oats';
    $bread = $glutenFree ? 'rice cakes' : 'whole-grain bread';
    $yog   = $dairyFree ? 'soy yogurt' : 'Greek yogurt';
    $nuts  = $nutFree ? 'pumpkin seeds' : 'almonds';
    $starch = $keto ? 'extra avocado and olive oil' : 'brown rice or sweet potato';

    $split = ['Breakfast' => 0.25, 'Lunch' => 0.35, 'Snack' => 0.15, 'Dinner' => 0.25];
    $foods = [
        'Breakfast' => $keto ? "{$protein[3]} omelette with spinach, cheese and avocado" : ucfirst($grain) . " with $yog, berries and a spoon of " . ($nutFree ? 'seed butter' : 'peanut butter'),
        'Lunch'     => "{$protein[0]} with $starch and a large mixed salad",
        'Snack'     => $keto ? "A handful of $nuts and celery sticks" : "$yog or fruit with a handful of $nuts",
        'Dinner'    => "{$protein[2]} with roasted vegetables" . ($keto ? ' cooked in olive oil' : " and $bread"),
    ];

    $meals = [];
    foreach ($split as $name => $share) {
        $meals[] = ['name' => $name, 'foods' => ucfirst(str_replace('Eggs omelette', 'Egg omelette', $foods[$name])), 'calories' => (int)round($calories * $share / 10) * 10];
    }
    return $meals;
}

/** Builds a 7-day schedule using exercises from the database. */
function fallback_schedule(PDO $pdo, int $days, string $goal, string $level): array
{
    $levels = ['beginner' => ['beginner'], 'intermediate' => ['beginner', 'intermediate'], 'advanced' => ['beginner', 'intermediate', 'advanced']][$level];
    $in = implode(',', array_fill(0, count($levels), '?'));
    $stmt = $pdo->prepare("SELECT exercise_name, muscle_group FROM exercises WHERE difficulty IN ($in) ORDER BY exercise_id");
    $stmt->execute($levels);
    $byGroup = [];
    foreach ($stmt->fetchAll() as $ex) {
        $byGroup[$ex['muscle_group']][] = $ex['exercise_name'];
    }

    $reps = in_array($goal, ['fat_loss', 'weight_loss'], true) ? '12-15' : ($goal === 'muscle_building' ? '8-12' : '10-12');
    $sets = $level === 'beginner' ? 3 : 4;
    $pick = function (array $groups) use ($byGroup, $sets, $reps): array {
        $list = [];
        foreach ($groups as $g) {
            foreach (array_slice($byGroup[$g] ?? [], 0, 2) as $name) {
                $isTimed = in_array($g, ['cardio', 'core'], true);
                $list[] = ['name' => $name, 'sets' => $isTimed ? 3 : $sets, 'reps' => $isTimed ? '30-45 s' : $reps, 'rest' => $isTimed ? '30 s' : '75 s'];
            }
        }
        return array_slice($list, 0, 6);
    };

    $sessions = [
        'full_a' => ['Full body A', ['legs', 'chest', 'back', 'core']],
        'full_b' => ['Full body B', ['back', 'legs', 'shoulders', 'arms']],
        'upper'  => ['Upper body', ['chest', 'back', 'shoulders', 'arms']],
        'lower'  => ['Lower body & core', ['legs', 'core']],
        'push'   => ['Push (chest, shoulders, triceps)', ['chest', 'shoulders', 'arms']],
        'pull'   => ['Pull (back, biceps)', ['back', 'arms', 'core']],
        'cond'   => ['Metabolic conditioning', ['full_body', 'cardio', 'core']],
    ];
    $patterns = [
        3 => ['full_a', 'rest', 'full_b', 'rest', 'full_a', 'cardio', 'rest'],
        4 => ['upper', 'lower', 'rest', 'upper', 'lower', 'cardio', 'rest'],
        5 => ['push', 'pull', 'lower', 'rest', 'upper', 'cond', 'rest'],
    ];
    $pattern = $patterns[$days] ?? $patterns[3];

    $schedule = [];
    foreach ($pattern as $i => $key) {
        if ($key === 'rest') {
            $schedule[] = ['day' => WEEK_DAYS[$i], 'type' => 'rest', 'focus' => 'Rest & recovery (light walk, stretching)', 'exercises' => []];
        } elseif ($key === 'cardio') {
            $schedule[] = ['day' => WEEK_DAYS[$i], 'type' => 'cardio', 'focus' => in_array($goal, ['fat_loss', 'weight_loss'], true) ? 'Cardio intervals (fat burning)' : 'Active recovery cardio',
                'exercises' => $pick(['cardio', 'core'])];
        } else {
            $schedule[] = ['day' => WEEK_DAYS[$i], 'type' => 'training', 'focus' => $sessions[$key][0], 'exercises' => $pick($sessions[$key][1])];
        }
    }
    return $schedule;
}

function goal_tips(string $goal): array
{
    $tips = [
        'weight_loss'     => ['Aim for 8,000–10,000 steps per day.', 'Lose 0.5–1 % of body weight per week, not faster.', 'Prioritise protein and vegetables to stay full.', 'Weigh yourself at the same time each week.'],
        'fat_loss'        => ['Keep lifting heavy to preserve muscle while dieting.', 'Combine 2–3 HIIT or cardio sessions with strength work.', 'Track your waist measurement – it shows fat loss better than the scale.', 'Plan one higher-carb day per week around a hard session.'],
        'muscle_building' => ['Apply progressive overload: add weight or reps every week.', 'Train each muscle group twice per week.', 'Eat protein within 2 hours after training.', 'Sleep 8 hours – most growth happens during recovery.'],
        'body_fitness'    => ['Mix strength, power and conditioning each week.', 'Add mobility work 10 minutes per day.', 'Test your fitness monthly (push-ups, 1 km row) to see progress.', 'Keep carbohydrates high on hard training days.'],
        'general_health'  => ['Stay active every day, even 30 minutes of walking counts.', 'Strength train at least twice per week for bone and joint health.', 'Limit processed food and added sugar.', 'Manage stress with sleep, breathing and time outdoors.'],
    ];
    return $tips[$goal] ?? $tips['general_health'];
}

/** Standard health disclaimer shown with every recommendation. */
function ai_disclaimer(): string
{
    return 'These recommendations are for general fitness education only and are not a medical diagnosis or treatment. '
         . 'Consult a doctor or registered dietitian before starting a new diet or exercise program, especially if you have a medical condition, are pregnant, or take medication.';
}
