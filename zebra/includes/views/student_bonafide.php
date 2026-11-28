<?php
/**
 * Bonafide certificates view.
 * Expects from student_bonafide.php: $student, $name, $certs, $activeCount.
 */

$revoked = count($certs) - $activeCount;
$totalVerifications = array_sum(array_map(fn ($c) => (int) ($c['verify_count'] ?? 0), $certs));

zfms_head('Bonafide Certificates');
zfms_shell_start('student', 'bonafide', [
    'title' => 'Bonafide Certificates',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<!-- ================= Page header ================= -->
<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Certificates</span>
    <h1>Your bonafide certificates</h1>
    <p>Official certificates issued by Zebra Foundation confirming your enrolment. Universities and embassies can check each one online.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Issued</dt><dd><?= count($certs) ?></dd></div>
    <div><dt>Active</dt><dd class="is-good"><?= $activeCount ?></dd></div>
    <div><dt>Times verified</dt><dd><?= $totalVerifications ?></dd></div>
  </dl>
</section>

<?php if (!$certs): ?>
  <div class="zd-card reveal in">
    <?= ui_empty('fa-solid fa-file-signature', 'No certificates yet',
        "Ask the admissions team to issue a bonafide certificate. It will appear here as soon as it's ready, and you'll get an email too.") ?>
    <div class="zt-empty__cta"><a class="zd-btn zd-btn--solid" href="contact.php"><i class="fa-solid fa-paper-plane"></i> Request a certificate</a></div>
  </div>
<?php else: ?>

<div class="zb-grid">
<?php foreach ($certs as $i => $c):
    $ref      = zfms_certificate_number((int) $c['id']);
    $active   = $c['status'] === 'Active';
    $code     = (string) ($c['verification_code'] ?? '');
    $verifies = (int) ($c['verify_count'] ?? 0);
?>
  <article class="zb-card<?= $active ? '' : ' is-revoked' ?> reveal d<?= min(4, $i + 1) ?>">

    <!-- The certificate itself -->
    <div class="zb-doc">
      <div class="zb-doc__frame">
        <div class="zb-doc__top">
          <span class="zb-seal" aria-hidden="true"><i class="fa-solid fa-award"></i></span>
          <div>
            <small>Zebra Foundation</small>
            <h2>Bonafide Certificate</h2>
          </div>
          <span class="zt-status zt-status--<?= $active ? 'green' : 'red' ?>"><span class="zt-status__dot" aria-hidden="true"></span><?= e($c['status']) ?></span>
        </div>

        <p class="zb-doc__line">This is to certify that <b><?= e($name) ?></b> is a student of</p>
        <p class="zb-doc__uni"><?= e($c['university_name']) ?></p>
        <p class="zb-doc__course"><?= e($c['course_name']) ?></p>

        <dl class="zb-doc__facts">
          <?php if (!empty($c['intake'])): ?><div><dt>Intake</dt><dd><?= e($c['intake']) ?></dd></div><?php endif; ?>
          <?php if (!empty($c['academic_year'])): ?><div><dt>Academic year</dt><dd><?= e($c['academic_year']) ?></dd></div><?php endif; ?>
          <div><dt>Issued</dt><dd><?= e(format_date($c['issue_date'])) ?></dd></div>
          <div><dt>Certificate no.</dt><dd class="zp-mono"><?= e($ref) ?></dd></div>
        </dl>
      </div>
      <?php if (!$active): ?><span class="zb-stamp" aria-hidden="true">Revoked</span><?php endif; ?>
    </div>

    <!-- Actions -->
    <div class="zb-foot">
      <?php if ($active): ?>
        <div class="zb-actions">
          <a class="zs-btn" href="download_bonafide_file.php?id=<?= (int) $c['id'] ?>"><i class="fa-solid fa-download"></i> Download PDF</a>
          <a class="zd-btn zd-btn--line" href="download_bonafide_file.php?id=<?= (int) $c['id'] ?>&view=1" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> View &amp; print</a>
        </div>
        <?php if ($code !== ''): ?>
          <div class="zb-verify">
            <span class="zb-verify__ico" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
            <div>
              <b>Verification code</b>
              <span class="zp-mono"><?= e(trim(chunk_split($code, 4, ' '))) ?></span>
            </div>
            <a class="zd-link" href="verify_certificate.php?code=<?= urlencode($code) ?>" target="_blank" rel="noopener">Verify online <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
          </div>
          <small class="zb-verified"><?= $verifies ? 'Checked ' . $verifies . ' time' . ($verifies === 1 ? '' : 's') . (!empty($c['last_verified_at']) ? ', last ' . e(time_ago($c['last_verified_at'])) : '') : 'Not checked by anyone yet' ?></small>
        <?php endif; ?>
      <?php else: ?>
        <div class="zt-note zt-note--red">
          <span class="zt-note__ico"><i class="fa-solid fa-circle-exclamation"></i></span>
          <div class="zt-note__txt"><b>This certificate has been revoked</b><p>It is no longer valid. Contact the admissions office if you believe this is an error.</p></div>
          <a class="zd-btn zd-btn--line" href="contact.php"><i class="fa-solid fa-headset"></i> Contact us</a>
        </div>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php zfms_shell_end(); ?>
