<?php
/**
 * Password reset — step 1: email the student a one-time reset LINK.
 *   - link valid for 24 hours, single use; any older links are revoked
 *   - only a SHA-256 hash of the token is stored (a DB leak can't be used to reset)
 *   - same answer whether or not the email is registered (no account discovery)
 *   - rate limited per IP and per email so the form can't flood an inbox
 */
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

zfms_session_start();
csrf_require();
zfms_reset_ensure_schema($conn);   // adds password_resets.token_hash on first run (no-op afterwards)

$error = '';
$sent  = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 150));

    $tooMany = zf_throttle_blocked($conn, 'reset-req-ip', zf_client_ip(), 5, 3600)
            || zf_throttle_blocked($conn, 'reset-req-acct', $email, 3, 3600);

    $user = null;
    if (!$tooMany && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        zf_throttle_hit($conn, 'reset-req-ip', zf_client_ip(), 3600);
        zf_throttle_hit($conn, 'reset-req-acct', $email, 3600);
        $stmt = $conn->prepare('SELECT id, first_name, email FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }

    if ($tooMany) {
        $error = 'Too many reset requests. Please wait an hour and try again.';
    } elseif (!$user) {
        $sent = true;   // identical response for unknown emails
    } else {
        zfms_reset_ensure_schema($conn);
        $token   = bin2hex(random_bytes(32));                 // 256-bit, emailed only
        $hash    = hash('sha256', $token);                    // only the hash is stored
        $expires = date('Y-m-d H:i:s', time() + ZFMS_RESET_TTL_SEC);
        $empty   = '';

        $del = $conn->prepare('DELETE FROM password_resets WHERE email = ?');   // revoke older links
        $del->bind_param('s', $user['email']);
        $del->execute();
        $del->close();
        $ins = $conn->prepare('INSERT INTO password_resets (email, reset_code, token_hash, expires_at) VALUES (?, ?, ?, ?)');
        $ins->bind_param('ssss', $user['email'], $empty, $hash, $expires);
        $ok = $ins->execute();
        $ins->close();

        $link = zfms_base_url() . '/reset_password.php?token=' . $token;
        $name = e($user['first_name'] ?: 'there');

        $mail = new PHPMailer(true);
        try {
            if (!$ok) {
                throw new Exception('could not store reset token');
            }
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USER;
            $mail->Password   = MAIL_PASS;
            $mail->SMTPSecure = 'tls';
            $mail->Port       = MAIL_PORT;
            $mail->CharSet    = 'UTF-8';
            $mail->setFrom(MAIL_USER, MAIL_FROM_NAME);
            zf_mail_reply_to_admin($mail);   // replies go to the admin inbox, not noreply@
            $mail->addAddress($user['email'], $user['first_name']);
            $mail->isHTML(true);
            $mail->Subject = 'Reset your Zebra Foundation password';
            $mail->Body =
                '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#F5F7F5">'
              . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F5F7F5;padding:28px 12px"><tr><td align="center">'
              . '<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;font-family:Segoe UI,Arial,sans-serif">'
              . '<tr><td style="background:#0E3B2C;padding:22px 24px"><div style="color:#ffffff;font-size:18px;font-weight:700;letter-spacing:.04em">ZEBRA FOUNDATION</div>'
              . '<div style="color:#9CC3B2;font-size:12px;margin-top:2px">Password reset</div></td></tr>'
              . '<tr><td style="padding:28px 24px">'
              . '<p style="margin:0 0 10px;font-size:15px;color:#141B17">Hi ' . $name . ',</p>'
              . '<p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#5F6B64">We received a request to reset the password for your student account. Click the button to choose a new password.</p>'
              . '<table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr><td style="border-radius:11px;background:#176448">'
              . '<a href="' . e($link) . '" style="display:inline-block;padding:13px 30px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none">Reset my password</a></td></tr></table>'
              . '<p style="margin:22px 0 0;font-size:12.5px;line-height:1.6;color:#8A948D">This link is valid for <b>24 hours</b> and can be used once. If you didn’t ask to reset your password, ignore this email — your password stays the same.</p>'
              . '<p style="margin:14px 0 0;font-size:11.5px;color:#8A948D;word-break:break-all">Or open: ' . e($link) . '</p>'
              . '</td></tr></table></td></tr></table></body></html>';
            $mail->AltBody = "Reset your Zebra Foundation password (valid for 24 hours, single use):\n" . $link
                           . "\n\nIf you didn't ask for this, ignore this email.";
            $mail->send();
            $sent = true;
        } catch (Exception $ex) {
            error_log('Password reset email failed: ' . ($mail->ErrorInfo ?: $ex->getMessage()));
            $error = 'The reset email could not be sent right now. Please try again in a few minutes.';
        }
    }
}

zfms_head('Reset password', false, ['auth' => true]);
zfms_auth_start('Locked out? It happens.',
    'We’ll email you a secure link so you can set a new password and get back to your journey.',
    ['bg' => 'assets/imgs/stby.jpg']);
?>
      <h2>Reset your password</h2>
      <p class="auth-sub">Enter the email you registered with.</p>

      <?php if ($sent): ?>
        <?= ui_alert('success', 'If an account uses that email, a reset link is on its way. Check your inbox (and spam folder). The link is valid for 24 hours.', false) ?>
        <p class="alt-link"><a href="User.php">Back to sign in</a></p>
      <?php else: ?>

      <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>

      <form method="POST" data-once>
        <?= csrf_field() ?>
        <div class="ffield">
          <input type="email" id="email" name="email" placeholder="you@example.com" required autofocus autocomplete="email">
          <label for="email">Email address</label>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Sending link…">
          <i class="fa-solid fa-envelope lbl-ico"></i>
          <i class="fa-solid fa-circle-notch spin"></i>
          Email me a reset link
        </button>
      </form>

      <p class="alt-link">Remembered it? <a href="User.php">Sign in</a></p>
      <?php endif; ?>
<?php zfms_auth_end(); ?>
