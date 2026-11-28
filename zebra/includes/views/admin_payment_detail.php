<?php
/**
 * Admin: one payment — edit details, upload slips, generate/send receipts, send history.
 * Expects from admin_payment_view.php: $id, $payment, $slips, $receipts, $history, $studentName, $paymentRef.
 * Every form posts the same field names as before (update_payment, do_upload_slip/slip_file, slip_id,
 * do_generate_receipt/received_by/receipt_remarks/payment_id, do_send_document/document_type/document_id).
 */
$tone  = zfms_payment_status_tone($payment['status']);
$photo = photo_url($payment['photo'] ?? '');
$ini   = mb_strtoupper(mb_substr((string) $payment['first_name'], 0, 1) . mb_substr((string) $payment['last_name'], 0, 1));
$email = (string) $payment['student_email'];
$phone = (string) ($payment['student_phone'] ?? '');
$methodIcon = fn (string $m) => match (true) {
    str_contains(strtolower($m), 'mobile') => 'fa-mobile-screen-button',
    str_contains(strtolower($m), 'bank'), str_contains(strtolower($m), 'transfer') => 'fa-building-columns',
    str_contains(strtolower($m), 'card') => 'fa-credit-card',
    str_contains(strtolower($m), 'cash') => 'fa-money-bill-wave',
    default => 'fa-wallet',
};
$checks = array_sum(array_map(fn ($r) => (int) $r['verify_count'], $receipts));

