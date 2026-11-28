<?php /* Shared section: FOOTER. Edit here; html pages are rebuilt by tools/build-headers.php */ ?>
    <!-- Floating Action Buttons -->
    <a href="#top" class="float-btn" aria-label="Back to top">
        <i class="fas fa-arrow-up"></i>
    </a>
    <a href="https://wa.me/918968531574" class="whatsapp-btn" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>

   <!-- CTA Footer -->
    <footer class="zf-footer" aria-labelledby="zf-cta-title">
        <div class="zf-footer__bg" aria-hidden="true"><div class="zf-footer__photo"></div></div>

        <div class="zf-footer__wrap">

            <!-- Call to action -->
            <div class="zf-cta" data-aos="fade-up">
                <h2 id="zf-cta-title" class="zf-cta__title">Let&rsquo;s build it <span>together</span></h2>
                <p class="zf-cta__text">Tell us about your study goals and we&rsquo;ll help you win a scholarship, secure your admission and build a career abroad.</p>
                <div class="zf-cta__actions">
                    <a href="<?= (isset($zfActive) && in_array($zfActive, ['index.php', 'contact.php'], true)) ? '#contact' : 'contact.php' ?>" class="zf-btn zf-btn--accent">Get in touch <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    <a href="scholarships.php" class="zf-btn zf-btn--ghost">Explore scholarships</a>
                </div>
                <ul class="zf-cta__stats" aria-label="Zebra Foundation in numbers">
                    <li><strong>500+</strong><span>Scholarships awarded</span></li>
                    <li><strong>1,200+</strong><span>Students helped</span></li>
                    <li><strong>5</strong><span>Years of service</span></li>
                </ul>
            </div>

            <!-- Footer panel -->
            <div class="zf-panel">
                <div class="zf-panel__brand">
                    <a href="index.php" class="zf-panel__logo" aria-label="Zebra Foundation home">
                        <img src="assets/img/logo-green.png" alt="" width="44" height="44">
                        <span>Zebra Foundation</span>
                    </a>
                    <p>Empowering students through scholarships, admissions guidance, visa support and professional training.</p>
                    <ul class="zf-panel__contact">
                        <li><span class="zf-panel__contact-icon" aria-hidden="true"><i class="fas fa-location-dot"></i></span><a href="https://maps.google.com/?q=Pathankot+145025+India" target="_blank" rel="noopener">Pathankot 145025, India</a></li>
                        <li><span class="zf-panel__contact-icon" aria-hidden="true"><i class="fas fa-phone"></i></span><a href="tel:+918968531574">+91 89685 31574</a></li>
                        <li><span class="zf-panel__contact-icon" aria-hidden="true"><i class="fas fa-envelope"></i></span><a href="mailto:timothynasilele90@gmail.com">zebra@zebrafoundation.in</a></li>
                    </ul>
                    <div class="zf-social">
                        <a href="https://www.facebook.com/share/17EGPqSTu1/?mibextid=wwXIfr" aria-label="Facebook" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/zebrafoundation.in?igsh=cDZveTEzZ2Fuc2d6" aria-label="Instagram" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                        <a href="https://x.com/timothy9090?s=11" aria-label="X (Twitter)" target="_blank" rel="noopener"><svg class="zf-icon-x" viewBox="0 0 24 24" width="15" height="15" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>
                        <a href="https://www.linkedin.com/feed/?trk=guest_homepage-basic_nav-header-signin" aria-label="LinkedIn" target="_blank" rel="noopener"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>

                <nav class="zf-panel__col" aria-label="Explore">
                    <h3 class="zf-panel__heading">Explore</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about.html">About us</a></li>
                        <li><a href="services.html">Services</a></li>
                        <li><a href="scholarships.php">Scholarships</a></li>
                        <li><a href="https://portfolio.zebrafoundation.in/">Web info</a></li>
                    </ul>
                </nav>

                <nav class="zf-panel__col" aria-label="Support">
                    <h3 class="zf-panel__heading">Support</h3>
                    <ul>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="PrivacyPolicy.html">Privacy policy</a></li>
                        <li><a href="Terms_Service.html">Terms of service</a></li>
                        <li><a href="PrivacyPolicy.html#cookies-tracking" data-cookie-settings>Cookie settings</a></li>
                    </ul>
                </nav>

                <div class="zf-panel__news">
                    <h3 class="zf-panel__heading">Stay updated</h3>
                    <p>New scholarships and deadlines, straight to your inbox. No spam.</p>
                    <form class="newsletter-form">
                        <input type="email" name="email" placeholder="you@example.com" aria-label="Email address" required>
                        <button type="submit">Subscribe<i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    </form>
                </div>
            </div>

            <!-- Bottom bar -->
            <div class="zf-bottom">
                <p>&copy; <?= date('Y') ?> <a href="https://www.zebrafoundation.in/">Zebra Foundation</a>. All rights reserved.</p>
                <p class="zf-bottom__note">Scholarships · Admissions · Visa support </p>
            </div>
        </div>
    </footer>
