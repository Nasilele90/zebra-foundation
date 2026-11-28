<?php
/**
 * Admin: payments list (server-side filters + paging, unchanged) and the New payment modal.
 * Expects from admin_payments.php: $payments, $stats, $total, $totalPages, $page, $offset, $q, $status, $method, $from, $to.
 * Modal keeps every id za-payment-picker.js needs (payment-form, pp-user-id, pp-application-id, payment-picker,
 * pp-search, pp-panel, pp-results, pp-selected, course_name) and every field name the handler reads.
 */
$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));
$link = function (array $over) {
    $qs = array_merge($_GET, $over);
    unset($qs['page']);
    foreach ($qs as $k => $v) if ($v === '' || $v === null) unset($qs[$k]);
    return 'admin_payments.php' . ($qs ? '?' . http_build_query($qs) : '');
};
$methodIcon = fn (string $m) => match (true) {
    str_contains(strtolower($m), 'mobile') => 'fa-mobile-screen-button',
    str_contains(strtolower($m), 'bank'), str_contains(strtolower($m), 'transfer') => 'fa-building-columns',
    str_contains(strtolower($m), 'card') => 'fa-credit-card',
    str_contains(strtolower($m), 'cash') => 'fa-money-bill-wave',
    default => 'fa-wallet',
};
$filtered = $q !== '' || $status !== '' || $method !== '' || $from !== '' || $to !== '';

