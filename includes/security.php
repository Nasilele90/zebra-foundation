<?php
/**
 * Zebra Foundation — shared security helpers.
 * Loaded by connect.php (public site) and zebra/config/config.php (portal),
 * so every PHP page gets the same session, logging and header hardening.
 *
 * Contains no secrets — safe to deploy.
 */

if (defined('ZF_SECURITY_LOADED')) {
    return;
}
define('ZF_SECURITY_LOADED', true);

/* ---------- Request facts ---------- */

/** True when the current request arrived over HTTPS (directly or via the host's proxy). */
function zf_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/**
 * Client IP used as a throttle key. Only REMOTE_ADDR is trusted — headers
 * such as X-Forwarded-For are client-controlled and would let an attacker
 * dodge the limits by sending a new fake IP with every request.
 */
function zf_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

/* ---------- Session hardening (applies to every session_start()) ---------- */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.use_strict_mode', '1');   // reject attacker-chosen session IDs
    ini_set('session.use_only_cookies', '1');  // never accept IDs from the URL
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');   // JS cannot read the session cookie
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.cookie_secure', zf_is_https() ? '1' : '0');
    // (session ID length/entropy: PHP 8.4+ defaults are already strong; the
    //  sid_length / sid_bits_per_character settings are deprecated there.)
}

/**
 * Issue a fresh session ID after a privilege change (sign-in), so an ID
 * planted or observed before sign-in is useless afterwards.
 */
