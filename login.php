<?php
/**
 * login.php - Secure login (password_verify + session regeneration)
 */
require_once __DIR__ . '/session.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin.php' : 'dashboard.php');
}

$errors = [];
$email  = '';

if (is_post()) {
    verify_csrf();
    $email    = strtolower(post('email'));
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (!$user['is_active']) {
                $errors[] = 'Your account is disabled. Please contact the gym.';
            } else {
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                // Return to the page the user wanted (only local .php files are allowed)
                $next = $_GET['next'] ?? '';
                if ($next && preg_match('/^[a-z_]+\.php$/', $next) && file_exists(__DIR__ . '/' . $next)) {
                    redirect($next);
                }
                redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
            }
        } else {
            // Same message for wrong email or password (do not reveal which one)
            $errors[] = 'Incorrect email or password.';
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/header.php';
?>
<section class="auth-section">
    <div class="auth-visual" style="background-image:url('assets/images/hero.jpg')">
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-text">
            <h2>Welcome <span class="text-gradient">back</span></h2>
            <p>Your plan, your progress and your AI coach are waiting for you.</p>
        </div>
    </div>

    <div class="auth-card glass">
        <h1 class="auth-title">Member Login</h1>
        <p class="auth-subtitle">Log in to access your dashboard</p>

        <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div>
        <?php endif; ?>

        <form method="post" class="form validate-form" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email address</label>
                <div class="input-icon"><i class="fa-solid fa-envelope"></i>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" required placeholder="you@example.com" autocomplete="email">
                </div>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-icon"><i class="fa-solid fa-lock"></i>
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password">
                    <button type="button" class="toggle-password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-glow">Login <i class="fa-solid fa-arrow-right"></i></button>
        </form>

        <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>

        <div class="demo-box">
            <p><strong>Demo accounts</strong></p>
            <p>Admin: admin@elitegym.com / Admin@123</p>
            <p>Member: member@elitegym.com / Member@123</p>
        </div>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
