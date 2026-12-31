<?php
/**
 * reviews.php - Public approved reviews + review form for logged-in users
 * New reviews are saved as 'pending' and must be approved by an admin.
 */
require_once __DIR__ . '/session.php';

if (is_post()) {
    verify_csrf();
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to write a review.');
        redirect('login.php?next=reviews.php');
    }
    $rating  = (int)post('rating');
    $title   = post('title');
    $comment = post('comment');
    $coachId = (int)post('coach_id');

    $errors = [];
    if ($rating < 1 || $rating > 5)                                 $errors[] = 'Please choose a rating between 1 and 5 stars.';
    if (mb_strlen($title) < 3 || mb_strlen($title) > 120)            $errors[] = 'Title must be 3-120 characters.';
    if (mb_strlen($comment) < 10 || mb_strlen($comment) > 1500)      $errors[] = 'Review must be 10-1500 characters.';

    if ($errors) {
        set_flash('error', implode(' ', $errors));
    } else {
        $stmt = $pdo->prepare('INSERT INTO reviews (user_id, coach_id, rating, title, comment, status) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([current_user_id(), $coachId ?: null, $rating, $title, $comment, 'pending']);
        set_flash('success', 'Thank you! Your review will appear after approval by our team.');
    }
    redirect('reviews.php');
}

$reviews = $pdo->query(
    "SELECT r.*, u.full_name, c.full_name AS coach_name
     FROM reviews r
     JOIN users u ON u.user_id = r.user_id
     LEFT JOIN coaches c ON c.coach_id = r.coach_id
     WHERE r.status = 'approved'
     ORDER BY r.created_at DESC"
)->fetchAll();

$summary = $pdo->query("SELECT COUNT(*) AS total, ROUND(AVG(rating),1) AS avg FROM reviews WHERE status = 'approved'")->fetch();
$distribution = array_fill(1, 5, 0);
foreach ($pdo->query("SELECT rating, COUNT(*) AS n FROM reviews WHERE status = 'approved' GROUP BY rating") as $row) {
    $distribution[(int)$row['rating']] = (int)$row['n'];
}
$coaches = $pdo->query('SELECT coach_id, full_name FROM coaches WHERE is_active = 1')->fetchAll();

$pageTitle = 'Reviews';
include __DIR__ . '/header.php';
?>
<section class="page-hero">
    <div class="container">
        <span class="eyebrow reveal">Testimonials</span>
        <h1 class="page-title reveal">What our members <span class="text-gradient">say</span></h1>
    </div>
</section>

<section class="section pt-0">
    <div class="container reviews-layout">
        <aside class="rating-summary glass reveal">
            <div class="rating-big"><?= e($summary['avg'] ?? '0') ?></div>
            <?= stars((int)round((float)$summary['avg'])) ?>
            <p><?= (int)$summary['total'] ?> verified reviews</p>
            <div class="rating-bars">
                <?php for ($s = 5; $s >= 1; $s--):
                    $pct = $summary['total'] ? round($distribution[$s] / $summary['total'] * 100) : 0; ?>
                    <div class="rating-bar"><span><?= $s ?> <i class="fa-solid fa-star"></i></span><div class="bar"><i style="--w:<?= $pct ?>%"></i></div><span><?= $distribution[$s] ?></span></div>
                <?php endfor; ?>
            </div>

            <?php if (is_logged_in()): ?>
                <form method="post" class="form review-form validate-form" novalidate>
                    <?= csrf_field() ?>
                    <h3>Write a review</h3>
                    <div class="star-input" role="radiogroup" aria-label="Rating">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                            <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>" <?= $s === 5 ? 'required' : '' ?>><label for="star<?= $s ?>" title="<?= $s ?> stars"><i class="fa-solid fa-star"></i></label>
                        <?php endfor; ?>
                    </div>
                    <div class="form-group">
                        <label for="coach_id">About a coach (optional)</label>
                        <select name="coach_id" id="coach_id"><option value="">General review</option>
                            <?php foreach ($coaches as $c): ?><option value="<?= (int)$c['coach_id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label for="title">Title</label><input type="text" name="title" id="title" required minlength="3" maxlength="120"></div>
                    <div class="form-group"><label for="comment">Your experience</label><textarea name="comment" id="comment" rows="4" required minlength="10" maxlength="1500"></textarea></div>
                    <button class="btn btn-primary btn-block btn-glow" type="submit">Submit review</button>
                </form>
            <?php else: ?>
                <a href="login.php?next=reviews.php" class="btn btn-outline btn-block mt-2">Log in to write a review</a>
            <?php endif; ?>
        </aside>

        <div class="review-list">
            <?php foreach ($reviews as $r): ?>
            <article class="review-card glass reveal">
                <div class="review-top">
                    <div class="review-author"><div class="avatar"><?= e(initials($r['full_name'])) ?></div>
                        <div><strong><?= e($r['full_name']) ?></strong><small><?= nice_date($r['created_at']) ?></small></div>
                    </div>
                    <?= stars((int)$r['rating']) ?>
                </div>
                <h4><?= e($r['title']) ?></h4>
                <p><?= nl2br(e($r['comment'])) ?></p>
                <?php if ($r['coach_name']): ?><span class="tag"><i class="fa-solid fa-user-tie"></i> Coach: <?= e($r['coach_name']) ?></span><?php endif; ?>
            </article>
            <?php endforeach; ?>
            <?php if (!$reviews): ?><p class="empty">No reviews yet. Be the first!</p><?php endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
