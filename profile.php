<?php
/**
 * profile.php - Personal information & password change
 * When fitness data changes, the member is sent to the AI assistant,
 * which automatically regenerates the recommendations.
 */
require_once __DIR__ . '/session.php';
$member   = require_member();
$memberId = (int)$member['member_id'];
$errors   = [];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    // ---------- Update personal + fitness information ----------
    if ($action === 'profile') {
        $f = [
            'full_name' => post('full_name'), 'email' => strtolower(post('email')), 'phone' => post('phone'),
            'date_of_birth' => post('date_of_birth'), 'gender' => allowed(post('gender'), GENDERS, ''),
            'height_cm' => post('height_cm'), 'current_weight_kg' => post('current_weight_kg'),
            'fitness_goal' => allowed(post('fitness_goal'), FITNESS_GOALS, 'general_health'),
            'activity_level' => allowed(post('activity_level'), ACTIVITY_LEVELS, 'moderate'),
            'experience_level' => allowed(post('experience_level'), EXPERIENCE_LEVELS, 'beginner'),
            'dietary_preference' => allowed(post('dietary_preference'), DIET_PREFERENCES, 'no_preference'),
            'dietary_restrictions' => mb_substr(post('dietary_restrictions'), 0, 255),
            'emergency_contact' => mb_substr(post('emergency_contact'), 0, 100),
        ];

        if (mb_strlen($f['full_name']) < 3)                         $errors[] = 'Full name is too short.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL))        $errors[] = 'Invalid email address.';
        if ($f['phone'] !== '' && !preg_match('/^[0-9 +()-]{6,20}$/', $f['phone'])) $errors[] = 'Invalid phone number.';
        if ($f['height_cm'] !== '' && ((float)$f['height_cm'] < 50 || (float)$f['height_cm'] > 260)) $errors[] = 'Height must be 50-260 cm.';
        if ($f['current_weight_kg'] !== '' && ((float)$f['current_weight_kg'] < 20 || (float)$f['current_weight_kg'] > 400)) $errors[] = 'Weight must be 20-400 kg.';
        if ($f['date_of_birth'] !== '' && (age_from_dob($f['date_of_birth']) < 14)) $errors[] = 'Please enter a valid date of birth.';

        $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND user_id <> ?');
        $dup->execute([$f['email'], current_user_id()]);
        if ($dup->fetch()) $errors[] = 'This email is used by another account.';

        if (!$errors) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?')
                ->execute([$f['full_name'], $f['email'], $f['phone'] ?: null, current_user_id()]);
            $pdo->prepare(
                'UPDATE members SET date_of_birth = ?, gender = ?, height_cm = ?, current_weight_kg = ?, fitness_goal = ?, activity_level = ?,
                        experience_level = ?, dietary_preference = ?, dietary_restrictions = ?, emergency_contact = ? WHERE member_id = ?'
            )->execute([
                $f['date_of_birth'] ?: null, $f['gender'] ?: null,
                $f['height_cm'] !== '' ? (float)$f['height_cm'] : null,
                $f['current_weight_kg'] !== '' ? (float)$f['current_weight_kg'] : null,
                $f['fitness_goal'], $f['activity_level'], $f['experience_level'], $f['dietary_preference'],
                $f['dietary_restrictions'] ?: null, $f['emergency_contact'] ?: null, $memberId,
            ]);
            // New weight -> today's progress record
            if ($f['current_weight_kg'] !== '' && (float)$f['current_weight_kg'] !== (float)$member['current_weight_kg']) {
                $pdo->prepare('INSERT INTO progress_records (member_id, record_date, weight_kg, notes) VALUES (?, CURDATE(), ?, ?)
                               ON DUPLICATE KEY UPDATE weight_kg = VALUES(weight_kg)')
                    ->execute([$memberId, (float)$f['current_weight_kg'], 'Updated from profile']);
            }
            $pdo->commit();
            $_SESSION['full_name'] = $f['full_name'];
            $_SESSION['email']     = $f['email'];

            // Did anything that affects the AI plan change?
            $fitnessKeys = ['date_of_birth', 'gender', 'height_cm', 'current_weight_kg', 'fitness_goal', 'activity_level', 'experience_level', 'dietary_preference', 'dietary_restrictions'];
            $changed = false;
            foreach ($fitnessKeys as $k) {
                if ((string)$f[$k] !== (string)($member[$k] ?? '') && !(is_numeric($f[$k]) && (float)$f[$k] === (float)$member[$k])) {
                    $changed = true;
                }
            }
            if ($changed) {
                set_flash('success', 'Profile updated. Your AI recommendations are being refreshed with your new data...');
                redirect('nutrition.php?refresh=1');
            }
            set_flash('success', 'Profile updated successfully.');
            redirect('profile.php');
        }
    }

    // ---------- Change password ----------
    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $hash = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $hash->execute([current_user_id()]);

        if (!password_verify($current, (string)$hash->fetchColumn()))  $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors[] = 'New password must be 8+ characters with letters and numbers.';
        if ($new !== $confirm)                                          $errors[] = 'New passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), current_user_id()]);
            session_regenerate_id(true);
            set_flash('success', 'Password changed successfully.');
            redirect('profile.php');
        }
    }
    $member = array_merge($member, $_POST);   // keep typed values after an error
}

