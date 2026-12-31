<?php
/**
 * footer.php
 * Shared bottom part of every page. Loads the JavaScript files.
 * A page can set $pageScripts = ['assets/js/dashboard.js', ...] before including header.php.
 */
$pageScripts = $pageScripts ?? [];
$gymName = setting('gym_name', 'ELITE FORGE');
?>
<?php if (($layout ?? 'public') === 'public'): ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col">
            <a href="index.php" class="brand">
                <img src="assets/images/logo.png" alt="logo" class="brand-logo">
                <span class="brand-name"><?= e($gymName) ?></span>
            </a>
            <p class="footer-text"><?= e(setting('tagline', 'Forge the strongest version of yourself')) ?></p>
            <div class="socials">
                <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                <a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
            </div>
        </div>
        <div class="footer-col">
            <h4>Explore</h4>
            <ul>
                <li><a href="coaches.php">Our Coaches</a></li>
                <li><a href="membership.php">Membership Plans</a></li>
                <li><a href="reviews.php">Reviews</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Members</h4>
            <ul>
                <li><a href="login.php">Login</a></li>
                <li><a href="register.php">Create Account</a></li>
                <li><a href="nutrition.php">AI Fitness Assistant</a></li>
                <li><a href="dashboard.php">My Dashboard</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Visit Us</h4>
            <ul class="footer-contact">
                <li><i class="fa-solid fa-location-dot"></i> <?= e(setting('address')) ?></li>
                <li><i class="fa-solid fa-phone"></i> <?= e(setting('phone')) ?></li>
                <li><i class="fa-solid fa-envelope"></i> <?= e(setting('email')) ?></li>
                <li><i class="fa-solid fa-clock"></i> <?= e(setting('opening_hours')) ?></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom container">
        <p>&copy; <?= date('Y') ?> <?= e($gymName) ?> &mdash; <?= e(APP_NAME) ?>. Computer Engineering University Project.</p>
    </div>
</footer>
<button class="back-to-top" id="backToTop" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></button>
<?php else: ?>
        </main>
        <footer class="app-footer">&copy; <?= date('Y') ?> <?= e($gymName) ?> &middot; <?= e(APP_NAME) ?></footer>
    </div><!-- /.app-main -->
</div><!-- /.app-shell -->
<?php endif; ?>

<!-- Global JavaScript -->
<script src="assets/js/script.js"></script>
<?php foreach ($pageScripts as $script): ?>
<script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
