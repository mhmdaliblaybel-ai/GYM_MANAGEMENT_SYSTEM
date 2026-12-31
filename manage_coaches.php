<?php
/**
 * manage_coaches.php - Admin: coach management (CRUD + photo upload)
 */
require_once __DIR__ . '/session.php';
require_admin();

$errors = [];
$empty = ['coach_id' => 0, 'full_name' => '', 'specialization' => '', 'bio' => '', 'experience_years' => 0,
          'email' => '', 'phone' => '', 'instagram' => '', 'image' => '', 'is_active' => 1];

/**
 * Validates and stores an uploaded photo. Returns the relative path or null.
 * Only real images (jpg/png/webp, max 2 MB) are accepted.
 */
function upload_coach_photo(array $file, array &$errors): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Photo upload failed (max 2 MB).';
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = mime_content_type($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        $errors[] = 'Photo must be a JPG, PNG or WEBP image.';
        return null;
    }
    $name = 'coach-' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR_COACHES . $name)) {
        $errors[] = 'Could not save the photo.';
        return null;
    }
    return 'assets/images/coaches/' . $name;
}

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM coaches WHERE coach_id = ?')->execute([(int)post('coach_id')]);
        set_flash('success', 'Coach deleted. Their members are now without an assigned coach.');
        redirect('manage_coaches.php');
    }

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE coaches SET is_active = 1 - is_active WHERE coach_id = ?')->execute([(int)post('coach_id')]);
        redirect('manage_coaches.php');
    }

    if ($action === 'save') {
        $id = (int)post('coach_id');
        $f = [
            'full_name' => post('full_name'), 'specialization' => post('specialization'), 'bio' => post('bio'),
            'experience_years' => (int)post('experience_years'), 'email' => strtolower(post('email')),
            'phone' => post('phone'), 'instagram' => post('instagram'), 'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];
        if (mb_strlen($f['full_name']) < 3)                                     $errors[] = 'Name is too short.';
        if (mb_strlen($f['specialization']) < 3)                                $errors[] = 'Specialization is required.';
        if ($f['experience_years'] < 0 || $f['experience_years'] > 60)          $errors[] = 'Experience must be 0-60 years.';
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
        if ($f['email'] !== '') {
            $dup = $pdo->prepare('SELECT 1 FROM coaches WHERE email = ? AND coach_id <> ?');
            $dup->execute([$f['email'], $id]);
            if ($dup->fetch()) $errors[] = 'Another coach already uses this email.';
        }
        $photo = upload_coach_photo($_FILES['image'] ?? [], $errors);

        if (!$errors) {
            $values = [$f['full_name'], $f['specialization'], $f['bio'] ?: null, $f['experience_years'], $f['email'] ?: null,
                       $f['phone'] ?: null, $f['instagram'] ?: null, $f['is_active']];
            if ($id) {
                $pdo->prepare('UPDATE coaches SET full_name = ?, specialization = ?, bio = ?, experience_years = ?, email = ?, phone = ?, instagram = ?, is_active = ? WHERE coach_id = ?')
                    ->execute(array_merge($values, [$id]));
                if ($photo) {
                    $pdo->prepare('UPDATE coaches SET image = ? WHERE coach_id = ?')->execute([$photo, $id]);
                }
                set_flash('success', 'Coach updated.');
            } else {
                $pdo->prepare('INSERT INTO coaches (full_name, specialization, bio, experience_years, email, phone, instagram, is_active, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute(array_merge($values, [$photo ?? 'assets/images/coaches/default-coach.svg']));
                set_flash('success', 'Coach added. They now appear on the public Coaches page.');
            }
            redirect('manage_coaches.php');
        }
        $editing = array_merge($empty, $f, ['coach_id' => $id]);
    }
}

if (!isset($editing)) {
    $editing = null;
    if (isset($_GET['add'])) {
        $editing = $empty;
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM coaches WHERE coach_id = ?');
        $stmt->execute([(int)$_GET['edit']]);
        $editing = $stmt->fetch() ?: null;
    }
}

$coaches = $pdo->query(
    "SELECT c.*, (SELECT COUNT(*) FROM members m WHERE m.coach_id = c.coach_id) AS members,
            (SELECT COUNT(*) FROM coach_bookings b WHERE b.coach_id = c.coach_id AND b.status = 'pending') AS pending_bookings,
            (SELECT ROUND(AVG(rating),1) FROM reviews r WHERE r.coach_id = c.coach_id AND r.status = 'approved') AS rating
     FROM coaches c ORDER BY c.coach_id"
)->fetchAll();

$layout = 'app';
$pageTitle = 'Coach Management';
$pageScripts = ['assets/js/dashboard.js'];
include __DIR__ . '/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo '<p>' . e($err) . '</p>'; ?></div><?php endif; ?>

<?php if ($editing): ?>
<section class="panel glass reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-user-tie"></i> <?= $editing['coach_id'] ? 'Edit coach' : 'Add new coach' ?></h3><a href="manage_coaches.php" class="btn btn-ghost btn-sm">Cancel</a></div>
    <form method="post" enctype="multipart/form-data" class="form validate-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="coach_id" value="<?= (int)$editing['coach_id'] ?>">
        <div class="form-row">
            <div class="form-group"><label>Full name *</label><input type="text" name="full_name" value="<?= e($editing['full_name']) ?>" required minlength="3"></div>
            <div class="form-group"><label>Specialization *</label><input type="text" name="specialization" value="<?= e($editing['specialization']) ?>" required minlength="3"></div>
        </div>
        <div class="form-group"><label>Biography</label><textarea name="bio" rows="4"><?= e($editing['bio']) ?></textarea></div>
        <div class="form-row three">
            <div class="form-group"><label>Experience (years)</label><input type="number" name="experience_years" min="0" max="60" value="<?= (int)$editing['experience_years'] ?>"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($editing['email']) ?>"></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= e($editing['phone']) ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Instagram</label><input type="text" name="instagram" value="<?= e($editing['instagram']) ?>" placeholder="@username"></div>
            <div class="form-group"><label>Photo (JPG/PNG/WEBP, max 2 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="file-input" data-preview="#photoPreview"></div>
        </div>
        <img id="photoPreview" class="photo-preview" src="<?= e($editing['image'] ?: 'assets/images/coaches/default-coach.svg') ?>" alt="Preview">
        <label class="checkbox"><input type="checkbox" name="is_active" <?= $editing['is_active'] ? 'checked' : '' ?>> Visible on the website</label>
        <button class="btn btn-primary btn-glow" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save coach</button>
    </form>
</section>
<?php endif; ?>

<section class="panel glass <?= $editing ? 'mt-3' : '' ?> reveal">
    <div class="panel-head"><h3><i class="fa-solid fa-people-group"></i> Coaches (<?= count($coaches) ?>)</h3><a href="manage_coaches.php?add=1" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Add coach</a></div>
    <div class="admin-coach-grid">
        <?php foreach ($coaches as $c): ?>
        <article class="admin-coach glass <?= $c['is_active'] ? '' : 'is-hidden' ?>">
            <img src="<?= e($c['image'] ?: 'assets/images/coaches/default-coach.svg') ?>" alt="<?= e($c['full_name']) ?>">
            <div class="admin-coach-body">
                <h4><?= e($c['full_name']) ?></h4>
                <p class="muted small"><?= e($c['specialization']) ?></p>
                <div class="admin-coach-stats">
                    <span><i class="fa-solid fa-users"></i> <?= (int)$c['members'] ?></span>
                    <span><i class="fa-solid fa-star"></i> <?= $c['rating'] ?: '—' ?></span>
                    <span><i class="fa-regular fa-calendar"></i> <?= (int)$c['pending_bookings'] ?> pending</span>
                    <span><i class="fa-solid fa-medal"></i> <?= (int)$c['experience_years'] ?> yrs</span>
                </div>
                <div class="actions">
                    <a href="manage_coaches.php?edit=<?= (int)$c['coach_id'] ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Edit</a>
                    <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="coach_id" value="<?= (int)$c['coach_id'] ?>">
                        <button class="btn btn-ghost btn-sm"><?= $c['is_active'] ? 'Hide' : 'Show' ?></button></form>
                    <form method="post" class="inline-form" data-confirm="Delete coach <?= e($c['full_name']) ?>? Bookings for this coach will also be deleted.">
                        <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="coach_id" value="<?= (int)$c['coach_id'] ?>">
                        <button class="icon-btn danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php include __DIR__ . '/footer.php'; ?>