$age = age_from_dob($member['date_of_birth'] ?? null);
$layout = 'app';
$pageTitle = 'My Profile';
include __DIR__ . '/header.php';
?>
<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div>
<?php endif; ?>

<div class="profile-layout">
    <aside class="panel glass profile-card reveal">
        <div class="avatar avatar-xl"><?= e(initials($member['full_name'])) ?></div>
        <h2><?= e($member['full_name']) ?></h2>
        <p class="muted"><?= e($member['email']) ?></p>
        <ul class="profile-facts">
            <li><span>Member since</span><strong><?= nice_date($member['join_date']) ?></strong></li>
            <li><span>Age</span><strong><?= $age ?? '—' ?></strong></li>
            <li><span>Goal</span><strong><?= e(label($member['fitness_goal'])) ?></strong></li>
            <li><span>Diet</span><strong><?= e(label($member['dietary_preference'])) ?></strong></li>
        </ul>
    </aside>

    <div class="profile-forms">
        <section class="panel glass reveal">
            <div class="panel-head"><h3><i class="fa-solid fa-user-pen"></i> Personal &amp; fitness information</h3></div>
            <form method="post" class="form validate-form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="profile">
                <div class="form-row">
                    <div class="form-group"><label>Full name</label><input type="text" name="full_name" value="<?= e($member['full_name']) ?>" required minlength="3"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($member['email']) ?>" required></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($member['phone']) ?>"></div>
                    <div class="form-group"><label>Date of birth</label><input type="date" name="date_of_birth" value="<?= e($member['date_of_birth']) ?>"></div>
                    <div class="form-group"><label>Gender</label><select name="gender"><option value="">—</option><?= options(GENDERS, $member['gender'] ?? '') ?></select></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Height (cm)</label><input type="number" step="0.1" min="50" max="260" name="height_cm" value="<?= e($member['height_cm']) ?>"></div>
                    <div class="form-group"><label>Weight (kg)</label><input type="number" step="0.1" min="20" max="400" name="current_weight_kg" value="<?= e($member['current_weight_kg']) ?>"></div>
                    <div class="form-group"><label>Fitness goal</label><select name="fitness_goal"><?= options(FITNESS_GOALS, $member['fitness_goal']) ?></select></div>
                </div>
                <div class="form-row three">
                    <div class="form-group"><label>Activity level</label><select name="activity_level"><?= options(ACTIVITY_LEVELS, $member['activity_level']) ?></select></div>
                    <div class="form-group"><label>Experience</label><select name="experience_level"><?= options(EXPERIENCE_LEVELS, $member['experience_level']) ?></select></div>
                    <div class="form-group"><label>Dietary preference</label><select name="dietary_preference"><?= options(DIET_PREFERENCES, $member['dietary_preference']) ?></select></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label>Dietary restrictions / allergies</label><input type="text" name="dietary_restrictions" value="<?= e($member['dietary_restrictions']) ?>" placeholder="e.g. lactose intolerant, nut allergy"></div>
                    <div class="form-group"><label>Emergency contact</label><input type="text" name="emergency_contact" value="<?= e($member['emergency_contact']) ?>" placeholder="Name - phone"></div>
                </div>
                <button class="btn btn-primary btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save changes</button>
            </form>
        </section>

        <section class="panel glass reveal">
            <div class="panel-head"><h3><i class="fa-solid fa-key"></i> Change password</h3></div>
            <form method="post" class="form validate-form" novalidate>
                <?= csrf_field() ?><input type="hidden" name="action" value="password">
                <div class="form-row three">
                    <div class="form-group"><label>Current password</label><input type="password" name="current_password" required></div>
                    <div class="form-group"><label>New password</label><input type="password" name="new_password" id="new_password" required minlength="8"></div>
                    <div class="form-group"><label>Confirm new password</label><input type="password" name="confirm_password" required data-match="new_password"></div>
                </div>
                <button class="btn btn-outline" type="submit">Update password</button>
            </form>
        </section>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
