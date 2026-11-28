<?php
/**
 * Admin: bonafide certificates for one student (?id=).
 * Forms unchanged: update_profile (user_id, gender, passport_number, address, profile_university, profile_intake,
 * profile_admission_number); generate (user_id, nationality, passport_number, university_name, course_name, intake,
 * academic_year, admission_number, issue_date, include_photo, do_generate_certificate / formaction preview);
 * do_send_certificate + do_toggle_status (user_id, certificate_id).
 * Expects: $student, $studentId, $studentName, $latestApp, $certs, $latestCert, $history, $def*.
 */
$photo = photo_url($student['photo'] ?? '');
$ini   = mb_strtoupper(mb_substr((string) $student['first_name'], 0, 1) . mb_substr((string) $student['last_name'], 0, 1));
$appSt = (string) ($student['latest_application_status'] ?? '');
$active = count(array_filter($certs, fn ($c) => $c['status'] === 'Active'));
$checks = array_sum(array_map(fn ($c) => (int) $c['verify_count'], $certs));
$sent   = count(array_filter($history, fn ($h) => in_array($h['action'], ['sent', 'resent'], true)));

/* Profile completeness = the fields the certificate prints. */
$need = ['Country' => $student['country'], 'Passport' => $student['passport_number'], 'University' => $student['university_name'],
         'Intake' => $student['intake'], 'Admission no.' => $student['admission_number'], 'Photo' => $student['photo']];
$have = count(array_filter($need, fn ($v) => (string) $v !== ''));
$pct  = (int) round($have / count($need) * 100);
$kv = fn (string $l, string $v, bool $wide = false) =>
    '<div class="zbf-kv' . ($wide ? ' is-wide' : '') . '"><dt>' . e($l) . '</dt><dd>' . ($v !== '' ? e($v) : '<span class="muted">Not provided</span>') . '</dd></div>';
$logIcon = ['generated' => 'fa-file-circle-plus', 'regenerated' => 'fa-arrows-rotate', 'sent' => 'fa-paper-plane', 'resent' => 'fa-paper-plane', 'revoked' => 'fa-ban'];

