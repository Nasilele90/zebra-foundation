<?php
/**
 * Admin > Email campaign.
 * Expects: $draft (last unsent/test draft), $counts (audience sizes), $history (recent campaigns), $admin_email.
 */
$dv = fn (string $k, string $def = '') => e((string) ($draft[$k] ?? $def));
$aud = (string) ($draft['audience'] ?? 'test');
$hasDraftImg = !empty($draft['image']) && is_file(dirname(__DIR__, 2) . '/' . $draft['image']);
$audiences = [
    'test'        => ['fa-solid fa-flask',        'Test to me',          'Only ' . MAIL_ADMIN_INBOX],
    'subscribers' => ['fa-solid fa-envelopes-bulk','Newsletter subscribers', $counts['subscribers'] . ' active, each with an unsubscribe link'],
    'students'    => ['fa-solid fa-user-graduate', 'All students',        $counts['students'] . ' registered students'],
    'everyone'    => ['fa-solid fa-users',         'Everyone',            $counts['everyone'] . ' people, no duplicates'],
];
$audLabel = ['test' => 'Test', 'subscribers' => 'Subscribers', 'students' => 'Students', 'everyone' => 'Everyone'];

za_head('Email campaign');
za_shell_start('campaign', ['title' => 'Email campaign', 'sub' => $admin_email]);
?>
<?= za_flashes() ?>

<section class="zs-head">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Email campaign</span>
    <h1>Send an announcement</h1>
    <p>Write once, add a button that links to your website, preview it, send a test to yourself, then send it to subscribers and students. Sent from <b><?= e(MAIL_USER) ?></b>; replies come to <b><?= e(MAIL_ADMIN_INBOX) ?></b>.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Subscribers</dt><dd><?= (int) $counts['subscribers'] ?></dd></div>
    <div><dt>Students</dt><dd><?= (int) $counts['students'] ?></dd></div>
    <div><dt>Everyone</dt><dd class="is-good"><?= (int) $counts['everyone'] ?></dd></div>
  </dl>
</section>

