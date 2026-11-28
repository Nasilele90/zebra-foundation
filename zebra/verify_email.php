<?php
/**
 * Email verification — enter the 6-digit code sent at registration.
 * Accounts stay unusable (sign-in refused) until verified here.
 */
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/email_verification.php';

zfms_session_start();
csrf_require();

$pending = (string) ($_SESSION['verify_pending_email'] ?? '');
if ($pending === '') {
    header('Location: User.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, first_name, email_verified, verify_code, verify_expires FROM users WHERE email = ?');
$stmt->bind_param('s', $pending);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    unset($_SESSION['verify_pending_email']);
    header('Location: login.php');
    exit;
}

$error    = '';
$notice   = '';
$verified = (bool) $user['email_verified'];

if (!$verified && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['resend'])) {
        $lastSent = (int) ($_SESSION['verify_last_sent'] ?? 0);
        if (time() - $lastSent < 60) {
            $error = 'Please wait a minute before requesting another code.';
        } elseif (verification_send_code($conn, (int) $user['id'], $pending, $user['first_name'])) {
            $_SESSION['verify_last_sent'] = time();
            $_SESSION['verify_attempts']  = 0;
            $notice = 'A new code is on its way to ' . $pending . '. Check your spam folder too.';
        } else {
            $error = 'We could not send the email right now. Please try again shortly.';
        }
    } else {
        $code = preg_replace('/\D/', '', (string) ($_POST['code'] ?? ''));
        $attempts = (int) ($_SESSION['verify_attempts'] ?? 0);

        if ($attempts >= 6) {
            $error = 'Too many wrong attempts. Request a new code below.';
        } elseif ($code === '' || $user['verify_code'] === null) {
            $error = 'Enter the 6-digit code from your email.';
        } elseif (strtotime((string) $user['verify_expires']) < time()) {
            $error = 'That code has expired. Request a new one below.';
        } elseif (!hash_equals((string) $user['verify_code'], $code)) {
            $_SESSION['verify_attempts'] = $attempts + 1;
            $error = 'That code is not right. Check the email and try again.';
        } else {
            $upd = $conn->prepare('UPDATE users SET email_verified = 1, verify_code = NULL, verify_expires = NULL WHERE id = ?');
            $upd->bind_param('i', $user['id']);
            $upd->execute();
            $upd->close();
            unset($_SESSION['verify_pending_email'], $_SESSION['verify_attempts'], $_SESSION['verify_last_sent']);
            $verified = true;
        }
    }
}

$fromLogin = isset($_GET['from']) && $_GET['from'] === 'login';

zfms_head('Verify your email', false, ['auth' => true]);
zfms_auth_start('One last step.',
    'Confirm your email address and your scholarship journey begins.',
    ['bg' => 'assets/imgs/study.jpg']);
?>
      <h2>Check your inbox 📬</h2>
      <p class="auth-sub">
        <?php if ($verified): ?>
          Your email is confirmed.
        <?php else: ?>
          We sent a 6-digit code to <b><?= e($pending) ?></b>.
        <?php endif; ?>
      </p>

      <?php if ($verified): ?>
        <?= ui_alert('success', 'Email verified! Your account is active — taking you to sign in…', false) ?>
        <meta http-equiv="refresh" content="2;url=User.php">
        <p class="alt-link"><a href="User.php">Continue to sign in</a></p>
      <?php else: ?>

        <?php if ($fromLogin && $error === '' && $notice === ''): ?>
          <?= ui_alert('warning', 'Your email isn\'t verified yet. Enter the code we sent you, or request a new one below.', false) ?>
        <?php endif; ?>
        <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>
        <?php if ($notice !== ''): ?><?= ui_alert('success', $notice, false) ?><?php endif; ?>

        <form method="POST" data-once>
          <?= csrf_field() ?>
          <div class="field">
            <label for="code">Verification code <span class="req">*</span></label>
            <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code"
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="••••••"
                   style="text-align:center;font-size:24px;letter-spacing:.45em;font-weight:700">
            <div class="help">The code expires <?= VERIFY_CODE_TTL_MIN ?> minutes after it was sent.</div>
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Checking…">
            <i class="fa-solid fa-circle-check lbl-ico"></i>
            <i class="fa-solid fa-circle-notch spin"></i>
            Verify my email
          </button>
        </form>

        <form method="POST" style="margin-top:10px">
          <?= csrf_field() ?>
          <button type="submit" name="resend" value="1" class="btn btn-ghost btn-block">
            <i class="fa-solid fa-paper-plane"></i> Send a new code
          </button>
        </form>

        <p class="alt-link">Wrong email address? <a href="login.php">Register again</a></p>
      <?php endif; ?>
<?php zfms_auth_end(); ?>
