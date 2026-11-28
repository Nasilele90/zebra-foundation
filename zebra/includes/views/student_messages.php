<?php
/**
 * Messages view.
 * Expects from student_send_massages.php: $student, $name, $messages (each with 'replies'), $unread.
 * Form names (message_id, reply_content, reply_submit) are unchanged.
 */

$replyCount = array_sum(array_map(fn ($m) => count($m['replies']), $messages));

zfms_head('Messages');
zfms_shell_start('student', 'messages', [
    'title'  => 'Messages',
    'who'    => $name,
    'sub'    => $student['email'],
    'photo'  => $student['photo'],
    'search' => '.msg-card',
]);
?>
<?= ui_flashes() ?>

<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Inbox</span>
    <h1>Messages</h1>
    <p>Conversations with the Zebra Foundation team. Reply right here and a real person will get back to you.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Conversations</dt><dd><?= count($messages) ?></dd></div>
    <div><dt>Unread</dt><dd class="<?= $unread ? 'is-warn' : '' ?>"><?= (int) $unread ?></dd></div>
    <div><dt>Replies</dt><dd><?= $replyCount ?></dd></div>
  </dl>
</section>

<?php if (!$messages): ?>
  <div class="zd-card reveal in">
    <?= ui_empty('fa-solid fa-inbox', 'Your inbox is empty', 'When the Zebra Foundation team writes to you, the messages will appear here.') ?>
    <div class="zt-empty__cta"><a class="zd-btn zd-btn--solid" href="contact.php"><i class="fa-solid fa-headset"></i> Contact the team</a></div>
  </div>
<?php else: ?>

<div class="zs-bar reveal in">
  <div class="zs-tabs" role="tablist" aria-label="Filter messages">
    <button type="button" class="is-on" data-zm-filter="" role="tab" aria-selected="true">All <span><?= count($messages) ?></span></button>
    <button type="button" data-zm-filter="unread" role="tab" aria-selected="false">Unread <span><?= (int) $unread ?></span></button>
  </div>
  <div class="zs-bar__right">
    <a class="zd-link" href="contact.php"><i class="fa-solid fa-headset"></i> Start a new question</a>
  </div>
</div>

<div class="zm-list">
  <?php $i = 0; foreach ($messages as $m): $i++; $isNew = !empty($m['is_new']); ?>
  <article id="msg<?= (int) $m['id'] ?>" class="zm-card msg-card<?= $isNew ? ' is-unread' : '' ?> reveal d<?= min(4, $i) ?>" data-zm-state="<?= $isNew ? 'unread' : 'read' ?>">
    <header class="zm-head">
      <span class="zm-av" aria-hidden="true"><img src="../assets/img/logo-green.png" alt=""></span>
      <div class="zm-head__who">
        <b>Zebra Foundation</b>
        <small>Admissions team · started <?= e(time_ago($m['created_at'])) ?><?php if ($m['last_at'] !== $m['created_at']): ?> · last activity <?= e(time_ago($m['last_at'])) ?><?php endif; ?></small>
      </div>
      <?php if ($isNew): ?><span class="zt-status zt-status--green"><span class="zt-status__dot" aria-hidden="true"></span><?= (int) $m['new_count'] > 1 ? (int) $m['new_count'] . ' new' : 'New' ?></span>
      <?php else: ?><span class="zm-read"><i class="fa-solid fa-check-double"></i> Read</span><?php endif; ?>
    </header>

    <div class="zm-thread">
      <div class="zm-msg">
        <div class="zm-bubble"><?= nl2br(e($m['content'])) ?></div>
      </div>
      <?php foreach ($m['replies'] as $rep): ?>
        <?php if ($rep['is_admin']): ?>
          <div class="zm-msg">
            <div class="zm-bubble"><?= nl2br(e($rep['content'])) ?></div>
            <small class="zm-time">Zebra Foundation · <?= e(time_ago($rep['created_at'])) ?><?php if (!empty($rep['is_new_for_student'])): ?> · <b class="zm-new">New</b><?php endif; ?></small>
          </div>
        <?php else: ?>
          <div class="zm-msg zm-msg--me">
            <div class="zm-bubble"><?= nl2br(e($rep['content'])) ?></div>
            <small class="zm-time">You · <?= e(time_ago($rep['created_at'])) ?></small>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <form method="POST" data-once class="zm-reply">
      <?= csrf_field() ?>
      <input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>">
      <?= ui_avatar($student['photo'], $name) ?>
      <label class="sr-only" for="reply<?= (int) $m['id'] ?>">Write a reply</label>
      <textarea id="reply<?= (int) $m['id'] ?>" name="reply_content" rows="1" required placeholder="Write a reply…"></textarea>
      <button type="submit" name="reply_submit" value="1" class="zm-send" aria-label="Send reply" data-loading-label="">
        <i class="fa-solid fa-paper-plane lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
      </button>
    </form>
  </article>
  <?php endforeach; ?>
</div>

<script>
(function () {
  /* tabs */
  var tabs = [].slice.call(document.querySelectorAll('[data-zm-filter]'));
  var cards = [].slice.call(document.querySelectorAll('[data-zm-state]'));
  tabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var f = t.getAttribute('data-zm-filter');
      tabs.forEach(function (x) { x.classList.toggle('is-on', x === t); x.setAttribute('aria-selected', x === t ? 'true' : 'false'); });
      cards.forEach(function (c) { c.hidden = !!f && c.getAttribute('data-zm-state') !== f; });
    });
  });
  /* reply boxes grow with the text; Ctrl/Cmd+Enter sends */
  document.querySelectorAll('.zm-reply textarea').forEach(function (ta) {
    var fit = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 180) + 'px'; };
    ta.addEventListener('input', fit);
    ta.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); ta.form.requestSubmit ? ta.form.requestSubmit(ta.form.querySelector('[name=reply_submit]')) : ta.form.submit(); }
    });
  });
})();
</script>
<?php endif; ?>

<?php zfms_shell_end(); ?>