<div class="zcp">
  <form method="POST" enctype="multipart/form-data" class="zd-card zcp-form" data-zcp-form>
    <?= csrf_field() ?>

    <div class="za-sec__head"><span class="za-sec__num">1</span><div><h2>Write the email</h2><p>Plain text — blank lines start new paragraphs, web addresses become links.</p></div></div>
    <div class="zcp-quick" aria-label="Quick starts">
      <button type="button" class="zar-chip" data-zcp-tpl="new">New scholarships open</button>
      <button type="button" class="zar-chip" data-zcp-tpl="deadline">Deadline reminder</button>
      <button type="button" class="zar-chip" data-zcp-tpl="news">General update</button>
    </div>

    <div class="zcp-grid">
      <label class="zcp-f zcp-f--full"><span>Subject line <em>*</em></span>
        <input type="text" name="subject" maxlength="200" required value="<?= $dv('subject') ?>" placeholder="e.g. New fully funded scholarships are open" data-zcp-in></label>
      <label class="zcp-f zcp-f--full"><span>Headline</span>
        <input type="text" name="headline" maxlength="160" value="<?= $dv('headline') ?>" placeholder="Big title at the top of the email" data-zcp-in></label>
      <label class="zcp-f zcp-f--full"><span>Message</span>
        <textarea name="message" rows="7" maxlength="6000" placeholder="Write your announcement…" data-zcp-in><?= $dv('message') ?></textarea></label>
      <label class="zcp-f zcp-f--full"><span>Highlights <small>one per line, shown as ✓ points (optional)</small></span>
        <textarea name="points" rows="3" placeholder="Fully funded&#10;Deadline 30 November&#10;Open to all countries" data-zcp-in><?= $dv('points') ?></textarea></label>
    </div>

    <div class="za-sec__head"><span class="za-sec__num">2</span><div><h2>Button &amp; image</h2><p>Where people go when they click.</p></div></div>
    <div class="zcp-grid">
      <label class="zcp-f"><span>Button text</span>
        <input type="text" name="btn_text" maxlength="60" value="<?= $dv('btn_text', 'Visit Zebra Foundation') ?>" data-zcp-in></label>
      <label class="zcp-f"><span>Button link <em>*</em></span>
        <input type="url" name="btn_url" maxlength="500" required value="<?= $dv('btn_url', CAMPAIGN_DEFAULT_URL) ?>" placeholder="https://www.zebrafoundation.in/" data-zcp-in></label>
      <div class="zcp-links zcp-f--full">Quick links:
        <button type="button" data-zcp-url="https://www.zebrafoundation.in/">Homepage</button>
        <button type="button" data-zcp-url="https://www.zebrafoundation.in/scholarships.php">Scholarships</button>
        <button type="button" data-zcp-url="https://www.zebrafoundation.in/zebra/student_scholarship.php">Apply (student portal)</button>
        <button type="button" data-zcp-url="https://www.zebrafoundation.in/contact.php">Contact</button>
      </div>
      <label class="zcp-f zcp-f--full zcp-file"><span>Image <small>optional · JPG, PNG, WebP · max 8 MB · resized for email automatically</small></span>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-zcp-img></label>
      <?php if ($hasDraftImg): ?>
        <label class="zcp-check zcp-f--full"><input type="checkbox" name="keep_image" value="1" checked data-zcp-keep> Keep the image from the last test (<?= e(basename($draft['image'])) ?>)</label>
      <?php endif; ?>
      <label class="zcp-check zcp-f--full"><input type="checkbox" name="greeting" value="1" <?= !isset($draft['greeting']) || $draft['greeting'] ? 'checked' : '' ?> data-zcp-in> Start with "Hi &lt;first name&gt;," when the name is known</label>
    </div>

    <div class="za-sec__head"><span class="za-sec__num">3</span><div><h2>Who gets it</h2><p>Send a test to yourself first.</p></div></div>
    <div class="zcp-aud" role="radiogroup" aria-label="Audience">
      <?php foreach ($audiences as $k => [$ico, $lbl, $sub]): ?>
        <label class="zcp-aud__opt">
          <input type="radio" name="audience" value="<?= e($k) ?>" <?= $aud === $k ? 'checked' : '' ?> data-zcp-aud data-count="<?= (int) $counts[$k] ?>">
          <span><i class="<?= e($ico) ?>"></i><b><?= e($lbl) ?></b><small><?= e($sub) ?></small></span>
        </label>
      <?php endforeach; ?>
    </div>
    <label class="zcp-check zcp-confirm" data-zcp-confirm hidden><input type="checkbox" name="confirm_send" value="1"> <span>Yes, send this email to <b data-zcp-n>0</b> people now</span></label>

    <div class="zac-form__foot">
      <small class="zms-hint"><i class="fa-solid fa-circle-info"></i> Sent one by one from <?= e(MAIL_USER) ?> — larger lists can take a minute.</small>
      <button type="submit" name="send_campaign" value="1" class="zs-btn" data-zcp-send><i class="fa-solid fa-paper-plane"></i> <span data-zcp-label>Send test to me</span></button>
    </div>
  </form>

  <aside class="zcp-side">
    <div class="zd-card zcp-prev">
      <div class="zd-card__head"><h2>Live preview</h2><span class="zcp-prev__status" data-zcp-status>Updating…</span></div>
      <iframe title="Email preview" class="zcp-frame" data-zcp-frame sandbox="allow-same-origin"></iframe>
    </div>
    <div class="zd-card zcp-hist">
      <div class="zd-card__head"><h2>Recent campaigns</h2></div>
      <?php if (!$history): ?>
        <?= za_empty('fa-solid fa-bullhorn', 'Nothing sent yet', 'Your sent campaigns and tests appear here.') ?>
      <?php else: ?>
        <ul class="zcp-hist__list">
          <?php foreach ($history as $h): ?>
            <li><b><?= e($h['subject']) ?></b>
              <small><span class="zcp-tag zcp-tag--<?= e($h['audience']) ?>"><?= e($audLabel[$h['audience']] ?? $h['audience']) ?></span>
                <?= (int) $h['sent'] ?>/<?= (int) $h['recipients'] ?> sent<?= (int) $h['failed'] ? ' · ' . (int) $h['failed'] . ' failed' : '' ?> · <?= e(time_ago($h['created_at'])) ?></small></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </aside>
</div>

