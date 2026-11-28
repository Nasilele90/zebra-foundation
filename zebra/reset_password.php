<?php
/**
 * Password reset — step 2: arrive from the emailed link, choose a new password.
 *   reset_password.php?token=<64 hex>  -> token checked, moved into the session,
 *                                         redirect to a clean URL (keeps the token
 *                                         out of browser history / referrers)
 * Links are valid for 24 hours and work once.
 */
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';

zfms_session_start();
csrf_require();
header('Referrer-Policy: no-referrer');
zfms_reset_ensure_schema($conn);

/** The reset row for a raw token, or null if unknown/expired. */
function zfms_reset_lookup(mysqli $conn, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    zfms_reset_ensure_schema($conn);
    $hash = hash('sha256', $token);
    $now  = date('Y-m-d H:i:s');
    $stmt = $conn->prepare('SELECT id, email, expires_at FROM password_resets WHERE token_hash = ? AND expires_at > ? LIMIT 1');
    $stmt->bind_param('ss', $hash, $now);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/* Link clicked: validate, stash in session, clean redirect */
if (isset($_GET['token'])) {
    $tok = (string) $_GET['token'];
    if (zf_throttle_blocked($conn, 'reset-link-ip', zf_client_ip(), 30, 3600)) {
        $_SESSION['reset_state'] = 'blocked';
    } elseif (zfms_reset_lookup($conn, $tok)) {
        $_SESSION['reset_token'] = $tok;
        $_SESSION['reset_state'] = 'ok';
    } else {
        zf_throttle_hit($conn, 'reset-link-ip', zf_client_ip(), 3600);
        unset($_SESSION['reset_token']);
        $_SESSION['reset_state'] = 'invalid';
    }
    header('Location: reset_password.php');
    exit;
}

$token = (string) ($_SESSION['reset_token'] ?? '');
$reset = $token !== '' ? zfms_reset_lookup($conn, $token) : null;
$state = $_SESSION['reset_state'] ?? ($reset ? 'ok' : 'none');
if (!$reset && $state === 'ok') {
    $state = 'invalid';            // expired while the page was open
}
if ($state !== 'ok') {
    unset($_SESSION['reset_state']);   // show the notice once
}

$error = '';
$done  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $reset) {
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');
    if (strlen($password) < 8) {
        $error = 'Your new password must be at least 8 characters.';
    } elseif (strlen($password) > 200) {
        $error = 'That password is too long.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare('UPDATE users SET password = ? WHERE email = ?');
        $upd->bind_param('ss', $hash, $reset['email']);
        $ok = $upd->execute();
        $upd->close();
        if ($ok) {
            $del = $conn->prepare('DELETE FROM password_resets WHERE email = ?');   // single use: burn every link
            $del->bind_param('s', $reset['email']);
            $del->execute();
            $del->close();
            zf_throttle_clear($conn, 'student-acct', strtolower($reset['email']));   // lift any sign-in lock
            unset($_SESSION['reset_token'], $_SESSION['reset_state']);
            session_regenerate_id(true);
            $done = true;
        } else {
            $error = 'Your password could not be updated. Please try again.';
        }
    }
}

zfms_head('Set new password', false, ['auth' => true, 'robots' => 'noindex, nofollow']);
zfms_auth_start('Almost back in.',
    'Choose a new password for your Zebra Foundation student account.',
    ['bg' => 'assets/imgs/stby.jpg']);
?>
      <h2>Set a new password</h2>

      <?php if ($done): ?>
        <?= ui_alert('success', 'Password updated. You can sign in with your new password now.', false) ?>
        <p class="alt-link"><a class="btn btn-primary btn-lg btn-block" href="User.php">Sign in</a></p>

      <?php elseif (!$reset): ?>
        <?= ui_alert('error', $state === 'blocked'
            ? 'Too many invalid reset links were opened from your network. Please wait an hour and try again.'
            : ($state === 'invalid'
                ? 'This reset link is invalid, has already been used or has expired. Links are valid for 24 hours — request a new one below.'
                : 'Open the reset link from your email to choose a new password.'), false) ?>
        <p class="alt-link"><a class="btn btn-primary btn-lg btn-block" href="request_reset.php">Email me a new reset link</a></p>
        <p class="alt-link">Remembered it? <a href="User.php">Sign in</a></p>

      <?php else: ?>
        <p class="auth-sub">For <b><?= e($reset['email']) ?></b> · link valid until <?= e(date('j M Y, H:i', strtotime($reset['expires_at']))) ?></p>
        <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>

        <form method="POST" data-once>
          <?= csrf_field() ?>
          <div class="field">
            <label for="password">New password</label>
            <div class="pw-wrap">
              <input type="password" id="password" name="password" required minlength="8" data-strength="#pwbar"
                     autocomplete="new-password" placeholder="8+ characters" autofocus>
              <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            </div>
            <div class="pw-meter"><span id="pwbar"></span></div>
          </div>
          <div class="field">
            <label for="confirm_password">Confirm new password</label>
            <div class="pw-wrap">
              <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Type it again">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Updating…">
            <i class="fa-solid fa-key lbl-ico"></i>
            <i class="fa-solid fa-circle-notch spin"></i>
            Update password
          </button>
        </form>
        <p class="alt-link">Need a new link? <a href="request_reset.php">Request one</a></p>
      <?php endif; ?>
<?php zfms_auth_end(); ?>
