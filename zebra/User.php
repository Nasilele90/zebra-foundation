<?php
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';

zfms_session_start();
csrf_require();

if (isset($_SESSION['user_email'], $_SESSION['user_id'])) {
    header('Location: student.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($lockedFor = zfms_login_locked($conn, 'student', mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 190))) > 0) {
    $error = zfms_locked_message($lockedFor);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 190);
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $conn->prepare('SELECT id, password, email_verified FROM users WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if (($user = $result->fetch_assoc()) && password_verify($password, $user['password'])) {
        zfms_login_succeeded($conn, 'student', $email);
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $up = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $up->bind_param('si', $newHash, $user['id']);
            $up->execute();
            $up->close();
        }
        zf_session_regenerate();   // new session ID on sign-in (anti session-fixation)
        if ((int) $user['email_verified'] !== 1) {
            /* Right password, but the address was never confirmed —
               send them to the code screen instead of signing in. */
            $_SESSION['verify_pending_email'] = strtolower($email);
            header('Location: verify_email.php?from=login');
            exit;
        }
        $_SESSION['user_email'] = $email;
        $_SESSION['user_id']    = (int) $user['id'];
        $_SESSION['login_time'] = time();
        $_SESSION['remember']   = !empty($_POST['remember']);

        if (!empty($_POST['remember'])) {
            // Re-issue the session cookie with a 30-day lifetime.
            $p = session_get_cookie_params();
            setcookie(session_name(), session_id(), [
                'expires'  => time() + 30 * 86400,
                'path'     => $p['path'],
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => $p['secure'],
            ]);
        }

        $upd = $conn->prepare("UPDATE users SET last_activity = NOW(), status = 'online' WHERE id = ?");
        $upd->bind_param('i', $user['id']);
        $upd->execute();
        $upd->close();

        header('Location: student.php');
        exit;
    }
    $error = zfms_failed_message(zfms_login_failed($conn, 'student', $email));
    $stmt->close();
}

zfms_head('Sign in', false, [
    'auth'        => true,
    'description' => 'Sign in to the Zebra Foundation Student Portal to track your scholarship applications, admission letters, visa progress, payments and travel plans.',
    'robots'      => 'noindex, follow',
    'image'       => '../assets/images/review/impact/impact-a.jpg',
]);
zfms_auth_start('Your journey to global education starts here.',
    'Track your scholarship applications, messages and travel plans, all in one place.');
?>
      <h2>Welcome back</h2>
      <p class="auth-sub">Sign in to continue your scholarship journey.</p>

      <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>
      <?php if (isset($_GET['expired'])): ?><?= ui_alert('info', 'You were signed out after 30 minutes. Please sign in again.', false) ?><?php endif; ?>

      <form method="POST" data-once novalidate>
        <?= csrf_field() ?>
        <div class="ffield">
          <input type="email" id="email" name="email" placeholder="you@example.com" required autofocus
                 autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
          <label for="email">Email address</label>
        </div>
        <div class="ffield pw-wrap">
          <input type="password" id="password" name="password" placeholder="Your password" required
                 autocomplete="current-password">
          <label for="password">Password</label>
          <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
        </div>
        <div class="auth-row">
          <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
          <a href="request_reset.php">Forgot password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Signing in…">
          <i class="fa-solid fa-arrow-right-to-bracket lbl-ico"></i>
          <i class="fa-solid fa-circle-notch spin"></i>
          Sign in
        </button>
      </form>

      <div class="zfa-divider">New to Zebra Foundation?</div>
      <a class="zfa-create" href="login.php"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Create your free account</a>

      <p class="zfa-staff"><a href="admin_login.php"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Staff sign-in</a></p>
<?php zfms_auth_end(); ?>
