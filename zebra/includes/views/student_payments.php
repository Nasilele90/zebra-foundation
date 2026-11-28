<?php
/**
 * Payments view.
 * Expects from student_payments.php: $student, $name, $payments (rows incl. latest_slip_id/at, latest_receipt_id/at).
 */

$byCur = [];          /* paid totals per currency */
$counts = ['all' => count($payments), 'Paid' => 0, 'Pending' => 0, 'Failed' => 0, 'Refunded' => 0];
$receipts = 0;
foreach ($payments as $p) {
    $st = (string) $p['status'];
    if (isset($counts[$st])) $counts[$st]++; else $counts['Pending']++;
    if ($st === 'Paid') {
        $cur = strtoupper((string) ($p['currency'] ?: ''));
        $byCur[$cur] = ($byCur[$cur] ?? 0) + (float) $p['amount'];
    }
    if (!empty($p['latest_receipt_id'])) $receipts++;
}
$methodIcon = function (string $m): string {
    $m = strtolower($m);
    return match (true) {
        str_contains($m, 'mobile') => 'fa-mobile-screen-button',
        str_contains($m, 'bank'), str_contains($m, 'transfer') => 'fa-building-columns',
        str_contains($m, 'card') => 'fa-credit-card',
        str_contains($m, 'cash') => 'fa-money-bill-wave',
        default => 'fa-wallet',
    };
};

