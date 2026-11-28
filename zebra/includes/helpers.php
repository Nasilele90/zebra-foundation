<?php
/**
 * Shared helpers: escaping, sessions, CSRF, flash messages, formatting.
 */

require_once __DIR__ . '/../config/config.php';

/* ---------- Session ---------- */

function zfms_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => zf_is_https(),
    ]);
    session_start();
}

/** Admin sessions end after 30 minutes without activity, and 8 hours after sign-in at most. */
const ZFMS_ADMIN_IDLE_SEC = 1800;
const ZFMS_ADMIN_MAX_SEC  = 28800;

function zfms_admin_session_expired(): bool
{
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    $now = time();
    $_SESSION['admin_login_time'] ??= $now;   // sessions from before this feature start their clock now
    $_SESSION['admin_last_seen']  ??= $now;
    return ($now - (int) $_SESSION['admin_last_seen']) > ZFMS_ADMIN_IDLE_SEC
        || ($now - (int) $_SESSION['admin_login_time']) > ZFMS_ADMIN_MAX_SEC;
}

/* ---------- Sign-in throttling ---------- */

/**
 * Account lockout + IP rate limit (admin and student sign-in):
 *   - 5 failed attempts on one account  -> that account is locked for 15 minutes
 *   - 20 failed attempts from one IP    -> that IP is blocked for 15 minutes
 * Lock time counts from the attempt that triggered it. Failures on unknown
 * emails count the same way, so a lock reveals nothing about who is registered.
 */
const ZFMS_LOGIN_MAX_PER_ACCOUNT = 5;
const ZFMS_LOGIN_MAX_PER_IP      = 20;
const ZFMS_LOGIN_WINDOW_SEC      = 900;   // failures are counted within 15 minutes
const ZFMS_LOGIN_LOCK_SEC        = 900;   // lock duration: 15 minutes

/** Seconds until this account / IP may try again (0 = not locked). */
function zfms_login_locked(mysqli $conn, string $scope, string $email): int
{
    $email = strtolower(trim($email));
    return max(zf_throttle_locked_for($conn, $scope . '-acct', $email),
               zf_throttle_locked_for($conn, $scope . '-ip', zf_client_ip()));
}

/**
 * Record a failed sign-in. Returns attempts left before the account locks
 * (0 when this attempt locked it).
 */
function zfms_login_failed(mysqli $conn, string $scope, string $email): int
{
    $email = strtolower(trim($email));
    $acct = zf_throttle_hit($conn, $scope . '-acct', $email, ZFMS_LOGIN_WINDOW_SEC, ZFMS_LOGIN_MAX_PER_ACCOUNT, ZFMS_LOGIN_LOCK_SEC);
    zf_throttle_hit($conn, $scope . '-ip', zf_client_ip(), ZFMS_LOGIN_WINDOW_SEC, ZFMS_LOGIN_MAX_PER_IP, ZFMS_LOGIN_LOCK_SEC);
    if ($acct['locked_until'] > time()) {
        error_log('Sign-in lockout (' . $scope . ') for account hash ' . substr(zf_throttle_ident($email), 0, 12) . ' from ' . zf_client_ip());
        return 0;
    }
    return max(0, ZFMS_LOGIN_MAX_PER_ACCOUNT - $acct['hits']);
}

function zfms_login_succeeded(mysqli $conn, string $scope, string $email): void
{
    zf_throttle_clear($conn, $scope . '-acct', strtolower(trim($email)));
}

/* ---------- Password reset links ---------- */

const ZFMS_RESET_TTL_SEC = 86400;   // reset links are valid for 24 hours

/** Adds the hashed-token column to password_resets on first use (idempotent). */
function zfms_reset_ensure_schema(mysqli $conn): void
{
    static $done = false;
    if ($done) return;
    $conn->query('ALTER TABLE password_resets ADD COLUMN IF NOT EXISTS token_hash CHAR(64) NULL AFTER reset_code');
    $conn->query('CREATE UNIQUE INDEX IF NOT EXISTS uq_reset_token ON password_resets (token_hash)');
    $done = true;
}

