<?php
/**
 * header.php
 * Shared top part of every page.
 * Before including it, a page can set:
 *   $pageTitle  - text of the <title>
 *   $layout     - 'public' (website) or 'app' (member / admin area with sidebar)
 *   $activePage - file name used to highlight the current menu link
 *   $pageScripts - extra JS files to load in footer.php
 */
$pageTitle  = $pageTitle  ?? 'Home';
$layout     = $layout     ?? 'public';
$activePage = $activePage ?? basename($_SERVER['PHP_SELF']);
$gymName    = setting('gym_name', 'ELITE FORGE');

/** Helper that returns 'active' for the current menu item. */
function nav_active(string $file, string $activePage): string
{
    return $file === $activePage ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($gymName) ?> - premium gym with an AI fitness assistant, expert coaches and smart membership management.">
    <meta name="theme-color" content="#0a0a0c">
    <title><?= e($pageTitle) ?> | <?= e($gymName) ?></title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">

    <!-- Fonts & icons (CDN) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Project stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if ($layout === 'app'): ?>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body class="layout-<?= e($layout) ?>">

<!-- Page loader -->
<div class="page-loader" id="pageLoader">
    <div class="loader-ring"><span></span><span></span><span></span></div>
    <div class="loader-text"><?= e($gymName) ?></div>
</div>

<!-- Animated background (particles drawn by script.js) -->
<canvas id="bgCanvas" class="bg-canvas" aria-hidden="true"></canvas>
<div class="bg-glow bg-glow-1" aria-hidden="true"></div>
<div class="bg-glow bg-glow-2" aria-hidden="true"></div>

<?php if ($layout === 'public'): ?>
<!-- ================= PUBLIC NAVIGATION ================= -->
<header class="site-header" id="siteHeader">
    <nav class="navbar container">
        <a href="index.php" class="brand">
            <img src="assets/images/logo.png" alt="<?= e($gymName) ?> logo" class="brand-logo">
            <span class="brand-name"><?= e($gymName) ?></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-menu" id="navMenu">
            <ul class="nav-links">
                <li><a href="index.php"      class="<?= nav_active('index.php', $activePage) ?>">Home</a></li>
                <li><a href="coaches.php"    class="<?= nav_active('coaches.php', $activePage) ?>">Coaches</a></li>
                <li><a href="membership.php" class="<?= nav_active('membership.php', $activePage) ?>">Membership</a></li>
                <li><a href="reviews.php"    class="<?= nav_active('reviews.php', $activePage) ?>">Reviews</a></li>
                <li><a href="contact.php"    class="<?= nav_active('contact.php', $activePage) ?>">Contact</a></li>
            </ul>
            <div class="nav-actions">
                <?php if (is_logged_in()): ?>
                    <a href="<?= is_admin() ? 'admin.php' : 'dashboard.php' ?>" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-gauge-high"></i> Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-ghost btn-sm">Login</a>
                    <a href="register.php" class="btn btn-primary btn-sm btn-glow">Join Now</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
<main class="site-main">
<?php else: ?>
<!-- ================= APP LAYOUT (sidebar) ================= -->
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a href="index.php" class="brand sidebar-brand">
            <img src="assets/images/logo.png" alt="logo" class="brand-logo">
            <span class="brand-name"><?= e($gymName) ?></span>
        </a>

        <nav class="sidebar-nav">
        <?php if (is_admin()): ?>
            <p class="sidebar-label">Administration</p>
            <a href="admin.php" class="<?= nav_active('admin.php', $activePage) ?>"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></a>
            <a href="members.php" class="<?= nav_active('members.php', $activePage) ?>"><i class="fa-solid fa-users"></i><span>Members</span></a>
            <a href="manage_coaches.php" class="<?= nav_active('manage_coaches.php', $activePage) ?>"><i class="fa-solid fa-user-tie"></i><span>Coaches</span></a>
            <a href="manage_memberships.php" class="<?= nav_active('manage_memberships.php', $activePage) ?>"><i class="fa-solid fa-id-card"></i><span>Plans &amp; Subscriptions</span></a>
            <p class="sidebar-label">Monitoring</p>
            <a href="admin.php?view=payments" class="<?= ($activePage === 'admin.php?view=payments') ? 'active' : '' ?>"><i class="fa-solid fa-credit-card"></i><span>Payments</span></a>
            <a href="admin.php?view=progress" class="<?= ($activePage === 'admin.php?view=progress') ? 'active' : '' ?>"><i class="fa-solid fa-chart-line"></i><span>Members' Progress</span></a>
            <a href="admin.php?view=reviews" class="<?= ($activePage === 'admin.php?view=reviews') ? 'active' : '' ?>"><i class="fa-solid fa-star"></i><span>Reviews</span></a>
            <a href="admin.php?view=inbox" class="<?= ($activePage === 'admin.php?view=inbox') ? 'active' : '' ?>"><i class="fa-solid fa-inbox"></i><span>Bookings &amp; Messages</span></a>
            <a href="admin.php?view=settings" class="<?= ($activePage === 'admin.php?view=settings') ? 'active' : '' ?>"><i class="fa-solid fa-gear"></i><span>Website Settings</span></a>
        <?php else: ?>
            <p class="sidebar-label">My Training</p>
            <a href="dashboard.php" class="<?= nav_active('dashboard.php', $activePage) ?>"><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a>
            <a href="nutrition.php" class="<?= nav_active('nutrition.php', $activePage) ?>"><i class="fa-solid fa-robot"></i><span>AI Assistant &amp; Nutrition</span></a>
            <a href="workout.php" class="<?= nav_active('workout.php', $activePage) ?>"><i class="fa-solid fa-dumbbell"></i><span>Workouts</span></a>
            <a href="progress.php" class="<?= nav_active('progress.php', $activePage) ?>"><i class="fa-solid fa-chart-line"></i><span>Progress</span></a>
            <p class="sidebar-label">Account</p>
            <a href="profile.php" class="<?= nav_active('profile.php', $activePage) ?>"><i class="fa-solid fa-user"></i><span>Profile</span></a>
            <a href="payments.php" class="<?= nav_active('payments.php', $activePage) ?>"><i class="fa-solid fa-receipt"></i><span>Payments</span></a>
            <a href="renew.php" class="<?= nav_active('renew.php', $activePage) ?>"><i class="fa-solid fa-rotate"></i><span>Renew Membership</span></a>
        <?php endif; ?>
            <p class="sidebar-label">Website</p>
            <a href="index.php"><i class="fa-solid fa-house"></i><span>Home Page</span></a>
            <a href="coaches.php"><i class="fa-solid fa-people-group"></i><span>Our Coaches</span></a>
            <a href="reviews.php"><i class="fa-solid fa-comment-dots"></i><span>Reviews</span></a>
            <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
        </nav>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-main">
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" aria-label="Toggle menu"><i class="fa-solid fa-bars"></i></button>
            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
            <div class="topbar-user">
                <span class="role-chip"><?= is_admin() ? 'Admin' : 'Member' ?></span>
                <div class="avatar"><?= e(initials($_SESSION['full_name'] ?? 'U')) ?></div>
                <span class="topbar-name"><?= e($_SESSION['full_name'] ?? '') ?></span>
            </div>
        </header>
        <main class="app-content">
<?php endif; ?>

<!-- Flash messages -->
<?php $flashes = get_flashes(); if ($flashes): ?>
<div class="flash-stack">
    <?php foreach ($flashes as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>">
            <i class="fa-solid <?= $f['type'] === 'success' ? 'fa-circle-check' : ($f['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i>
            <span><?= e($f['message']) ?></span>
            <button class="flash-close" aria-label="Close">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
