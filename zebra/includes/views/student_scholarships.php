<?php
/**
 * Student portal — scholarship catalogue view.
 * Expects from student_scholarship.php: $student, $name, $scholarships (published rows with fields),
 * $facets, $myApps (scholarship_id => latest application), $hintStudent.
 * Filtering/sorting is instant (client-side) over the published catalogue.
 */
$opts = zf_sch_options();
$openCount = $soonCount = $fullCount = 0;
foreach ($scholarships as &$s) {
    $s['_st'] = zf_sch_state($s);
    if ($s['_st']['can_apply']) $openCount++;
    if ($s['_st']['key'] === 'closing') $soonCount++;
    if (!empty($s['is_fully_funded']) || $s['funding_type'] === 'Fully funded') $fullCount++;
}
unset($s);

zfms_head('Scholarships');
zfms_shell_start('student', 'scholarships', [
    'title'  => 'Scholarships',
    'who'    => $name,
    'sub'    => $student['email'],
    'photo'  => $student['photo'],
    'search' => '[data-zs-none]',   /* header search is handled by the combined filter below */
]);
?>
<link rel="stylesheet" href="../assets/css/zf-scholarships.css?v=20261105">
<?= ui_flashes() ?>

<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Opportunities</span>
    <h1>Find your perfect scholarship</h1>
    <p>Curated by the Zebra Foundation team. Open a scholarship for the full details, check the eligibility indicators, then apply before the deadline.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Open now</dt><dd><?= $openCount ?></dd></div>
    <div><dt>Closing in 14 days</dt><dd class="<?= $soonCount ? 'is-warn' : '' ?>"><?= $soonCount ?></dd></div>
    <div><dt>Fully funded</dt><dd><?= $fullCount ?></dd></div>
  </dl>
</section>

<?php if (!$scholarships): ?>
  <div class="zd-card"><?= ui_empty('fa-solid fa-award', 'No scholarships yet', 'The team publishes new opportunities regularly, so check back soon.') ?></div>
<?php else: ?>

