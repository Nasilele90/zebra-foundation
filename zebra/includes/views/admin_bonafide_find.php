<?php
/**
 * Admin: bonafide certificates — find a student (no ?id=).
 * Picker keeps the ids za-bonafide-picker.js reads: bonafide-picker, bp-search, bp-panel, bp-results.
 * Expects: $bcStats (total, active, revoked, verified), $recentCerts.
 */
za_head('Bonafide Certificates');
za_shell_start('bonafide', ['title' => 'Bonafide Certificates', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Certificates</span>
    <h1>Bonafide certificates</h1>
    <p>Find a student, check their profile and issue a verifiable certificate of enrolment.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Issued</dt><dd><?= number_format((int) $bcStats['total']) ?></dd></div>
    <div><dt>Active</dt><dd class="is-good"><?= number_format((int) $bcStats['active']) ?></dd></div>
    <div><dt>Revoked</dt><dd class="<?= (int) $bcStats['revoked'] ? 'is-warn' : '' ?>"><?= number_format((int) $bcStats['revoked']) ?></dd></div>
    <div><dt>Verifications</dt><dd><?= number_format((int) $bcStats['verified']) ?></dd></div>
  </dl>
</section>

<section class="zd-card zbf-find">
  <div class="zac-form__head">
    <span class="zac-form__ico"><i class="fa-solid fa-magnifying-glass"></i></span>
    <div><h3>Find a student</h3><p>Search by name, email, phone, student ID, country, passport or application number.</p></div>
  </div>
  <div class="za-pp zbf-pp" id="bonafide-picker" data-search-url="ajax_search_bonafide_students.php" data-goto="admin_bonafide.php?id=">
    <div class="zsl-search zbf-search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" id="bp-search" placeholder="Start typing a name, email or ID…" autocomplete="off" autofocus aria-label="Search students">
    </div>
    <div class="za-rp-panel" id="bp-panel" hidden><div class="za-rp-results" id="bp-results"></div></div>
  </div>
  <ol class="zbf-how">
    <li><span>1</span><em><b>Find</b> the student</em></li>
    <li><span>2</span><em><b>Check</b> their profile details</em></li>
    <li><span>3</span><em><b>Preview</b>, generate and send</em></li>
  </ol>
</section>

<section class="zd-card zav-card">
  <div class="zd-card__head"><h2>Recently issued</h2></div>
  <?php if (!$recentCerts): ?>
    <?= za_empty('fa-solid fa-file-signature', 'No certificates yet', 'Certificates you generate appear here.') ?>
  <?php else: ?>
    <ul class="zap-rows">
      <?php foreach ($recentCerts as $c): $nm = trim($c['first_name'] . ' ' . $c['last_name']); ?>
        <li class="zap-row zpa-row">
          <a class="zap-row__main zpa-row__main zbf-row" href="admin_bonafide.php?id=<?= (int) $c['user_id'] ?>">
            <span class="zst-av zst-av--sm"><?= e(mb_strtoupper(mb_substr((string) $c['first_name'], 0, 1) . mb_substr((string) $c['last_name'], 0, 1))) ?></span>
            <span class="zap-row__who"><b><?= e($nm) ?></b><small><?= e(zfms_certificate_number((int) $c['id'])) ?></small></span>
            <span class="zpa-meta"><i class="fa-solid fa-building-columns"></i> <?= e((string) $c['university_name']) ?><small><?= e((string) $c['course_name']) ?></small></span>
            <span class="zpa-meta zbf-when"><?= e(time_ago($c['generated_at'])) ?><small><?= (int) $c['verify_count'] ? 'Verified ' . (int) $c['verify_count'] . '×' : 'Not verified yet' ?></small></span>
            <span class="zt-status zt-status--<?= e(zfms_bonafide_status_tone($c['status'])) ?> zap-row__st"><span class="zt-status__dot"></span><?= e($c['status']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<script src="<?= e(za_asset('assets/js/za-bonafide-picker.js')) ?>"></script>
<?php za_shell_end(); ?>
