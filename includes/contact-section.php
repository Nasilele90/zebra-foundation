<?php /* Shared section: CONTACT. Edit here; html pages are rebuilt by tools/build-headers.php */ ?>
<!-- Contact -->
<section id="contact" class="zf-contact" aria-labelledby="zf-contact-title">
    <div class="container">
        <div class="zf-svc__head" data-aos="fade-up">
            <h2 id="zf-contact-title" class="zf-svc__heading">Contact</h2>
            <p class="zf-svc__sub">Have questions about our programs or scholarships? Write to us — a real counsellor reads every message, and guidance is always free.</p>
        </div>

        <div class="zf-contact__grid">
            <!-- Map -->
            <div class="zf-contact__map" data-aos="fade-up">
                <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d13500.201346876724!2d75.53931505!3d32.2298111!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2sin!4v1760783846063!5m2!1sen!2sin" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Zebra Foundation office location in Pathankot, Punjab"></iframe>
            </div>

            <div class="zf-contact__side">
                <!-- Info cards -->
                <div class="zf-contact__cards" data-aos="fade-up" data-aos-delay="100">
                    <div class="zf-contact__card">
                        <span class="zf-contact__icon" aria-hidden="true"><i class="fas fa-location-dot"></i></span>
                        <div>
                            <h3>Location</h3>
                            <p>145025 Pathankot, Punjab, India</p>
                        </div>
                    </div>
                    <div class="zf-contact__card">
                        <span class="zf-contact__icon" aria-hidden="true"><i class="far fa-envelope"></i></span>
                        <div>
                            <h3>Email</h3>
                            <p><a href="mailto:timothynasilele90@gmail.com">zebra@zebrafoundation.in</a></p>
                        </div>
                    </div>
                    <div class="zf-contact__card">
                        <span class="zf-contact__icon" aria-hidden="true"><i class="fas fa-phone"></i></span>
                        <div>
                            <h3>Call</h3>
                            <p><a href="tel:+918968531574">(+91) 8968-531574</a> · <a href="https://wa.me/918968531574" target="_blank" rel="noopener">WhatsApp</a></p>
                        </div>
                    </div>
                    <div class="zf-contact__card">
                        <span class="zf-contact__icon" aria-hidden="true"><i class="far fa-clock"></i></span>
                        <div>
                            <h3>Open Hours</h3>
                            <p>Mon–Fri: 9AM – 5PM · Sat: 10AM – 2PM</p>
                        </div>
                    </div>
                </div>

                <!-- Form card -->
                <div class="zf-contact__form" data-aos="fade-up" data-aos-delay="150">
                    <h3 class="zf-contact__form-title">Send us a message</h3>
                    <p class="zf-contact__form-text">Tell us a little about your goals and we'll point you to the right scholarship, course or service. We usually reply within one working day.</p>

                    <?php if (!empty($statusMsg)): ?>
                    <div class="form-message"><?php echo $statusMsg; ?></div>
                    <?php endif; ?>

                    <?php
                    // Anti-bot token checked by contact.php (needs session_start() before any output on the host page)
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        $_SESSION['cf_token'] = bin2hex(random_bytes(16));
                        $_SESSION['cf_time']  = time();
                    }
                    $zfCfToken = isset($_SESSION['cf_token']) ? $_SESSION['cf_token'] : '';
                    ?>
                    <form action="contact.php#contact" method="POST" id="contactForm" data-cf="<?= htmlspecialchars($zfCfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <!-- Honeypot: invisible to humans, spam bots auto-fill it -->
                        <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden" aria-hidden="true">
                            <label for="cf-website">Website</label>
                            <input type="text" id="cf-website" name="website" tabindex="-1" autocomplete="off">
                        </div>
                        <!-- Filled by JS on first human interaction -->
                        <input type="hidden" name="cf_js" value="">
                        <div class="zf-contact__row">
                            <div>
                                <label for="cf-name" class="zf-sr">Full name</label>
                                <input type="text" id="cf-name" name="name" placeholder="Your Name" autocomplete="name" required>
                            </div>
                            <div>
                                <label for="cf-email" class="zf-sr">Email address</label>
                                <input type="email" id="cf-email" name="email" placeholder="Your Email" autocomplete="email" required>
                            </div>
                        </div>

                        <label for="cf-interest" class="zf-sr">I'm interested in</label>
                        <select id="cf-interest" name="interest" required>
                            <option value="">I'm interested in…</option>
                            <option value="Scholarship Information">Scholarship Information</option>
                            <option value="Web Designing and Development">Web Designing and Development</option>
                            <option value="Travel Assistance">Travel Assistance</option>
                            <option value="Other Inquiry">Other Inquiry</option>
                        </select>

                        <label for="cf-message" class="zf-sr">Your message</label>
                        <textarea id="cf-message" name="message" rows="5" placeholder="Message" required></textarea>

                        <div class="zf-contact__actions">
                            <button type="submit" name="submit" class="zf-contact__submit">Send Message</button>
                            <div class="zf-contact__social" aria-label="Zebra Foundation on social media">
                                <a href="https://x.com/timothy9090?s=11" aria-label="X (Twitter)" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>
                                <a href="https://www.facebook.com/share/17EGPqSTu1/?mibextid=wwXIfr" aria-label="Facebook" target="_blank" rel="noopener"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                                <a href="https://www.instagram.com/zebrafoundation.in?igsh=cDZveTEzZ2Fuc2d6" aria-label="Instagram" target="_blank" rel="noopener"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                                <a href="https://www.linkedin.com/feed/?trk=guest_homepage-basic_nav-header-signin" aria-label="LinkedIn" target="_blank" rel="noopener"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    </form>
                    <script>
                    /* Anti-bot: copy the session token into the form only after a real human interaction */
                    (function () {
                      var form = document.getElementById('contactForm');
                      if (!form) return;
                      var events = ['pointermove', 'pointerdown', 'keydown', 'touchstart', 'focusin'];
                      function arm() {
                        form.querySelector('input[name="cf_js"]').value = form.getAttribute('data-cf');
                        events.forEach(function (ev) { document.removeEventListener(ev, arm); });
                      }
                      events.forEach(function (ev) { document.addEventListener(ev, arm, { passive: true }); });
                    })();
                    </script>
                </div>
            </div>
        </div>
    </div>
</section>
