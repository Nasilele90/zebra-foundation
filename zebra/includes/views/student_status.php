<?php
/**
 * Application status view.
 * Expects from student_application_status.php: $student, $name, $apps, $history,
 * TRACK_STAGES, track_stage(), tl_tone().
 */

$group = function (string $status): string {
    return match ($status) {
        'Accepted', 'Offer Letter Issued', 'Completed' => 'success',
        'Rejected' => 'closed',
        default    => 'progress',
    };
};
$counts = ['all' => count($apps), 'progress' => 0, 'success' => 0, 'closed' => 0];
$offers = 0;
foreach ($apps as $a) {
    $counts[$group((string) ($a['status'] ?: 'Pending'))]++;
    if (!empty($a['offer_letter'])) $offers++;
}
$stageIcons = ['fa-paper-plane', 'fa-magnifying-glass', 'fa-gears', 'fa-circle-check', 'fa-envelope-open-text', 'fa-passport', 'fa-flag-checkered'];

zfms_head('Application status');
zfms_shell_start('student', 'appstatus', [
    'title' => 'Application status',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<!-- ================= Page header ================= -->
<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Your journey</span>
    <h1>Application status</h1>
    <p>Every update from the admissions team lands here: your stage, their notes, and your offer letter when it's ready.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Applications</dt><dd><?= $counts['all'] ?></dd></div>
    <div><dt>In progress</dt><dd><?= $counts['progress'] ?></dd></div>
    <div><dt>Successful</dt><dd class="is-good"><?= $counts['success'] ?></dd></div>
    <div><dt>Offer letters</dt><dd><?= $offers ?></dd></div>
  </dl>
</section>

<?php if (!$apps): ?>
  <div class="zd-card zt-empty reveal in">
    <?= ui_empty('fa-solid fa-clipboard-check', 'No applications yet',
        "Submit a scholarship application and you'll follow its progress here, stage by stage.") ?>
    <div class="zt-empty__cta">
      <a href="student_scholarship.php" class="zd-btn zd-btn--line"><i class="fa-solid fa-award"></i> Browse scholarships</a>
      <a href="applications_sholarship.php" class="zd-btn zd-btn--solid"><i class="fa-solid fa-plus"></i> New application</a>
    </div>
  </div>
<?php else: ?>

<div class="zs-bar reveal in">
  <div class="zs-tabs" role="tablist" aria-label="Filter applications">
    <button type="button" class="is-on" data-zt-filter="" role="tab" aria-selected="true">All <span><?= $counts['all'] ?></span></button>
    <button type="button" data-zt-filter="progress" role="tab" aria-selected="false">In progress <span><?= $counts['progress'] ?></span></button>
    <button type="button" data-zt-filter="success" role="tab" aria-selected="false">Successful <span><?= $counts['success'] ?></span></button>
    <button type="button" data-zt-filter="closed" role="tab" aria-selected="false">Not successful <span><?= $counts['closed'] ?></span></button>
  </div>
  <div class="zs-bar__right">
    <a href="applications_sholarship.php" class="zs-btn"><i class="fa-solid fa-plus"></i> New application</a>
  </div>
</div>

<div class="zt-list">
<?php foreach ($apps as $i => $a):
    $status   = (string) ($a['status'] ?: 'Pending');
    $tone     = zfms_status_tone($status);
    $grp      = $group($status);
    $refNo    = 'ZF-' . str_pad((string) $a['id'], 6, '0', STR_PAD_LEFT);
    $remarks  = trim((string) ($a['admin_remarks'] ?? ''));
    $hasOffer = !empty($a['offer_letter']);
    $rows     = $history[(int) $a['id']] ?? [];
    $rejected = $status === 'Rejected';
    $stage    = track_stage($status);
    $nStages  = count(TRACK_STAGES);
    $schTitle = trim((string) ($a['scholarship_title'] ?? ''));
    if ($schTitle !== '' && $schTitle === mb_strtoupper($schTitle)) $schTitle = mb_convert_case(mb_strtolower(preg_replace('/\s+/', ' ', $schTitle)), MB_CASE_TITLE);
    $course   = $schTitle !== '' ? $schTitle : trim((string) ($a['course_name'] ?: 'Scholarship application'));
    /* how far the connecting line is filled (0..100) */
    $fill     = $rejected ? round(3 / ($nStages - 1) * 100) : round(($status === 'Completed' ? $nStages - 1 : $stage) / ($nStages - 1) * 100);
?>
  <article class="zt-card zt-card--<?= e($grp) ?> reveal d<?= min(4, $i + 1) ?>" data-zt-group="<?= e($grp) ?>">

    <!-- Card header -->
    <header class="zt-head">
      <span class="zt-head__ico" aria-hidden="true"><i class="fa-solid fa-graduation-cap"></i></span>
      <div class="zt-head__main">
        <h2><?= e($course) ?></h2>
        <div class="zt-meta">
          <span><i class="fa-solid fa-hashtag"></i><?= e($refNo) ?></span>
          <?php if ($schTitle !== '' && !empty($a['course_name'])): ?><span><i class="fa-solid fa-book-open"></i><?= e((string) $a['course_name']) ?></span><?php endif; ?>
          <?php if (!empty($a['degree_type'])): ?><span><i class="fa-solid fa-user-graduate"></i><?= e((string) $a['degree_type']) ?></span><?php endif; ?>
          <?php if (!empty($a['admission_country'])): ?><span><i class="fa-solid fa-location-dot"></i><?= e(ucfirst((string) $a['admission_country'])) ?></span><?php endif; ?>
          <span><i class="fa-regular fa-calendar"></i>Submitted <?= e(format_date((string) $a['submitted_at'])) ?></span>
        </div>
      </div>
      <span class="zt-status zt-status--<?= e($tone) ?>"><span class="zt-status__dot" aria-hidden="true"></span><?= e($status) ?></span>
    </header>

    <div class="zt-body">
      <div class="zt-main">

        <!-- Stepper -->
        <?php $shown = $rejected ? array_slice(TRACK_STAGES, 0, 4) : TRACK_STAGES; ?>
        <div class="zt-steps<?= $rejected ? ' is-halted' : '' ?>" style="--n: <?= count($shown) ?>; --fill: <?= $rejected ? 100 : $fill ?>%"
             aria-label="<?= $rejected ? 'Application progress: not successful' : 'Application progress: stage ' . ($stage + 1) . ' of ' . $nStages ?>">
          <span class="zt-steps__line" aria-hidden="true"><span></span></span>
          <ol>
            <?php foreach ($shown as $s => $label):
                if ($rejected) {
                    $cls = $s < 3 ? 'done' : 'halt';
                    if ($s === 3) $label = 'Decision';
                } else {
                    $fin = $s < $stage || ($s === $stage && $status === 'Completed');
                    $cls = $fin ? 'done' : ($s === $stage ? 'now' : '');
                }
            ?>
              <li class="zt-step <?= $cls ?>"<?= ($rejected ? $s === 3 : $s === $stage) ? ' aria-current="step"' : '' ?>>
                <span class="zt-step__dot">
                  <?php if ($cls === 'done'): ?><i class="fa-solid fa-check"></i>
                  <?php elseif ($cls === 'halt'): ?><i class="fa-solid fa-xmark"></i>
                  <?php else: ?><i class="fa-solid <?= e($stageIcons[$s] ?? 'fa-circle') ?>"></i><?php endif; ?>
                </span>
                <span class="zt-step__lbl"><?= e($label) ?></span>
              </li>
            <?php endforeach; ?>
          </ol>
          <p class="zt-steps__now">
            <?php if ($rejected): ?>
              <b>Application closed</b> · not successful this time
            <?php else: ?>
              <b>Stage <?= $stage + 1 ?> of <?= $nStages ?></b> · <?= e(TRACK_STAGES[$stage]) ?><?= $status === 'Completed' ? ' · all done' : '' ?>
            <?php endif; ?>
          </p>
        </div>

        <!-- Notes -->
        <?php if ($rejected): ?>
          <div class="zt-note zt-note--red">
            <span class="zt-note__ico"><i class="fa-solid fa-circle-exclamation"></i></span>
            <div class="zt-note__txt">
              <b>This application was not successful</b>
              <p><?= $remarks !== '' ? e($remarks) : 'The admissions team did not leave a reason on file.' ?></p>
            </div>
            <a class="zd-btn zd-btn--line" href="contact.php"><i class="fa-solid fa-headset"></i> Talk to us</a>
          </div>
        <?php elseif ($remarks !== ''): ?>
          <div class="zt-note">
            <span class="zt-note__ico"><i class="fa-solid fa-comment-dots"></i></span>
            <div class="zt-note__txt">
              <b>Note from the admissions team</b>
              <p><?= e($remarks) ?></p>
            </div>
          </div>
        <?php else: ?>
          <div class="zt-note zt-note--quiet">
            <span class="zt-note__ico"><i class="fa-regular fa-hourglass-half"></i></span>
            <div class="zt-note__txt">
              <b><?= $status === 'Completed' ? 'Your journey is complete' : 'Nothing needed from you right now' ?></b>
              <p><?= $status === 'Completed' ? 'Congratulations. Reach out if you need any documents again.' : "We'll message you in the portal as soon as there's an update." ?></p>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($hasOffer): ?>
          <div class="zt-offer">
            <span class="zt-offer__ico"><i class="fa-solid fa-file-circle-check"></i></span>
            <div class="zt-note__txt">
              <b>Your offer letter is ready</b>
              <p>Congratulations. Download it and keep a copy somewhere safe.</p>
            </div>
            <a class="zs-btn" href="download_offer.php?id=<?= (int) $a['id'] ?>"><i class="fa-solid fa-download"></i> Download</a>
          </div>
        <?php endif; ?>
      </div>

      <!-- Side: history + facts -->
      <aside class="zt-side">
        <h3>History</h3>
        <ul class="zt-tl">
          <li class="emerald">
            <span class="zt-tl__dot"></span>
            <b>Application submitted</b>
            <small><?= e(format_date((string) $a['submitted_at'], 'M j, Y · g:i A')) ?></small>
          </li>
          <?php foreach ($rows as $h): ?>
          <li class="<?= e(tl_tone((string) $h['status'])) ?>">
            <span class="zt-tl__dot"></span>
            <b><?= e((string) $h['status']) ?></b>
            <small><?= e(format_date((string) $h['changed_at'], 'M j, Y · g:i A')) ?></small>
            <?php if (trim((string) $h['remarks']) !== ''): ?><p><?= e((string) $h['remarks']) ?></p><?php endif; ?>
          </li>
          <?php endforeach; ?>
          <?php if (!$rows && $status !== 'Pending'): ?>
          <li class="<?= e(tl_tone($status)) ?>">
            <span class="zt-tl__dot"></span>
            <b><?= e($status) ?></b>
            <small>Current status</small>
          </li>
          <?php endif; ?>
        </ul>

        <dl class="zt-facts">
          <div><dt>Reference</dt><dd><?= e($refNo) ?></dd></div>
          <div><dt>Last update</dt><dd><?= !empty($a['status_updated_at']) ? e(time_ago((string) $a['status_updated_at'])) : 'Awaiting first review' ?></dd></div>
          <?php if (!empty($a['admission_country'])): ?><div><dt>Destination</dt><dd><?= e(ucfirst((string) $a['admission_country'])) ?></dd></div><?php endif; ?>
          <div><dt>Offer letter</dt><dd class="<?= $hasOffer ? 'is-good' : '' ?>"><?= $hasOffer ? 'Ready to download' : 'Not issued yet' ?></dd></div>
        </dl>
      </aside>
    </div>
  </article>
<?php endforeach; ?>
</div>

<div class="zd-card" data-zt-none hidden>
  <?= ui_empty('fa-solid fa-filter', 'Nothing in this group', 'Pick another tab to see your other applications.') ?>
</div>

<script>
(function () {
  var tabs = [].slice.call(document.querySelectorAll('[data-zt-filter]'));
  var cards = [].slice.call(document.querySelectorAll('[data-zt-group]'));
  var none = document.querySelector('[data-zt-none]');
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var g = t.getAttribute('data-zt-filter');
      tabs.forEach(function (x) { x.classList.toggle('is-on', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
      var shown = 0;
      cards.forEach(function (c) { var ok = !g || c.getAttribute('data-zt-group') === g; c.hidden = !ok; if (ok) shown++; });
      if (none) none.hidden = shown !== 0;
    });
  });
})();
</script>
<?php endif; ?>

<?php zfms_shell_end(); ?>
