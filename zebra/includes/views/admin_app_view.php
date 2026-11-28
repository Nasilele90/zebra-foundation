<?php
/**
 * Admin: one application in detail.
 * Expects everything admin_view_application.php prepares ($a, $fullName, $refNo, $email, $phone,
 * $phoneHref, $genderLabel, $dobLabel, $admissionLabel, $docFilename, $docExists, za_kv(), za_detail_section()).
 * Forms are unchanged: do_update_status (status, remarks) and do_upload_offer (offer_letter).
 */

$status = (string) ($a['status'] ?: 'Pending');
$tone = zfms_status_tone($status);
$stages = ['Submitted', 'Under Review', 'Processing', 'Accepted', 'Offer Letter', 'Visa', 'Completed'];
$stageOf = ['Pending' => 0, 'Under Review' => 1, 'Under Process' => 2, 'Accepted' => 3, 'Rejected' => 3, 'Offer Letter Issued' => 4, 'Visa Processing' => 5, 'Completed' => 6];
$stage = $stageOf[$status] ?? 0;
$rejected = $status === 'Rejected';
$shown = $rejected ? array_slice($stages, 0, 4) : $stages;
$fill = $rejected ? 100 : round(($status === 'Completed' ? 6 : $stage) / 6 * 100);
$stageIcons = ['fa-paper-plane', 'fa-magnifying-glass', 'fa-gears', 'fa-circle-check', 'fa-envelope-open-text', 'fa-passport', 'fa-flag-checkered'];
$statusIcons = ['Pending' => 'fa-hourglass-half', 'Under Review' => 'fa-magnifying-glass', 'Under Process' => 'fa-gears', 'Accepted' => 'fa-circle-check',
                'Rejected' => 'fa-circle-xmark', 'Offer Letter Issued' => 'fa-envelope-open-text', 'Visa Processing' => 'fa-passport', 'Completed' => 'fa-flag-checkered'];

