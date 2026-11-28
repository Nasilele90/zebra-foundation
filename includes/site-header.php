<?php
/**
 * Shared site header (top bar + main header).
 * Single source of truth for every public page.
 *
 * PHP pages:  <?php include __DIR__ . '/includes/site-header.php'; ?>
 *             (the current page is detected automatically; override with $zfActive = 'about.html';)
 * HTML pages: generated from this file by tools/build-headers.php — re-run it after editing.
 *
 * Requires: zf-header.css + Mulish font in <head>, zf-header.js before </body>.
 */
$zfActive = isset($zfActive) ? $zfActive : basename(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : 'index.php');

$zfNav = [
    'index.php'         => 'Home',
    'about.html'        => 'About Us',
    'services.html'     => 'Services',
    'scholarships.php'  => 'Scholarships',
    'testimonials.html' => 'Testimonials',
    'contact.php'       => 'Contact',
];
?>
    <!-- Top bar -->
    <div class="zf-topbar">
        <div class="zf-wrap zf-topbar__inner">
            <ul class="zf-topbar__info">
                <li><a href="contact.php" aria-label="Have a question? Contact us"><i class="far fa-circle-question" aria-hidden="true"></i><span class="zf-topbar__label">Have a question?</span></a></li>
                <li><a href="tel:+918968531574" aria-label="Call +91 89685 31574"><i class="fas fa-phone" aria-hidden="true"></i><span class="zf-topbar__label">+91 89685 31574</span></a></li>
                <li><a href="mailto:timothynasilele90@gmail.com" aria-label="Email timothynasilele90@gmail.com"><i class="far fa-envelope" aria-hidden="true"></i><span class="zf-topbar__label">zebra@zebrafoundation.in</span></a></li>
            </ul>
            <div class="zf-topbar__actions">
                <a href="zebra/User.php" class="zf-topbar__login"><i class="fas fa-lock" aria-hidden="true"></i><span>Log In</span></a>
                <a href="scholarships.php" class="zf-topbar__cta"><i class="fas fa-graduation-cap" aria-hidden="true"></i>Apply now</a>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="zf-hdr" id="zfHeader">
        <div class="zf-hdr__zone">
            <div class="zf-hdr__main">
                <div class="zf-wrap zf-hdr__inner">
                    <a href="index.php" class="zf-hdr__logo" aria-label="Zebra Foundation home">
                        <img src="assets/img/logo-green.png" alt="Zebra Foundation" width="436" height="278">
                    </a>

                    <nav class="zf-hdr__nav" aria-label="Main">
                        <ul class="zf-hdr__menu" id="zfMenu">
<?php foreach ($zfNav as $zfHref => $zfLabel): ?>
                            <li><a href="<?= $zfHref ?>"<?= $zfHref === $zfActive ? ' aria-current="page"' : '' ?>><?= $zfLabel ?></a></li>
<?php endforeach; ?>
                        </ul>
                    </nav>

                    <div class="zf-hdr__social">
                        <a href="https://www.facebook.com/share/17EGPqSTu1/?mibextid=wwXIfr" aria-label="Facebook" target="_blank" rel="noopener"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                        <a href="https://x.com/timothy9090?s=11" aria-label="X (Twitter)" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg></a>
                        <a href="https://www.linkedin.com/feed/?trk=guest_homepage-basic_nav-header-signin" aria-label="LinkedIn" target="_blank" rel="noopener"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>
                        <a href="https://www.instagram.com/zebrafoundation.in?igsh=cDZveTEzZ2Fuc2d6" aria-label="Instagram" target="_blank" rel="noopener"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                    </div>

                    <button type="button" class="zf-hdr__toggle" aria-expanded="false" aria-controls="zfMenu" aria-label="Open menu">
                        <span class="zf-hdr__toggle-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                    </button>
                </div>
            </div>
        </div>
    </header>