za_head('Payment ' . $paymentRef);
za_shell_start('payments', ['title' => $paymentRef, 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<a href="admin_payments.php" class="zav-back"><i class="fa-solid fa-arrow-left"></i> All payments</a>

<header class="zd-card zav-head">
  <div class="zac-who__cover" aria-hidden="true"></div>
  <div class="zav-head__body">
    <span class="zst-av zst-av--lg zav-head__av"><?php if ($photo !== ''): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?><?= e($ini) ?><?php endif; ?></span>
    <div class="zav-head__who">
      <span class="zav-ref"><?= e($paymentRef) ?>
        <button type="button" class="zav-copy" data-copy="<?= e($paymentRef) ?>" aria-label="Copy payment reference" title="Copy reference"><i class="fa-regular fa-copy"></i></button>
      </span>
      <h1><?= e($studentName) ?></h1>
      <div class="zav-contacts">
        <a href="mailto:<?= e(rawurlencode($email)) ?>"><i class="fa-solid fa-envelope"></i> <?= e($email) ?></a>
        <?php if ($phone !== ''): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>"><i class="fa-solid fa-phone"></i> <?= e($phone) ?></a><?php endif; ?>
        <span><i class="fa-solid fa-hashtag"></i> Student <?= (int) $payment['user_id'] ?></span>
      </div>
      <div class="zac-who__chips">
        <span class="zt-status zt-status--<?= e($tone) ?>"><span class="zt-status__dot"></span><?= e($payment['status']) ?></span>
        <span><i class="fa-solid <?= e($methodIcon((string) $payment['payment_method'])) ?>"></i> <?= e($payment['payment_method']) ?></span>
        <span><i class="fa-regular fa-calendar"></i> <?= e(format_date($payment['payment_date'])) ?></span>
        <?php if (!empty($payment['university_name'])): ?><span><i class="fa-solid fa-building-columns"></i> <?= e((string) $payment['university_name']) ?></span><?php endif; ?>
      </div>
    </div>
    <div class="zpd-amount">
      <small>Amount</small>
      <b><?= e(number_format((float) $payment['amount'], 2)) ?></b>
      <span><?= e($payment['currency']) ?></span>
    </div>
  </div>
  <dl class="zpd-strip">
    <div><dt>Slips</dt><dd><?= count($slips) ?></dd></div>
    <div><dt>Receipts</dt><dd><?= count($receipts) ?></dd></div>
    <div><dt>Verifications</dt><dd><?= $checks ?></dd></div>
    <div><dt>Emails sent</dt><dd><?= count($history) ?></dd></div>
  </dl>
</header>

<div class="zav-layout">
  <div class="zav-main">

    <form method="POST" class="zd-card zav-card" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="update_payment" value="1">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-pen-to-square"></i></span>
        <div><h3>Payment details</h3><p>Changes show on the student's dashboard and on receipts you generate next.</p></div>
      </div>
      <div class="za-grid zpa-grid">
        <div class="za-field"><label for="university_name">University</label><input type="text" id="university_name" name="university_name" value="<?= e((string) $payment['university_name']) ?>"></div>
        <div class="za-field"><label for="course_name">Course</label><input type="text" id="course_name" name="course_name" value="<?= e((string) $payment['course_name']) ?>"></div>
        <div class="za-field">
          <label for="amount">Amount <span class="req">*</span></label>
          <div class="zpa-money">
            <input type="number" id="amount" name="amount" min="0.01" step="0.01" required value="<?= e((string) $payment['amount']) ?>">
            <select id="currency" name="currency" aria-label="Currency">
              <?php foreach (zfms_payment_currencies() as $c): ?><option value="<?= e($c) ?>" <?= $payment['currency'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="za-field"><label for="payment_date">Payment date <span class="req">*</span></label><input type="date" id="payment_date" name="payment_date" required value="<?= e((string) $payment['payment_date']) ?>"></div>
        <div class="za-field span-2">
          <span class="za-label">Payment method <span class="req">*</span></span>
          <div class="za-seg zpa-seg" role="radiogroup" aria-label="Payment method">
            <?php foreach (zfms_payment_methods() as $m): ?>
              <label><input type="radio" name="payment_method" value="<?= e($m) ?>" required <?= $payment['payment_method'] === $m ? 'checked' : '' ?>><span><i class="fa-solid <?= e($methodIcon($m)) ?>"></i>&nbsp; <?= e($m) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="za-field span-2">
          <span class="za-label">Status</span>
          <div class="zav-statuses zpd-statuses" role="radiogroup" aria-label="Payment status">
            <?php foreach (zfms_payment_statuses() as $st): ?>
              <label class="zav-st zav-st--<?= e(zfms_payment_status_tone($st)) ?>">
                <input type="radio" name="status" value="<?= e($st) ?>" <?= $payment['status'] === $st ? 'checked' : '' ?>>
                <span><i class="fa-solid <?= e(['Paid' => 'fa-circle-check', 'Pending' => 'fa-hourglass-half', 'Failed' => 'fa-circle-xmark', 'Refunded' => 'fa-rotate-left'][$st] ?? 'fa-circle') ?>"></i> <?= e($st) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="za-field span-2"><label for="transaction_ref">Transaction / reference no.</label><input type="text" id="transaction_ref" name="transaction_ref" value="<?= e((string) $payment['transaction_ref']) ?>"></div>
        <div class="za-field span-2"><label for="remarks">Remarks <span class="za-opt">Optional</span></label><textarea id="remarks" name="remarks" rows="3"><?= e((string) $payment['remarks']) ?></textarea></div>
      </div>
      <div class="zac-form__foot">
        <small class="zms-hint"><i class="fa-regular fa-clock"></i> Recorded <?= e(time_ago((string) $payment['created_at'])) ?></small>
        <button type="submit" class="zs-btn" data-loading-label="Saving…"><i class="fa-solid fa-floppy-disk"></i> Save changes</button>
      </div>
    </form>

    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-file-arrow-up"></i></span>
        <div><h3>University payment slip</h3><p>Upload the official slip (PDF or image). The student is emailed and sees it on their dashboard straight away.</p></div>
      </div>
      <form method="POST" enctype="multipart/form-data" data-once class="zpd-upload">
        <?= csrf_field() ?>
        <input type="hidden" name="do_upload_slip" value="1">
        <label class="zsf-drop zav-drop">
          <input type="file" name="slip_file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" required data-max-mb="8" data-zav-file>
          <span class="zsf-drop__empty">
            <span class="zsf-drop__ico"><i class="fa-solid fa-file-arrow-up"></i></span>
            <b>Drop the slip here or click to browse</b>
            <small data-zav-fname>PDF, JPG, PNG or WEBP · max 8 MB</small>
          </span>
        </label>
        <button type="submit" class="zs-btn" data-loading-label="Uploading…"><i class="fa-solid fa-upload"></i> Upload &amp; send slip</button>
      </form>

      <?php if ($slips): ?>
        <ul class="zpd-docs">
          <?php foreach ($slips as $s): $fn = $s['original_filename'] ?: basename((string) $s['file_path']); $isPdf = str_ends_with(strtolower((string) $s['file_path']), '.pdf'); ?>
            <li>
              <span class="zpd-docs__ico"><i class="fa-solid <?= $isPdf ? 'fa-file-pdf' : 'fa-file-image' ?>"></i></span>
              <span class="zpd-docs__txt"><b><?= e($fn) ?></b><small>Uploaded <?= e(time_ago($s['uploaded_at'])) ?></small></span>
              <span class="zpd-docs__act">
                <a class="zst-act" href="download_payment_file.php?type=slip&id=<?= (int) $s['id'] ?>&view=1" target="_blank" rel="noopener"><i class="fa-solid fa-eye"></i> View</a>
                <form method="POST" data-once>
                  <?= csrf_field() ?>
                  <input type="hidden" name="do_send_document" value="1">
                  <input type="hidden" name="document_type" value="slip">
                  <input type="hidden" name="document_id" value="<?= (int) $s['id'] ?>">
                  <button type="submit" class="zst-act" data-loading-label="Sending…"><i class="fa-solid fa-paper-plane"></i> Resend</button>
                </form>
                <button type="button" class="zst-act zst-act--danger" data-modal-open="#delete-slip" data-modal-value="<?= (int) $s['id'] ?>" data-modal-label="<?= e($fn) ?>" aria-label="Delete <?= e($fn) ?>"><i class="fa-solid fa-trash-can"></i></button>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>

  <aside class="zav-side">
    <form method="POST" data-once class="zd-card zav-card">
      <?= csrf_field() ?>
      <input type="hidden" name="payment_id" value="<?= (int) $id ?>">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-file-invoice-dollar"></i></span>
        <div><h3>Receipt</h3><p>A PDF the student or university can verify online.</p></div>
      </div>
      <div class="za-field"><label for="received_by">Received by</label><input type="text" id="received_by" name="received_by" value="<?= e($admin_email) ?>"></div>
      <div class="za-field"><label for="receipt_remarks">Remarks <span class="za-opt">Printed on the receipt</span></label><textarea id="receipt_remarks" name="receipt_remarks" rows="3" placeholder="Notes to print on the receipt…"></textarea></div>
      <div class="zpd-btns">
        <button type="submit" formaction="admin_receipt_preview.php" formtarget="_blank" class="zst-act"><i class="fa-solid fa-eye"></i> Preview</button>
        <button type="submit" name="do_generate_receipt" value="1" class="zs-btn" data-loading-label="Generating…"><i class="fa-solid fa-file-circle-plus"></i> Generate</button>
      </div>

      <?php if ($receipts): ?>
        <ul class="zpd-docs zpd-docs--side">
          <?php foreach ($receipts as $r): ?>
            <li>
              <span class="zpd-docs__ico"><i class="fa-solid fa-receipt"></i></span>
              <span class="zpd-docs__txt">
                <b><?= e(zfms_receipt_number((int) $r['id'])) ?></b>
                <small><?= e(time_ago($r['generated_at'])) ?> ·
                  <?php if ((int) $r['verify_count'] > 0): ?><span class="is-good" title="Last <?= e(format_date($r['last_verified_at'], 'M j, Y g:i A')) ?>"><i class="fa-solid fa-shield-halved"></i> Verified <?= (int) $r['verify_count'] ?>×</span>
                  <?php else: ?>Not verified yet<?php endif; ?></small>
              </span>
              <span class="zpd-docs__act">
                <a class="zst-act" href="download_payment_file.php?type=receipt&id=<?= (int) $r['id'] ?>&view=1" target="_blank" rel="noopener" aria-label="View receipt"><i class="fa-solid fa-eye"></i></a>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </form>

    <?php if ($receipts): /* send buttons live outside the generate form so forms never nest */ ?>
      <div class="zd-card zav-card zpd-send">
        <div class="zac-form__head">
          <span class="zac-form__ico"><i class="fa-solid fa-paper-plane"></i></span>
          <div><h3>Email a receipt</h3><p>Sends the PDF to <?= e($email) ?>.</p></div>
        </div>
        <?php foreach ($receipts as $r): ?>
          <form method="POST" data-once class="zpd-send__row">
            <?= csrf_field() ?>
            <input type="hidden" name="do_send_document" value="1">
            <input type="hidden" name="document_type" value="receipt">
            <input type="hidden" name="document_id" value="<?= (int) $r['id'] ?>">
            <span><?= e(zfms_receipt_number((int) $r['id'])) ?></span>
            <button type="submit" class="zs-btn" data-loading-label="Sending…"><i class="fa-solid fa-paper-plane"></i> Send</button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <section class="zd-card zav-card">
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-clock-rotate-left"></i></span>
        <div><h3>Send history</h3><p>Every email of a slip or receipt.</p></div>
      </div>
      <?php if (!$history): ?>
        <?= za_empty('fa-solid fa-paper-plane', 'Nothing sent yet') ?>
      <?php else: ?>
        <ol class="zpd-log">
          <?php foreach ($history as $h): $ok = (bool) $h['email_ok']; ?>
            <li class="<?= $ok ? 'is-ok' : 'is-bad' ?>">
              <span class="zpd-log__dot"><i class="fa-solid <?= $ok ? 'fa-check' : 'fa-xmark' ?>"></i></span>
              <span><b><?= $h['document_type'] === 'slip' ? 'Slip' : 'Receipt' ?> <?= e(strtolower((string) $h['action'])) ?></b>
                <small><?= $ok ? 'Delivered' : 'Email failed' ?> · <?= e(time_ago($h['sent_at'])) ?></small></span>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>
  </aside>
</div>

<?= za_confirm_modal('delete-slip', 'Delete this payment slip?',
    'This removes it permanently from both the admin console and the student\'s dashboard:', 'slip_id', 'Delete slip') ?>

<script>
(function () {
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var t = btn.getAttribute('data-copy');
      var done = function () { btn.innerHTML = '<i class="fa-solid fa-check"></i>'; setTimeout(function () { btn.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1400); };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(done);
    });
  });
  document.querySelectorAll('[data-zav-file]').forEach(function (f) {
    f.addEventListener('change', function () {
      var n = f.files && f.files[0] ? f.files[0].name : '';
      var s = f.closest('.zsf-drop').querySelector('[data-zav-fname]');
      if (s) s.textContent = n || 'PDF, JPG, PNG or WEBP · max 8 MB';
      f.closest('.zsf-drop').classList.toggle('has-file', !!n);
    });
  });
})();
</script>

<script>document.querySelectorAll('.za-modal-veil').forEach(function (m) { document.body.appendChild(m); });</script>
<?php za_shell_end(); ?>