za_head('Application · ' . $fullName);
za_shell_start('apps', ['title' => 'Application detail', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<a href="save_scholarship.php" class="zav-back"><i class="fa-solid fa-arrow-left"></i> All applications</a>

<!-- Header -->
<header class="zd-card zav-head">
  <div class="zac-who__cover" aria-hidden="true"></div>
  <div class="zav-head__body">
    <span class="zst-av zst-av--lg zav-head__av">
      <?php if (photo_url($a['user_photo'] ?? '') !== ''): ?><img src="<?= e(photo_url($a['user_photo'])) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr((string) $a['first_name'], 0, 1) . mb_substr((string) $a['last_name'], 0, 1))) ?><?php endif; ?>
    </span>
    <div class="zav-head__who">
      <span class="zav-ref"><?= e($refNo) ?>
        <button type="button" class="zav-copy" data-copy="<?= e($refNo) ?>" aria-label="Copy reference number" title="Copy reference"><i class="fa-regular fa-copy"></i></button>
      </span>
      <h1><?= e($fullName) ?></h1>
      <div class="zav-contacts">
        <?php if ($email !== ''): ?><a href="mailto:<?= e(rawurlencode($email)) ?>"><i class="fa-solid fa-envelope"></i> <?= e($email) ?></a><?php endif; ?>
        <?php if ($phone !== ''): ?><a href="tel:<?= e($phoneHref) ?>"><i class="fa-solid fa-phone"></i> <?= e($phone) ?></a><?php endif; ?>
        <span><i class="fa-regular fa-clock"></i> Submitted <?= e(format_date($a['submitted_at'])) ?> · <?= e(time_ago($a['submitted_at'])) ?></span>
      </div>
      <div class="zac-who__chips">
        <span class="zt-status zt-status--<?= e($tone) ?>"><span class="zt-status__dot"></span><?= e($status) ?></span>
        <?php if (!empty($a['scholarship_id']) && !empty($a['scholarship_title'])):
            $st_ = trim(preg_replace('/\s+/', ' ', (string) $a['scholarship_title'])); if ($st_ === mb_strtoupper($st_)) $st_ = mb_convert_case(mb_strtolower($st_), MB_CASE_TITLE); ?>
          <a href="admin_scholarship.php?id=<?= (int) $a['scholarship_id'] ?>" title="<?= e((string) $a['scholarship_ref']) ?>"><i class="fa-solid fa-award"></i> <?= e($st_) ?></a>
        <?php else: ?>
          <span title="Submitted before applications were linked to scholarships"><i class="fa-solid fa-award"></i> No scholarship linked</span>
        <?php endif; ?>
        <?php if (!empty($a['degree_type'])): ?><span><i class="fa-solid fa-graduation-cap"></i> <?= e((string) $a['degree_type']) ?></span><?php endif; ?>
        <?php if (!empty($a['admission_country'])): ?><span><i class="fa-solid fa-location-dot"></i> <?= e(ucfirst((string) $a['admission_country'])) ?></span><?php endif; ?>
        <span><i class="fa-solid <?= $a['user_id'] ? 'fa-user-check' : 'fa-user' ?>"></i> <?= $a['user_id'] ? 'Student account' : 'Guest submission' ?></span>
        <span><i class="fa-solid fa-paperclip"></i> <?= $docExists ? 'PDF attached' : 'No document' ?></span>
      </div>
    </div>
    <div class="zav-head__act">
      <a href="generate_pdf.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener" class="zs-btn"><i class="fa-solid fa-file-pdf"></i> Download PDF</a>
      <?php if ($docExists): ?><a href="download_application_doc.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener" class="zst-act"><i class="fa-solid fa-up-right-from-square"></i> Open document</a><?php endif; ?>
    </div>
  </div>

  <!-- Progress -->
  <div class="zav-steps">
    <div class="zt-steps<?= $rejected ? ' is-halted' : '' ?>" style="--n: <?= count($shown) ?>; --fill: <?= $fill ?>%">
      <span class="zt-steps__line" aria-hidden="true"><span></span></span>
      <ol>
        <?php foreach ($shown as $s => $label):
            if ($rejected) { $cls = $s < 3 ? 'done' : 'halt'; if ($s === 3) $label = 'Decision'; }
            else { $fin = $s < $stage || ($s === $stage && $status === 'Completed'); $cls = $fin ? 'done' : ($s === $stage ? 'now' : ''); }
        ?>
          <li class="zt-step <?= $cls ?>">
            <span class="zt-step__dot"><?php if ($cls === 'done'): ?><i class="fa-solid fa-check"></i><?php elseif ($cls === 'halt'): ?><i class="fa-solid fa-xmark"></i><?php else: ?><i class="fa-solid <?= e($stageIcons[$s]) ?>"></i><?php endif; ?></span>
            <span class="zt-step__lbl"><?= e($label) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </div>
</header>

<div class="zav-layout">
  <!-- Details -->
  <div class="zav-main">
    <section class="zd-card zav-sec">
      <?= za_detail_section('fa-solid fa-user', 'Applicant information', 'Who they are and how to reach them') ?>
      <div class="za-kv-grid">
        <?= za_kv('Full name', $fullName) ?>
        <?= za_kv('Gender', $genderLabel) ?>
        <?= za_kv('Date of birth', $dobLabel) ?>
        <?= za_kv('Religion', (string) $a['religion']) ?>
        <?= za_kv('Email address', '', false, $email !== '' ? '<a href="mailto:' . e(rawurlencode($email)) . '">' . e($email) . '</a>' : '') ?>
        <?= za_kv('Phone number', '', false, $phone !== '' ? '<a href="tel:' . e($phoneHref) . '">' . e($phone) . '</a>' : '') ?>
      </div>
    </section>
    <section class="zd-card zav-sec">
      <?= za_detail_section('fa-solid fa-location-dot', 'Residential address', 'Their current home address') ?>
      <div class="za-kv-grid">
        <?= za_kv('Address line 1', (string) $a['address_line1'], true) ?>
        <?php if (!empty($a['address_line2'])): ?><?= za_kv('Address line 2', (string) $a['address_line2'], true) ?><?php endif; ?>
        <?= za_kv('City', (string) $a['city']) ?>
        <?= za_kv('Postal code', (string) $a['postal_code']) ?>
        <?= za_kv('Country', (string) $a['country']) ?>
      </div>
    </section>
    <section class="zd-card zav-sec">
      <?= za_detail_section('fa-solid fa-graduation-cap', 'Programme', 'What and where they want to study') ?>
      <div class="za-kv-grid">
        <?= za_kv('Degree type', (string) $a['degree_type']) ?>
        <?= za_kv('Admission type', $admissionLabel) ?>
        <?= za_kv('Country of study', ucfirst((string) $a['admission_country'])) ?>
        <?= za_kv('Course / programme', (string) $a['course_name']) ?>
      </div>
    </section>
    <section class="zd-card zav-sec">
      <?= za_detail_section('fa-solid fa-quote-left', 'Personal statement', "In the applicant's own words") ?>
      <div class="zav-statement"><?= (string) $a['bio'] !== '' ? nl2br(e((string) $a['bio'])) : '<span class="muted">Not provided.</span>' ?></div>
      <?php if ((string) $a['bio'] !== ''): ?><small class="zav-words"><?= str_word_count(strip_tags((string) $a['bio'])) ?> words</small><?php endif; ?>
    </section>
  </div>

  <!-- Actions -->
  <aside class="zav-side">
    <form method="POST" data-once class="zd-card zav-card" id="zav-status">
      <?= csrf_field() ?>
      <input type="hidden" name="do_update_status" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-list-check"></i></span>
        <div><h3>Update status</h3><p>The student sees it immediately and gets an email.</p></div>
      </div>
      <div class="zav-statuses" role="radiogroup" aria-label="Application status">
        <?php foreach (zfms_app_statuses() as $s): ?>
          <label class="zav-st zav-st--<?= e(zfms_status_tone($s)) ?>">
            <input type="radio" name="status" value="<?= e($s) ?>" required <?= $s === $status ? 'checked' : '' ?>>
            <span><i class="fa-solid <?= e($statusIcons[$s] ?? 'fa-circle') ?>"></i> <?= e($s) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="za-field">
        <label for="remarks">Remarks for the student <span class="za-opt" data-zav-req hidden>Required for Rejected</span></label>
        <textarea id="remarks" name="remarks" rows="4" placeholder="Visible to the student on their portal"><?= e((string) ($a['admin_remarks'] ?? '')) ?></textarea>
      </div>
      <button type="submit" class="zs-btn zav-full" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Save status</button>
      <?php if (!empty($a['status_updated_at'])): ?><small class="zav-note">Last updated <?= e(time_ago((string) $a['status_updated_at'])) ?></small><?php endif; ?>
    </form>

    <form method="POST" enctype="multipart/form-data" data-once class="zd-card zav-card">
      <?= csrf_field() ?>
      <input type="hidden" name="do_upload_offer" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico zac-form__ico--amber"><i class="fa-solid fa-envelope-open-text"></i></span>
        <div><h3>Offer letter</h3><p>Private: served only to this student, and emailed to them.</p></div>
      </div>
      <?php if (!empty($a['offer_letter'])): ?>
        <a class="zp-doc" href="download_offer.php?id=<?= (int) $a['id'] ?>">
          <span class="zp-doc__ico zp-doc__ico--rcpt"><i class="fa-solid fa-file-circle-check"></i></span>
          <span class="zp-doc__txt"><b>Current letter</b><small><?= e(basename((string) $a['offer_letter'])) ?></small></span>
          <i class="fa-solid fa-download zp-doc__go"></i>
        </a>
      <?php endif; ?>
      <label class="zsf-drop zav-drop">
        <input type="file" name="offer_letter" accept=".pdf,.doc,.docx" required data-zav-file>
        <span class="zsf-drop__empty">
          <span class="zsf-drop__ico"><i class="fa-solid fa-file-arrow-up"></i></span>
          <b><?= empty($a['offer_letter']) ? 'Upload offer letter' : 'Replace letter' ?></b>
          <small data-zav-fname>PDF, DOC or DOCX · max 8 MB</small>
        </span>
      </label>
      <button type="submit" class="zs-btn zav-full" data-loading-label="Uploading…"><i class="fa-solid fa-paper-plane"></i> <?= empty($a['offer_letter']) ? 'Upload &amp; send' : 'Replace &amp; send' ?></button>
    </form>

    <div class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-folder-open"></i></span>
        <div><h3>Documents</h3><p>Uploaded with the application</p></div>
      </div>
      <?php if ($docExists): ?>
        <a class="zp-doc" href="download_application_doc.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener">
          <span class="zp-doc__ico" style="background:var(--coral-050);color:var(--coral)"><i class="fa-regular fa-file-pdf"></i></span>
          <span class="zp-doc__txt"><b>Supporting documents</b><small><?= e($docFilename) ?></small></span>
          <i class="fa-solid fa-arrow-up-right-from-square zp-doc__go"></i>
        </a>
      <?php else: ?>
        <div class="zp-doc is-off"><span class="zp-doc__ico"><i class="fa-solid fa-file-circle-xmark"></i></span><span class="zp-doc__txt"><b>No document on file</b><small>The applicant didn't attach a PDF</small></span></div>
      <?php endif; ?>
      <a class="zp-doc" href="generate_pdf.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener">
        <span class="zp-doc__ico zp-doc__ico--rcpt"><i class="fa-solid fa-file-pdf"></i></span>
        <span class="zp-doc__txt"><b>Formatted application PDF</b><small><?= e($refNo) ?></small></span>
        <i class="fa-solid fa-download zp-doc__go"></i>
      </a>
    </div>
  </aside>
</div>

<script>
(function () {
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = btn.getAttribute('data-copy');
      var done = function () { btn.innerHTML = '<i class="fa-solid fa-check"></i>'; setTimeout(function () { btn.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1400); };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(done);
    });
  });
  var form = document.getElementById('zav-status'), req = document.querySelector('[data-zav-req]'), rem = document.getElementById('remarks');
  var sync = function () {
    var c = form.querySelector('input[name=status]:checked'), rej = c && c.value === 'Rejected';
    req.hidden = !rej; rem.required = rej;
    rem.placeholder = rej ? 'Explain why. The student will read this.' : 'Visible to the student on their portal';
  };
  form.addEventListener('change', sync); sync();
  var f = document.querySelector('[data-zav-file]');
  if (f) f.addEventListener('change', function () {
    var n = f.files && f.files[0];
    document.querySelector('[data-zav-fname]').textContent = n ? n.name : 'PDF, DOC or DOCX · max 8 MB';
    f.closest('.zsf-drop').classList.toggle('has-file', !!n);
  });
})();
</script>

<?php za_shell_end(); ?>
