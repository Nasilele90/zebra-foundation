<?php
/**
 * Student stories (testimonials) view.
 * Expects from student_Testemonials.php: $student, $name, $approved, $mine.
 * Form names (rating, testimonial, course, submit_testimonial) are unchanged.
 */

$avg = $approved ? round(array_sum(array_map(fn ($t) => (int) $t['rating'], $approved)) / count($approved), 1) : 0;
$myPending = count(array_filter($mine ?? [], fn ($t) => $t['status'] === 'pending'));

zfms_head('Student stories');
zfms_shell_start('student', 'testimonials', [
    'title' => 'Stories',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Community</span>
    <h1>Student stories</h1>
    <p>Real experiences from Zebra Foundation students around the world. Yours could inspire the next one.</p>
  </div>
  <dl class="zs-kpis">
    <div><dt>Published</dt><dd><?= count($approved) ?></dd></div>
    <div><dt>Average rating</dt><dd class="zr-avg"><?= $avg ? number_format($avg, 1) : '—' ?><?php if ($avg): ?> <i class="fa-solid fa-star"></i><?php endif; ?></dd></div>
    <div><dt>Yours</dt><dd><?= count($mine ?? []) ?></dd></div>
  </dl>
</section>

<div class="zr-layout">
  <!-- Stories wall -->
  <div class="zr-wall">
    <?php if (!$approved): ?>
      <div class="zd-card reveal in">
        <?= ui_empty('fa-solid fa-comment-dots', 'No stories published yet', 'Be the first. Share your experience using the form on this page.') ?>
      </div>
    <?php else: ?>
      <?php foreach ($approved as $i => $t): $tName = trim($t['first_name'] . ' ' . $t['last_name']); ?>
        <figure class="zr-story reveal d<?= min(4, $i % 2 + 1) ?>">
          <div class="zr-story__top">
            <?= ui_stars((int) $t['rating']) ?>
            <i class="fa-solid fa-quote-right zr-quote" aria-hidden="true"></i>
          </div>
          <blockquote><?= nl2br(e(mb_strimwidth($t['testimonial'], 0, 320, '…'))) ?></blockquote>
          <figcaption>
            <?= ui_avatar($t['photo'], $tName) ?>
            <span>
              <b><?= e($tName) ?></b>
              <small><?= e($t['course'] ?: 'Student') ?><?= $t['country'] ? ' · ' . e($t['country']) : '' ?></small>
            </span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Share + my submissions -->
  <aside class="zr-side">
    <div class="zd-card zr-share reveal d1">
      <span class="zr-share__ico" aria-hidden="true"><i class="fa-solid fa-pen-nib"></i></span>
      <h2>Share your experience</h2>
      <p>How has Zebra Foundation helped your journey? Stories are reviewed before they appear publicly.</p>

      <form method="POST" data-once class="zr-form">
        <?= csrf_field() ?>
        <div class="za-field">
          <span class="za-label">Your rating <span class="req">*</span></span>
          <div class="rate-pick zr-rate" role="radiogroup" aria-label="Rating">
            <?php for ($r = 5; $r >= 1; $r--): ?>
              <input type="radio" id="rate<?= $r ?>" name="rating" value="<?= $r ?>" required>
              <label for="rate<?= $r ?>" title="<?= $r ?> star<?= $r > 1 ? 's' : '' ?>"><i class="fa-solid fa-star"></i></label>
            <?php endfor; ?>
          </div>
        </div>
        <div class="za-field">
          <label for="testimonial">Your story <span class="req">*</span></label>
          <textarea id="testimonial" name="testimonial" required rows="6"
            placeholder="What changed for you? Mention the scholarship, admission or visa help that made a difference…"></textarea>
          <small class="za-count"><span data-zr-chars>0</span> characters</small>
        </div>
        <div class="za-field">
          <label for="course">What's this about? <span class="za-opt">Optional</span></label>
          <div class="za-select">
            <select id="course" name="course">
              <option value="">Select a topic</option>
              <option value="Scholarship application">Scholarship application</option>
              <option value="Admission support">Admission support</option>
              <option value="Visa &amp; travel assistance">Visa &amp; travel assistance</option>
              <option value="Student portal / website">Student portal / website</option>
              <option value="Team support &amp; communication">Team support &amp; communication</option>
              <option value="Overall experience">Overall experience</option>
            </select>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
          </div>
        </div>
        <button type="submit" name="submit_testimonial" value="1" class="zs-btn zr-submit" data-loading-label="Submitting…">
          <i class="fa-solid fa-paper-plane lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
          Submit for review
        </button>
      </form>
    </div>

    <?php if (!empty($mine)): ?>
    <div class="zd-card reveal d2">
      <div class="zd-card__head"><h2>My submissions</h2><?php if ($myPending): ?><span class="zt-status zt-status--amber"><span class="zt-status__dot"></span><?= $myPending ?> in review</span><?php endif; ?></div>
      <ul class="zr-mine">
        <?php foreach ($mine as $t):
            $tone = ['approved' => 'green', 'pending' => 'amber', 'rejected' => 'red'][$t['status']] ?? 'amber';
            $lbl  = ['approved' => 'Published', 'pending' => 'In review', 'rejected' => 'Not published'][$t['status']] ?? ucfirst($t['status']);
        ?>
          <li>
            <p>“<?= e(mb_strimwidth($t['testimonial'], 0, 110, '…')) ?>”</p>
            <div class="zr-mine__meta">
              <?= ui_stars((int) $t['rating']) ?>
              <small><?= e(format_date($t['created_at'])) ?></small>
              <span class="zt-status zt-status--<?= $tone ?>"><?= e($lbl) ?></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </aside>
</div>

<script>
(function () {
  var ta = document.getElementById('testimonial'), out = document.querySelector('[data-zr-chars]');
  if (ta && out) { var f = function () { out.textContent = ta.value.length; }; ta.addEventListener('input', f); f(); }
})();
</script>

<?php zfms_shell_end(); ?>
