<?php
/**
 * Admin: compose a message to students + sent history.
 * The recipient picker markup keeps every id that za-recipient-picker.js expects
 * (recipient-picker, rp-search, rp-status, rp-panel, rp-results, rp-panel-foot,
 * rp-chips, rp-chips-empty, rp-summary). Form fields unchanged: message_content, send_message.
 * Expects: $sentMessages (team inbox, see zfms_msg_admin_threads), $newReplies, $admin_id.
 */
$read = count(array_filter($sentMessages, fn ($m) => $m['status'] === 'read'));
$week = count(array_filter($sentMessages, fn ($m) => ($t = safe_strtotime($m['created_at'])) !== false && $t >= strtotime('-7 days')));
$ini = fn ($f, $l) => mb_strtoupper(mb_substr((string) $f, 0, 1) . mb_substr((string) $l, 0, 1));

za_head('Send message');
za_shell_start('send', ['title' => 'Send message', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Messaging</span>
    <h1>Send a message</h1>
    <p>Message one student, several, or a whole group by application stage. They get it in their portal inbox and by email.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Conversations</dt><dd><?= count($sentMessages) ?></dd></div>
    <div><dt>New replies</dt><dd class="<?= $newReplies ? 'is-warn' : 'is-good' ?>"><?= (int) $newReplies ?></dd></div>
    <div><dt>Read</dt><dd class="is-good"><?= $read ?></dd></div>
  </dl>
</section>

<div class="zms">
  <form method="POST" data-once class="zd-card zms-compose">
    <?= csrf_field() ?>
    <div class="za-sec__head">
      <span class="za-sec__num">1</span>
      <div><h2>Choose recipients</h2><p>Search for students, or filter by stage and select the whole group</p></div>
    </div>
    <div class="za-rp zms-rp" id="recipient-picker" data-search-url="ajax_search_students.php">
      <div class="zms-rp__row">
        <div class="ffield">
          <input type="search" id="rp-search" placeholder="Search…" autocomplete="off">
          <label for="rp-search">Search name, email or student ID</label>
        </div>
        <div class="ffield force-float">
          <select id="rp-status">
            <option value="">All students</option>
            <option value="__none__">No application</option>
            <?php foreach (zfms_app_statuses() as $st): ?><option value="<?= e($st) ?>"><?= e($st) ?></option><?php endforeach; ?>
          </select>
          <label for="rp-status">Application stage</label>
        </div>
      </div>
      <div class="za-rp-panel" id="rp-panel" hidden>
        <div class="za-rp-results" id="rp-results"></div>
        <div class="za-rp-panel-foot" id="rp-panel-foot"></div>
      </div>
      <div class="za-rp-chips" id="rp-chips">
        <span class="za-rp-chips-empty" id="rp-chips-empty">No recipients yet. Search above to add students, or pick a stage and select the whole group.</span>
      </div>
      <div class="za-rp-summary" id="rp-summary"></div>
    </div>

    <div class="za-sec__head zms-step2">
      <span class="za-sec__num">2</span>
      <div><h2>Write your message</h2><p>Plain text. Line breaks are kept.</p></div>
    </div>
    <div class="zms-quick" aria-label="Quick starts">
      <button type="button" class="zar-chip" data-zms-tpl="Hello,&#10;&#10;We have received your application and the team is reviewing it now. We will update you here as soon as there is news.&#10;&#10;Zebra Foundation">Application received</button>
      <button type="button" class="zar-chip" data-zms-tpl="Hello,&#10;&#10;To continue with your application we need a clear copy of your passport. Please upload or send it at your earliest convenience.&#10;&#10;Zebra Foundation">Document request</button>
      <button type="button" class="zar-chip" data-zms-tpl="Hello,&#10;&#10;New scholarships are open in the student portal. Take a look and apply before the deadlines close.&#10;&#10;Zebra Foundation">New scholarships</button>
    </div>
    <div class="za-field">
      <label for="message_content" class="sr-only">Message</label>
      <textarea id="message_content" name="message_content" rows="8" required placeholder="Write your message here…" class="zms-text"></textarea>
      <small class="za-count"><span data-zms-count>0</span> characters</small>
    </div>
    <div class="zac-form__foot">
      <small class="zms-hint"><i class="fa-solid fa-circle-info"></i> Email copies are capped at 300 per send; everyone still gets the portal message.</small>
      <button type="submit" name="send_message" value="1" class="zs-btn"><i class="fa-solid fa-paper-plane"></i> Send message</button>
    </div>
  </form>

  <aside class="zd-card zms-sent">
    <div class="zd-card__head"><h2>Sent messages</h2><a class="zd-link" href="admin_messages.php">Contact inbox <i class="fa-solid fa-arrow-right"></i></a></div>
    <?php if (!$sentMessages): ?>
      <?= za_empty('fa-solid fa-paper-plane', 'Nothing sent yet', 'Messages you send appear here with their replies.') ?>
    <?php else: ?>
      <div class="zac-pick__search zms-search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" placeholder="Search recipient or text" aria-label="Search sent messages" data-zms-q>
      </div>
      <ul class="zms-list">
        <?php foreach ($sentMessages as $m): $nm = trim($m['first_name'] . ' ' . $m['last_name']); ?>
          <li data-zms-item class="<?= $m['new_count'] ? 'is-new' : '' ?>">
            <a href="view_replies.php?message_id=<?= (int) $m['id'] ?>">
              <span class="zst-av zst-av--sm"><?= e($ini($m['first_name'], $m['last_name'])) ?></span>
              <span class="zms-list__txt">
                <span class="zib-item__top"><b><?= e($nm) ?></b><small><?= e(time_ago($m['last_at'])) ?></small></span>
                <span class="zib-item__prev"><?= $m['last_from'] === 'student' ? '<i class="fa-solid fa-reply" aria-hidden="true"></i> ' : '' ?><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $m['last_text']), 0, 80, '…')) ?></span>
                <?php if ((int) $m['sender_id'] !== (int) $admin_id && !empty($m['sender_email'])): ?><span class="zms-by">Started by <?= e($m['sender_email']) ?></span><?php endif; ?>
              </span>
              <?php if ($m['new_count']): ?>
                <span class="zms-new" title="New replies"><?= (int) $m['new_count'] ?> new</span>
              <?php else: ?>
                <span class="zms-tick<?= $m['status'] === 'read' ? ' is-read' : '' ?>" title="<?= $m['status'] === 'read' ? 'Read' : 'Not read yet' ?>"><i class="fa-solid fa-check-double"></i></span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($sentMessages) > 200): ?><small class="zac-pick__count">Showing the latest 200.</small><?php endif; ?>
    <?php endif; ?>
  </aside>
</div>

<script src="<?= e(za_asset('assets/js/za-recipient-picker.js')) ?>"></script>
<script>
(function () {
  var ta = document.getElementById('message_content'), c = document.querySelector('[data-zms-count]');
  var upd = function () { c.textContent = ta.value.length; };
  ta.addEventListener('input', upd);
  document.querySelectorAll('[data-zms-tpl]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-zms-tpl');
      ta.value = ta.value.trim() ? ta.value.replace(/\s+$/, '') + '\n\n' + t : t;   /* never wipe what's already written */
      upd(); ta.focus();
    });
  });
  var q = document.querySelector('[data-zms-q]');
  if (q) q.addEventListener('input', function () {
    var s = q.value.toLowerCase().trim();
    document.querySelectorAll('[data-zms-item]').forEach(function (li) { li.hidden = s && li.textContent.toLowerCase().indexOf(s) === -1; });
  });
})();
</script>

<?php za_shell_end(); ?>
