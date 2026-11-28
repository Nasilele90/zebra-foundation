<?php
/**
 * Admin: contact-form inbox. Two panes on wide screens (list + reader),
 * list then reader on phones. Delete still posts delete_id via za_confirm_modal.
 * Expects: $messages (zfms_contact_all: uid, source, name, email, subject, message, phone, created_at), $thisWeek.
 */
$ini = fn ($n) => mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice(preg_split('/\s+/', trim((string) $n)) ?: [], 0, 2))));
$today = count(array_filter($messages, fn ($m) => ($t = safe_strtotime($m['created_at'])) !== false && date('Y-m-d', $t) === date('Y-m-d')));

za_head('Contact inbox');
za_shell_start('inbox', ['title' => 'Contact inbox', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Inbox</span>
    <h1>Contact inbox</h1>
    <p>Messages sent through the website and portal contact forms. Pick one to read it and reply by email.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Total</dt><dd><?= count($messages) ?></dd></div>
    <div><dt>Last 7 days</dt><dd class="<?= $thisWeek ? 'is-good' : '' ?>"><?= (int) $thisWeek ?></dd></div>
    <div><dt>Today</dt><dd><?= $today ?></dd></div>
  </dl>
</section>

<?php if (!$messages): ?>
  <div class="zd-card"><?= za_empty('fa-solid fa-envelope-open', 'No messages yet', 'Messages people send from the contact pages appear here.') ?></div>
<?php else: ?>

<div class="zib">
  <aside class="zd-card zib-list">
    <div class="zac-pick__search">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input type="search" placeholder="Search sender, subject or text" aria-label="Search messages" data-zib-q>
    </div>
    <small class="zac-pick__count" data-zib-count></small>
    <ul class="zib-items" role="listbox" aria-label="Messages">
      <?php foreach ($messages as $i => $m): $new = !empty($m['unseen']); ?>
        <li>
          <button type="button" class="zib-item<?= $new ? ' is-new' : '' ?>" role="option" aria-selected="false" data-zib-item="<?= e($m['uid']) ?>"<?= $new ? ' data-zib-unseen' : '' ?>>
            <span class="zst-av zst-av--sm"><?= e($ini($m['name']) ?: '?') ?></span>
            <span class="zib-item__txt">
              <span class="zib-item__top"><b><?= e($m['name'] ?: 'Unknown sender') ?></b><small><?= e(time_ago($m['created_at'])) ?></small></span>
              <span class="zib-item__subj"><?= e($m['subject'] ?: '(no subject)') ?><?php if (!empty($m['source'])): ?> <em class="zib-src"><?= e($m['source']) ?></em><?php endif; ?></span>
              <span class="zib-item__prev"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $m['message']), 0, 90, '…')) ?></span>
            </span>
          </button>
          <template data-zib-tpl="<?= e($m['uid']) ?>">
            <div class="zib-read__head">
              <span class="zst-av zib-read__av"><?= e($ini($m['name']) ?: '?') ?></span>
              <div class="zib-read__who">
                <h2><?= e($m['subject'] ?: '(no subject)') ?></h2>
                <p><b><?= e($m['name']) ?></b> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></p>
                <div class="zac-who__chips">
                  <?php if (trim((string) $m['phone']) !== ''): ?><span><i class="fa-solid fa-phone"></i> <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $m['phone'])) ?>"><?= e($m['phone']) ?></a></span><?php endif; ?>
                  <span><i class="fa-regular fa-clock"></i> <?= e(format_date($m['created_at'], 'M j, Y · g:i A')) ?></span>
                </div>
              </div>
            </div>
            <div class="zib-read__body"><?= nl2br(e((string) $m['message'])) ?></div>
            <div class="zib-read__act">
              <a class="zs-btn" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'your message')) ?>"><i class="fa-solid fa-reply"></i> Reply by email</a>
              <?php if (trim((string) $m['phone']) !== ''): ?><a class="zst-act" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $m['phone'])) ?>"><i class="fa-solid fa-phone"></i> Call</a><?php endif; ?>
              <button type="button" class="zst-act" data-zib-copy="<?= e($m['email']) ?>"><i class="fa-regular fa-copy"></i> Copy email</button>
              <button type="button" class="zst-act zst-act--danger" data-modal-open="#delete-message" data-modal-value="<?= e($m['uid']) ?>" data-modal-label="<?= e($m['subject']) ?>"><i class="fa-solid fa-trash-can"></i> Delete</button>
            </div>
          </template>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="zac-none" data-zib-none hidden>No messages match.</p>
  </aside>

  <section class="zd-card zib-read" aria-live="polite">
    <button type="button" class="zst-act zib-back" data-zib-back><i class="fa-solid fa-arrow-left"></i> Back to inbox</button>
    <div data-zib-reader>
      <div class="zac-empty"><span class="zac-empty__ico"><i class="fa-regular fa-envelope-open"></i></span><h2>Select a message</h2><p>Choose a message on the left to read it here.</p></div>
    </div>
  </section>
