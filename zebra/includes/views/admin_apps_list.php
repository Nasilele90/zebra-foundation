<?php
/**
 * Admin applications list. Used by save_scholarship.php ($pdfMode = false)
 * and admin_applications.php ($pdfMode = true: PDF download is the main action).
 * Expects: $applications (full rows).
 */

$statuses = zfms_app_statuses();
$byStatus = array_fill_keys($statuses, 0);
$month = 0; $docs = 0;
foreach ($applications as $a) {
    $st = (string) ($a['status'] ?: 'Pending');
    $byStatus[$st] = ($byStatus[$st] ?? 0) + 1;
    $ts = safe_strtotime($a['submitted_at']);
    if ($ts !== false && date('Y-m', $ts) === date('Y-m')) $month++;
    if (!empty($a['document_path'])) $docs++;
}
$awaiting = $byStatus['Pending'] ?? 0;
$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));
$schName = static function (?string $t): string {
    $t = trim(preg_replace('/\s+/', ' ', (string) $t));
    return $t !== '' && $t === mb_strtoupper($t) ? mb_convert_case(mb_strtolower($t), MB_CASE_TITLE) : $t;
};
$forSch = $forSch ?? null;
?>
<?php if ($forSch): ?>
  <div class="zsm-warn zsl-alert" style="margin-bottom:16px">
    <span class="zsm-warn__ico" aria-hidden="true"><i class="fa-solid fa-filter"></i></span>
    <div><b>Applications for “<?= e($schName($forSch['title'])) ?>”</b><p><?= e($forSch['reference_number'] ?? '') ?> · <?= count($applications) ?> application<?= count($applications) === 1 ? '' : 's' ?></p></div>
    <a class="zd-btn zd-btn--line" href="save_scholarship.php"><i class="fa-solid fa-xmark"></i> Show all</a>
  </div>
<?php endif; ?>
<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span><?= $pdfMode ? 'Export' : 'Applications' ?></span>
    <h1><?= $pdfMode ? 'Application PDF export' : 'Scholarship applications' ?></h1>
    <p><?= $pdfMode ? 'Download any application as a formatted PDF for printing or filing.' : 'Every application students have submitted. Filter by stage, open one to review it, or export.' ?></p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Total</dt><dd><?= count($applications) ?></dd></div>
    <div><dt>Awaiting review</dt><dd class="<?= $awaiting ? 'is-warn' : '' ?>"><?= $awaiting ?></dd></div>
    <div><dt>This month</dt><dd><?= $month ?></dd></div>
    <div><dt>With documents</dt><dd class="is-good"><?= $docs ?></dd></div>
  </dl>
</section>

<?php if (!$applications): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-file-signature', 'No applications yet', 'Applications appear here as soon as students submit the form.') ?></div>
<?php else: ?>

<?php if (!$pdfMode): ?>
<!-- Pipeline: one chip per stage -->
<div class="zap-pipe" role="tablist" aria-label="Filter by stage">
  <button type="button" class="zap-stage is-on" data-zap-st="" role="tab" aria-selected="true"><b><?= count($applications) ?></b><span>All</span></button>
  <?php foreach ($statuses as $st): $tone = zfms_status_tone($st); ?>
    <button type="button" class="zap-stage zap-stage--<?= e($tone) ?>" data-zap-st="<?= e($st) ?>" role="tab" aria-selected="false"<?= ($byStatus[$st] ?? 0) ? '' : ' data-empty' ?>><b><?= (int) ($byStatus[$st] ?? 0) ?></b><span><?= e($st) ?></span></button>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="zs-bar">
  <div class="zsl-search">
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <input type="search" placeholder="Search name, email, course, country" aria-label="Search applications" data-zap-q>
  </div>
  <div class="zs-bar__right zsl-tools">
    <label class="zd-select">
      <span class="sr-only">Degree</span>
      <select data-zap-degree aria-label="Degree">
        <option value="">All degrees</option>
        <?php foreach (array_unique(array_filter(array_map(fn ($a) => (string) $a['degree_type'], $applications))) as $dg): ?>
          <option value="<?= e(strtolower($dg)) ?>"><?= e($dg) ?></option>
        <?php endforeach; ?>
      </select>
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </label>
    <?php if ($pdfMode): ?>
      <a class="zst-act" href="save_scholarship.php"><i class="fa-solid fa-inbox"></i> Review applications</a>
    <?php else: ?>
      <button type="button" class="zst-act" data-zap-csv><i class="fa-solid fa-file-arrow-down"></i> Export CSV</button>
      <a class="zs-btn zsl-add" href="admin_applications.php"><i class="fa-solid fa-file-pdf"></i> <span>PDFs</span></a>
    <?php endif; ?>
  </div>
</div>
<p class="zs-count" data-zap-count></p>

