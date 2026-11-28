<?php
/**
 * Admin: account settings. Same forms and field names as before:
 * do_change_photo/photo, do_remove_photo, do_change_password/current_password/new_password/confirm_password,
 * do_change_email/new_email/email_password, do_add_admin/admin_email_new/admin_password_new/admin_confirm_own,
 * delete_admin_id (confirm modal). Expects: $admins, $admin_id, $admin_email, $admin_photo.
 */
$myIni = mb_strtoupper(mb_substr((string) $admin_email, 0, 1));
$pw = function (string $id, string $name, string $label, string $auto, bool $min = false, string $ph = '') {
    return '<div class="za-field"><label for="' . $id . '">' . $label . ' <span class="req">*</span></label>'
        . '<div class="za-pw zse-pw"><input type="password" id="' . $id . '" name="' . $name . '" required'
        . ($min ? ' minlength="8"' : '') . ' autocomplete="' . $auto . '" placeholder="' . e($ph) . '">'
        . '<button type="button" class="eye" aria-label="Show password"><i class="fa-solid fa-eye"></i></button></div></div>';
};

za_head('Settings');
za_shell_start('settings', ['title' => 'Settings', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Account</span>
    <h1>Settings</h1>
    <p>Your console sign-in details, and who else can access the admin panel.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Admins</dt><dd><?= count($admins) ?></dd></div>
    <div><dt>Photo</dt><dd class="<?= $admin_photo !== '' ? 'is-good' : '' ?>"><?= $admin_photo !== '' ? 'Set' : 'None' ?></dd></div>
  </dl>
</section>

<nav class="zs-tabs zse-jump" aria-label="Settings sections">
  <a href="#profile" class="is-on"><i class="fa-solid fa-user"></i> Profile</a>
  <a href="#security"><i class="fa-solid fa-key"></i> Security</a>
  <a href="#access"><i class="fa-solid fa-user-shield"></i> Access</a>
</nav>

<div class="zav-layout">
  <div class="zav-main">

    <!-- Profile -->
    <section class="zd-card zav-card" id="profile">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-camera"></i></span>
        <div><h3>Profile photo</h3><p>Shown next to "Administrator" in the sidebar and the top bar.</p></div>
      </div>
      <div class="zse-photo">
        <span class="zst-av zst-av--lg zse-photo__av"><?php if ($admin_photo !== ''): ?><img src="<?= e($admin_photo) ?>" alt=""><?php else: ?><?= e($myIni) ?><?php endif; ?></span>
        <form method="POST" enctype="multipart/form-data" data-once class="zse-photo__form">
          <?= csrf_field() ?>
          <input type="hidden" name="do_change_photo" value="1">
          <label class="zsf-drop zav-drop">
            <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required data-max-mb="8" data-zse-file>
            <span class="zsf-drop__empty">
              <span class="zsf-drop__ico"><i class="fa-solid fa-image"></i></span>
              <b><?= $admin_photo !== '' ? 'Choose a new photo' : 'Upload a photo' ?></b>
              <small data-zse-fname>JPG, PNG or WEBP · max 8 MB · square looks best</small>
            </span>
          </label>
          <div class="zpd-btns">
            <button type="submit" class="zs-btn" data-loading-label="Uploading…"><i class="fa-solid fa-floppy-disk"></i> Save photo</button>
          </div>
        </form>
      </div>
      <?php if ($admin_photo !== ''): ?>
        <form method="POST" data-once class="zse-remove">
          <?= csrf_field() ?>
          <input type="hidden" name="do_remove_photo" value="1">
          <button type="submit" class="zst-act zst-act--danger"><i class="fa-solid fa-trash"></i> Remove photo</button>
        </form>
      <?php endif; ?>
    </section>

    <!-- Security -->
    <form method="POST" data-once class="zd-card zav-card" id="security">
      <?= csrf_field() ?>
      <input type="hidden" name="do_change_password" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-key"></i></span>
        <div><h3>Change password</h3><p>At least 8 characters. Mix letters, numbers and symbols.</p></div>
      </div>
      <div class="za-grid zpa-grid">
        <div class="span-2"><?= $pw('current_password', 'current_password', 'Current password', 'current-password') ?></div>
        <div>
          <?= $pw('new_password', 'new_password', 'New password', 'new-password', true, '8+ characters') ?>
          <div class="zse-meter" aria-hidden="true"><span data-zse-meter></span></div>
          <small class="zse-meter__lbl" data-zse-meter-lbl>&nbsp;</small>
        </div>
        <div>
          <?= $pw('confirm_password', 'confirm_password', 'Confirm new password', 'new-password', true) ?>
          <small class="zse-match" data-zse-match>&nbsp;</small>
        </div>
      </div>
      <div class="zac-form__foot">
        <small class="zms-hint"><i class="fa-solid fa-lock"></i> Stored encrypted — nobody can read it back.</small>
        <button type="submit" class="zs-btn" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Update password</button>
      </div>
    </form>

    <form method="POST" data-once class="zd-card zav-card">
      <?= csrf_field() ?>
      <input type="hidden" name="do_change_email" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-envelope"></i></span>
        <div><h3>Sign-in email</h3><p>You'll use the new address next time you sign in. This session stays active.</p></div>
      </div>
      <div class="zse-current"><i class="fa-solid fa-at"></i><span><small>Current email</small><b><?= e($admin_email) ?></b></span></div>
      <div class="za-grid zpa-grid">
        <div class="za-field"><label for="new_email">New email address <span class="req">*</span></label><input type="email" id="new_email" name="new_email" required placeholder="new@email.com" autocomplete="email"></div>
        <?= $pw('email_password', 'email_password', 'Confirm with your password', 'current-password') ?>
      </div>
      <div class="zac-form__foot">
        <small class="zms-hint"><i class="fa-solid fa-circle-info"></i> We check that the new address's domain really exists.</small>
        <button type="submit" class="zs-btn" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Change email</button>
      </div>
    </form>
  </div>

  <aside class="zav-side" id="access">
    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-user-shield"></i></span>
        <div><h3>Console access</h3><p><?= count($admins) ?> admin<?= count($admins) === 1 ? '' : 's' ?> can sign in.</p></div>
      </div>
      <ul class="zpd-docs zpd-docs--side">
        <?php foreach ($admins as $ad): $me = (int) $ad['id'] === (int) $admin_id; ?>
          <li>
            <span class="zst-av zst-av--sm"><?= e(mb_strtoupper(mb_substr((string) $ad['email'], 0, 1))) ?></span>
            <span class="zpd-docs__txt"><b><?= e($ad['email']) ?></b><small><?= $me ? 'You · signed in' : 'Administrator' ?></small></span>
            <span class="zpd-docs__act">
              <?php if ($me): ?>
                <span class="zt-status zt-status--green"><span class="zt-status__dot"></span>You</span>
              <?php else: ?>
                <button type="button" class="zst-act zst-act--danger" data-modal-open="#del-admin" data-modal-value="<?= (int) $ad['id'] ?>" data-modal-label="<?= e($ad['email']) ?>" aria-label="Remove <?= e($ad['email']) ?>"><i class="fa-solid fa-trash"></i></button>
              <?php endif; ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <form method="POST" data-once class="zd-card zav-card">
      <?= csrf_field() ?>
      <input type="hidden" name="do_add_admin" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-user-plus"></i></span>
        <div><h3>Add an admin</h3><p>They get full access to the console.</p></div>
      </div>
      <div class="za-field"><label for="admin_email_new">Their email <span class="req">*</span></label><input type="email" id="admin_email_new" name="admin_email_new" required autocomplete="off" placeholder="colleague@email.com"></div>
      <?= $pw('admin_password_new', 'admin_password_new', 'Their password', 'new-password', true, '8+ characters') ?>
      <?= $pw('admin_confirm_own', 'admin_confirm_own', 'Confirm with your password', 'current-password') ?>
      <button type="submit" class="zs-btn zav-full" data-loading-label="Adding…"><i class="fa-solid fa-user-plus"></i> Give console access</button>
    </form>

    <section class="zd-card zav-card zse-tips">
      <h3><i class="fa-solid fa-shield-halved"></i> Good to know</h3>
      <ul>
        <li>Passwords are stored encrypted. Nobody, including you, can read them back.</li>
        <li>Changing your email checks that the new address's domain really exists.</li>
        <li>You can't remove your own account, so the console always keeps at least one admin.</li>
      </ul>
    </section>
  </aside>
</div>

<?= za_confirm_modal('del-admin', 'Remove admin access', 'Remove console access for', 'delete_admin_id', 'Remove access') ?>

<script>
(function () {
  var f = document.querySelector('[data-zse-file]');
  if (f) f.addEventListener('change', function () {
    var file = f.files && f.files[0], drop = f.closest('.zsf-drop');
    drop.querySelector('[data-zse-fname]').textContent = file ? file.name : 'JPG, PNG or WEBP · max 8 MB · square looks best';
    drop.classList.toggle('has-file', !!file);
    if (file && /^image\//.test(file.type)) {
      var av = document.querySelector('.zse-photo__av'), url = URL.createObjectURL(file);
      av.innerHTML = '<img src="' + url + '" alt="">';
    }
  });
  var np = document.getElementById('new_password'), cp = document.getElementById('confirm_password');
  var bar = document.querySelector('[data-zse-meter]'), lbl = document.querySelector('[data-zse-meter-lbl]'), m = document.querySelector('[data-zse-match]');
  var words = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];
  function score(v) {
    if (v.length < 8) return 0;
    var s = 1; if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) s++;
    return Math.min(s, 4);
  }
  function upd() {
    var v = np.value, s = score(v);
    bar.style.width = v ? (s ? s * 25 : 8) + '%' : '0';
    bar.dataset.s = s;
    lbl.textContent = v ? words[s] : ' ';
    m.textContent = cp.value ? (cp.value === v ? '✓ Passwords match' : 'Passwords do not match') : ' ';
    m.classList.toggle('is-bad', !!cp.value && cp.value !== v);
  }
  np.addEventListener('input', upd); cp.addEventListener('input', upd);
  document.querySelectorAll('.zse-jump a').forEach(function (a) {
    a.addEventListener('click', function () { document.querySelectorAll('.zse-jump a').forEach(function (b) { b.classList.toggle('is-on', b === a); }); });
  });
})();
</script>

<script>document.querySelectorAll('.za-modal-veil').forEach(function (m) { document.body.appendChild(m); });</script>
<?php za_shell_end(); ?>
