<?php
/**
 * Scholarship catalogue (admin). Used by scholarships_list.php ($chooser = false)
 * and by admin_scholarship.php without an id ($chooser = true: edit-only).
 * Expects: $scholarships (rows), $chooser, $appCounts (id => n), $totalApps (list page).
 * Actions post `act` + `id` (+ CSRF) to scholarships_list.php.
 */
require_once dirname(__DIR__, 3) . '/includes/scholarships-lib.php';

$appCounts = $appCounts ?? [];
$cnt = ['all' => count($scholarships), 'published' => 0, 'draft' => 0, 'featured' => 0, 'full' => 0, 'open' => 0, 'closed' => 0, 'expiredLive' => 0];
$countries = [];
foreach ($scholarships as &$s) {
    $s['_state'] = zf_sch_state($s);
    $pub = $s['status'] === 'published';
    $cnt[$pub ? 'published' : 'draft']++;
    if (!empty($s['is_featured'])) $cnt['featured']++;
    if (!empty($s['is_fully_funded']) || ($s['funding_type'] ?? '') === 'Fully funded') $cnt['full']++;
    if ($pub && $s['_state']['can_apply']) $cnt['open']++;
    if ($s['_state']['key'] === 'closed') { $cnt['closed']++; if ($pub && $s['deadline'] < date('Y-m-d')) $cnt['expiredLive']++; }
    if (trim((string) $s['country']) !== '') $countries[zf_sch_country($s['country'])] = true;
}
unset($s);
$countryList = array_keys($countries);
sort($countryList, SORT_NATURAL | SORT_FLAG_CASE);
$linkedApps = array_sum($appCounts);
$act = static fn(string $a, int $id, string $label, string $icon, string $cls = '') =>
    '<form method="POST" action="scholarships_list.php">' . csrf_field() . '<input type="hidden" name="act" value="' . $a . '"><input type="hidden" name="id" value="' . $id . '">'
    . '<button type="submit" class="' . $cls . '"><i class="fa-solid ' . $icon . '"></i> ' . e($label) . '</button></form>';
?>
<link rel="stylesheet" href="assets/css/zsch-admin.css?v=20261105">
<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span><?= $chooser ? 'Edit scholarship' : 'Scholarships' ?></span>
    <h1><?= $chooser ? 'Choose a scholarship to edit' : 'Scholarship management' ?></h1>
    <p><?= $chooser ? 'Pick a programme to update its details, dates or media.' : 'One catalogue feeds the public website, the student portal and the application page.' ?></p>
  </div>
  <?php if (!$chooser): ?><div class="zsf-head-actions"><a class="zs-btn" href="admin_add_scholarship.php"><i class="fa-solid fa-plus"></i> Add scholarship</a></div><?php endif; ?>
</section>

<?php if (!$chooser): ?>
<div class="zsc-stats">
  <div class="zsc-stat"><span class="zsc-stat__ico"><i class="fa-solid fa-award"></i></span><div><b><?= $cnt['all'] ?></b><span>Total scholarships</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico"><i class="fa-solid fa-eye"></i></span><div><b><?= $cnt['published'] ?></b><span>Published</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico is-ink"><i class="fa-solid fa-pen-ruler"></i></span><div><b><?= $cnt['draft'] ?></b><span>Drafts</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico is-gold"><i class="fa-solid fa-star"></i></span><div><b><?= $cnt['featured'] ?></b><span>Featured</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico"><i class="fa-solid fa-circle-check"></i></span><div><b><?= $cnt['full'] ?></b><span>Fully funded</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico"><i class="fa-solid fa-door-open"></i></span><div><b><?= $cnt['open'] ?></b><span>Open for applications</span></div></div>
  <div class="zsc-stat"><span class="zsc-stat__ico is-red"><i class="fa-solid fa-lock"></i></span><div><b><?= $cnt['closed'] ?></b><span>Closed</span></div></div>
  <a class="zsc-stat" href="admin_applications.php"><span class="zsc-stat__ico"><i class="fa-solid fa-file-signature"></i></span><div><b><?= (int) ($totalApps ?? 0) ?></b><span>Total applications<?= $linkedApps ? ' · ' . $linkedApps . ' linked' : '' ?></span></div></a>
