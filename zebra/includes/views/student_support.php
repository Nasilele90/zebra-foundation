<?php
/**
 * Support (contact) view.
 * Expects from contact.php: $student, $name.
 * Form names (name, email, tel, subject, message) are unchanged.
 */

zfms_head('Support');
zfms_shell_start('student', 'contact', [
    'title' => 'Support',
    'who'   => $name,
    'sub'   => $student['email'],
    'photo' => $student['photo'],
]);
?>
<?= ui_flashes() ?>

<section class="zs-head reveal in">
  <div class="zs-head__copy">
    <span class="zd-chip"><span class="zd-chip__dot" aria-hidden="true"></span>We're here for you</span>
    <h1>Contact the Zebra Foundation</h1>
    <p>Questions about scholarships, admissions or travel? Send us a message and a real person replies.</p>
  </div>
  <div class="zc-sla">
    <span class="zc-sla__ico" aria-hidden="true"><i class="fa-regular fa-clock"></i></span>
    <div><b>Usually within 1 working day</b><small>Average reply time</small></div>
  </div>
</section>

<div class="zc-layout">
  <!-- Form -->
  <form method="POST" data-once class="zd-card zc-form reveal in">
    <?= csrf_field() ?>
    <div class="za-sec__head">
      <span class="za-sec__num"><i class="fa-solid fa-paper-plane"></i></span>
      <div><h2>Send a message</h2><p>We'll reply by email and here in your portal inbox.</p></div>
    </div>
    <div class="za-grid">
      <div class="za-field">
        <label for="name">Full name <span class="req">*</span></label>
        <input type="text" id="name" name="name" required autocomplete="name" value="<?= e($name) ?>">
      </div>
      <div class="za-field">
        <label for="email">Email address <span class="req">*</span></label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($student['email']) ?>">
      </div>
      <div class="za-field">
        <label for="tel">Phone number <span class="req">*</span></label>
        <input type="tel" id="tel" name="tel" required autocomplete="tel" placeholder="+260 …">
      </div>
      <div class="za-field">
        <label for="subject">Subject <span class="req">*</span></label>
        <input type="text" id="subject" name="subject" required placeholder="What is this about?" list="zc-topics">
        <datalist id="zc-topics">
          <option value="Scholarship question"><option value="My application"><option value="Visa help">
          <option value="Payments"><option value="Certificates"><option value="Portal problem">
        </datalist>
      </div>
      <div class="za-field span-2">
        <label for="message">Message <span class="req">*</span></label>
        <textarea id="message" name="message" required rows="7" placeholder="Tell us how we can help. Include your application reference if you have one…"></textarea>
      </div>
    </div>
    <div class="zc-form__foot">
      <small><i class="fa-solid fa-lock"></i> Your details are only used to answer this message.</small>
      <button type="submit" class="zs-btn" data-loading-label="Sending…">
        <i class="fa-solid fa-paper-plane lbl-ico"></i><i class="fa-solid fa-circle-notch spin"></i>
        Send message
      </button>
    </div>
  </form>

  <!-- Side -->
  <aside class="zc-side">
    <div class="zd-card reveal d1">
      <div class="zd-card__head"><h2>Other ways to reach us</h2></div>
      <div class="zc-ways">
        <a class="zc-way" href="mailto:timothynasilele90@gmail.com">
          <span class="zc-way__ico"><i class="fa-solid fa-envelope"></i></span>
          <span><b>Email</b><small>timothynasilele90@gmail.com</small></span>
          <i class="fa-solid fa-arrow-right zc-way__go" aria-hidden="true"></i>
        </a>
        <a class="zc-way" href="tel:+260971496815">
          <span class="zc-way__ico"><i class="fa-solid fa-phone"></i></span>
          <span><b>Phone · Zambia</b><small>+260 971 496 815</small></span>
          <i class="fa-solid fa-arrow-right zc-way__go" aria-hidden="true"></i>
        </a>
        <a class="zc-way" href="tel:+918968531574">
          <span class="zc-way__ico"><i class="fa-solid fa-phone"></i></span>
          <span><b>Phone · India</b><small>+91 89685 31574</small></span>
          <i class="fa-solid fa-arrow-right zc-way__go" aria-hidden="true"></i>
        </a>
        <a class="zc-way zc-way--wa" href="https://chat.whatsapp.com/ClHctSUEKCiLlNJVFQF9Ka" target="_blank" rel="noopener">
          <span class="zc-way__ico"><i class="fa-brands fa-whatsapp"></i></span>
          <span><b>WhatsApp community</b><small>Join our student group</small></span>
          <i class="fa-solid fa-arrow-up-right-from-square zc-way__go" aria-hidden="true"></i>
        </a>
        <div class="zc-way is-static">
          <span class="zc-way__ico"><i class="fa-solid fa-location-dot"></i></span>
          <span><b>Head office</b><small>Lusaka, Zambia · founded 2021</small></span>
        </div>
      </div>
    </div>

    <div class="zd-card reveal d2">
      <div class="zd-card__head"><h2>Common questions</h2></div>
      <div class="zc-faq">
        <details class="zs-elig">
          <summary><i class="fa-regular fa-circle-question"></i> How long does an application review take? <i class="fa-solid fa-chevron-down zs-elig__caret"></i></summary>
          <div class="zs-elig__body">Most applications are reviewed within two weeks of submission.</div>
        </details>
        <details class="zs-elig">
          <summary><i class="fa-regular fa-circle-question"></i> Can I edit an application after submitting? <i class="fa-solid fa-chevron-down zs-elig__caret"></i></summary>
          <div class="zs-elig__body">Not directly. Message the team here and they will update it for you.</div>
        </details>
        <details class="zs-elig">
          <summary><i class="fa-regular fa-circle-question"></i> Do you help with visas and flights? <i class="fa-solid fa-chevron-down zs-elig__caret"></i></summary>
          <div class="zs-elig__body">Yes. Admission, visa support and flight booking are all handled in one place.</div>
        </details>
      </div>
    </div>
  </aside>
</div>

<?php zfms_shell_end(); ?>
