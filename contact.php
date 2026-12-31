<?php
/**
 * contact.php - Contact form (saved in contact_messages, read by admin)
 */
require_once __DIR__ . '/session.php';

$errors = [];
$form = ['full_name' => $_SESSION['full_name'] ?? '', 'email' => $_SESSION['email'] ?? '', 'subject' => '', 'message' => ''];

if (is_post()) {
    verify_csrf();
    foreach ($form as $k => $v) {
        $form[$k] = post($k);
    }
    if (mb_strlen($form['full_name']) < 3)                          $errors[] = 'Please enter your full name.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL))         $errors[] = 'Please enter a valid email.';
    if (mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 150) $errors[] = 'Subject must be 3-150 characters.';
    if (mb_strlen($form['message']) < 10)                            $errors[] = 'Message must be at least 10 characters.';

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO contact_messages (full_name, email, subject, message) VALUES (?, ?, ?, ?)');
        $stmt->execute([$form['full_name'], strtolower($form['email']), $form['subject'], $form['message']]);
        set_flash('success', 'Message sent! Our team will reply within 24 hours.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact';
include __DIR__ . '/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow reveal">Get in touch</span>
        <h1 class="page-title reveal">Let's <span class="text-gradient">talk</span></h1>
        <p class="page-subtitle reveal">Questions about plans, coaching or corporate memberships? We're here to help.</p>
    </div>
</section>

<section class="section pt-0">
    <div class="container contact-layout">
        <div class="contact-info">
            <div class="info-card glass reveal"><i class="fa-solid fa-location-dot"></i><div><h4>Address</h4><p><?= e(setting('address')) ?></p></div></div>
            <div class="info-card glass reveal"><i class="fa-solid fa-phone"></i><div><h4>Phone</h4><p><?= e(setting('phone')) ?></p></div></div>
            <div class="info-card glass reveal"><i class="fa-solid fa-envelope"></i><div><h4>Email</h4><p><?= e(setting('email')) ?></p></div></div>
            <div class="info-card glass reveal"><i class="fa-solid fa-clock"></i><div><h4>Opening hours</h4><p><?= e(setting('opening_hours')) ?></p></div></div>
        </div>

        <div class="contact-form glass reveal">
            <?php if ($errors): ?>
                <div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div>
            <?php endif; ?>
            <form method="post" class="form validate-form" novalidate>
                <?= csrf_field() ?>
                <div class="form-row">
                    <div class="form-group"><label for="full_name">Full name</label><input type="text" name="full_name" id="full_name" value="<?= e($form['full_name']) ?>" required minlength="3"></div>
                    <div class="form-group"><label for="email">Email</label><input type="email" name="email" id="email" value="<?= e($form['email']) ?>" required></div>
                </div>
                <div class="form-group"><label for="subject">Subject</label><input type="text" name="subject" id="subject" value="<?= e($form['subject']) ?>" required minlength="3" maxlength="150"></div>
                <div class="form-group"><label for="message">Message</label><textarea name="message" id="message" rows="6" required minlength="10"><?= e($form['message']) ?></textarea></div>
                <button type="submit" class="btn btn-primary btn-glow"><i class="fa-solid fa-paper-plane"></i> Send message</button>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
