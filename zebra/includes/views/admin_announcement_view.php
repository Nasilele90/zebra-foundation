<?php
/**
 * Admin > Homepage popup.
 * Expects: $items (latest popups, active first), $active (row or null), $admin_email.
 */
za_head('Homepage popup');
za_shell_start('announce', ['title' => 'Homepage popup', 'sub' => $admin_email]);
$img = fn (array $a) => '../' . $a['image_path'];
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Website</span>
    <h1>Homepage popup</h1>
    <p>Upload a photo with a link. It pops up on the homepage <b>once</b> for each visitor — publish a new one and everyone sees that one once too.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Status</dt><dd class="<?= $active ? 'is-good' : '' ?>"><?= $active ? 'Live' : 'Off' ?></dd></div>
    <div><dt>Popups</dt><dd><?= count($items) ?></dd></div>
  </dl>
</section>

<div class="zan">
  <form method="POST" enctype="multipart/form-data" class="zd-card zan-form" data-zan-form>
    <?= csrf_field() ?>
    <div class="za-sec__head"><span class="za-sec__num">1</span><div><h2>Upload a new popup</h2><p>Publishing replaces the one that is live now.</p></div></div>

    <label class="zan-drop" data-zan-drop>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required data-zan-file>
      <span class="zan-drop__empty" data-zan-empty><i class="fa-solid fa-image"></i><b>Choose a photo</b><small>JPG, PNG or WebP · up to 10 MB · portrait or square works best (e.g. 1080 × 1350)</small></span>
      <img alt="" data-zan-thumb hidden>
    </label>

    <div class="zan-grid">
      <label class="zcp-f zcp-f--full"><span>Link when the photo is clicked</span>
        <input type="url" name="link_url" maxlength="500" value="<?= e(ANNOUNCE_DEFAULT_URL) ?>" placeholder="https://www.zebrafoundation.in/" data-zan-link></label>
      <div class="zcp-links zcp-f--full">Quick links:
        <button type="button" data-zan-url="https://www.zebrafoundation.in/">Homepage</button>
        <button type="button" data-zan-url="https://www.zebrafoundation.in/scholarships.php">Scholarships</button>
        <button type="button" data-zan-url="https://www.zebrafoundation.in/zebra/student_scholarship.php">Apply (student portal)</button>
        <button type="button" data-zan-url="https://www.zebrafoundation.in/contact.php">Contact</button>
        <button type="button" data-zan-url="">No link</button>
      </div>
      <label class="zcp-f zcp-f--full"><span>Title <small>optional · read out by screen readers and shown as the button text</small></span>
        <input type="text" name="title" maxlength="160" placeholder="e.g. New scholarships for 2027 are open"></label>
    </div>

    <div class="zac-form__foot">
      <small class="zms-hint"><i class="fa-solid fa-circle-info"></i> The photo is resized for the web automatically.</small>
      <button type="submit" name="publish" value="1" class="zs-btn"><i class="fa-solid fa-bullhorn"></i> Publish popup</button>
    </div>
  </form>

  <aside class="zd-card zan-list">
    <div class="zd-card__head"><h2>Your popups</h2><a class="zd-link" href="../index.php" target="_blank" rel="noopener">Open homepage <i class="fa-solid fa-arrow-up-right-from-square"></i></a></div>
    <?php if (!$items): ?>
      <?= za_empty('fa-solid fa-image', 'No popup yet', 'Upload a photo to show it on the homepage.') ?>
    <?php else: ?>
      <ul class="zan-items">
        <?php foreach ($items as $a): $on = (int) $a['is_active'] === 1; ?>
          <li class="<?= $on ? 'is-live' : '' ?>">
            <a class="zan-items__img" href="<?= e($img($a)) ?>" target="_blank" rel="noopener"><img src="<?= e($img($a)) ?>" alt="" loading="lazy"></a>
            <div class="zan-items__txt">
              <b><?= e($a['title'] !== '' ? $a['title'] : 'Untitled popup') ?></b>
              <small><?= $a['link_url'] !== '' ? '<i class="fa-solid fa-link"></i> ' . e(mb_strimwidth($a['link_url'], 0, 48, '…')) : 'No link' ?></small>
              <small><?= $on ? '<span class="zan-live">● Live</span> since ' . e(time_ago($a['published_at'])) : 'Off · uploaded ' . e(time_ago($a['created_at'])) ?></small>
              <div class="zan-items__act">
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="toggle_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="state" value="<?= $on ? 'off' : 'on' ?>">
                  <button type="submit" class="zst-act"><i class="fa-solid <?= $on ? 'fa-eye-slash' : 'fa-eye' ?>"></i> <?= $on ? 'Turn off' : 'Turn on' ?></button></form>
                <button type="button" class="zst-act zst-act--danger" data-modal-open="#delete-popup" data-modal-value="<?= (int) $a['id'] ?>" data-modal-label="<?= e($a['title'] !== '' ? $a['title'] : 'this popup') ?>"><i class="fa-solid fa-trash-can"></i> Delete</button>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </aside>
</div>

<?= za_confirm_modal('delete-popup', 'Delete popup?', 'Permanently delete the popup:', 'delete_id', 'Delete popup') ?>

<script>
(function () {
  var file = document.querySelector('[data-zan-file]'), thumb = document.querySelector('[data-zan-thumb]'), empty = document.querySelector('[data-zan-empty]'), link = document.querySelector('[data-zan-link]');
  if (file) file.addEventListener('change', function () {
    var f = file.files[0]; if (!f) { thumb.hidden = true; empty.hidden = false; return; }
    thumb.src = URL.createObjectURL(f); thumb.hidden = false; empty.hidden = true;
  });
  document.querySelectorAll('[data-zan-url]').forEach(function (b) { b.addEventListener('click', function () { link.value = b.getAttribute('data-zan-url'); }); });
})();
</script>

<?php za_shell_end(); ?>
