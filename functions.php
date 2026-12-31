<?php
/**
 * functions.php
 * Small reusable helper functions used by all pages.
 */

/** Escape output to prevent XSS. Always use e() when printing user data. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Redirect to another page and stop the script. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Store a one-time message shown on the next page (success / error / info). */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return and clear all flash messages. */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ---------------- CSRF protection ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to put inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Check the token of a POST request; stop if it is invalid. */
function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

/* ---------------- Input helpers ---------------- */

/** Trimmed POST value (string). */
function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}

/** Return $value only if it is one of the allowed options, otherwise $default. */
function allowed(string $value, array $options, string $default): string
{
    return in_array($value, $options, true) ? $value : $default;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------------- Formatting ---------------- */

function money($amount): string
{
    return CURRENCY . number_format((float)$amount, 2);
}

function nice_date(?string $date, string $format = 'M d, Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

/** "muscle_building" -> "Muscle Building" */
function label(?string $value): string
{
    return ucwords(str_replace('_', ' ', (string)$value));
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/* ---------------- Fixed option lists (match the ENUMs in the database) ---------------- */

const FITNESS_GOALS     = ['weight_loss', 'muscle_building', 'fat_loss', 'body_fitness', 'general_health'];
const ACTIVITY_LEVELS   = ['sedentary', 'light', 'moderate', 'active', 'very_active'];
const EXPERIENCE_LEVELS = ['beginner', 'intermediate', 'advanced'];
const GENDERS           = ['male', 'female', 'other', 'prefer_not'];
const DIET_PREFERENCES  = ['no_preference', 'mediterranean', 'high_protein', 'vegetarian', 'vegan', 'keto', 'halal', 'pescatarian'];
const PAYMENT_METHODS   = ['cash', 'card', 'bank_transfer', 'online'];

/** Print <option> tags and select the current value. */
function options(array $values, ?string $selected): string
{
    $html = '';
    foreach ($values as $v) {
        $html .= '<option value="' . e($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . e(label($v)) . '</option>';
    }
    return $html;
}

/* ---------------- Fitness calculations ---------------- */

function calculate_bmi(float $weightKg, float $heightCm): float
{
    if ($heightCm <= 0) {
        return 0;
    }
    $m = $heightCm / 100;
    return round($weightKg / ($m * $m), 1);
}

/** WHO adult BMI categories. */
function bmi_category(float $bmi): string
{
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25)   return 'Normal weight';
    if ($bmi < 30)   return 'Overweight';
    return 'Obesity';
}

function age_from_dob(?string $dob): ?int
{
    if (!$dob) return null;
    return (int)(new DateTime($dob))->diff(new DateTime('today'))->y;
}

/* ---------------- Database helpers ---------------- */

/** Read a website setting (cached for the request). */
function setting(string $key, string $default = ''): string
{
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach ($pdo->query('SELECT setting_key, setting_value FROM site_settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (PDOException $e) {
            // table missing -> defaults are used
        }
    }
    return $cache[$key] ?? $default;
}

/** Member row (with user info) for a user id, or null. */
function get_member_by_user(int $userId): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT m.*, u.full_name, u.email, u.phone, u.created_at AS account_created
         FROM members m JOIN users u ON u.user_id = m.user_id
         WHERE m.user_id = ?'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/** Current active subscription of a member (null if none). */
function get_active_subscription(int $memberId): ?array
{
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT s.*, p.plan_name, p.price, p.duration_months
         FROM subscriptions s JOIN membership_plans p ON p.plan_id = s.plan_id
         WHERE s.member_id = ? AND s.status = 'active' AND s.end_date >= CURDATE()
         ORDER BY s.end_date DESC LIMIT 1"
    );
    $stmt->execute([$memberId]);
    return $stmt->fetch() ?: null;
}

/** Automatically mark finished subscriptions as expired. */
function expire_old_subscriptions(): void
{
    global $pdo;
    $pdo->exec("UPDATE subscriptions SET status = 'expired' WHERE status = 'active' AND end_date < CURDATE()");
}

/** Unique payment reference like PAY-20261117-AB12CD */
function generate_reference(): string
{
    return 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Create a subscription + its payment in ONE transaction.
 * If the member already has an active plan, the new one starts when it ends.
 */
function create_subscription(int $memberId, int $planId, string $method, string $paymentStatus = 'completed'): int
{
    global $pdo;
    $plan = $pdo->prepare('SELECT * FROM membership_plans WHERE plan_id = ? AND is_active = 1');
    $plan->execute([$planId]);
    $plan = $plan->fetch();
    if (!$plan) {
        throw new RuntimeException('Selected plan does not exist.');
    }

    $current = get_active_subscription($memberId);
    $start   = $current ? $current['end_date'] : date('Y-m-d');
    $end     = date('Y-m-d', strtotime($start . ' +' . (int)$plan['duration_months'] . ' months'));

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO subscriptions (member_id, plan_id, start_date, end_date, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$memberId, $planId, $start, $end, 'active']);
        $subId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO payments (member_id, subscription_id, amount, payment_method, status, reference_no) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$memberId, $subId, $plan['price'], $method, $paymentStatus, generate_reference()]);

        $pdo->commit();
        return $subId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Status pill CSS class for a value. */
function badge(string $status): string
{
    $map = [
        'active' => 'success', 'completed' => 'success', 'approved' => 'success', 'confirmed' => 'success',
        'pending' => 'warning', 'expired' => 'muted', 'cancelled' => 'danger', 'rejected' => 'danger',
        'refunded' => 'info', 'failed' => 'danger', 'ai' => 'gold', 'fallback' => 'info',
    ];
    return '<span class="badge badge-' . ($map[$status] ?? 'muted') . '">' . e(label($status)) . '</span>';
}

/** Stars for a 1-5 rating. */
function stars(int $rating): string
{
    $html = '<span class="stars" aria-label="' . $rating . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fa-' . ($i <= $rating ? 'solid' : 'regular') . ' fa-star"></i>';
    }
    return $html . '</span>';
}
