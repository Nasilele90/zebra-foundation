<?php
/**
 * Admin: student account access (reset password / change sign-in email).
 * Expects from manage-student-access.php: $admin_email, $students.
 * Form fields are unchanged: student_id, new_password, confirm_password, do_change_password,
 * new_email, do_change_email.
 */

$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));
$preselect = (int) ($_GET['id'] ?? 0);

za_head('Student account access');
za_shell_start('access', ['title' => 'Student account access', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Account access</span>
    <h1>Help a student sign in</h1>
    <p>Pick a student, then reset their password or correct their sign-in email. Useful for locked-out students or a typo at registration.</p>
  </div>
</section>

<?php if (!$students): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-users', 'No students yet', 'Student accounts will appear here once they register.') ?></div>
<?php else: ?>

<div class="zac">
  <!-- Student picker -->
  <aside class="zd-card zac-pick">
    <div class="zac-pick__search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" placeholder="Search name, email or ID" aria-label="Search students" data-zac-search>
    </div>
    <small class="zac-pick__count" data-zac-count><?= count($students) ?> students</small>
    <ul class="zac-list" role="listbox" aria-label="Students">
      <?php foreach ($students as $s): $name = trim($s['first_name'] . ' ' . $s['last_name']); ?>
        <li>
          <button type="button" class="zac-item" role="option" aria-selected="false"
                  data-zac-item data-id="<?= (int) $s['id'] ?>" data-name="<?= e($name) ?>" data-email="<?= e($s['email']) ?>"
                  data-country="<?= e($s['country'] ?: '') ?>" data-ini="<?= e($ini($s['first_name'], $s['last_name'])) ?>"
                  data-photo="<?= e(photo_url($s['photo'])) ?>">
            <span class="zst-av zst-av--sm">
              <?php if (photo_url($s['photo']) !== ''): ?><img src="<?= e(photo_url($s['photo'])) ?>" alt=""><?php else: ?><?= e($ini($s['first_name'], $s['last_name'])) ?><?php endif; ?>
            </span>
            <span class="zac-item__txt"><b><?= e($name ?: 'Unnamed student') ?></b><small>#<?= (int) $s['id'] ?> · <?= e($s['email']) ?></small></span>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
          </button>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="zac-none" data-zac-none hidden>No students match.</p>
  </aside>

  <!-- Selected student -->
  <section class="zac-panel">
    <div class="zd-card zac-empty" data-zac-empty>
      <span class="zac-empty__ico" aria-hidden="true"><i class="fa-solid fa-user-lock"></i></span>
      <h2>Choose a student</h2>
      <p>Select someone from the list to reset their password or change their sign-in email.</p>
    </div>

    <div data-zac-panel hidden>
      <div class="zd-card zac-who">
        <div class="zac-who__cover" aria-hidden="true"></div>
        <div class="zac-who__body">
          <span class="zst-av zst-av--lg zac-who__av" data-zac-av></span>
          <div class="zac-who__txt">
            <b data-zac-name></b>
            <span class="zac-who__mail"><i class="fa-solid fa-envelope" aria-hidden="true"></i><span data-zac-email></span></span>
            <span class="zac-who__chips">
              <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <span data-zac-country></span></span>
              <span><i class="fa-solid fa-hashtag" aria-hidden="true"></i> ID <span data-zac-id></span></span>
            </span>
          </div>
          <a class="zst-act zac-who__btn" href="manage-student.php"><i class="fa-solid fa-user-gear"></i> Manage</a>
        </div>
      </div>

      <div class="zac-cards">
        <!-- Reset password -->
        <form method="POST" data-once class="zd-card zac-form" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="student_id" class="js-access-id" value="">
          <input type="hidden" name="do_change_password" value="1">
          <div class="zac-form__head">
            <span class="zac-form__ico" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
            <div><h3>Reset password</h3><p>Share the new password with the student securely.</p></div>
          </div>
          <div class="za-field">
            <label for="access_new_password">New password <span class="req">*</span></label>
            <div class="zac-pw">
              <input type="password" id="access_new_password" name="new_password" required minlength="8" autocomplete="new-password" placeholder="8+ characters">
              <button type="button" class="zac-eye" data-zac-eye="access_new_password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            </div>
            <div class="zac-meter" aria-hidden="true"><span data-zac-meter></span></div>
          </div>
          <div class="za-field">
            <label for="access_confirm_password">Confirm new password <span class="req">*</span></label>
            <div class="zac-pw">
              <input type="password" id="access_confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
              <button type="button" class="zac-eye" data-zac-eye="access_confirm_password" aria-label="Show password"><i class="fa-solid fa-eye"></i></button>
            </div>
            <small class="zg-match" data-zac-match></small>
          </div>
          <div class="zac-form__foot">
            <button type="button" class="zst-act" data-zac-gen><i class="fa-solid fa-wand-magic-sparkles"></i> Generate</button>
            <button type="button" class="zst-act" data-zac-copy hidden><i class="fa-regular fa-copy"></i> Copy</button>
            <button type="submit" class="zs-btn" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Update password</button>
          </div>
        </form>

        <!-- Change email -->
        <form method="POST" data-once class="zd-card zac-form">
          <?= csrf_field() ?>
          <input type="hidden" name="student_id" class="js-access-id" value="">
          <input type="hidden" name="do_change_email" value="1">
          <div class="zac-form__head">
            <span class="zac-form__ico zac-form__ico--amber" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span>
            <div><h3>Change sign-in email</h3><p>For a typo at registration or a lost inbox.</p></div>
          </div>
          <div class="za-field">
            <label for="access_current_email">Current email</label>
            <div class="za-input-ico"><i class="fa-solid fa-lock" aria-hidden="true"></i><input type="email" id="access_current_email" disabled value=""></div>
          </div>
          <div class="za-field">
            <label for="access_new_email">New email address <span class="req">*</span></label>
            <input type="email" id="access_new_email" name="new_email" required placeholder="new@email.com">
          </div>
          <div class="zac-note"><i class="fa-solid fa-circle-info"></i> They'll need to verify the new address with a code before their next sign-in.</div>
          <div class="zac-form__foot">
            <button type="submit" class="zs-btn" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Update email</button>
          </div>
        </form>
      </div>
    </div>
  </section>
</div>

<script>
(function () {
  var items = [].slice.call(document.querySelectorAll('[data-zac-item]'));
  var panel = document.querySelector('[data-zac-panel]'), empty = document.querySelector('[data-zac-empty]');
  var $ = function (s) { return document.querySelector(s); };
  var pick = function (btn, scroll) {
    items.forEach(function (b) { var on = b === btn; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
    document.querySelectorAll('.js-access-id').forEach(function (i) { i.value = btn.getAttribute('data-id'); });
    $('[data-zac-name]').textContent = btn.getAttribute('data-name') || 'Unnamed student';
    $('[data-zac-email]').textContent = btn.getAttribute('data-email');
    $('[data-zac-country]').textContent = btn.getAttribute('data-country') || 'No country';
    $('[data-zac-id]').textContent = btn.getAttribute('data-id');
    var av = $('[data-zac-av]'), ph = btn.getAttribute('data-photo');
    av.innerHTML = ''; if (ph) { var im = new Image(); im.src = ph; im.alt = ''; av.appendChild(im); } else { av.textContent = btn.getAttribute('data-ini'); }
    $('#access_current_email').value = btn.getAttribute('data-email');
    ['access_new_password', 'access_confirm_password', 'access_new_email'].forEach(function (id) { var el = document.getElementById(id); if (el) el.value = ''; });
    $('[data-zac-meter]').style.width = '0'; $('[data-zac-match]').textContent = ''; $('[data-zac-copy]').hidden = true;
    panel.hidden = false; empty.hidden = true;
    if (scroll && window.innerWidth <= 980) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };
  items.forEach(function (b) { b.addEventListener('click', function () { pick(b, true); }); });

  /* search the list */
  var s = $('[data-zac-search]'), cnt = $('[data-zac-count]'), none = $('[data-zac-none]');
  s.addEventListener('input', function () {
    var q = s.value.toLowerCase().trim(), n = 0;
    items.forEach(function (b) { var ok = !q || b.textContent.toLowerCase().indexOf(q) !== -1; b.parentNode.hidden = !ok; if (ok) n++; });
    cnt.textContent = n + ' of ' + items.length + ' students'; none.hidden = n !== 0;
  });

  /* show / hide passwords */
  document.querySelectorAll('[data-zac-eye]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = document.getElementById(b.getAttribute('data-zac-eye')), show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.innerHTML = '<i class="fa-solid fa-eye' + (show ? '-slash' : '') + '"></i>';
      b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });

  /* strength + match */
  var p1 = $('#access_new_password'), p2 = $('#access_confirm_password'), meter = $('[data-zac-meter]'), match = $('[data-zac-match]');
  var score = function (v) { var s = 0; if (v.length >= 8) s++; if (v.length >= 12) s++; if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++; if (/\d/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++; return s; };
  var check = function () {
    var sc = score(p1.value); meter.style.width = (p1.value ? sc * 20 : 0) + '%';
    meter.style.background = sc <= 2 ? '#E4583E' : sc === 3 ? '#E3A63A' : '#1F7A3F';
    if (!p2.value) { match.textContent = ''; match.className = 'zg-match'; return; }
    var ok = p1.value === p2.value; match.textContent = ok ? 'Passwords match' : 'Passwords do not match yet'; match.className = 'zg-match ' + (ok ? 'is-ok' : 'is-bad');
  };
  p1.addEventListener('input', check); p2.addEventListener('input', check);

  /* generate a strong password, show it, offer copy */
  $('[data-zac-gen]').addEventListener('click', function () {
    var chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%', a = new Uint32Array(14), pw = '';
    crypto.getRandomValues(a); a.forEach(function (n) { pw += chars[n % chars.length]; });
    [p1, p2].forEach(function (el) { el.value = pw; el.type = 'text'; });
    document.querySelectorAll('[data-zac-eye]').forEach(function (b) { b.innerHTML = '<i class="fa-solid fa-eye-slash"></i>'; });
    $('[data-zac-copy]').hidden = false; check();
  });
  $('[data-zac-copy]').addEventListener('click', function () {
    var b = this;
    (navigator.clipboard ? navigator.clipboard.writeText(p1.value) : Promise.reject()).then(function () {
      b.innerHTML = '<i class="fa-solid fa-check"></i> Copied'; setTimeout(function () { b.innerHTML = '<i class="fa-regular fa-copy"></i> Copy'; }, 1600);
    }).catch(function () { p1.select(); });
  });

  /* preselect from ?id= (links from the directory and manage pages) */
  var pre = <?= (int) $preselect ?>;
  if (pre) { var b = document.querySelector('[data-zac-item][data-id="' + pre + '"]'); if (b) { pick(b, false); b.scrollIntoView({ block: 'nearest' }); } }
})();
</script>
<?php endif; ?>

<?php za_shell_end(); ?>