function zf_session_regenerate(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

/** Fully end the session: data, server-side file and the browser cookie. */
function zf_session_destroy(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/* ---------- Response headers (PHP pages; .htaccess covers static files) ---------- */

if (!headers_sent() && PHP_SAPI !== 'cli') {
    header_remove('X-Powered-By');
    if (zf_is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/* ---------- Private error log (production) ---------- */

/**
 * Point PHP's error log at private/logs/ (outside the web root) when that
 * folder exists or can be created. Errors are never shown to visitors in
 * production — display_errors is switched off by the config files.
 */
function zf_use_private_error_log(): void
{
    $siteRoot = dirname(__DIR__);
    foreach ([dirname($siteRoot) . '/private', dirname($siteRoot, 2) . '/private'] as $private) {
        if (is_dir($private)) {
            $logDir = $private . '/logs';
            if (is_dir($logDir) || @mkdir($logDir, 0750, true)) {
                if (is_writable($logDir)) {
                    ini_set('error_log', $logDir . '/php-errors.log');
                }
            }
            return;
        }
    }
}

/* ---------- Brute-force / abuse throttle (database backed) ---------- */

/**
 * Throttle table. Created (and upgraded) on first use so production needs no
 * manual migration (the Hostinger DB user owns its database and may CREATE/ALTER).
 *   hits / window_start : attempts counted in a rolling window (rate limiting)
 *   locked_until        : unix time until which this identifier is locked out
 */
function zf_throttle_ensure_table(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $conn->query(
        'CREATE TABLE IF NOT EXISTS security_throttle (
            scope        VARCHAR(32)  NOT NULL,
            ident        CHAR(64)     NOT NULL,
            hits         INT UNSIGNED NOT NULL DEFAULT 0,
            window_start INT UNSIGNED NOT NULL,
            locked_until INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (scope, ident),
            KEY idx_window (window_start)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    // Tables created before lockouts existed get the column added once.
    $conn->query('ALTER TABLE security_throttle ADD COLUMN IF NOT EXISTS locked_until INT UNSIGNED NOT NULL DEFAULT 0');
    $done = true;
}

/** Hash the identifier so raw emails/IPs are not stored in this table. */
function zf_throttle_ident(string $ident): string
{
    return hash('sha256', strtolower(trim($ident)));
}

/** Current row for (scope, identifier), or null. */
function zf_throttle_row(mysqli $conn, string $scope, string $ident): ?array
{
    zf_throttle_ensure_table($conn);
    $id   = zf_throttle_ident($ident);
    $stmt = $conn->prepare('SELECT hits, window_start, locked_until FROM security_throttle WHERE scope = ? AND ident = ?');
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('ss', $scope, $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/**
 * Is this (scope, identifier) blocked right now — either locked out, or
 * over $max attempts inside the rolling window? Records nothing.
 */
function zf_throttle_blocked(mysqli $conn, string $scope, string $ident, int $max, int $windowSec): bool
{
    try {
        $row = zf_throttle_row($conn, $scope, $ident);
        if (!$row) {
            return false;
        }
        if ((int) $row['locked_until'] > time()) {
            return true;
        }
        return (time() - (int) $row['window_start']) < $windowSec && (int) $row['hits'] >= $max;
    } catch (Throwable $e) {
        error_log('zf_throttle_blocked: ' . $e->getMessage());
        return false; // fail open: never lock everyone out because of a DB hiccup
    }
}

/** Seconds left on a lockout for (scope, identifier); 0 when not locked. */
function zf_throttle_locked_for(mysqli $conn, string $scope, string $ident): int
{
    try {
        $row = zf_throttle_row($conn, $scope, $ident);
        return $row ? max(0, (int) $row['locked_until'] - time()) : 0;
    } catch (Throwable $e) {
        error_log('zf_throttle_locked_for: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Record one attempt for (scope, identifier). A new window starts once the
 * old one has passed. With $lockAfter > 0: when the count reaches
 * $lockAfter, the identifier is locked for $lockSeconds (counted from that
 * attempt) and the counter restarts, so after the lock it gets a fresh set.
 *
 * @return array{hits:int, locked_until:int}
 */
function zf_throttle_hit(mysqli $conn, string $scope, string $ident, int $windowSec, int $lockAfter = 0, int $lockSeconds = 0): array
{
    $out = ['hits' => 0, 'locked_until' => 0];
    try {
        zf_throttle_ensure_table($conn);
        $id   = zf_throttle_ident($ident);
        $now  = time();
        $cut  = $now - $windowSec;
        $stmt = $conn->prepare(
            'INSERT INTO security_throttle (scope, ident, hits, window_start, locked_until) VALUES (?, ?, 1, ?, 0)
             ON DUPLICATE KEY UPDATE
                hits         = IF(window_start < ?, 1, hits + 1),
                window_start = IF(window_start < ?, VALUES(window_start), window_start)'
        );
        if (!$stmt) {
            return $out;
        }
        $stmt->bind_param('ssiii', $scope, $id, $now, $cut, $cut);
        $stmt->execute();
        $stmt->close();

        if ($lockAfter > 0 && $lockSeconds > 0) {
            $until = $now + $lockSeconds;
            $stmt = $conn->prepare('UPDATE security_throttle SET locked_until = ?, hits = 0, window_start = ?
                                    WHERE scope = ? AND ident = ? AND hits >= ?');
            $stmt->bind_param('iissi', $until, $now, $scope, $id, $lockAfter);
            $stmt->execute();
            $stmt->close();
        }

        $row = zf_throttle_row($conn, $scope, $ident);
        if ($row) {
            $out = ['hits' => (int) $row['hits'], 'locked_until' => (int) $row['locked_until']];
        }

        // Light housekeeping: drop stale rows (never active locks), ~1% of the time.
        if (random_int(1, 100) === 1) {
            $old = $now - 86400;
            $conn->query('DELETE FROM security_throttle WHERE window_start < ' . (int) $old . ' AND locked_until < ' . (int) $now);
        }
    } catch (Throwable $e) {
        error_log('zf_throttle_hit: ' . $e->getMessage());
    }
    return $out;
}
/** Forget attempts for (scope, identifier) — e.g. after a successful sign-in. */
function zf_throttle_clear(mysqli $conn, string $scope, string $ident): void
{
    try {
        zf_throttle_ensure_table($conn);
        $id   = zf_throttle_ident($ident);
        $stmt = $conn->prepare('DELETE FROM security_throttle WHERE scope = ? AND ident = ?');
        if ($stmt) {
            $stmt->bind_param('ss', $scope, $id);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        error_log('zf_throttle_clear: ' . $e->getMessage());
    }
}

/* ---------- Public-form anti-bot token ---------- */

/**
 * One-time-per-page form token for public forms (CSRF + bot filter).
 * Stores the token and the time the form was rendered in the session.
 */
function zf_form_token(string $form): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    $_SESSION['zf_form'][$form] = ['t' => bin2hex(random_bytes(16)), 'at' => time()];
    return $_SESSION['zf_form'][$form]['t'];
}

/**
 * Validate a posted public-form token. Rejects a missing/wrong token
 * (CSRF or a bot posting directly) and inhumanly fast submissions.
 */
function zf_form_token_ok(string $form, mixed $posted, int $minSeconds = 3): bool
{
    // mixed: a crafted request can post an array (zf_form[]=x) — reject, don't crash
    $saved = $_SESSION['zf_form'][$form] ?? null;
    if (!$saved || !is_string($posted) || $posted === '' || !hash_equals((string) $saved['t'], $posted)) {
        return false;
    }
    $elapsed = time() - (int) $saved['at'];
    return $elapsed >= $minSeconds && $elapsed <= 21600;
}

/* ---------- Input helpers ---------- */

/** Trimmed string from $_POST, cut to $max characters (multibyte-safe). */
function zf_post_str(string $key, int $max = 255): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $max);
}