<script>
(function () {
  var form = document.querySelector('[data-zcp-form]'); if (!form) return;
  var frame = document.querySelector('[data-zcp-frame]'), status = document.querySelector('[data-zcp-status]');
  var imgInput = form.querySelector('[data-zcp-img]'), keep = form.querySelector('[data-zcp-keep]');
  var draftImg = <?= json_encode($hasDraftImg ? $draft['image'] : '') ?>, imgUrl = '';
  var timer = null, seq = 0;

  function refresh() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      var fd = new FormData(form); fd.delete('image'); fd.append('preview', '1');
      var src = imgUrl || (keep && keep.checked ? draftImg : '');
      if (src) fd.append('has_image', '1');
      var my = ++seq; status.textContent = 'Updating…';
      fetch('admin_campaign.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw 0; return r.text(); })
        .then(function (html) {
          if (my !== seq) return;
          frame.srcdoc = html.replace('__ZF_PREVIEW_IMAGE__', src);
          status.textContent = 'Up to date';
        }).catch(function () { status.textContent = 'Preview unavailable'; });
    }, 250);
  }
  form.addEventListener('input', refresh);
  form.addEventListener('change', refresh);
  frame.addEventListener('load', function () { try { frame.style.height = (frame.contentDocument.body.scrollHeight + 8) + 'px'; } catch (e) {} });
  if (imgInput) imgInput.addEventListener('change', function () {
    if (imgUrl) URL.revokeObjectURL(imgUrl);
    imgUrl = imgInput.files[0] ? URL.createObjectURL(imgInput.files[0]) : '';
    if (imgUrl && keep) keep.checked = false;
    refresh();
  });

  /* quick links + templates */
  form.querySelectorAll('[data-zcp-url]').forEach(function (b) {
    b.addEventListener('click', function () { form.btn_url.value = b.getAttribute('data-zcp-url'); refresh(); });
  });
  var tpl = {
    'new': ['New scholarships are open — apply now', 'New scholarship opportunities are open', 'Great news! New scholarships have just been published on the Zebra Foundation website.\n\nTake a look at the eligibility and deadlines, then apply through your student account. If you need help with your application, simply reply to this email.', 'Study abroad opportunities\nPartial and fully funded options\nApply online in a few minutes', 'View scholarships', 'https://www.zebrafoundation.in/scholarships.php'],
    'deadline': ['Reminder: scholarship deadlines are coming up', 'Deadlines are closing soon', 'This is a friendly reminder that several scholarship deadlines are coming up.\n\nMake sure your application and documents are submitted on time — late applications cannot be accepted.', 'Check the deadline on each scholarship\nUpload your documents early\nWe are here to help if you get stuck', 'Apply before the deadline', 'https://www.zebrafoundation.in/zebra/student_scholarship.php'],
    'news': ['News from Zebra Foundation', 'An update from the Zebra Foundation team', 'Hello from the Zebra Foundation team!\n\nWrite your update here.', '', 'Visit Zebra Foundation', 'https://www.zebrafoundation.in/']
  };
  form.querySelectorAll('[data-zcp-tpl]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = tpl[b.getAttribute('data-zcp-tpl')];
      if ((form.subject.value || form.message.value) && !window.confirm('Replace what you have written with this template?')) return;
      form.subject.value = t[0]; form.headline.value = t[1]; form.message.value = t[2]; form.points.value = t[3]; form.btn_text.value = t[4]; form.btn_url.value = t[5];
      refresh();
    });
  });

  /* audience -> button label + confirmation */
  var confirmBox = form.querySelector('[data-zcp-confirm]'), label = form.querySelector('[data-zcp-label]'), nEl = form.querySelector('[data-zcp-n]');
  function syncAud() {
    var r = form.querySelector('[data-zcp-aud]:checked'); var test = !r || r.value === 'test'; var n = r ? r.getAttribute('data-count') : '1';
    confirmBox.hidden = test; confirmBox.querySelector('input').required = !test; if (test) confirmBox.querySelector('input').checked = false;
    nEl.textContent = n; label.textContent = test ? 'Send test to me' : 'Send to ' + n + ' people';
  }
  form.querySelectorAll('[data-zcp-aud]').forEach(function (r) { r.addEventListener('change', syncAud); });
  syncAud();

  form.addEventListener('submit', function () {
    var btn = form.querySelector('[data-zcp-send]');
    setTimeout(function () { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Sending…'; }, 0);
  });
  refresh();
})();
</script>

<?php za_shell_end(); ?>