za_head('Bonafide — ' . $studentName);
za_shell_start('bonafide', ['title' => 'Bonafide Certificates', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<a href="admin_bonafide.php" class="zav-back"><i class="fa-solid fa-magnifying-glass"></i> Find another student</a>

<header class="zd-card zav-head">
  <div class="zac-who__cover" aria-hidden="true"></div>
  <div class="zav-head__body">
    <span class="zst-av zst-av--lg zav-head__av"><?php if ($photo !== ''): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?><?= e($ini) ?><?php endif; ?></span>
    <div class="zav-head__who">
      <span class="zav-ref">Student #<?= (int) $student['id'] ?></span>
      <h1><?= e($studentName) ?></h1>
      <div class="zav-contacts">
        <a href="mailto:<?= e(rawurlencode((string) $student['email'])) ?>"><i class="fa-solid fa-envelope"></i> <?= e($student['email']) ?></a>
        <?php if (!empty($student['phone'])): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', (string) $student['phone'])) ?>"><i class="fa-solid fa-phone"></i> <?= e($student['phone']) ?></a><?php endif; ?>
        <span><i class="fa-regular fa-calendar"></i> Joined <?= e(format_date($student['created_at'])) ?></span>
      </div>
      <div class="zac-who__chips">
        <?php if ($latestCert): ?>
          <span class="zt-status zt-status--<?= e(zfms_bonafide_status_tone($latestCert['status'])) ?>"><span class="zt-status__dot"></span>Certificate <?= e(strtolower($latestCert['status'])) ?></span>
        <?php else: ?>
          <span class="zt-status zt-status--amber"><span class="zt-status__dot"></span>No certificate yet</span>
        <?php endif; ?>
        <?php if ($appSt !== ''): ?><span><i class="fa-solid fa-list-check"></i> Application: <?= e($appSt) ?></span><?php endif; ?>
        <?php if (!empty($student['country'])): ?><span><i class="fa-solid fa-location-dot"></i> <?= e((string) $student['country']) ?></span><?php endif; ?>
      </div>
    </div>
    <div class="zbf-ring" style="--p: <?= $pct ?>" title="Certificate details on file">
      <svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="15.9" class="bg"/><circle cx="18" cy="18" r="15.9" class="fg" pathLength="100"/></svg>
      <span><b><?= $pct ?>%</b><small>Profile</small></span>
    </div>
  </div>
  <dl class="zpd-strip">
    <div><dt>Certificates</dt><dd><?= count($certs) ?></dd></div>
    <div><dt>Active</dt><dd><?= $active ?></dd></div>
    <div><dt>Verifications</dt><dd><?= $checks ?></dd></div>
    <div><dt>Emails sent</dt><dd><?= $sent ?></dd></div>
  </dl>
</header>

<div class="zav-layout">
  <div class="zav-main">

    <!-- Generate -->
    <form method="POST" data-once class="zd-card zav-card" id="generate">
      <?= csrf_field() ?>
      <input type="hidden" name="user_id" value="<?= (int) $studentId ?>">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-file-signature"></i></span>
        <div><h3><?= $certs ? 'Issue a new certificate' : 'Generate certificate' ?></h3><p>Filled from the profile and the last certificate. Preview before you generate.</p></div>
      </div>
      <div class="za-grid zpa-grid">
        <div class="za-field"><label for="nationality">Nationality <span class="req">*</span></label><input type="text" id="nationality" name="nationality" required value="<?= e((string) $defNationality) ?>"></div>
        <div class="za-field"><label for="passport_number_cert">Passport number</label><input type="text" id="passport_number_cert" name="passport_number" value="<?= e((string) $defPassport) ?>"></div>
        <div class="za-field span-2"><label for="university_name">University name <span class="req">*</span></label><input type="text" id="university_name" name="university_name" required value="<?= e((string) $defUniversity) ?>"></div>
        <div class="za-field span-2"><label for="course_name">Course <span class="req">*</span></label><input type="text" id="course_name" name="course_name" required value="<?= e((string) $defCourse) ?>"></div>
        <div class="za-field"><label for="intake">Intake</label><input type="text" id="intake" name="intake" value="<?= e((string) $defIntake) ?>" placeholder="e.g. September 2026"></div>
        <div class="za-field"><label for="academic_year">Academic year</label><input type="text" id="academic_year" name="academic_year" value="<?= e((string) $defAcademicYr) ?>"></div>
        <div class="za-field"><label for="admission_number_cert">Admission number</label><input type="text" id="admission_number_cert" name="admission_number" value="<?= e((string) $defAdmission) ?>"></div>
        <div class="za-field"><label for="issue_date">Issue date <span class="req">*</span></label><input type="date" id="issue_date" name="issue_date" required value="<?= e(date('Y-m-d')) ?>"></div>
      </div>
      <label class="zbf-photo<?= $student['photo'] ? '' : ' is-off' ?>">
        <input type="checkbox" name="include_photo" value="1" <?= $student['photo'] ? 'checked' : 'disabled' ?>>
        <span class="zbf-photo__sw" aria-hidden="true"></span>
        <span><b>Include student photo</b><small><?= $student['photo'] ? 'Printed in a frame beside the details.' : 'No photo on file. The student can add one in their portal.' ?></small></span>
      </label>
      <div class="zac-form__foot">
        <button type="submit" formaction="admin_certificate_preview.php" formtarget="_blank" class="zst-act"><i class="fa-solid fa-eye"></i> Preview PDF</button>
        <button type="submit" name="do_generate_certificate" value="1" class="zs-btn" data-loading-label="Generating…"><i class="fa-solid fa-file-circle-plus"></i> <?= $certs ? 'Regenerate certificate' : 'Generate certificate' ?></button>
      </div>
    </form>

    <!-- Issued -->
    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-award"></i></span>
        <div><h3>Issued certificates</h3><p>Revoked certificates fail online verification straight away.</p></div>
      </div>
      <?php if (!$certs): ?>
        <?= za_empty('fa-solid fa-file-signature', 'No certificate generated yet', 'Fill in the form above and press Generate.') ?>
      <?php else: ?>
        <ul class="zpd-docs">
          <?php foreach ($certs as $c): $on = $c['status'] === 'Active'; ?>
            <li class="<?= $on ? '' : 'is-revoked' ?>">
              <span class="zpd-docs__ico"><i class="fa-solid fa-file-signature"></i></span>
              <span class="zpd-docs__txt">
                <b><?= e(zfms_certificate_number((int) $c['id'])) ?> <span class="zt-status zt-status--<?= e(zfms_bonafide_status_tone($c['status'])) ?>"><span class="zt-status__dot"></span><?= e($c['status']) ?></span></b>
                <small><?= e((string) $c['university_name']) ?> · <?= e(time_ago($c['generated_at'])) ?><?= (int) $c['verify_count'] ? ' · Verified ' . (int) $c['verify_count'] . '×' : '' ?></small>
              </span>
              <span class="zpd-docs__act">
                <a class="zst-act" href="download_bonafide_file.php?id=<?= (int) $c['id'] ?>&view=1" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i> View</a>
                <form method="POST" data-once>
                  <?= csrf_field() ?>
                  <input type="hidden" name="do_send_certificate" value="1">
                  <input type="hidden" name="user_id" value="<?= (int) $studentId ?>">
                  <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="zst-act" data-loading-label="Sending…"><i class="fa-solid fa-paper-plane"></i> Send</button>
                </form>
                <form method="POST" data-once>
                  <?= csrf_field() ?>
                  <input type="hidden" name="do_toggle_status" value="1">
                  <input type="hidden" name="user_id" value="<?= (int) $studentId ?>">
                  <input type="hidden" name="certificate_id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="zst-act<?= $on ? ' zst-act--danger' : '' ?>"><i class="fa-solid <?= $on ? 'fa-ban' : 'fa-rotate-left' ?>"></i> <?= $on ? 'Revoke' : 'Reactivate' ?></button>
                </form>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <aside class="zav-side">
    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-id-card"></i></span>
        <div><h3>Student details</h3><p><?= $have ?> of <?= count($need) ?> certificate details on file.</p></div>
      </div>
      <dl class="zbf-kvs">
        <?= $kv('Country', (string) $student['country']) ?>
        <?= $kv('Date of birth', $student['dob'] ? format_date($student['dob']) : '') ?>
        <?= $kv('Gender', (string) $student['gender']) ?>
        <?= $kv('Passport', (string) $student['passport_number']) ?>
        <?= $kv('University', (string) $student['university_name'], true) ?>
        <?= $kv('Intake', (string) $student['intake']) ?>
        <?= $kv('Admission no.', (string) $student['admission_number']) ?>
        <?= $kv('Address', (string) $student['address'], true) ?>
        <?php if ($latestApp): ?><?= $kv('Latest application', trim((string) $latestApp['course_name'] . ' · ' . (string) $latestApp['status'], ' ·'), true) ?><?php endif; ?>
      </dl>
    </section>

    <form method="POST" data-once class="zd-card zav-card">
      <?= csrf_field() ?>
      <input type="hidden" name="update_profile" value="1">
      <input type="hidden" name="user_id" value="<?= (int) $studentId ?>">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-user-pen"></i></span>
        <div><h3>Complete the profile</h3><p>Saved values pre-fill the next certificate.</p></div>
      </div>
      <div class="za-field">
        <span class="za-label">Gender</span>
        <div class="za-seg zpa-seg">
          <?php foreach (['' => 'Not set', 'Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other'] as $v => $l): ?>
            <label><input type="radio" name="gender" value="<?= e($v) ?>" <?= (string) $student['gender'] === $v ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="za-field"><label for="passport_number">Passport number</label><input type="text" id="passport_number" name="passport_number" value="<?= e((string) $student['passport_number']) ?>"></div>
      <div class="za-field"><label for="address">Address</label><input type="text" id="address" name="address" value="<?= e((string) $student['address']) ?>"></div>
      <div class="za-field"><label for="profile_university">University</label><input type="text" id="profile_university" name="profile_university" value="<?= e((string) $student['university_name']) ?>"></div>
      <div class="za-grid zpa-grid">
        <div class="za-field"><label for="profile_intake">Intake</label><input type="text" id="profile_intake" name="profile_intake" value="<?= e((string) $student['intake']) ?>"></div>
        <div class="za-field"><label for="profile_admission_number">Admission no.</label><input type="text" id="profile_admission_number" name="profile_admission_number" value="<?= e((string) $student['admission_number']) ?>"></div>
      </div>
      <button type="submit" class="zs-btn zav-full" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Save profile</button>
    </form>

    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-clock-rotate-left"></i></span>
        <div><h3>Activity</h3><p>Generated, sent and revoked.</p></div>
      </div>
      <?php if (!$history): ?>
        <?= za_empty('fa-solid fa-clock-rotate-left', 'No activity yet') ?>
      <?php else: ?>
        <ol class="zpd-log">
          <?php foreach ($history as $h): $bad = $h['email_ok'] !== null && !$h['email_ok']; ?>
            <li class="<?= $bad || $h['action'] === 'revoked' ? 'is-bad' : 'is-ok' ?>">
              <span class="zpd-log__dot"><i class="fa-solid <?= $bad ? 'fa-xmark' : e($logIcon[$h['action']] ?? 'fa-circle') ?>"></i></span>
              <span><b><?= e(ucfirst((string) $h['action'])) ?> · <?= e(zfms_certificate_number((int) $h['certificate_id'])) ?></b>
                <small><?php if ($h['email_ok'] !== null): ?><?= $h['email_ok'] ? 'Delivered' : 'Email failed' ?> · <?php endif; ?><?= e(time_ago($h['created_at'])) ?></small></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </aside>
</div>

<?php za_shell_end(); ?>
