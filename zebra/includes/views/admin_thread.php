<?php
/**
 * Admin: one sent message and its replies, as a chat.
 * Expects: $message (incl. sender_id, sender_email), $replies (zfms_msg_replies_for), $recipient, $admin_id, $message_id.
 * Reply form unchanged: reply_content, submit_reply.
 */
$read = $message['status'] === 'read';

za_head('Message thread');
za_shell_start('send', ['title' => 'Message thread', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<a href="Admin_send_massages.php" class="zav-back"><i class="fa-solid fa-arrow-left"></i> All sent messages</a>

<div class="zth">
  <article class="zd-card zth-chat">
    <header class="zth-head">
      <span class="zst-av">
        <?php if (photo_url($message['photo'] ?? '') !== ''): ?><img src="<?= e(photo_url($message['photo'])) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr((string) $message['first_name'], 0, 1) . mb_substr((string) $message['last_name'], 0, 1))) ?><?php endif; ?>
      </span>
      <div class="zth-head__who">
        <b><?= e($recipient) ?></b>
        <small><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></small>
      </div>
      <span class="zms-tick<?= $read ? ' is-read' : '' ?> zth-state"><i class="fa-solid fa-check-double"></i> <?= $read ? 'Read' : 'Delivered' ?></span>
    </header>

    <div class="zth-thread">
      <div class="zth-day">Started <?= e(format_date($message['created_at'], 'M j, Y')) ?></div>
      <?php $starter = (int) $message['sender_id'] === (int) $admin_id ? 'You' : ($message['sender_email'] ?: 'Zebra team'); ?>
      <div class="zm-msg zm-msg--me">
        <div class="zm-bubble"><?= nl2br(e($message['content'])) ?></div>
        <small class="zm-time"><?= e($starter) ?> · <?= e(time_ago($message['created_at'])) ?></small>
      </div>
      <?php foreach ($replies as $r):
          if ($r['is_admin']) {
              $who = (int) $r['user_id'] === (int) $admin_id ? 'You' : ($r['admin_email'] ?: 'Zebra team');
          } else {
              $who = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: $recipient;
          }
      ?>
        <div class="zm-msg<?= $r['is_admin'] ? ' zm-msg--me' : '' ?>">
          <div class="zm-bubble"><?= nl2br(e($r['content'])) ?></div>
          <small class="zm-time"><?= e($who) ?> · <?= e(time_ago($r['created_at'])) ?><?php if ($r['is_new_for_admin']): ?> · <b class="zm-new">New</b><?php endif; ?></small>
        </div>
      <?php endforeach; ?>
      <?php if (!array_filter($replies, fn ($r) => !$r['is_admin'])): ?><p class="zth-wait"><i class="fa-regular fa-hourglass-half"></i> No reply yet. You'll see it here when <?= e($message['first_name']) ?> answers.</p><?php endif; ?>
    </div>

    <form method="POST" data-once class="zm-reply zth-reply">
      <?= csrf_field() ?>
      <label class="sr-only" for="reply_content">Your reply</label>
      <textarea id="reply_content" name="reply_content" rows="1" required placeholder="Write a reply… (Ctrl + Enter to send)"></textarea>
      <button type="submit" name="submit_reply" value="1" class="zm-send" aria-label="Send reply" data-loading-label="">
        <i class="fa-solid fa-paper-plane lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
      </button>
    </form>
  </article>

  <aside class="zd-card zth-side">
    <div class="zg-summary__cover" aria-hidden="true"></div>
    <div class="zg-summary__body">
      <span class="zst-av zst-av--lg zth-side__av">
        <?php if (photo_url($message['photo'] ?? '') !== ''): ?><img src="<?= e(photo_url($message['photo'])) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr((string) $message['first_name'], 0, 1) . mb_substr((string) $message['last_name'], 0, 1))) ?><?php endif; ?>
      </span>
      <b><?= e($recipient) ?></b>
      <small><?= e($message['email']) ?></small>
      <dl class="zsf-meta zth-meta">
        <div><dt>Sent</dt><dd><?= e(format_date($message['created_at'], 'M j, Y · g:i A')) ?></dd></div>
        <div><dt>Status</dt><dd><?= $read ? 'Read' : 'Not read yet' ?></dd></div>
        <div><dt>Replies</dt><dd><?= count($replies) ?></dd></div>
      </dl>
      <a class="zst-act zav-full" href="mailto:<?= e($message['email']) ?>"><i class="fa-solid fa-envelope"></i> Email directly</a>
    </div>
  </aside>
</div>

<script>
(function () {
  var t = document.querySelector('.zth-thread'); if (t) t.scrollTop = t.scrollHeight;
  var ta = document.getElementById('reply_content');
  var fit = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 180) + 'px'; };
  ta.addEventListener('input', fit);
  ta.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); ta.form.requestSubmit(ta.form.querySelector('[name=submit_reply]')); }
  });
})();
</script>

<?php za_shell_end(); ?>