/**
 * Absolute base URL of the portal for links in emails. Production uses the
 * fixed SITE_URL from config — never the request's Host header, which an
 * attacker could forge to make the reset email point at their own site.
 */
function zfms_base_url(): string
{
    if (ZFMS_ENV === 'production') {
        return rtrim(SITE_URL, '/');
    }
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/zebra/x.php')), '/');
    return 'http://localhost' . $dir;
}

/** Message for a locked account/IP, with the time remaining. */
function zfms_locked_message(int $seconds): string
{
    $min = max(1, (int) ceil($seconds / 60));
    return 'Too many failed sign-in attempts. For your security this account is locked for 15 minutes. Please try again in '
         . $min . ' minute' . ($min === 1 ? '' : 's') . ', or reset your password.';
}

/** Message after a failed attempt (warns when the lock is close). */
function zfms_failed_message(int $attemptsLeft): string
{
    if ($attemptsLeft <= 0) {
        return zfms_locked_message(ZFMS_LOGIN_LOCK_SEC);
    }
    return 'That email and password don’t match. Check them and try again.'
         . ($attemptsLeft <= 2 ? ' ' . $attemptsLeft . ' attempt' . ($attemptsLeft === 1 ? '' : 's') . ' left before the account is locked for 15 minutes.' : '');
}

/* ---------- Output escaping ---------- */

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/* Back-compat aliases used by older code */
function safe_html($value): string
{
    return e(is_scalar($value) ? (string) $value : '');
}

function safe_strtotime($value)
{
    return !empty($value) ? strtotime($value) : false;
}

