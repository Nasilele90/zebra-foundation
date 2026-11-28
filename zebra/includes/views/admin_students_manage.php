<?php
/**
 * Admin: manage (delete) student accounts.
 * Expects from manage-student.php: $admin_email, $users.
 * Delete still posts delete_id through za_confirm_modal(); nothing else changed.
 */

$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));

za_head('Manage students');
za_shell_start('manage', ['title' => 'Manage students', 'sub' => $admin_email, 'search' => '[data-zsm-row]']);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Students</span>
    <h1>Manage student accounts</h1>
    <p>Remove accounts that are duplicated, abandoned or created in error. To fix a password or email instead, use Account access.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Accounts</dt><dd><?= count($users) ?></dd></div>
    <div><dt>Missing country</dt><dd class="<?= count(array_filter($users, fn ($u) => trim((string) $u['country']) === '')) ? 'is-warn' : '' ?>"><?= count(array_filter($users, fn ($u) => trim((string) $u['country']) === '')) ?></dd></div>
    <div><dt>No photo</dt><dd><?= count(array_filter($users, fn ($u) => trim((string) $u['photo']) === '')) ?></dd></div>
  </dl>
</section>

<div class="zsm-warn">
  <span class="zsm-warn__ico" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></span>
  <div><b>Deleting is permanent</b><p>It removes the student's account and photo, and the database also deletes their certificates, payment records, messages and stories. Submitted applications stay on file. Students who have replied to a message can't be deleted.</p></div>
  <a class="zd-btn zd-btn--line" href="manage-student-access.php"><i class="fa-solid fa-key"></i> Account access</a>
</div>

<?php if (!$users): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-users', 'No students to manage') ?></div>
<?php else: ?>

<div class="zd-card zsm-list">
  <div class="zd-card__head">
    <h2>Student accounts</h2>
    <span class="zs-count" data-zsm-count style="margin:0"></span>
  </div>
  <ul class="zsm-rows">
    <?php foreach ($users as $u): $name = trim($u['first_name'] . ' ' . $u['last_name']); ?>
      <li class="zsm-row" data-zsm-row>
        <span class="zst-av zst-av--sm">
          <?php if (photo_url($u['photo']) !== ''): ?><img src="<?= e(photo_url($u['photo'])) ?>" alt=""><?php else: ?><?= e($ini($u['first_name'], $u['last_name'])) ?><?php endif; ?>
        </span>
        <div class="zsm-row__who">
          <b><?= e($name ?: 'Unnamed student') ?></b>
          <small><?= e($u['email']) ?></small>
        </div>
        <div class="zsm-row__meta">
          <span><i class="fa-solid fa-location-dot"></i> <?= e($u['country'] ?: 'No country') ?></span>
          <span><i class="fa-solid fa-cake-candles"></i> <?= e(format_date($u['dob'])) ?></span>
          <span><i class="fa-solid fa-hashtag"></i> <?= (int) $u['id'] ?></span>
        </div>
        <div class="zsm-row__act">
          <a class="zst-act" href="manage-student-access.php?id=<?= (int) $u['id'] ?>"><i class="fa-solid fa-key"></i> Access</a>
          <button type="button" class="zst-act zst-act--danger"
                  data-modal-open="#delete-student" data-modal-value="<?= (int) $u['id'] ?>" data-modal-label="<?= e($name) ?>">
            <i class="fa-solid fa-trash-can"></i> Delete
          </button>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</div>

<?= za_confirm_modal('delete-student', 'Delete student account?',
    'This permanently removes the account and photo of', 'delete_id', 'Delete account') ?>

<script>
(function () {
  var rows = [].slice.call(document.querySelectorAll('[data-zsm-row]')), out = document.querySelector('[data-zsm-count]');
  var s = document.querySelector('.zx-search input');
  var show = function () {
    var n = rows.filter(function (r) { return r.style.display !== 'none'; }).length;
    out.textContent = n + ' of ' + rows.length + ' shown';
  };
  if (s) s.addEventListener('input', function () { setTimeout(show, 0); });
  show();
})();
</script>
<?php endif; ?>

<?php za_shell_end(); ?>
