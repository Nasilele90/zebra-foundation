<?php
/**
 * Admin: newsletter subscribers.
 * Expects: $subscribers, $active, $unsub, $thisMonth.
 * Forms unchanged: add_name + add_email; remove via za_confirm_modal (delete_subscriber_id).
 */
$ini = fn ($n, $e) => mb_strtoupper(mb_substr(trim((string) $n) !== '' ? (string) $n : (string) $e, 0, 1));

za_head('Newsletter');
za_shell_start('newsletter', ['title' => 'Newsletter', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Mailing list</span>
    <h1>Newsletter subscribers</h1>
    <p>Everyone here gets an email, with the cover image, when you publish a scholarship with "Also email newsletter subscribers" ticked.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Active</dt><dd class="is-good"><?= (int) $active ?></dd></div>
    <div><dt>New this month</dt><dd><?= (int) $thisMonth ?></dd></div>
    <div><dt>Unsubscribed</dt><dd><?= (int) $unsub ?></dd></div>
  </dl>
</section>

<div class="znl">
  <div class="zd-card znl-list">
    <div class="zd-card__head">
      <h2>Subscribers</h2>
      <div class="zs-tabs znl-tabs" role="tablist" aria-label="Filter subscribers">
        <button type="button" class="is-on" data-znl-f="" role="tab" aria-selected="true">All <span><?= count($subscribers) ?></span></button>
        <button type="button" data-znl-f="active" role="tab" aria-selected="false">Active <span><?= (int) $active ?></span></button>
        <button type="button" data-znl-f="unsubscribed" role="tab" aria-selected="false">Unsubscribed <span><?= (int) $unsub ?></span></button>
      </div>
    </div>
    <?php if (!$subscribers): ?>
      <?= za_empty('fa-solid fa-envelopes-bulk', 'No subscribers yet', "Add your first subscriber with the form. They'll be emailed whenever you publish a new scholarship.") ?>
    <?php else: ?>
      <div class="zac-pick__search znl-search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" placeholder="Search name or email" aria-label="Search subscribers" data-znl-q>
      </div>
      <ul class="zsm-rows">
        <?php foreach ($subscribers as $s): $on = $s['status'] === 'active'; ?>
          <li class="zsm-row" data-znl-item data-status="<?= $on ? 'active' : 'unsubscribed' ?>">
            <span class="zst-av zst-av--sm<?= $on ? '' : ' znl-off' ?>"><?= e($ini($s['name'], $s['email'])) ?></span>
            <div class="zsm-row__who">
              <b><?= e(trim((string) $s['name']) !== '' ? $s['name'] : $s['email']) ?></b>
              <small><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></small>
            </div>
            <div class="zsm-row__meta">
              <span><i class="fa-regular fa-calendar-plus"></i> <?= e(format_date($s['created_at'])) ?></span>
            </div>
            <div class="zsm-row__act">
              <span class="zt-status zt-status--<?= $on ? 'green' : 'amber' ?>"><span class="zt-status__dot"></span><?= $on ? 'Active' : 'Unsubscribed' ?></span>
              <button type="button" class="zst-act zst-act--danger zsl-del" data-modal-open="#del-sub" data-modal-value="<?= (int) $s['id'] ?>" data-modal-label="<?= e($s['email']) ?>" aria-label="Remove <?= e($s['email']) ?>" title="Remove"><i class="fa-solid fa-trash-can"></i></button>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="zac-none" data-znl-none hidden>No subscribers match.</p>
    <?php endif; ?>
  </div>

  <aside class="znl-side">
    <form method="POST" data-once class="zd-card zac-form">
      <?= csrf_field() ?>
      <div class="zac-form__head">
        <span class="zac-form__ico"><i class="fa-solid fa-user-plus"></i></span>
        <div><h3>Add a subscriber</h3><p>They get a personal unsubscribe link in every email.</p></div>
      </div>
      <div class="za-field">
        <label for="add_name">Name <span class="za-opt">Optional</span></label>
        <input type="text" id="add_name" name="add_name" placeholder="Subscriber name" class="znl-in">
      </div>
      <div class="za-field">
        <label for="add_email">Email address <span class="req">*</span></label>
        <input type="email" id="add_email" name="add_email" required placeholder="name@example.com" class="znl-in">
      </div>
      <button type="submit" class="zs-btn zav-full" data-loading-label="Adding…"><i class="fa-solid fa-plus"></i> Add subscriber</button>
    </form>

    <div class="zd-card za-tips">
      <h2><i class="fa-solid fa-circle-info"></i> How it works</h2>
      <ul>
        <li>Publish a scholarship on <a href="admin_add_scholarship.php">Add scholarship</a> with "Also email newsletter subscribers" ticked.</li>
        <li>The email includes the scholarship photo and a link to <?= e(NEWSLETTER_SCHOLARSHIPS_URL) ?>.</li>
        <li>Unsubscribed people stay on the list for your records but are never emailed.</li>
      </ul>
    </div>
  </aside>
</div>

<?= za_confirm_modal('del-sub', 'Remove subscriber', 'Remove this subscriber from the newsletter?', 'delete_subscriber_id', 'Remove') ?>

<script>
(function () {
  var items = [].slice.call(document.querySelectorAll('[data-znl-item]')); if (!items.length) return;
  var q = document.querySelector('[data-znl-q]'), none = document.querySelector('[data-znl-none]'), f = '';
  var apply = function () {
    var s = q.value.toLowerCase().trim(), n = 0;
    items.forEach(function (li) { var ok = (!f || li.getAttribute('data-status') === f) && (!s || li.textContent.toLowerCase().indexOf(s) !== -1); li.hidden = !ok; if (ok) n++; });
    none.hidden = n !== 0;
  };
  document.querySelectorAll('[data-znl-f]').forEach(function (b, _, all) {
    b.addEventListener('click', function () { all.forEach(function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); }); f = b.getAttribute('data-znl-f'); apply(); });
  });
  q.addEventListener('input', apply);
})();
</script>

<?php za_shell_end(); ?>