zfms_head('Payments');
zfms_shell_start('student', 'payments', [
    'title' => 'Payments',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<!-- ================= Page header ================= -->
<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Payments</span>
    <h1>Your payment records</h1>
    <p>Every payment the admissions team has recorded for you, with your university slips and official receipts.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Records</dt><dd><?= $counts['all'] ?></dd></div>
    <div><dt>Total paid</dt>
      <dd class="is-good zp-total">
        <?php if (!$byCur): ?>0.00<?php else: foreach ($byCur as $cur => $sum): ?>
          <span><?= e(number_format($sum, 2)) ?><small><?= e($cur) ?></small></span>
        <?php endforeach; endif; ?>
      </dd>
    </div>
    <div><dt>Pending</dt><dd class="<?= $counts['Pending'] ? 'is-warn' : '' ?>"><?= $counts['Pending'] ?></dd></div>
    <div><dt>Receipts</dt><dd><?= $receipts ?></dd></div>
  </dl>
</section>

<?php if (!$payments): ?>
  <div class="zd-card reveal in">
    <?= ui_empty('fa-solid fa-receipt', 'No payments yet', 'Payment records appear here once the admissions team adds one for you.') ?>
  </div>
<?php else: ?>

<div class="zs-bar reveal in">
  <div class="zs-tabs" role="tablist" aria-label="Filter payments">
    <button type="button" class="is-on" data-zp-filter="" role="tab" aria-selected="true">All <span><?= $counts['all'] ?></span></button>
    <?php foreach (['Paid', 'Pending', 'Failed', 'Refunded'] as $st): if (!$counts[$st]) continue; ?>
      <button type="button" data-zp-filter="<?= e($st) ?>" role="tab" aria-selected="false"><?= e($st) ?> <span><?= $counts[$st] ?></span></button>
    <?php endforeach; ?>
  </div>
  <div class="zs-bar__right">
    <a class="zd-link" href="contact.php"><i class="fa-solid fa-headset"></i> Question about a payment?</a>
  </div>
</div>

<div class="zp-list">
<?php foreach ($payments as $i => $p):
    $ref    = zfms_payment_ref((int) $p['id']);
    $st     = (string) $p['status'];
    $tone   = match ($st) { 'Paid' => 'green', 'Failed' => 'red', 'Refunded' => 'blue', default => 'amber' };
    $amount = number_format((float) $p['amount'], 2);
    $cur    = strtoupper((string) $p['currency']);
    $method = (string) ($p['payment_method'] ?: 'Not recorded');
?>
  <article class="zp-card zp-card--<?= e($tone) ?> reveal d<?= min(4, $i + 1) ?>" data-zp-status="<?= e($st) ?>">

    <!-- Amount block -->
    <div class="zp-amount">
      <span class="zt-status zt-status--<?= e($tone) ?>"><span class="zt-status__dot" aria-hidden="true"></span><?= e($st) ?></span>
      <div class="zp-amount__val"><?= e($amount) ?><small><?= e($cur) ?></small></div>
      <div class="zp-amount__ref"><?= e($ref) ?></div>
      <div class="zp-method"><i class="fa-solid <?= e($methodIcon($method)) ?>" aria-hidden="true"></i> <?= e($method) ?></div>
    </div>

    <!-- Details -->
    <div class="zp-details">
      <dl class="zp-facts">
        <div><dt>Payment date</dt><dd><?= e(format_date($p['payment_date'])) ?></dd></div>
        <div><dt>Transaction ref.</dt><dd class="zp-mono"><?= e((string) ($p['transaction_ref'] ?: '—')) ?></dd></div>
        <?php if (!empty($p['university_name'])): ?><div><dt>University</dt><dd><?= e((string) $p['university_name']) ?></dd></div><?php endif; ?>
        <?php if (!empty($p['course_name'])): ?><div><dt>Course</dt><dd><?= e((string) $p['course_name']) ?></dd></div><?php endif; ?>
      </dl>

      <?php if (!empty($p['remarks'])): ?>
        <div class="zt-note">
          <span class="zt-note__ico"><i class="fa-solid fa-comment-dots"></i></span>
          <div class="zt-note__txt"><b>Note from the admissions team</b><p><?= e($p['remarks']) ?></p></div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Documents -->
    <div class="zp-docs">
      <h3>Documents</h3>
      <?php if (!empty($p['latest_slip_id'])): ?>
        <a class="zp-doc" href="download_payment_file.php?type=slip&id=<?= (int) $p['latest_slip_id'] ?>">
          <span class="zp-doc__ico"><i class="fa-solid fa-file-arrow-down"></i></span>
          <span class="zp-doc__txt"><b>University payment slip</b><small><?= !empty($p['latest_slip_at']) ? 'Issued ' . e(format_date($p['latest_slip_at'])) : 'Ready to download' ?></small></span>
          <i class="fa-solid fa-download zp-doc__go" aria-hidden="true"></i>
        </a>
      <?php else: ?>
        <div class="zp-doc is-off">
          <span class="zp-doc__ico"><i class="fa-solid fa-file-circle-minus"></i></span>
          <span class="zp-doc__txt"><b>University payment slip</b><small>Not issued yet</small></span>
        </div>
      <?php endif; ?>

      <?php if (!empty($p['latest_receipt_id'])): ?>
        <a class="zp-doc" href="download_payment_file.php?type=receipt&id=<?= (int) $p['latest_receipt_id'] ?>">
          <span class="zp-doc__ico zp-doc__ico--rcpt"><i class="fa-solid fa-file-invoice-dollar"></i></span>
          <span class="zp-doc__txt"><b>Payment receipt</b><small><?= e(zfms_receipt_number((int) $p['latest_receipt_id'])) ?><?= !empty($p['latest_receipt_at']) ? ' · ' . e(format_date($p['latest_receipt_at'])) : '' ?></small></span>
          <i class="fa-solid fa-download zp-doc__go" aria-hidden="true"></i>
        </a>
      <?php else: ?>
        <div class="zp-doc is-off">
          <span class="zp-doc__ico"><i class="fa-solid fa-file-circle-minus"></i></span>
          <span class="zp-doc__txt"><b>Payment receipt</b><small>Not issued yet</small></span>
        </div>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>

<script>
(function () {
  var tabs = [].slice.call(document.querySelectorAll('[data-zp-filter]'));
  var cards = [].slice.call(document.querySelectorAll('[data-zp-status]'));
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var s = t.getAttribute('data-zp-filter');
      tabs.forEach(function (x) { x.classList.toggle('is-on', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
      cards.forEach(function (c) { c.hidden = !!s && c.getAttribute('data-zp-status') !== s; });
    });
  });
})();
</script>
<?php endif; ?>

<?php zfms_shell_end(); ?>
