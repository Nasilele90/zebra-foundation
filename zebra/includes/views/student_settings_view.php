<?php
/**
 * Settings view.
 * Expects from student_settings.php: $student, $name.
 * Form names (photo, first_name, last_name, dob, country, update_profile,
 * current_password, new_password, confirm_password, update_password) are unchanged.
 */

$currentPhoto = photo_url($student['photo']);
$checks = [
    ['Profile photo', $currentPhoto !== ''],
    ['Date of birth', !empty($student['dob'])],
    ['Country',       trim((string) $student['country']) !== ''],
];
$done = count(array_filter($checks, fn ($c) => $c[1]));

zfms_head('Settings');
zfms_shell_start('student', 'settings', [
    'title' => 'Settings',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Account</span>
    <h1>Settings</h1>
    <p>Keep your profile up to date. Reviewers see these details on your applications.</p>
  </div>
</section>

<div class="zg-layout">
  <div class="zg-main">

    <!-- Profile -->
    <form method="POST" enctype="multipart/form-data" data-once class="zd-card zg-card reveal in" id="profile">
      <?= csrf_field() ?>
      <div class="za-sec__head">
        <span class="za-sec__num"><i class="fa-solid fa-id-card"></i></span>
        <div><h2>Profile details</h2><p>Your name, photo and basic information</p></div>
      </div>

      <div class="zg-photo">
        <label class="file-drop zg-drop<?= $currentPhoto !== '' ? ' has-img' : '' ?>" title="Change photo">
          <img class="fd-preview" alt="Your profile photo" src="<?= e($currentPhoto) ?>">
          <span class="zg-drop__ini fd-ico" aria-hidden="true"><?= e(initials($student['first_name'], $student['last_name'])) ?></span>
          <span class="zg-drop__cam" aria-hidden="true"><i class="fa-solid fa-camera"></i></span>
          <input type="file" id="photo" name="photo" accept="image/*" aria-label="Upload a new profile photo">
          <span class="fd-name sr-only"></span>
        </label>
        <div class="zg-photo__txt">
          <b>Profile photo</b>
          <small>Click the photo to upload a new one. JPG, PNG or WebP, a clear face photo works best.</small>
        </div>
      </div>

      <div class="za-grid">
        <div class="za-field">
          <label for="first_name">First name <span class="req">*</span></label>
          <input type="text" id="first_name" name="first_name" required autocomplete="given-name" value="<?= e($student['first_name']) ?>">
        </div>
        <div class="za-field">
          <label for="last_name">Last name <span class="req">*</span></label>
          <input type="text" id="last_name" name="last_name" required autocomplete="family-name" value="<?= e($student['last_name']) ?>">
        </div>
        <div class="za-field">
          <label for="email">Email address</label>
          <div class="za-input-ico"><i class="fa-solid fa-lock" aria-hidden="true"></i><input type="email" id="email" value="<?= e($student['email']) ?>" readonly></div>
          <small>Contact support to change the email linked to your account.</small>
        </div>
        <div class="za-field">
          <label for="dob">Date of birth <span class="req">*</span></label>
          <input type="date" id="dob" name="dob" required value="<?= e($student['dob']) ?>">
        </div>
        <div class="za-field span-2">
          <label for="country">Country <span class="req">*</span></label>
          <input type="text" list="countries" id="country" name="country" required autocomplete="country-name" value="<?= e($student['country']) ?>">
          <datalist id="countries">
            <option value="Zambia"><option value="Kenya"><option value="South Africa">
            <option value="Nigeria"><option value="Liberia"><option value="India">
            <option value="United States">
          </datalist>
        </div>
      </div>

      <div class="zg-foot">
        <small>Changes show on new applications straight away.</small>
        <button type="submit" name="update_profile" value="1" class="zs-btn" data-loading-label="Saving…">
          <i class="fa-solid fa-floppy-disk lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
          Save profile
        </button>
      </div>
    </form>

    <!-- Password -->
    <form method="POST" data-once class="zd-card zg-card reveal d1" id="password">
      <?= csrf_field() ?>
      <div class="za-sec__head">
        <span class="za-sec__num"><i class="fa-solid fa-lock"></i></span>
        <div><h2>Change password</h2><p>Use 8 or more characters with letters and numbers</p></div>
      </div>
      <div class="za-grid">
        <div class="za-field span-2">
          <label for="current_password">Current password <span class="req">*</span></label>
          <div class="pw-wrap">
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
          </div>
        </div>
        <div class="za-field">
          <label for="new_password">New password <span class="req">*</span></label>
          <div class="pw-wrap">
            <input type="password" id="new_password" name="new_password" required data-strength="#pwbar" autocomplete="new-password" placeholder="8+ characters">
            <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
          </div>
          <div class="pw-meter"><span id="pwbar"></span></div>
        </div>
        <div class="za-field">
          <label for="confirm_password">Confirm new password <span class="req">*</span></label>
          <div class="pw-wrap">
            <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
            <button type="button" class="pw-eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
          </div>
          <small class="zg-match" data-zg-match></small>
        </div>
      </div>
      <div class="zg-foot">
        <small>You'll stay signed in on this device.</small>
        <button type="submit" name="update_password" value="1" class="zs-btn" data-loading-label="Updating…">
          <i class="fa-solid fa-key lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
          Update password
        </button>
      </div>
    </form>
  </div>

  <!-- Side -->
  <aside class="zg-side">
    <div class="zd-card zg-summary reveal in">
      <div class="zg-summary__cover" aria-hidden="true"></div>
      <div class="zg-summary__body">
        <?= ui_avatar($student['photo'], $name, 'avatar-lg') ?>
        <b><?= e($name) ?></b>
        <small><?= e($student['email']) ?></small>
        <div class="zg-checks">
          <span class="zg-checks__title"><?= $done ?> of <?= count($checks) ?> profile details added</span>
          <?php foreach ($checks as [$label, $ok]): ?>
            <span class="zg-check<?= $ok ? ' is-ok' : '' ?>"><i class="fa-solid <?= $ok ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i> <?= e($label) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="zd-card za-tips reveal d1">
      <h2><i class="fa-solid fa-shield-halved"></i> Keep your account secure</h2>
      <ul>
        <li>Use a password you don't use anywhere else.</li>
        <li>Your email stays fixed to your account. Message support if it needs to change.</li>
        <li>Sign out on shared or public computers.</li>
      </ul>
    </div>
  </aside>
</div>

<script>
(function () {
  var a = document.getElementById('new_password'), b = document.getElementById('confirm_password'), out = document.querySelector('[data-zg-match]');
  if (!a || !b || !out) return;
  var check = function () {
    if (!b.value) { out.textContent = ''; out.className = 'zg-match'; return; }
    var ok = a.value === b.value;
    out.textContent = ok ? 'Passwords match' : 'Passwords do not match yet';
    out.className = 'zg-match ' + (ok ? 'is-ok' : 'is-bad');
  };
  a.addEventListener('input', check); b.addEventListener('input', check);
})();
</script>

<?php zfms_shell_end(); ?>