<div class="zd-card zsp-filters reveal in" data-zs-bar>
  <div class="zsp-filters__row">
    <label class="zsp-q"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Search title, university, field…" aria-label="Search scholarships" data-zs-q></label>
    <label class="zd-select"><span class="sr-only">Country</span><select data-zs-f="country" aria-label="Country"><option value="">All countries</option>
      <?php foreach ($facets['countries'] as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e(zf_sch_country($c)) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <label class="zd-select"><span class="sr-only">Study level</span><select data-zs-f="level" aria-label="Study level"><option value="">All levels</option>
      <?php foreach ($facets['levels'] as $l): ?><option value="<?= e(strtolower($l)) ?>"><?= e(zf_sch_level($l)) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <button type="button" class="zd-btn zd-btn--line" data-zs-more aria-expanded="false"><i class="fa-solid fa-sliders"></i> More filters</button>
  </div>
  <div class="zsp-filters__adv" data-zs-adv hidden>
    <label class="zd-select"><span class="sr-only">Category</span><select data-zs-f="category" aria-label="Category"><option value="">Any category</option>
      <?php foreach ($facets['categories'] as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e($c) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <label class="zd-select"><span class="sr-only">Funding</span><select data-zs-f="funding" aria-label="Funding type"><option value="">Any funding</option>
      <?php foreach ($facets['funding'] as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e($c) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <label class="zd-select"><span class="sr-only">Field</span><select data-zs-f="field" aria-label="Field of study"><option value="">Any field</option>
      <?php foreach ($facets['fields'] as $c): ?><option value="<?= e(strtolower($c)) ?>"><?= e($c) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <label class="zd-select"><span class="sr-only">Status</span><select data-zs-f="state" aria-label="Application status"><option value="">Any status</option>
      <?php foreach ($opts['states'] as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
    <label class="zs-switch"><input type="checkbox" data-zs-full><span class="zs-switch__track" aria-hidden="true"></span> Fully funded</label>
    <label class="zs-switch"><input type="checkbox" data-zs-open><span class="zs-switch__track" aria-hidden="true"></span> Hide closed</label>
    <label class="zs-switch"><input type="checkbox" data-zs-elig><span class="zs-switch__track" aria-hidden="true"></span> I look eligible</label>
  </div>
  <div class="zsp-filters__foot">
    <p class="zs-count" aria-live="polite" data-zs-count></p>
    <label class="zd-select"><span class="sr-only">Sort by</span>
      <select data-zs-sort aria-label="Sort scholarships">
        <option value="recommended">Recommended</option><option value="deadline">Closing soonest</option><option value="newest">Newest first</option><option value="title">Title A–Z</option>
      </select><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></label>
  </div>
</div>

<div class="zs-grid" data-zs-grid>
  <?php foreach ($scholarships as $i => $s):
      $st    = $s['_st'];
      $sid   = (int) $s['id'];
      $img   = zf_sch_media($s['image_path'], '') ?: zf_sch_media($s['banner_image'], '');
      $title = zf_sch_title($s['title']);
      $full  = !empty($s['is_fully_funded']) || $s['funding_type'] === 'Fully funded';
      $mine  = $myApps[$sid] ?? null;
      $hints = zf_sch_eligibility_hints($s, $hintStudent);
      $eligBad = (bool) array_filter($hints, static fn($h) => $h['ok'] === false);
      $award = trim((string) $s['award_summary']) ?: (!empty($s['estimated_value']) ? 'Up to ' . zf_sch_money($s['estimated_value'], $s['currency']) : '—');
      $tone  = ['green' => 'green', 'amber' => 'amber', 'red' => 'red', 'blue' => 'green', 'ink' => 'ink'][$st['tone']];
      $left  = $st['key'] === 'closed' || $st['days'] === null ? 0 : max(4, min(100, (int) round($st['days'] / 60 * 100)));
  ?>
  <article class="zs-card<?= $st['key'] === 'closed' ? ' is-closed' : '' ?><?= !empty($s['is_featured']) ? ' zsp-feat' : '' ?> reveal d<?= min(4, $i % 3 + 1) ?>" data-zs-item
           data-order="<?= $i ?>" data-state="<?= e($st['key']) ?>" data-closed="<?= $st['key'] === 'closed' ? '1' : '0' ?>"
           data-country="<?= e(strtolower($s['country'])) ?>" data-level="<?= e(strtolower($s['study_type'])) ?>"
           data-category="<?= e(strtolower((string) $s['category'])) ?>" data-funding="<?= e(strtolower((string) $s['funding_type'])) ?>"
           data-fields="|<?= e(strtolower(implode('|', $s['fields']))) ?>|" data-full="<?= $full ? '1' : '0' ?>" data-elig="<?= $eligBad ? '0' : '1' ?>"
           data-deadline="<?= (int) strtotime($s['deadline']) ?>" data-created="<?= (int) strtotime((string) $s['created_at']) ?>" data-title="<?= e(strtolower($title)) ?>"
           data-text="<?= e(strtolower($title . ' ' . $s['university_name'] . ' ' . $s['country'] . ' ' . $s['city'] . ' ' . implode(' ', $s['fields']) . ' ' . zf_sch_excerpt($s['overview'] ?: $s['description'], 300))) ?>">
    <a class="zs-media" href="student_scholarship.php?id=<?= $sid ?>" tabindex="-1" aria-hidden="true">
      <?php if ($img): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><div class="zs-media__fallback"><i class="fa-solid fa-graduation-cap"></i></div><?php endif; ?>
      <span class="zs-level"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> <?= e(zf_sch_level($s['study_type'])) ?></span>
      <span class="zs-due zs-due--<?= $tone ?>"><?php if ($st['can_apply']): ?><span class="zs-due__dot" aria-hidden="true"></span><?php endif; ?><?= e($st['label']) ?></span>
    </a>
    <div class="zs-body">
      <span class="zs-country"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= e(implode(' · ', array_filter([$s['university_name'], zf_sch_country($s['country'])]))) ?></span>
      <h3 class="zs-title"><a href="student_scholarship.php?id=<?= $sid ?>" class="zsp-title-link"><?= e($title) ?></a></h3>
      <div class="zsp-chips">
        <?php if (!empty($s['is_featured'])): ?><span class="zsp-chip zsp-chip--feat"><i class="fa-solid fa-star"></i> Featured</span><?php endif; ?>
        <?php if ($full): ?><span class="zsp-chip zsp-chip--full">Fully funded</span><?php elseif ($s['funding_type']): ?><span class="zsp-chip"><?= e($s['funding_type']) ?></span><?php endif; ?>
        <?php if ($s['category']): ?><span class="zsp-chip"><?= e($s['category']) ?></span><?php endif; ?>
      </div>
      <p class="zs-desc"><?= e(zf_sch_excerpt($s['overview'] ?: $s['description'], 150)) ?></p>
      <ul class="zs-facts">
        <li><span>Deadline</span><b><?= e(format_date($s['deadline'])) ?></b></li>
        <li><span>Award</span><b><?= e($award) ?></b></li>
        <li><span>Field</span><b><?= e($s['fields'] ? $s['fields'][0] . (count($s['fields']) > 1 ? ' +' . (count($s['fields']) - 1) : '') : 'Any') ?></b></li>
      </ul>
      <?php if ($hints): ?>
        <ul class="zsp-hints"><?php foreach ($hints as $h): ?><li class="is-<?= $h['ok'] === true ? 'ok' : ($h['ok'] === false ? 'no' : 'check') ?>"><i class="fa-solid <?= $h['ok'] === true ? 'fa-circle-check' : ($h['ok'] === false ? 'fa-circle-xmark' : 'fa-circle-question') ?>"></i> <?= e($h['text']) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if ($mine): ?>
        <a class="zsp-applied" href="student_application_status.php"><i class="fa-solid fa-circle-check"></i> You applied · <b><?= e($mine['status']) ?></b> <i class="fa-solid fa-arrow-right"></i></a>
      <?php endif; ?>
      <div class="zs-foot">
        <div class="zs-time">
          <div class="zs-time__bar"><span class="zs-time__fill zs-time__fill--<?= $tone === 'ink' ? 'green' : $tone ?>" style="width:<?= $left ?>%"></span></div>
          <small><?= $st['key'] === 'closed' ? 'Applications closed' : ($st['key'] === 'upcoming' ? 'Not open yet' : 'Time left to apply') ?></small>
        </div>
        <div class="zsp-actions">
          <a class="zd-btn zd-btn--line" href="student_scholarship.php?id=<?= $sid ?>">Details</a>
          <?php if (!$mine): ?>
          <form action="applications_sholarship.php" method="POST" class="zs-apply">
            <?= csrf_field() ?>
            <input type="hidden" name="scholarship_id" value="<?= $sid ?>">
            <button type="submit" class="zs-btn" <?= $st['can_apply'] ? '' : 'disabled' ?>>
              <?= $st['can_apply'] ? 'Apply <i class="fa-solid fa-arrow-right"></i>' : '<i class="fa-solid fa-lock"></i> ' . ($st['key'] === 'upcoming' ? 'Soon' : 'Closed') ?>
            </button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<div class="zd-card zs-none" data-zs-empty hidden>
  <?= ui_empty('fa-solid fa-magnifying-glass', 'No scholarships match', 'Try another filter, turn off "Hide closed" or clear the search.') ?>
</div>

<script>
(function () {
  var grid = document.querySelector('[data-zs-grid]'); if (!grid) return;
  var items = [].slice.call(grid.querySelectorAll('[data-zs-item]'));
  var q = document.querySelector('[data-zs-q]'), sortSel = document.querySelector('[data-zs-sort]');
  var sel = [].slice.call(document.querySelectorAll('[data-zs-f]'));
  var full = document.querySelector('[data-zs-full]'), open = document.querySelector('[data-zs-open]'), elig = document.querySelector('[data-zs-elig]');
  var count = document.querySelector('[data-zs-count]'), empty = document.querySelector('[data-zs-empty]');
  var more = document.querySelector('[data-zs-more]'), adv = document.querySelector('[data-zs-adv]');
  more.addEventListener('click', function () { adv.hidden = !adv.hidden; more.setAttribute('aria-expanded', adv.hidden ? 'false' : 'true'); });
  function apply() {
    var text = q.value.toLowerCase().trim(), n = 0;
    items.forEach(function (el) {
      var ok = (!text || el.getAttribute('data-text').indexOf(text) !== -1)
        && sel.every(function (s) {
          var k = s.getAttribute('data-zs-f'), v = s.value; if (!v) return true;
          if (k === 'field') return el.getAttribute('data-fields').indexOf('|' + v + '|') !== -1;
          return el.getAttribute('data-' + k) === v;
        })
        && (!full.checked || el.getAttribute('data-full') === '1')
        && (!open.checked || el.getAttribute('data-closed') === '0')
        && (!elig.checked || el.getAttribute('data-elig') === '1');
      el.hidden = !ok; if (ok) n++;
    });
    count.textContent = 'Showing ' + n + ' of ' + items.length + ' scholarship' + (items.length === 1 ? '' : 's');
    empty.hidden = n !== 0;
  }
  function order() {
    var m = sortSel.value;
    items.slice().sort(function (a, b) {
      if (m === 'title') return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'));
      if (m === 'newest') return (+b.getAttribute('data-created')) - (+a.getAttribute('data-created'));
      if (m === 'deadline') { var ca = a.getAttribute('data-closed'), cb = b.getAttribute('data-closed'); if (ca !== cb) return ca - cb; return (+a.getAttribute('data-deadline')) - (+b.getAttribute('data-deadline')); }
      return (+a.getAttribute('data-order')) - (+b.getAttribute('data-order'));
    }).forEach(function (el) { grid.appendChild(el); });
  }
  q.addEventListener('input', apply);
  sel.concat([full, open, elig]).forEach(function (el) { el.addEventListener('change', apply); });
  sortSel.addEventListener('change', function () { order(); apply(); });
  order(); apply();
})();
</script>
<?php endif; ?>

<?php zfms_shell_end(); ?>