</div>
<?php if ($cnt['expiredLive'] > 0): ?>
  <div class="zsm-warn zsl-alert">
    <span class="zsm-warn__ico" aria-hidden="true"><i class="fa-solid fa-calendar-xmark"></i></span>
    <div><b><?= $cnt['expiredLive'] ?> published scholarship<?= $cnt['expiredLive'] === 1 ? ' has' : 's have' ?> passed the deadline</b><p>They already refuse new applications. Close them to hide them from students too — applications are kept.</p></div>
    <form method="POST" action="scholarships_list.php"><?= csrf_field() ?><input type="hidden" name="act" value="close_expired"><button type="submit" class="zd-btn zd-btn--solid"><i class="fa-solid fa-box-archive"></i> Close expired</button></form>
  </div>
<?php endif; ?>
<?php endif; ?>

<?php if (!$scholarships): ?>
  <div class="zd-card">
    <?= za_empty('fa-solid fa-award', 'No scholarships yet', 'Add your first scholarship to make it available to students.') ?>
    <div class="zt-empty__cta"><a class="zd-btn zd-btn--solid" href="admin_add_scholarship.php"><i class="fa-solid fa-plus"></i> Add scholarship</a></div>
  </div>
<?php else: ?>

<div class="zs-bar">
  <div class="zs-tabs" role="tablist" aria-label="Filter">
    <button type="button" class="is-on" data-zsl-f="" role="tab" aria-selected="true">All <span><?= $cnt['all'] ?></span></button>
    <button type="button" data-zsl-f="published" role="tab" aria-selected="false">Published <span><?= $cnt['published'] ?></span></button>
    <button type="button" data-zsl-f="draft" role="tab" aria-selected="false">Drafts <span><?= $cnt['draft'] ?></span></button>
    <button type="button" data-zsl-f="open" role="tab" aria-selected="false">Open <span><?= $cnt['open'] ?></span></button>
    <button type="button" data-zsl-f="closed" role="tab" aria-selected="false">Closed <span><?= $cnt['closed'] ?></span></button>
    <button type="button" data-zsl-f="featured" role="tab" aria-selected="false">Featured <span><?= $cnt['featured'] ?></span></button>
  </div>
  <div class="zs-bar__right zsl-tools">
    <div class="zsl-search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" placeholder="Search title, university, ref…" aria-label="Search scholarships" data-zsl-q>
    </div>
    <label class="zd-select">
      <span class="sr-only">Country</span>
      <select data-zsl-country aria-label="Country">
        <option value="">All countries</option>
        <?php foreach ($countryList as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </label>
    <label class="zd-select">
      <span class="sr-only">Sort</span>
      <select data-zsl-sort aria-label="Sort">
        <option value="new">Newest first</option>
        <option value="deadline">Deadline soonest</option>
        <option value="apps">Most applications</option>
        <option value="title">Title A–Z</option>
      </select>
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </label>
  </div>
</div>
<p class="zs-count" data-zsl-count></p>

<div class="zsl-grid" data-zsl-grid>
  <?php foreach ($scholarships as $s):
      $sid = (int) $s['id'];
      $st = $s['_state'];
      $closed = $st['key'] === 'closed';
      $pub = $s['status'] === 'published';
      $apps = $appCounts[$sid] ?? 0;
      $img = zf_sch_media($s['image_path'] ?? '', '');
      $title = zf_sch_title($s['title']);
      $full = !empty($s['is_fully_funded']) || ($s['funding_type'] ?? '') === 'Fully funded';
      $openFlag = $pub && $st['can_apply'] ? 'open' : ($closed ? 'closed' : 'other');
  ?>
  <article class="zsl-card<?= $closed ? ' is-closed' : '' ?><?= $pub ? '' : ' is-draft' ?>" data-zsl-item
           data-status="<?= $pub ? 'published' : 'draft' ?>" data-open="<?= $openFlag ?>" data-featured="<?= !empty($s['is_featured']) ? 'featured' : '' ?>"
           data-country="<?= e(strtolower(zf_sch_country($s['country']))) ?>" data-title="<?= e(strtolower($title)) ?>" data-apps="<?= $apps ?>"
           data-created="<?= (int) (safe_strtotime($s['created_at']) ?: 0) ?>" data-deadline="<?= (int) (safe_strtotime($s['deadline']) ?: 9999999999) ?>">
    <a class="zsl-media" href="admin_scholarship.php?id=<?= $sid ?>" aria-label="Edit <?= e($title) ?>">
      <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><span class="zs-media__fallback"><i class="fa-solid fa-graduation-cap"></i></span><?php endif; ?>
      <span class="zsl-vis zsl-vis--<?= $pub ? 'pub' : 'draft' ?>"><i class="fa-solid <?= $pub ? 'fa-eye' : 'fa-eye-slash' ?>"></i> <?= $pub ? 'Published' : 'Draft' ?></span>
      <span class="zs-due zs-due--<?= e($st['tone'] === 'blue' ? 'green' : $st['tone']) ?>"><?= e($st['label']) ?></span>
      <span class="zsc-badges">
        <?php if (!empty($s['is_featured'])): ?><span class="zsc-badge is-feat"><i class="fa-solid fa-star"></i> Featured</span><?php endif; ?>
        <?php if ($full): ?><span class="zsc-badge is-full">Fully funded</span><?php endif; ?>
      </span>
    </a>
    <div class="zsl-body">
      <div class="zsl-meta"><span><i class="fa-solid fa-location-dot"></i> <?= e(zf_sch_country($s['country']) ?: '—') ?></span><span class="dl__chip"><?= e(zf_sch_level($s['study_type'])) ?></span></div>
      <h3><?= e($title) ?></h3>
      <?php if (!empty($s['university_name'])): ?><p class="zs-desc" style="margin:-4px 0 8px"><i class="fa-solid fa-building-columns"></i> <?= e($s['university_name']) ?></p><?php endif; ?>
      <dl class="zsl-facts">
        <div><dt>Deadline</dt><dd><?= e(format_date($s['deadline'])) ?></dd></div>
        <div><dt>Applications</dt><dd><?php if ($apps): ?><a class="zsc-apps" href="save_scholarship.php?scholarship=<?= $sid ?>" title="View applications"><i class="fa-solid fa-file-signature"></i> <?= $apps ?></a><?php else: ?><span class="zsc-apps"><i class="fa-solid fa-file-signature"></i> 0</span><?php endif; ?></dd></div>
        <div><dt>Ref</dt><dd><?= e($s['reference_number'] ?: '#' . $sid) ?></dd></div>
      </dl>
      <div class="zsl-actions">
        <a class="zst-act zsl-edit" href="admin_scholarship.php?id=<?= $sid ?>"><i class="fa-solid fa-pen"></i> Edit</a>
        <a class="zst-act" href="admin_scholarship.php?id=<?= $sid ?>&amp;view=preview" title="Preview"><i class="fa-solid fa-display"></i></a>
        <?php if (!$chooser): ?>
          <?= str_replace('<button type="submit" class="">', '<button type="submit" class="zst-act" title="' . ($pub ? 'Hide from students' : 'Show to students') . '">', $act('toggle', $sid, $pub ? 'Unpublish' : 'Publish', $pub ? 'fa-eye-slash' : 'fa-eye')) ?>
          <div class="zsc-more">
            <button type="button" class="zst-act" data-zsc-menu aria-haspopup="true" aria-expanded="false" title="More actions"><i class="fa-solid fa-ellipsis"></i></button>
            <div class="zsc-menu" hidden>
              <?= $act('feature', $sid, !empty($s['is_featured']) ? 'Remove from featured' : 'Mark as featured', 'fa-star') ?>
              <?= $act('close', $sid, !empty($s['is_closed']) ? 'Reopen applications' : 'Close applications now', !empty($s['is_closed']) ? 'fa-lock-open' : 'fa-lock') ?>
              <?= $act('duplicate', $sid, 'Duplicate as draft', 'fa-clone') ?>
              <?php if ($pub): ?><a href="../apply.php?id=<?= $sid ?>" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square"></i> Open public page</a><?php endif; ?>
              <?php if ($apps > 0): ?>
                <button type="button" class="is-off" title="Has <?= $apps ?> application<?= $apps === 1 ? '' : 's' ?> — unpublish or close it instead" disabled><i class="fa-solid fa-trash-can"></i> Delete (has applications)</button>
              <?php else: ?>
                <button type="button" class="is-danger" data-modal-open="#delete-sch" data-modal-value="<?= $sid ?>" data-modal-label="<?= e($title) ?>"><i class="fa-solid fa-trash-can"></i> Delete…</button>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<div class="zd-card" data-zsl-none hidden><?= za_empty('fa-solid fa-filter', 'No scholarships match', 'Try another filter or clear the search.') ?></div>

<?php if (!$chooser) echo za_confirm_modal('delete-sch', 'Delete scholarship?', 'This permanently removes the scholarship with its images and documents:', 'delete_id', 'Delete scholarship'); ?>

<script>
(function () {
  var grid = document.querySelector('[data-zsl-grid]'), items = [].slice.call(grid.querySelectorAll('[data-zsl-item]'));
  var qIn = document.querySelector('[data-zsl-q]'), cSel = document.querySelector('[data-zsl-country]'), sSel = document.querySelector('[data-zsl-sort]');
  var cnt = document.querySelector('[data-zsl-count]'), none = document.querySelector('[data-zsl-none]'), f = '';
  var apply = function () {
    var q = qIn.value.toLowerCase().trim(), c = cSel.value, n = 0;
    items.forEach(function (el) {
      var ok = (!f || el.getAttribute('data-status') === f || el.getAttribute('data-open') === f || el.getAttribute('data-featured') === f)
            && (!c || el.getAttribute('data-country') === c) && (!q || el.textContent.toLowerCase().indexOf(q) !== -1);
      el.hidden = !ok; if (ok) n++;
    });
    cnt.textContent = 'Showing ' + n + ' of ' + items.length + ' scholarship' + (items.length === 1 ? '' : 's');
    none.hidden = n !== 0;
  };
  var order = function () {
    var m = sSel.value;
    items.slice().sort(function (a, b) {
      if (m === 'title') return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'));
      if (m === 'apps') return (+b.getAttribute('data-apps')) - (+a.getAttribute('data-apps'));
      if (m === 'deadline') {
        var ca = a.getAttribute('data-open') === 'closed', cb = b.getAttribute('data-open') === 'closed';
        if (ca !== cb) return ca ? 1 : -1;
        return (+a.getAttribute('data-deadline')) - (+b.getAttribute('data-deadline'));
      }
      return (+b.getAttribute('data-created')) - (+a.getAttribute('data-created'));
    }).forEach(function (el) { grid.appendChild(el); });
  };
  document.querySelectorAll('[data-zsl-f]').forEach(function (t, _, all) {
    t.addEventListener('click', function () {
      all.forEach(function (x) { x.classList.toggle('is-on', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
      f = t.getAttribute('data-zsl-f'); apply();
    });
  });
  qIn.addEventListener('input', apply); cSel.addEventListener('change', apply); sSel.addEventListener('change', function () { order(); apply(); });
  order(); apply();

  // "More" menus
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-zsc-menu]');
    document.querySelectorAll('.zsc-menu').forEach(function (m) { if (!b || m !== b.nextElementSibling) { m.hidden = true; var t = m.previousElementSibling; if (t) t.setAttribute('aria-expanded', 'false'); } });
    if (b) { var m = b.nextElementSibling; m.hidden = !m.hidden; b.setAttribute('aria-expanded', m.hidden ? 'false' : 'true'); }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.querySelectorAll('.zsc-menu').forEach(function (m) { m.hidden = true; }); });

})();
</script>
<?php endif; ?>
