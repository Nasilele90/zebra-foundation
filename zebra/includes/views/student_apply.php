<?php
/**
 * Scholarship application form view.
 * Expects from applications_sholarship.php: $student, $email, $name, $picked, $pickedDegreeValue, $mine.
 * Field names/ids are unchanged so the submit handler keeps working.
 */

zfms_head('Apply for a scholarship');
zfms_shell_start('student', 'apply', [
    'title' => 'Apply',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);

$steps = [
    1 => ['About you',        'fa-solid fa-user',           'Who you are and how we reach you'],
    2 => ['Where you live',   'fa-solid fa-location-dot',   'Your current home address'],
    3 => ['Your programme',   'fa-solid fa-graduation-cap', 'What and where you want to study'],
    4 => ['Documents',        'fa-solid fa-folder-open',    'Your PDF and personal statement'],
];
$secHead = function (int $n) use ($steps): string {
    [$t, $icon, $sub] = $steps[$n];
    return '<div class="za-sec__head"><span class="za-sec__num">' . $n . '</span>'
         . '<div><h2>' . e($t) . '</h2><p>' . e($sub) . '</p></div>'
         . '<span class="za-sec__state" aria-hidden="true"><i class="fa-solid fa-check"></i></span></div>';
};
?>
<?= ui_flashes() ?>

<!-- ================= Page header ================= -->
<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>Application</span>
    <h1>Scholarship application</h1>
    <p>Take your time. This is the profile the review team sees, and every section brings you one step closer to studying abroad.</p>
  </div>
  <div class="za-ring" id="za-ring" role="img" aria-label="Form 0 percent complete">
    <svg viewBox="0 0 44 44" aria-hidden="true"><circle class="t" cx="22" cy="22" r="18"/><circle class="b" cx="22" cy="22" r="18" pathLength="100"/></svg>
    <div><b data-za-pct>0%</b><span>complete</span></div>
  </div>
</section>

<?php if ($picked): ?>
  <div class="za-picked reveal in">
    <span class="za-picked__ico" aria-hidden="true"><i class="fa-solid fa-award"></i></span>
    <div class="za-picked__main">
      <small>You're applying for</small>
      <b><?= e(zf_sch_title($picked['title'])) ?></b>
      <span class="za-picked__chips">
        <span><i class="fa-solid fa-graduation-cap"></i> <?= e(zf_sch_level($picked['study_type'])) ?></span>
        <span><i class="fa-solid fa-location-dot"></i> <?= e(zf_sch_country($picked['country'])) ?></span>
        <span><i class="fa-regular fa-calendar"></i> Deadline <?= e(format_date($picked['deadline'])) ?></span>
      </span>
    </div>
    <a class="zd-btn zd-btn--line" href="student_scholarship.php?id=<?= (int) $picked['id'] ?>">Details</a>
    <a class="zd-btn zd-btn--line" href="student_scholarship.php">Change</a>
  </div>
<?php elseif (!$openList): ?>
  <div class="zd-card reveal in"><?= ui_empty('fa-solid fa-calendar-xmark', 'No scholarships are open right now', 'Applications are always made for a specific scholarship. New opportunities are published regularly, so check the Scholarships page soon.') ?>
    <div class="zt-empty__cta"><a class="zd-btn zd-btn--solid" href="student_scholarship.php"><i class="fa-solid fa-award"></i> Browse scholarships</a></div></div>
<?php endif; ?>

<div class="za-layout">
  <!-- ================= Form ================= -->
  <form method="POST" enctype="multipart/form-data" data-once id="app-form" class="za-form">
    <?= csrf_field() ?>
    <?php if ($picked): ?>
      <input type="hidden" name="scholarship_id" value="<?= (int) $picked['id'] ?>">
    <?php else: ?>
      <section class="za-sec reveal in">
        <div class="za-grid"><div class="za-field span-2">
          <label for="scholarship_id">Scholarship you are applying for <span class="req">*</span></label>
          <div class="za-select"><select id="scholarship_id" name="scholarship_id" required>
            <option value="" disabled selected>Choose an open scholarship</option>
            <?php foreach ($openList as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e(zf_sch_title($o['title'])) ?> · <?= e(zf_sch_country($o['country'])) ?> · <?= e(zf_sch_level($o['study_type'])) ?> · closes <?= e(format_date($o['deadline'])) ?></option><?php endforeach; ?>
          </select></div>
          <small>Every application is linked to one scholarship so the team can review it against the right requirements.</small>
        </div></div>
      </section>
    <?php endif; ?>

    <section class="za-sec reveal in" id="app-sec-1" data-za-sec="1">
      <?= $secHead(1) ?>
      <div class="za-grid">
        <div class="za-field">
          <label for="name">First name <span class="req">*</span></label>
          <input type="text" id="name" name="name" required autocomplete="given-name" value="<?= e($student['first_name']) ?>">
        </div>
        <div class="za-field">
          <label for="lname">Last name <span class="req">*</span></label>
          <input type="text" id="lname" name="lname" required autocomplete="family-name" value="<?= e($student['last_name']) ?>">
        </div>
        <div class="za-field">
          <label for="email">Email address</label>
          <div class="za-input-ico"><i class="fa-solid fa-lock" aria-hidden="true"></i><input type="email" id="email" value="<?= e($email) ?>" readonly></div>
          <small>Applications are linked to your account email.</small>
        </div>
        <div class="za-field">
          <label for="number">Phone number <span class="req">*</span></label>
          <input type="tel" id="number" name="number" required autocomplete="tel" placeholder="+260 …">
        </div>
        <div class="za-field">
          <label for="date">Date of birth <span class="req">*</span></label>
          <input type="date" id="date" name="date" required value="<?= e($student['dob']) ?>">
        </div>
        <div class="za-field">
          <span class="za-label">Gender <span class="req">*</span></span>
          <div class="za-seg" role="radiogroup" aria-label="Gender">
            <label><input type="radio" name="gender" value="m" checked><span>Male</span></label>
            <label><input type="radio" name="gender" value="f"><span>Female</span></label>
            <label><input type="radio" name="gender" value="o"><span>Prefer not to say</span></label>
          </div>
        </div>
      </div>
    </section>

    <section class="za-sec reveal" id="app-sec-2" data-za-sec="2">
      <?= $secHead(2) ?>
      <div class="za-grid">
        <div class="za-field span-2">
          <label for="address">Street address <span class="req">*</span></label>
          <input type="text" id="address" name="address" required autocomplete="address-line1" placeholder="House number and street">
        </div>
        <div class="za-field span-2">
          <label for="addresss">Street address line 2 <span class="za-opt">Optional</span></label>
          <input type="text" id="addresss" name="addresss" autocomplete="address-line2" placeholder="Apartment, suite, unit">
        </div>
        <div class="za-field">
          <label for="city">City <span class="req">*</span></label>
          <input type="text" id="city" name="city" required autocomplete="address-level2">
        </div>
        <div class="za-field">
          <label for="country">Country <span class="req">*</span></label>
          <input type="text" id="country" name="country" required autocomplete="country-name" value="<?= e($student['country']) ?>">
        </div>
        <div class="za-field">
          <label for="code">Postal code <span class="req">*</span></label>
          <input type="text" id="code" name="code" required autocomplete="postal-code">
        </div>
        <div class="za-field">
          <label for="religion">Religion <span class="req">*</span></label>
          <input type="text" id="religion" name="religion" required>
        </div>
      </div>
    </section>

    <section class="za-sec reveal" id="app-sec-3" data-za-sec="3">
      <?= $secHead(3) ?>
      <div class="za-grid">
        <div class="za-field">
          <label for="selection">Degree type <span class="req">*</span></label>
          <div class="za-select<?= $pickedDegreeValue ? ' is-matched' : '' ?>">
            <select id="selection" name="selection" required>
              <option value="" disabled<?= $pickedDegreeValue ? '' : ' selected' ?>>Select degree type</option>
              <option value="Short" <?= $pickedDegreeValue === 'Short' ? 'selected' : '' ?>>Short-term certification courses</option>
              <option value="Diploma" <?= $pickedDegreeValue === 'Diploma' ? 'selected' : '' ?>>Diploma</option>
              <option value="Bachelor" <?= $pickedDegreeValue === 'Bachelor' ? 'selected' : '' ?>>Bachelor's degree</option>
              <option value="Master" <?= $pickedDegreeValue === 'Master' ? 'selected' : '' ?>>Master's degree</option>
              <option value="PhD" <?= $pickedDegreeValue === 'PhD' ? 'selected' : '' ?>>PhD programme</option>
            </select>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
          </div>
          <?php if ($pickedDegreeValue): ?><small><i class="fa-solid fa-wand-magic-sparkles"></i> Matched to your scholarship. Change it if that's not right.</small><?php endif; ?>
        </div>
        <div class="za-field">
          <label for="admi">Admission type <span class="req">*</span></label>
          <div class="za-select">
            <select id="admi" name="admi" required>
              <option value="" disabled selected>Select admission type</option>
              <option value="New-Admission">New admission</option>
              <option value="transfer">Lateral-entry admission</option>
            </select>
            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
          </div>
        </div>
        <div class="za-field">
          <label for="Admisioncountry">Admission country <span class="req">*</span></label>
          <?php if ($picked): ?>
            <div class="za-input-ico"><i class="fa-solid fa-lock" aria-hidden="true"></i>
              <input type="text" id="Admisioncountry" name="Admisioncountry" required readonly value="<?= e($picked['country']) ?>"></div>
            <small>Locked to the scholarship's destination country.</small>
          <?php else: ?>
            <div class="za-select">
              <select id="Admisioncountry" name="Admisioncountry" required>
                <option value="" disabled selected>Select admission country</option>
                <option value="india">India</option>
                <option value="italy">Italy</option>
                <option value="poland">Poland</option>
                <option value="canada">Canada</option>
              </select>
              <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </div>
          <?php endif; ?>
        </div>
        <div class="za-field">
          <label for="coursename">Course name <span class="req">*</span></label>
          <input type="text" id="coursename" name="coursename" required placeholder="e.g. Computer Science">
        </div>
      </div>
    </section>

    <section class="za-sec reveal" id="app-sec-4" data-za-sec="4">
      <?= $secHead(4) ?>
      <div class="za-grid">
        <div class="za-field span-2">
          <span class="za-label">Supporting documents (single PDF) <span class="req">*</span></span>
          <label class="file-drop za-drop">
            <span class="za-drop__ico fd-ico" aria-hidden="true"><i class="fa-solid fa-cloud-arrow-up"></i></span>
            <input type="file" name="fileToUpload" accept=".pdf" required>
            <span class="za-drop__txt"><b>Click to upload</b> or drag your PDF here</span>
            <span class="za-drop__hint">Combine transcripts, certificates and passport into one PDF · max 8 MB</span>
            <span class="fd-name za-drop__name"></span>
          </label>
        </div>
        <div class="za-field span-2">
          <label for="subject">Personal statement <span class="req">*</span></label>
          <textarea id="subject" name="subject" required rows="7"
            placeholder="Tell us about yourself, your academic goals, and why this scholarship matters to you…"></textarea>
          <small class="za-count"><span data-za-words>0</span> words · aim for 250 to 500</small>
        </div>
      </div>
    </section>

    <div class="za-submit">
      <div class="za-submit__txt">
        <b data-za-ready>Fill in the required fields</b>
        <span><span data-za-done>0</span> of <span data-za-total>0</span> required fields complete</span>
      </div>
      <button type="submit" name="submit" value="1" class="zs-btn za-submit__btn" data-loading-label="Submitting…">
        <i class="fa-solid fa-paper-plane lbl-ico"></i>
        <i class="fa-solid fa-circle-notch spin"></i>
        Submit application
      </button>
    </div>
  </form>

  <!-- ================= Side column ================= -->
  <aside class="za-side">
    <div class="zd-card za-steps reveal in">
      <h2>Your progress</h2>
      <ol>
        <?php foreach ($steps as $n => [$t, $icon]): ?>
          <li data-za-step="<?= $n ?>">
            <a href="#app-sec-<?= $n ?>">
              <span class="za-steps__dot"><i class="<?= e($icon) ?>"></i><i class="fa-solid fa-check"></i></span>
              <span class="za-steps__txt"><b><?= e($t) ?></b><small data-za-step-note>Not started</small></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>

    <div class="zd-card za-tips reveal d1">
      <h2><i class="fa-solid fa-lightbulb"></i> Tips for a strong application</h2>
      <ul>
        <li>Write your statement in your own words. Reviewers value honesty over polish.</li>
        <li>Scan documents clearly and merge them into one PDF before uploading.</li>
        <li>Double-check your phone number. The team may call you for an interview.</li>
      </ul>
      <p class="za-tips__note"><i class="fa-regular fa-clock"></i> Most applications are reviewed within two weeks. We'll message you here in the portal.</p>
    </div>

    <div class="zd-card reveal d2">
      <div class="zd-card__head"><h2>My applications</h2><a class="zd-link" href="student_application_status.php">Track <i class="fa-solid fa-arrow-right"></i></a></div>
      <?php if (!$mine): ?>
        <?= ui_empty('fa-solid fa-file-signature', 'Nothing submitted yet', 'Your submitted applications will appear here.') ?>
      <?php else: ?>
        <ul class="zd-list">
          <?php foreach (array_slice($mine, 0, 5) as $a): ?>
            <li>
              <a href="generate_pdf.php?id=<?= (int) $a['id'] ?>" target="_blank" rel="noopener">
                <span class="za-doc" aria-hidden="true"><i class="fa-regular fa-file-pdf"></i></span>
                <span class="zd-list__main">
                  <b><?= e(!empty($a['scholarship_title']) ? zf_sch_title($a['scholarship_title']) : ($a['course_name'] ?: 'Application')) ?></b>
                  <small><?= e(!empty($a['scholarship_title']) ? ($a['course_name'] ?: (string) $a['degree_type']) : (string) $a['degree_type']) ?> · <?= e(ucfirst((string) $a['admission_country'])) ?> · <?= e(format_date($a['submitted_at'])) ?><?= !empty($a['status']) ? ' · ' . e($a['status']) : '' ?></small>
                </span>
                <i class="fa-solid fa-arrow-up-right-from-square za-ext" aria-hidden="true"></i>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </aside>
</div>

<script>
(function () {
  var form = document.getElementById('app-form');
  if (!form) return;
  var req = [].slice.call(form.querySelectorAll('[required]'));
  var filled = function (f) {
    if (f.type === 'file') return f.files && f.files.length > 0;
    return String(f.value || '').trim() !== '';
  };
  var ring = document.getElementById('za-ring');
  var bar  = ring ? ring.querySelector('circle.b') : null;
  var pctEl = document.querySelector('[data-za-pct]');
  var doneEl = document.querySelector('[data-za-done]');
  var totalEl = document.querySelector('[data-za-total]');
  var readyEl = document.querySelector('[data-za-ready]');
  var words = document.querySelector('[data-za-words]');
  var stmt = document.getElementById('subject');

  var compute = function () {
    var done = req.filter(filled).length, pct = Math.round(done / req.length * 100);
    if (bar) bar.style.strokeDasharray = pct + ' 100';
    if (pctEl) pctEl.textContent = pct + '%';
    if (ring) ring.setAttribute('aria-label', 'Form ' + pct + ' percent complete');
    if (doneEl) doneEl.textContent = done;
    if (totalEl) totalEl.textContent = req.length;
    if (readyEl) readyEl.textContent = done === req.length ? 'Ready to submit' : 'Fill in the required fields';
    form.classList.toggle('is-ready', done === req.length);

    form.querySelectorAll('[data-za-sec]').forEach(function (sec) {
      var n = sec.getAttribute('data-za-sec');
      var f = [].slice.call(sec.querySelectorAll('[required]'));
      var d = f.filter(filled).length;
      var state = d === f.length ? 'done' : (d > 0 ? 'part' : 'none');
      sec.setAttribute('data-state', state);
      var li = document.querySelector('[data-za-step="' + n + '"]');
      if (li) {
        li.setAttribute('data-state', state);
        var note = li.querySelector('[data-za-step-note]');
        if (note) note.textContent = state === 'done' ? 'Complete' : (state === 'part' ? d + ' of ' + f.length + ' done' : 'Not started');
      }
    });
    if (words && stmt) {
      var w = stmt.value.trim() ? stmt.value.trim().split(/\s+/).length : 0;
      words.textContent = w;
    }
  };
  form.addEventListener('input', compute);
  form.addEventListener('change', compute);
  compute();

  /* Highlight the section on screen in the side tracker */
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var n = en.target.getAttribute('data-za-sec');
        document.querySelectorAll('[data-za-step]').forEach(function (li) {
          li.classList.toggle('is-current', li.getAttribute('data-za-step') === n);
        });
      });
    }, { rootMargin: '-40% 0px -50% 0px' });
    form.querySelectorAll('[data-za-sec]').forEach(function (s) { io.observe(s); });
  }
})();
</script>

<?php zfms_shell_end(); ?>
