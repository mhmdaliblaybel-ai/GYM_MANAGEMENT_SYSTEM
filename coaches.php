<?php
/**
 * coaches.php - Coach profiles + session booking form
 */
require_once __DIR__ . '/session.php';

$errors = [];

// ---------- Handle a booking request ----------
if (is_post()) {
    verify_csrf();
    $coachId = (int)post('coach_id');
    $name    = post('client_name');
    $email   = strtolower(post('client_email'));
    $date    = post('booking_date');
    $time    = post('booking_time');
    $message = post('message');

    $coach = $pdo->prepare('SELECT full_name FROM coaches WHERE coach_id = ? AND is_active = 1');
    $coach->execute([$coachId]);
    $coachName = $coach->fetchColumn();

    if (!$coachName)                                   $errors[] = 'Please choose a coach.';
    if (mb_strlen($name) < 3)                          $errors[] = 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    $errors[] = 'Please enter a valid email.';
    if (!strtotime($date) || $date < date('Y-m-d'))    $errors[] = 'Please choose a date from today onwards.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $errors[] = 'Please choose a valid time.';
    if (mb_strlen($message) > 500)                     $errors[] = 'Message is too long (max 500 characters).';

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO coach_bookings (coach_id, user_id, client_name, client_email, booking_date, booking_time, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$coachId, is_logged_in() ? current_user_id() : null, $name, $email, $date, $time . ':00', $message ?: null]);
        set_flash('success', "Your session with $coachName was requested. We will confirm it by email.");
        redirect('coaches.php');
    }
    set_flash('error', implode(' ', $errors));
    redirect('coaches.php#booking');
}

// ---------- Load coaches with their stats ----------
$coaches = $pdo->query(
    "SELECT c.*,
            (SELECT COUNT(*) FROM members m WHERE m.coach_id = c.coach_id) AS member_count,
            (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.coach_id = c.coach_id AND r.status = 'approved') AS avg_rating,
            (SELECT COUNT(*) FROM workouts w WHERE w.coach_id = c.coach_id) AS program_count
     FROM coaches c WHERE c.is_active = 1 ORDER BY c.coach_id"
)->fetchAll();

$prefillName  = $_SESSION['full_name'] ?? '';
$prefillEmail = $_SESSION['email'] ?? '';

$pageTitle = 'Our Coaches';
include __DIR__ . '/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow reveal">The team</span>
        <h1 class="page-title reveal">Elite <span class="text-gradient">Coaches</span></h1>
        <p class="page-subtitle reveal">Certified experts who will guide every rep, every meal and every milestone.</p>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="coach-profile-list">
        <?php foreach ($coaches as $i => $c): ?>
            <article class="coach-profile glass reveal <?= $i % 2 ? 'reverse' : '' ?>" id="coach-<?= (int)$c['coach_id'] ?>">
                <div class="coach-profile-photo tilt">
                    <img src="<?= e($c['image'] ?: 'assets/images/coaches/default-coach.svg') ?>" alt="<?= e($c['full_name']) ?>" loading="lazy">
                    <div class="coach-photo-glow"></div>
                </div>
                <div class="coach-profile-body">
                    <span class="coach-spec-tag"><?= e($c['specialization']) ?></span>
                    <h2><?= e($c['full_name']) ?></h2>
                    <p class="coach-bio"><?= e($c['bio']) ?></p>

                    <div class="coach-stats">
                        <div><strong class="counter" data-target="<?= (int)$c['experience_years'] ?>">0</strong><span>Years experience</span></div>
                        <div><strong class="counter" data-target="<?= (int)$c['member_count'] ?>">0</strong><span>Members coached</span></div>
                        <div><strong><?= $c['avg_rating'] ? e($c['avg_rating']) : 'New' ?></strong><span>Rating</span></div>
                        <div><strong class="counter" data-target="<?= (int)$c['program_count'] ?>">0</strong><span>Programs</span></div>
                    </div>

                    <ul class="coach-contact">
                        <?php if ($c['email']): ?><li><i class="fa-solid fa-envelope"></i> <a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></li><?php endif; ?>
                        <?php if ($c['phone']): ?><li><i class="fa-solid fa-phone"></i> <a href="tel:<?= e(preg_replace('/\s+/', '', $c['phone'])) ?>"><?= e($c['phone']) ?></a></li><?php endif; ?>
                        <?php if ($c['instagram']): ?><li><i class="fa-brands fa-instagram"></i> <?= e($c['instagram']) ?></li><?php endif; ?>
                    </ul>

                    <button class="btn btn-primary btn-glow" data-open-modal="bookingModal" data-coach="<?= (int)$c['coach_id'] ?>">
                        <i class="fa-regular fa-calendar-check"></i> Book a session
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$coaches): ?><p class="empty">No coaches available yet.</p><?php endif; ?>
        </div>
    </div>
</section>

<!-- ================= Booking modal ================= -->
<div class="modal" id="bookingModal" aria-hidden="true">
    <div class="modal-dialog glass" role="dialog" aria-labelledby="bookingTitle">
        <button class="modal-close" data-close-modal aria-label="Close">&times;</button>
        <h2 id="bookingTitle"><i class="fa-regular fa-calendar-check"></i> Book a coaching session</h2>
        <form method="post" class="form validate-form" id="booking" novalidate>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="coach_id">Coach</label>
                <select name="coach_id" id="coach_id" required>
                    <?php foreach ($coaches as $c): ?>
                        <option value="<?= (int)$c['coach_id'] ?>"><?= e($c['full_name']) ?> — <?= e($c['specialization']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="client_name">Your name</label>
                    <input type="text" name="client_name" id="client_name" value="<?= e($prefillName) ?>" required minlength="3">
                </div>
                <div class="form-group">
                    <label for="client_email">Email</label>
                    <input type="email" name="client_email" id="client_email" value="<?= e($prefillEmail) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="booking_date">Date</label>
                    <input type="date" name="booking_date" id="booking_date" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="booking_time">Time</label>
                    <input type="time" name="booking_time" id="booking_time" min="06:00" max="22:00" required>
                </div>
            </div>
            <div class="form-group">
                <label for="message">What would you like to work on?</label>
                <textarea name="message" id="message" rows="3" maxlength="500"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-glow">Send booking request</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
