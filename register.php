<?php
/**
 * register.php - New member registration
 * Creates: users row + members row (+ optional subscription & payment) in one transaction.
 */
require_once __DIR__ . '/session.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin.php' : 'dashboard.php');
}

$plans = $pdo->query('SELECT plan_id, plan_name, price, duration_months FROM membership_plans WHERE is_active = 1 ORDER BY price')->fetchAll();

$errors = [];
$data = [
    'full_name' => '', 'email' => '', 'phone' => '', 'date_of_birth' => '', 'gender' => '',
    'height_cm' => '', 'weight_kg' => '', 'fitness_goal' => 'general_health',
    'activity_level' => 'moderate', 'experience_level' => 'beginner',
    'plan_id' => (string)($_GET['plan'] ?? ''), 'payment_method' => 'cash',
];

if (is_post()) {
    verify_csrf();
    foreach ($data as $key => $default) {
        $data[$key] = post($key, $default);
    }
    $data['email'] = strtolower($data['email']);
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ---------- Validation ----------
    if (mb_strlen($data['full_name']) < 3 || mb_strlen($data['full_name']) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($data['phone'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $data['phone'])) {
        $errors[] = 'Phone number format is not valid.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if ($data['date_of_birth'] !== '') {
        $age = age_from_dob($data['date_of_birth']);
        if ($age === null || $age < 14 || $age > 100) {
            $errors[] = 'You must be between 14 and 100 years old.';
        }
    }
    if ($data['height_cm'] !== '' && ((float)$data['height_cm'] < 50 || (float)$data['height_cm'] > 260)) {
        $errors[] = 'Height must be between 50 and 260 cm.';
    }
    if ($data['weight_kg'] !== '' && ((float)$data['weight_kg'] < 20 || (float)$data['weight_kg'] > 400)) {
        $errors[] = 'Weight must be between 20 and 400 kg.';
    }
    $data['gender']           = allowed($data['gender'], GENDERS, '');
    $data['fitness_goal']     = allowed($data['fitness_goal'], FITNESS_GOALS, 'general_health');
    $data['activity_level']   = allowed($data['activity_level'], ACTIVITY_LEVELS, 'moderate');
    $data['experience_level'] = allowed($data['experience_level'], EXPERIENCE_LEVELS, 'beginner');
    $data['payment_method']   = allowed($data['payment_method'], PAYMENT_METHODS, 'cash');

    if (!$errors) {
        $check = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    // ---------- Save ----------
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$data['full_name'], $data['email'], password_hash($password, PASSWORD_DEFAULT), $data['phone'] ?: null, 'member']);
            $userId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO members (user_id, date_of_birth, gender, height_cm, current_weight_kg, fitness_goal, activity_level, experience_level, join_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE())'
            );
            $stmt->execute([
                $userId,
                $data['date_of_birth'] ?: null,
                $data['gender'] ?: null,
                $data['height_cm'] !== '' ? (float)$data['height_cm'] : null,
                $data['weight_kg'] !== '' ? (float)$data['weight_kg'] : null,
                $data['fitness_goal'], $data['activity_level'], $data['experience_level'],
            ]);
            $memberId = (int)$pdo->lastInsertId();

            // First progress record = starting weight
            if ($data['weight_kg'] !== '') {
                $pdo->prepare('INSERT INTO progress_records (member_id, record_date, weight_kg, notes) VALUES (?, CURDATE(), ?, ?)')
                    ->execute([$memberId, (float)$data['weight_kg'], 'Starting weight']);
            }
            $pdo->commit();

            // Optional plan purchase (separate transaction inside the helper)
            if ((int)$data['plan_id'] > 0) {
                create_subscription($memberId, (int)$data['plan_id'], $data['payment_method'],
                    in_array($data['payment_method'], ['cash', 'bank_transfer'], true) ? 'pending' : 'completed');
            }

            $user = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
            $user->execute([$userId]);
            login_user($user->fetch());
            set_flash('success', 'Welcome to ' . setting('gym_name') . '! Your account is ready. Generate your first AI plan below.');
            redirect('nutrition.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Registration failed. Please try again.' . (DEBUG_MODE ? ' (' . $ex->getMessage() . ')' : '');
        }
    }
}