<div class="zd-card zap-list">
  <ul class="zap-rows" data-zap-rows>
    <?php foreach ($applications as $a):
        $name = trim($a['first_name'] . ' ' . $a['last_name']);
        $st = (string) ($a['status'] ?: 'Pending');
        $tone = zfms_status_tone($st);
        $hasDoc = !empty($a['document_path']);
    ?>
    <?php $isNewApp = isset($unseenApps[(int) $a['id']]); ?>
    <li class="zap-row<?= $isNewApp ? ' is-new' : '' ?>" data-zap-item data-status="<?= e($st) ?>" data-degree="<?= e(strtolower((string) $a['degree_type'])) ?>"
        data-csv='<?= e(json_encode([$a['id'], $name, $a['email'], $a['phone_number'], $schName($a['scholarship_title'] ?? ''), $a['course_name'], $a['degree_type'], ucfirst((string) $a['admission_country']), $st, $a['submitted_at']])) ?>'>
      <a class="zap-row__main" href="admin_view_application.php?id=<?= (int) $a['id'] ?>">
        <span class="zst-av zst-av--sm"><?= e($ini($a['first_name'], $a['last_name'])) ?></span>
        <span class="zap-row__who"><b><?= e($name ?: 'Unnamed applicant') ?><?php if ($isNewApp): ?> <em class="zap-new">New</em><?php endif; ?></b><small><?= e($a['email']) ?></small></span>
        <span class="zap-row__course"><b><?= e(!empty($a['scholarship_title']) ? $schName($a['scholarship_title']) : ($a['course_name'] ?: '—')) ?></b>
          <small><?= !empty($a['scholarship_title']) ? e($a['course_name'] ?: '—') . ' · ' : '' ?><?= e($a['degree_type'] ?: '—') ?> · <?= e(ucfirst((string) $a['admission_country']) ?: '—') ?></small></span>
        <span class="zap-row__when" title="<?= e($a['submitted_at']) ?>"><i class="fa-regular fa-clock"></i> <?= e(time_ago($a['submitted_at'])) ?></span>
        <span class="zt-status zt-status--<?= e($tone) ?> zap-row__st"><span class="zt-status__dot"></span><?= e($st) ?></span>
      </a>
      <span class="zap-row__act">
        <?php if ($hasDoc): ?><span class="zap-doc" title="Supporting PDF attached"><i class="fa-solid fa-paperclip"></i></span><?php endif; ?>
        <a class="zst-act<?= $pdfMode ? ' zap-pdf' : '' ?>" href="generate_pdf.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener" title="Download PDF"><i class="fa-solid fa-file-pdf"></i><?= $pdfMode ? ' PDF' : '' ?></a>
        <a class="zst-act" href="admin_view_application.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-eye"></i> View</a>
      </span>
    </li>
    <?php endforeach; ?>
  </ul>
  <div data-zap-none hidden><?= za_empty('fa-solid fa-filter', 'Nothing matches', 'Try another stage, degree or search.') ?></div>
  <div class="zap-more" data-zap-more hidden><button type="button" class="zst-act" data-zap-more-btn>Show more</button></div>
</div>

<script>
(function () {
  var rows = [].slice.call(document.querySelectorAll('[data-zap-item]')), PAGE = 25, shown = PAGE, st = '';
  var q = document.querySelector('[data-zap-q]'), dg = document.querySelector('[data-zap-degree]');
  var cnt = document.querySelector('[data-zap-count]'), none = document.querySelector('[data-zap-none]');
  var more = document.querySelector('[data-zap-more]');
  var apply = function () {
    var s = q.value.toLowerCase().trim(), d = dg.value, match = 0;
    rows.forEach(function (r) {
      var ok = (!st || r.getAttribute('data-status') === st) && (!d || r.getAttribute('data-degree') === d)
            && (!s || r.textContent.toLowerCase().indexOf(s) !== -1);
      if (ok) match++;
      r.hidden = !ok || match > shown;
    });
    cnt.textContent = 'Showing ' + Math.min(match, shown) + ' of ' + match + (match === rows.length ? '' : ' matching') + ' application' + (match === 1 ? '' : 's');
    none.hidden = match !== 0; more.hidden = match <= shown;
  };
  document.querySelectorAll('[data-zap-st]').forEach(function (b, _, all) {
    b.addEventListener('click', function () {
      all.forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
      st = b.getAttribute('data-zap-st'); shown = PAGE; apply();
    });
  });
  q.addEventListener('input', function () { shown = PAGE; apply(); });
  dg.addEventListener('change', function () { shown = PAGE; apply(); });
  document.querySelector('[data-zap-more-btn]').addEventListener('click', function () { shown += PAGE; apply(); });
  var csv = document.querySelector('[data-zap-csv]');
  if (csv) csv.addEventListener('click', function () {
    var out = [['ID', 'Name', 'Email', 'Phone', 'Scholarship', 'Course', 'Degree', 'Country', 'Status', 'Submitted']];
    rows.forEach(function (r) {
      var ok = (!st || r.getAttribute('data-status') === st) && (!dg.value || r.getAttribute('data-degree') === dg.value)
            && (!q.value.trim() || r.textContent.toLowerCase().indexOf(q.value.toLowerCase().trim()) !== -1);
      if (ok) out.push(JSON.parse(r.getAttribute('data-csv')));
    });
    var text = out.map(function (row) { return row.map(function (v) { v = v == null ? '' : String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(','); }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([text], { type: 'text/csv' }));
    a.download = 'zebra-applications-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a); a.click(); a.remove();
  });
  apply();
})();
</script>
<?php endif; ?>