za_head('Payments');
za_shell_start('payments', ['title' => 'Payments', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Payments</span>
    <h1>Payment records</h1>
    <p>Record payments, upload university slips and issue verifiable receipts for any student.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Records</dt><dd><?= number_format((int) $stats['total_payments']) ?></dd></div>
    <div><dt>Paid</dt><dd class="is-good"><?= number_format((int) $stats['paid_count']) ?></dd></div>
    <div><dt>Pending</dt><dd class="<?= (int) $stats['pending_count'] ? 'is-warn' : '' ?>"><?= number_format((int) $stats['pending_count']) ?></dd></div>
    <div><dt>Collected</dt><dd><?= number_format((float) $stats['paid_total'], 2) ?></dd></div>
  </dl>
</section>

<div class="zs-bar zpa-bar">
  <div class="zs-tabs" role="tablist" aria-label="Status">
    <a class="<?= $status === '' ? 'is-on' : '' ?>" href="<?= e($link(['status' => ''])) ?>">All</a>
    <?php foreach (zfms_payment_statuses() as $st): ?>
      <a class="<?= $status === $st ? 'is-on' : '' ?>" href="<?= e($link(['status' => $st])) ?>"><?= e($st) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="zs-bar__right">
    <button type="button" class="zs-btn" data-modal-open="#new-payment"><i class="fa-solid fa-plus"></i> New payment</button>
  </div>
</div>

<form method="GET" class="zd-card zpa-filters" role="search">
  <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <div class="zsl-search">
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email, phone, student or application ID" aria-label="Search payments">
  </div>
  <label class="zd-select">
    <span class="sr-only">Method</span>
    <select name="method" aria-label="Payment method">
      <option value="">Any method</option>
      <?php foreach (zfms_payment_methods() as $m): ?><option value="<?= e($m) ?>" <?= $method === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
    </select>
    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
  </label>
  <label class="zpa-date"><span>From</span><input type="date" name="from" value="<?= e($from) ?>"></label>
  <label class="zpa-date"><span>To</span><input type="date" name="to" value="<?= e($to) ?>"></label>
  <button type="submit" class="zs-btn"><i class="fa-solid fa-filter"></i> Apply</button>
  <?php if ($filtered): ?><a class="zst-act" href="admin_payments.php"><i class="fa-solid fa-xmark"></i> Clear</a><?php endif; ?>
</form>

<p class="zs-count"><?= number_format($total) ?> payment<?= $total === 1 ? '' : 's' ?><?= $filtered ? ' match your filters' : '' ?></p>

<?php if (!$payments): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-receipt', 'No payments found', $filtered ? 'Try a different search or clear your filters.' : 'Create the first payment record with "New payment".') ?></div>
<?php else: ?>
<div class="zd-card zap-list">
  <ul class="zap-rows">
    <?php foreach ($payments as $p):
        $name = trim($p['first_name'] . ' ' . $p['last_name']);
        $tone = zfms_payment_status_tone($p['status']);
        $tone = in_array($tone, ['green', 'red', 'amber'], true) ? $tone : ($p['status'] === 'Refunded' ? 'blue' : 'amber');
    ?>
    <li class="zap-row zpa-row">
      <a class="zap-row__main zpa-row__main" href="admin_payment_view.php?id=<?= (int) $p['id'] ?>">
        <span class="zst-av zst-av--sm"><?= e($ini($p['first_name'], $p['last_name'])) ?></span>
        <span class="zap-row__who"><b><?= e($name) ?></b><small><?= e($p['email']) ?></small></span>
        <span class="zpa-amt"><b><?= e(number_format((float) $p['amount'], 2)) ?></b> <small><?= e($p['currency']) ?></small></span>
        <span class="zpa-meta"><i class="fa-solid <?= e($methodIcon((string) $p['payment_method'])) ?>"></i> <?= e($p['payment_method']) ?><small><?= e(zfms_payment_ref((int) $p['id'])) ?> · <?= e(format_date($p['payment_date'])) ?></small></span>
        <span class="zpa-docs" title="Slips and receipts issued">
          <span class="<?= (int) $p['slip_count'] ? 'is-on' : '' ?>"><i class="fa-solid fa-file-arrow-down"></i> <?= (int) $p['slip_count'] ?></span>
          <span class="<?= (int) $p['receipt_count'] ? 'is-on' : '' ?>"><i class="fa-solid fa-file-invoice-dollar"></i> <?= (int) $p['receipt_count'] ?></span>
        </span>
        <span class="zt-status zt-status--<?= e($tone) ?> zap-row__st"><span class="zt-status__dot"></span><?= e($p['status']) ?></span>
      </a>
      <span class="zap-row__act zpa-act"><a class="zst-act" href="admin_payment_view.php?id=<?= (int) $p['id'] ?>">Manage <i class="fa-solid fa-arrow-right"></i></a></span>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($totalPages > 1): $qs = $_GET; ?>
    <nav class="zpa-pager" aria-label="Pages">
      <span>Showing <?= $offset + 1 ?>–<?= $offset + count($payments) ?> of <?= number_format($total) ?></span>
      <span class="zpa-pages">
        <?php if ($page > 1): $qs['page'] = $page - 1; ?><a href="?<?= e(http_build_query($qs)) ?>" aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></a><?php endif; ?>
        <?php for ($n = max(1, $page - 2); $n <= min($totalPages, $page + 2); $n++): $qs['page'] = $n; ?>
          <a href="?<?= e(http_build_query($qs)) ?>" class="<?= $n === $page ? 'is-on' : '' ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= $n ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): $qs['page'] = $page + 1; ?><a href="?<?= e(http_build_query($qs)) ?>" aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
      </span>
    </nav>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- New payment -->
<div class="za-modal-veil" id="new-payment">
  <div class="za-modal zpa-modal" role="dialog" aria-modal="true" aria-labelledby="new-payment-t">
    <div class="za-modal-head zpa-modal__head">
      <span class="zac-form__ico"><i class="fa-solid fa-receipt"></i></span>
      <div><h3 id="new-payment-t">New payment</h3><p>Pick the student, then enter what was paid.</p></div>
      <button type="button" class="zx-rail__close zpa-x" data-modal-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="za-modal-body zpa-modal__body">
      <form method="POST" id="payment-form" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="create_payment" value="1">
        <input type="hidden" name="user_id" id="pp-user-id" value="">
        <input type="hidden" name="application_id" id="pp-application-id" value="">

        <span class="za-label">Student <span class="req">*</span></span>
        <div class="za-pp" id="payment-picker" data-search-url="ajax_search_payment_students.php">
          <div class="ffield">
            <input type="search" id="pp-search" placeholder="Search…" autocomplete="off">
            <label for="pp-search">Search name, email, phone, student or application ID</label>
          </div>
          <div class="za-rp-panel" id="pp-panel" hidden><div class="za-rp-results" id="pp-results"></div></div>
          <div class="za-pp-selected" id="pp-selected" hidden></div>
        </div>

        <div class="za-grid zpa-grid">
          <div class="za-field"><label for="university_name">University</label><input type="text" id="university_name" name="university_name" placeholder="University name"></div>
          <div class="za-field"><label for="course_name">Course</label><input type="text" id="course_name" name="course_name" placeholder="Course"></div>
          <div class="za-field">
            <label for="amount">Amount <span class="req">*</span></label>
            <div class="zpa-money">
              <input type="number" id="amount" name="amount" min="0.01" step="0.01" required placeholder="0.00">
              <select id="currency" name="currency" aria-label="Currency">
                <?php foreach (zfms_payment_currencies() as $c): ?><option value="<?= e($c) ?>" <?= $c === 'USD' ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="za-field">
            <label for="payment_date">Payment date <span class="req">*</span></label>
            <input type="date" id="payment_date" name="payment_date" required value="<?= e(date('Y-m-d')) ?>">
          </div>
          <div class="za-field span-2">
            <span class="za-label">Payment method <span class="req">*</span></span>
            <div class="za-seg zpa-seg" role="radiogroup" aria-label="Payment method">
              <?php foreach (zfms_payment_methods() as $m): ?>
                <label><input type="radio" name="payment_method" value="<?= e($m) ?>" required><span><i class="fa-solid <?= e($methodIcon($m)) ?>"></i>&nbsp; <?= e($m) ?></span></label>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="za-field"><label for="transaction_ref">Transaction / reference no.</label><input type="text" id="transaction_ref" name="transaction_ref" placeholder="e.g. MP241104.1532"></div>
          <div class="za-field">
            <label for="pay_status">Status</label>
            <div class="za-select">
              <select id="pay_status" name="status">
                <?php foreach (zfms_payment_statuses() as $st): ?><option value="<?= e($st) ?>" <?= $st === 'Paid' ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
              </select>
              <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </div>
          </div>
          <div class="za-field span-2"><label for="pay_remarks">Remarks <span class="za-opt">Optional</span></label><textarea id="pay_remarks" name="remarks" rows="3" placeholder="Notes about this payment"></textarea></div>
        </div>
        <button type="submit" class="zs-btn zav-full" data-loading-label="Creating…"><i class="fa-solid fa-plus"></i> Create payment</button>
      </form>
    </div>
  </div>
</div>

<script src="<?= e(za_asset('assets/js/za-payment-picker.js')) ?>"></script>
<script>document.querySelectorAll('.za-modal-veil').forEach(function (m) { document.body.appendChild(m); });</script>
<?php za_shell_end(); ?>