$pageTitle = 'Join Now';
include __DIR__ . '/header.php';
?>
<section class="auth-section auth-wide">
    <div class="auth-card glass">
        <h1 class="auth-title">Create your account</h1>
        <p class="auth-subtitle">Join in one minute &mdash; your AI plan is generated right after.</p>

        <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div>
        <?php endif; ?>

        <form method="post" class="form validate-form" novalidate>
            <?= csrf_field() ?>
            <h3 class="form-section-title"><i class="fa-solid fa-user"></i> Account</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Full name *</label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($data['full_name']) ?>" required minlength="3" maxlength="100">
                </div>
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" value="<?= e($data['email']) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <div class="input-icon"><i class="fa-solid fa-lock"></i>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="8+ chars, letters & numbers">
                        <button type="button" class="toggle-password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                    </div>
                    <div class="password-meter"><span id="pwMeter"></span></div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required data-match="password">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($data['phone']) ?>" placeholder="+961 ...">
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" value="<?= e($data['date_of_birth']) ?>" max="<?= date('Y-m-d', strtotime('-14 years')) ?>">
                </div>
            </div>

            <h3 class="form-section-title"><i class="fa-solid fa-heart-pulse"></i> Fitness profile</h3>
            <div class="form-row three">
                <div class="form-group">
                    <label for="gender">Gender (optional)</label>
                    <select id="gender" name="gender"><option value="">— Select —</option><?= options(GENDERS, $data['gender']) ?></select>
                </div>
                <div class="form-group">
                    <label for="height_cm">Height (cm)</label>
                    <input type="number" id="height_cm" name="height_cm" value="<?= e($data['height_cm']) ?>" min="50" max="260" step="0.1">
                </div>
                <div class="form-group">
                    <label for="weight_kg">Weight (kg)</label>
                    <input type="number" id="weight_kg" name="weight_kg" value="<?= e($data['weight_kg']) ?>" min="20" max="400" step="0.1">
                </div>
            </div>
            <div class="form-row three">
                <div class="form-group">
                    <label for="fitness_goal">Fitness goal</label>
                    <select id="fitness_goal" name="fitness_goal"><?= options(FITNESS_GOALS, $data['fitness_goal']) ?></select>
                </div>
                <div class="form-group">
                    <label for="activity_level">Activity level</label>
                    <select id="activity_level" name="activity_level"><?= options(ACTIVITY_LEVELS, $data['activity_level']) ?></select>
                </div>
                <div class="form-group">
                    <label for="experience_level">Training experience</label>
                    <select id="experience_level" name="experience_level"><?= options(EXPERIENCE_LEVELS, $data['experience_level']) ?></select>
                </div>
            </div>

            <h3 class="form-section-title"><i class="fa-solid fa-id-card"></i> Membership (optional)</h3>
            <div class="form-row">
                <div class="form-group">
                    <label for="plan_id">Plan</label>
                    <select id="plan_id" name="plan_id">
                        <option value="">Decide later</option>
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int)$p['plan_id'] ?>" <?= (string)$p['plan_id'] === $data['plan_id'] ? 'selected' : '' ?>>
                                <?= e($p['plan_name']) ?> — <?= money($p['price']) ?> / <?= (int)$p['duration_months'] ?> month(s)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment_method">Payment method</label>
                    <select id="payment_method" name="payment_method"><?= options(PAYMENT_METHODS, $data['payment_method']) ?></select>
                    <small class="hint">Cash and bank transfer are confirmed at reception (status: pending).</small>
                </div>
            </div>

            <label class="checkbox"><input type="checkbox" required> I agree to the gym rules and understand AI advice is not medical advice.</label>
            <button type="submit" class="btn btn-primary btn-block btn-glow">Create account <i class="fa-solid fa-arrow-right"></i></button>
        </form>
        <p class="auth-switch">Already a member? <a href="login.php">Log in</a></p>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
