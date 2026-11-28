<?php
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';

zfms_session_start();
csrf_require();

if (isset($_SESSION['admin_email'], $_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

$error = isset($_GET['expired']) ? 'You were signed out after a period of inactivity. Please sign in again.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 190);
    $password = (string) ($_POST['password'] ?? '');

    if (($lockedFor = zfms_login_locked($conn, 'admin', $email)) > 0) {
        $error = zfms_locked_message($lockedFor);
    } else {
        $stmt = $conn->prepare('SELECT id, password FROM admin_users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        $admin_id = null;
        $hashed_password = '';
        if ($stmt->num_rows === 1) {
            $stmt->bind_result($admin_id, $hashed_password);
            $stmt->fetch();
        }
        $stmt->close();

        if ($admin_id !== null && password_verify($password, (string) $hashed_password)) {
            zfms_login_succeeded($conn, 'admin', $email);

            /* Upgrade the stored hash if PHP's default algorithm/cost has moved on. */
            if (password_needs_rehash((string) $hashed_password, PASSWORD_DEFAULT)) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $up = $conn->prepare('UPDATE admin_users SET password = ? WHERE id = ?');
                $up->bind_param('si', $newHash, $admin_id);
                $up->execute();
                $up->close();
            }

            zf_session_regenerate();   // new session ID on privilege change (anti session-fixation)
            $_SESSION['admin_email']      = $email;
            $_SESSION['admin_id']         = (int) $admin_id;
            $_SESSION['admin_login_time'] = time();
            $_SESSION['admin_last_seen']  = time();
            header('Location: admin_dashboard.php');
            exit;
        }

        $error = zfms_failed_message(zfms_login_failed($conn, 'admin', $email));
    }
}

zfms_head('Staff sign-in', false, [
    'auth'        => true,
    'description' => 'Restricted sign-in for Zebra Foundation staff to manage students, scholarships, applications and messages.',
    'robots'      => 'noindex, nofollow',
    'image'       => '../assets/images/review/impact/impact-i.jpg',
]);
zfms_auth_start('Every scholarship starts with someone who said yes.',
    'The console behind Zebra Foundation: students, scholarships, applications and conversations, managed from one calm place.',
    [
        'bg'      => '../assets/images/review/impact/impact-i.jpg',
        'label'   => 'Admin console',
        'eyebrow' => 'Staff only',
        'points'  => [
            ['fa-award',          'Scholarship management', 'Publish, edit and close opportunities'],
            ['fa-file-signature', 'Application review',     'Track every student from application to arrival'],
            ['fa-comments',       'Student messaging',      'Answer questions from one shared inbox'],
        ],
        'secure'  => 'Restricted area for authorised staff',
    ]);
?>
      <span class="zfa-badge"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Restricted access</span>
      <h2>Staff sign-in</h2>
      <p class="auth-sub">For Zebra Foundation administrators only.</p>

      <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>

      <form method="POST" data-once novalidate>
        <?= csrf_field() ?>
        <div class="ffield">
          <input type="email" id="email" name="email" placeholder="you@zebrafoundation.org" required autofocus
                 autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
          <label for="email">Admin email</label>
        </div>
        <div class="ffield pw-wrap">
          <input type="password" id="password" name="password" placeholder="Your password" required
                 autocomplete="current-password">
          <label for="password">Password</label>
          <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Signing in…">
          <i class="fa-solid fa-arrow-right-to-bracket lbl-ico"></i>
          <i class="fa-solid fa-circle-notch spin"></i>
          Sign in to console
        </button>
      </form>

      <div class="zfa-divider">Not an administrator?</div>
      <a class="zfa-create" href="User.php"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Go to the student portal</a>
<?php zfms_auth_end(); ?>