</div>

<?= za_confirm_modal('delete-message', 'Delete message?', 'Permanently delete the message:', 'delete_id', 'Delete message') ?>

<script>
(function () {
  var wrap = document.querySelector('.zib'), items = [].slice.call(document.querySelectorAll('[data-zib-item]'));
  var reader = document.querySelector('[data-zib-reader]'), q = document.querySelector('[data-zib-q]');
  var cnt = document.querySelector('[data-zib-count]'), none = document.querySelector('[data-zib-none]');
  var open = function (btn, scroll) {
    items.forEach(function (b) { b.classList.toggle('is-on', b === btn); b.setAttribute('aria-selected', b === btn ? 'true' : 'false'); });
    var tpl = document.querySelector('[data-zib-tpl="' + btn.getAttribute('data-zib-item') + '"]');
    reader.innerHTML = ''; reader.appendChild(tpl.content.cloneNode(true));
    wrap.classList.add('is-reading');
    reader.querySelectorAll('[data-zib-copy]').forEach(function (c) {
      c.addEventListener('click', function () {
        if (navigator.clipboard) navigator.clipboard.writeText(c.getAttribute('data-zib-copy')).then(function () {
          c.innerHTML = '<i class="fa-solid fa-check"></i> Copied'; setTimeout(function () { c.innerHTML = '<i class="fa-regular fa-copy"></i> Copy email'; }, 1400);
        });
      });
    });
    if (scroll && window.innerWidth <= 980) document.querySelector('.zib-read').scrollIntoView({ behavior: 'smooth', block: 'start' });
  };
  /* Opening an unseen enquiry marks it seen for the team and updates the bell + side-menu badge live.
     (The automatic preview of the first message on desktop does NOT count as opening it.) */
  var markSeen = function (btn) {
    if (!btn.hasAttribute('data-zib-unseen')) return;
    btn.removeAttribute('data-zib-unseen'); btn.classList.remove('is-new');
    var fd = new FormData(); fd.append('kind', 'contact'); fd.append('id', btn.getAttribute('data-zib-item')); fd.append('csrf_token', <?= json_encode(csrf_token()) ?>);
    fetch('ajax_admin_seen.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.ok) return;
      var side = document.querySelector('.zx-rail__nav a[href="admin_messages.php"] .zx-badge');
      if (side) { if (d.inbox > 0) side.textContent = d.inbox; else side.remove(); }
      var bell = document.querySelector('.zax-drop [data-drop] .zx-badge');
      if (bell) { var n = Math.max(0, (parseInt(bell.textContent, 10) || 0) - 1); if (n > 0) bell.textContent = n; else bell.remove(); }
      document.querySelectorAll('.za-drop-item[href="admin_messages.php"] b').forEach(function (b) {
        if (d.inbox > 0) b.textContent = d.inbox + ' new contact message' + (d.inbox === 1 ? '' : 's'); else b.closest('.za-drop-item').remove();
      });
    }).catch(function () {});
  };
  items.forEach(function (b) { b.addEventListener('click', function () { open(b, true); markSeen(b); }); });
  document.querySelector('[data-zib-back]').addEventListener('click', function () { wrap.classList.remove('is-reading'); document.querySelector('.zib-list').scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  var filter = function () {
    var s = q.value.toLowerCase().trim(), n = 0;
    items.forEach(function (b) {
      var tpl = document.querySelector('[data-zib-tpl="' + b.getAttribute('data-zib-item') + '"]');
      var text = (b.textContent + ' ' + tpl.innerHTML).toLowerCase(), ok = !s || text.indexOf(s) !== -1;
      b.parentNode.hidden = !ok; if (ok) n++;
    });
    cnt.textContent = n + ' of ' + items.length + ' message' + (items.length === 1 ? '' : 's'); none.hidden = n !== 0;
  };
  q.addEventListener('input', filter); filter();
  /* ?open=w17 (from the header search) opens that exact enquiry */
  var want = new URLSearchParams(location.search).get('open');
  var target = want && items.filter(function (b) { return b.getAttribute('data-zib-item') === want; })[0];
  if (target) { open(target, true); markSeen(target); target.scrollIntoView({ block: 'nearest' }); }
  else if (window.innerWidth > 980 && items[0]) open(items[0], false);
})();
</script>
<?php endif; ?>

<?php za_shell_end(); ?>