/** Student sessions end 30 minutes after sign-in, unless "remember me" was ticked. */
function zfms_student_session_expired(): bool
{
    if (!isset($_SESSION['user_id']) || !empty($_SESSION['remember'])) {
        return false;
    }
    if (!isset($_SESSION['login_time'])) {
        $_SESSION['login_time'] = time(); // session predates this feature — start its clock now
        return false;
    }
    return (time() - (int) $_SESSION['login_time']) > 1800;
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    zfms_session_start();
    if (empty($_SESSION['zfms_csrf'])) {
        $_SESSION['zfms_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['zfms_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    zfms_session_start();
    return isset($_POST['csrf_token'], $_SESSION['zfms_csrf'])
        && hash_equals($_SESSION['zfms_csrf'], (string) $_POST['csrf_token']);
}

/** Abort the request unless the POSTed CSRF token is valid. */
function csrf_require(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !csrf_verify()) {
        http_response_code(403);   // (419 is non-standard; Apache turned it into a 500)
        die('Security token mismatch. Please go back, refresh the page, and try again.');
    }
}

/* ---------- Flash messages ---------- */

function flash_set(string $type, string $message): void
{
    zfms_session_start();
    $_SESSION['zfms_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int,array{type:string,message:string}> */
function flash_pull(): array
{
    zfms_session_start();
    $all = $_SESSION['zfms_flash'] ?? [];
    unset($_SESSION['zfms_flash']);
    return $all;
}

/* ---------- Formatting ---------- */

function time_ago(?string $datetime): string
{
    $ts = safe_strtotime($datetime);
    if ($ts === false) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60)        return 'just now';
    if ($diff < 3600)      return floor($diff / 60) . 'm ago';
    if ($diff < 86400)     return floor($diff / 3600) . 'h ago';
    if ($diff < 604800)    return floor($diff / 86400) . 'd ago';
    return date('M j, Y', $ts);
}

function format_date(?string $date, string $fmt = 'M j, Y'): string
{
    $ts = safe_strtotime($date);
    return $ts === false ? '—' : date($fmt, $ts);
}

function initials(?string $first, ?string $last = null): string
{
    $i = mb_substr(trim((string) $first), 0, 1) . mb_substr(trim((string) $last), 0, 1);
    return strtoupper($i !== '' ? $i : '?');
}

/** Resolve a stored user photo path to a browsable URL, or '' if missing. */
function photo_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return file_exists(__DIR__ . '/../' . $path) ? $path : '';
}

/* ---------- Application status ---------- */

/** Every status an application can be in, in workflow order. */
function zfms_app_statuses(): array
{
    return ['Pending', 'Under Review', 'Under Process', 'Accepted', 'Rejected',
            'Offer Letter Issued', 'Visa Processing', 'Completed'];
}

/** Badge tone for a status — shared by the admin console and student portal. */
function zfms_status_tone(string $status): string
{
    return match ($status) {
        'Accepted', 'Offer Letter Issued', 'Completed'     => 'green',
        'Rejected'                                         => 'red',
        'Under Review', 'Under Process', 'Visa Processing' => 'blue',
        default                                            => 'amber',
    };
}

/**
 * Recompute a student's most recent application status (and phone, which
 * `users` has no other source for) and store them on their `users` row.
 * This denormalized copy lets admin search screens — the messaging
 * recipient picker (ajax_search_students.php) and the payments student
 * picker (ajax_search_payment_students.php) — filter/search hundreds of
 * thousands of students with a single indexed query against `users` alone,
 * instead of joining or scanning `student_applications` on every search.
 *
 * Call after any write that could change which application is "latest"
 * for a user: a new submission (applications_sholarship.php) or a status
 * change on an existing one (admin_view_application.php).
 */
function zfms_sync_latest_status(mysqli $conn, int $userId): void
{
    if ($userId <= 0) {
        return;
    }
    $stmt = $conn->prepare('SELECT status, phone_number FROM student_applications
                            WHERE user_id = ? ORDER BY submitted_at DESC, id DESC LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row    = $stmt->get_result()->fetch_assoc();
    $status = $row['status'] ?? null;
    $phone  = $row['phone_number'] ?? null;
    $stmt->close();

    // COALESCE: an application with no phone on file shouldn't blank out a
    // phone number captured on an earlier one.
    $upd = $conn->prepare('UPDATE users SET latest_application_status = ?, phone = COALESCE(?, phone) WHERE id = ?');
    $upd->bind_param('ssi', $status, $phone, $userId);
    $upd->execute();
    $upd->close();
}

/* ---------- Upload validation ---------- */

/**
 * Validate and store an uploaded file.
 *
 * @param array       $file     One entry of $_FILES
 * @param array       $allowed  Allowed extensions, e.g. ['jpg','jpeg','png']
 * @param string      $prefix   Stored filename prefix
 * @param string      $subdir   Optional folder inside uploads/, e.g. 'offers'
 * @return array{ok:bool, path?:string, error?:string}  path is web-relative (uploads/...)
 */
function handle_upload(array $file, array $allowed, string $prefix = 'file', string $subdir = ''): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed. Please choose a file and try again.'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'File is too large. Maximum size is ' . (MAX_UPLOAD_BYTES / 1048576) . ' MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'error' => 'Invalid file type. Allowed: ' . strtoupper(implode(', ', $allowed)) . '.'];
    }

    // Verify content matches the extension for common types
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $mimeMap = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],  'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];
    if (isset($mimeMap[$ext]) && !in_array($mime, $mimeMap[$ext], true)) {
        return ['ok' => false, 'error' => 'File content does not match its extension.'];
    }

    $subdir = trim(preg_replace('/[^a-z0-9_-]/i', '', $subdir));
    $dir    = UPLOAD_DIR . ($subdir !== '' ? $subdir . '/' : '');
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'Could not prepare the upload directory.'];
    }

    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded file.'];
    }
    return ['ok' => true, 'path' => UPLOAD_URL . ($subdir !== '' ? $subdir . '/' : '') . $name];
}
