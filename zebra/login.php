<?php
require_once __DIR__ . '/includes/connect.php';
require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/email_verification.php';

zfms_session_start();
csrf_require();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name       = zf_post_str('first_name', 100);
    $last_name        = zf_post_str('last_name', 100);
    $email            = strtolower(zf_post_str('email', 150));
    $country          = zf_post_str('country', 100);
    $dob              = zf_post_str('dob', 10);
    $password         = (string) ($_POST['password'] ?? '');
    $confirm_password = (string) ($_POST['confirm_password'] ?? '');

    if (zf_throttle_blocked($conn, 'register-ip', zf_client_ip(), 5, 3600)) {
        $error = 'Too many sign-up attempts from your network. Please try again in an hour.';
    } elseif ($first_name === '' || $last_name === '') {
        $error = 'Please enter your first and last name.';
    } elseif ($dob !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $error = 'Please enter a valid date of birth.';
    } elseif (strlen($password) < 8) {
        $error = 'Your password must be at least 8 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (($emailProblem = verification_email_problem($email)) !== '') {
        $error = $emailProblem;
    } else {
        $check = $conn->prepare('SELECT id, email_verified FROM users WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if ($existing && (int) $existing['email_verified'] === 1) {
            $error = 'This email is already registered. Sign in instead, or use another email.';
        } else {
            $photo_path = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $up = handle_upload($_FILES['photo'], ['jpg', 'jpeg', 'png', 'webp'], 'photo');
                if ($up['ok']) {
                    $photo_path = $up['path'];
                } else {
                    $error = $up['error'];
                }
            }

            if ($error === '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);

                if ($existing) {
                    /* Unverified leftover for this email — the address was never
                       confirmed, so let this (latest) registration replace it. */
                    $userId = (int) $existing['id'];
                    $stmt = $conn->prepare('UPDATE users SET first_name = ?, last_name = ?, country = ?, dob = ?,
                                            photo = IF(? = \'\', photo, ?), password = ? WHERE id = ?');
                    $stmt->bind_param('sssssssi', $first_name, $last_name, $country, $dob,
                                      $photo_path, $photo_path, $hashed, $userId);
                    $ok = $stmt->execute();
                    $stmt->close();
                } else {
                    $stmt = $conn->prepare('INSERT INTO users (first_name, last_name, email, country, dob, photo, password, email_verified)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, 0)');
                    $stmt->bind_param('sssssss', $first_name, $last_name, $email, $country, $dob, $photo_path, $hashed);
                    $ok = $stmt->execute();
                    $userId = (int) $conn->insert_id;
                    $stmt->close();
                }

                if ($ok) {
                    zf_throttle_hit($conn, 'register-ip', zf_client_ip(), 3600);
                    /* Account exists but is unusable until the emailed code is entered. */
                    verification_send_code($conn, $userId, $email, $first_name);
                    $_SESSION['verify_pending_email'] = $email;
                    $_SESSION['verify_last_sent']     = time();
                    $_SESSION['verify_attempts']      = 0;
                    header('Location: verify_email.php');
                    exit;
                }
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

zfms_head('Create account', false, ['auth' => true, 'robots' => 'noindex, follow', 'description' => 'Create your free Zebra Foundation Student Portal account to apply for scholarships and get admission, visa and travel support.']);
zfms_auth_start('Building your future through education.',
    'Join a community of students studying abroad with the Zebra Foundation behind them.',
    ['bg' => 'assets/imgs/study.jpg', 'wide' => true]);
?>
      <h2>Create your account</h2>
      <p class="auth-sub">A few details and your journey begins — we'll email you a code to confirm your address.</p>

      <div class="steps" aria-hidden="true">
        <div class="step on">1 · About you</div>
        <div class="step on">2 · Your photo</div>
        <div class="step on">3 · Security</div>
      </div>

      <?php if ($error !== ''): ?><?= ui_alert('error', $error, false) ?><?php endif; ?>

      <form method="POST" enctype="multipart/form-data" data-once>
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="ffield">
            <input type="text" id="fname" name="first_name" placeholder="First name" required
                   value="<?= e($_POST['first_name'] ?? '') ?>">
            <label for="fname">First name</label>
          </div>
          <div class="ffield">
            <input type="text" id="lname" name="last_name" placeholder="Last name" required
                   value="<?= e($_POST['last_name'] ?? '') ?>">
            <label for="lname">Last name</label>
          </div>
          <div class="ffield span-2">
            <input type="email" id="email" name="email" placeholder="Email" required
                   autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">
            <label for="email">Email address</label>
          </div>
          <div class="ffield">
            <input list="countries" id="country" name="country" placeholder="Country" required
                   value="<?= e($_POST['country'] ?? '') ?>">
            <label for="country">Country</label>
            <datalist id="countries">
              <option value="Zambia"><option value="Kenya"><option value="South Africa">
              <option value="Nigeria"><option value="Liberia"><option value="India">
              <option value="United States">
            </datalist>
          </div>
          <div class="ffield">
            <input type="date" id="dob" name="dob" placeholder="Date of birth" required
                   value="<?= e($_POST['dob'] ?? '') ?>">
            <label for="dob">Date of birth</label>
          </div>

          <div class="field span-2">
            <label for="photo">Profile photo <span class="req">*</span></label>
            <div class="file-drop">
              <img class="fd-preview" alt="Photo preview">
              <i class="fa-solid fa-camera fd-ico"></i>
              <input type="file" id="photo" name="photo" accept="image/*" required>
              <div>Drop your photo here or click to browse · JPG or PNG</div>
              <div class="fd-name"></div>
            </div>
          </div>

          <div class="field">
            <label for="password">Password <span class="req">*</span></label>
            <div class="pw-wrap">
              <input type="password" id="password" name="password" required data-strength="#pwbar"
                     autocomplete="new-password" placeholder="8+ characters">
              <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            </div>
            <div class="pw-meter"><span id="pwbar"></span></div>
          </div>
          <div class="field">
            <label for="confirm-password">Confirm password <span class="req">*</span></label>
            <input type="password" id="confirm-password" name="confirm_password" required
                   autocomplete="new-password" placeholder="Repeat your password">
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" data-loading-label="Creating account…">
          <i class="fa-solid fa-rocket lbl-ico"></i>
          <i class="fa-solid fa-circle-notch spin"></i>
          Start your journey
        </button>
      </form>

      <p class="alt-link">Already have an account? <a href="User.php">Sign in</a></p>
<?php zfms_auth_end(); ?>
