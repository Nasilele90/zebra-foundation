<?php
require_once __DIR__ . '/connect.php';   // config + hardened session settings
session_start();   // needed for the contact form's anti-bot token

/* ===== Contact form (shared, hardened handler) ===== */
$zfContactTable = 'contact_messages';
require __DIR__ . '/includes/contact-handler.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Essential Meta Tags -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zebra Foundation | Scholarships &amp; Study Abroad Support</title>
  <meta name="description" content="Zebra Foundation helps students win scholarships and study in India, China, Russia and Canada, with admissions, visa, travel and accommodation support.">
  <link rel="canonical" href="https://www.zebrafoundation.in/">
  <meta name="theme-color" content="#000000">

  <!-- Open Graph / Social Sharing -->
  <meta property="og:title" content="Zebra Foundation | Scholarships &amp; Study Abroad Support">
  <meta property="og:description" content="Zebra Foundation helps students win scholarships and study in India, China, Russia and Canada, with admissions, visa, travel and accommodation support.">
  <meta property="og:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">
  <meta property="og:image:alt" content="Zebra Foundation graduates celebrating">
  <meta property="og:url" content="https://www.zebrafoundation.in/">
  <meta property="og:type" content="website">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Zebra Foundation | Scholarships &amp; Study Abroad Support">
  <meta name="twitter:description" content="Zebra Foundation helps students win scholarships and study in India, China, Russia and Canada, with admissions, visa, travel and accommodation support.">
  <meta name="twitter:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">

  <!-- Preconnect for Performance -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Google Fonts: Plus Jakarta Sans + Raleway -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Raleway:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <!-- Animate.css -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

  <!-- AOS (Animate On Scroll) -->
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="g.css">
  <!-- Premium Design System (must load last) -->
  <link rel="stylesheet" href="premium.css?v=20261104e">
  <!-- Favicons -->
  <link href="assets/img/favicon.png" rel="icon">
  <link href="assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <style>
    /* Login Button Styles */
.login-btn {
  /*   background: linear-gradient(135deg, #51BE78, #3FA865); */
    background-color: transparent;
    color: #51BE78;
    border: 1px solid #51BE78;
    padding: 8px 18px;          /* slightly larger padding */
    border-radius: 20px;
    font-weight: 600;
    font-size: 1rem;            /* standard readable size */
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;                   /* a bit more spacing between icon/text */
    /* box-shadow: 0 3px 6px rgba(63, 168, 101, 0.3); */
    margin-top: 1rem;           /* consistent with nav links */
    height: auto;
    line-height: 1.2;
}

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(63, 168, 101, 0.4);
            background: linear-gradient(135deg, #3FA865, #2E8B50);
            color:white;
        }

        /* Tech Stack */
        .tech-stack {
            margin-top: 100px;
            text-align: center;
        }

        .tech-stack h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 40px;
        }

        .tech-icons {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 40px;
        }

        .tech-icon {
            display: flex;
            flex-direction: column;
            align-items: center;
            transition: var(--transition);
        }

        .tech-icon:hover {
            transform: translateY(-5px);
        }

        .tech-icon i {
            font-size: 3rem;
            color: #51BE78;
            margin-bottom: 12px;
        }

        .tech-icon span {
            color: var(--text-medium);
            font-weight: 500;
        }  

.form-message {
    margin: 15px 0;
    padding: 12px;
    border-radius: 5px;
    font-weight: 500;
    background: #e6fffa;
    color: #065f46;
    border: 1px solid #34d399;
}
  </style>

  <!-- Premium Design System (must load last) -->
  <link rel="stylesheet" href="premium.css?v=20261104e">
  <!-- Reviews wall + CTA footer -->
  <link rel="stylesheet" href="zf-sections.css?v=20261105f">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Raleway:wght@300;400;500&display=swap">
  <!-- Header (Academics-style) -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mulish:wght@300;400;600;700&display=swap">
  <link rel="stylesheet" href="zf-header.css?v=20261104undo">
</head>
<body>
    <div id="page-preloader">
        <div class="spinner"></div>
    </div>

    <!-- Scroll Progress Bar -->
    <div class="progress-container">
        <div class="progress-bar" id="progressBar"></div>
    </div>

    <!-- ZF-HEADER:START -->
    <?php include __DIR__ . '/includes/site-header.php'; ?>
    <!-- ZF-HEADER:END -->


    <!-- Hero Section -->
<section id="home" class="hero">

  <div class="hero-slider">

    <div class="hero-slide hero-slide-1 active">
      <div class="hero_container">
        <div class="hero-content">
          <span class="hero-eyebrow" data-aos="fade-right" data-aos-delay="100">Empowering Futures</span>
          <h1 data-aos="fade-down" data-aos-delay="200">Empowering Through Education</h1>
          <p data-aos="fade-right" data-aos-delay="400">
            We provide scholarships, design training, and travel assistance, helping students pursue education, develop skills, and achieve career goals confidently.
          </p>
          <div class="hero-btns" data-aos="fade-up" data-aos-delay="600">
            <a href="scholarships.php" class="btn timo">Apply Now <i class="fas fa-arrow-right"></i></a>
            <a href="services.html" class="btn btn-outline">Our Services <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>

    <div class="hero-slide hero-slide-2">
      <div class="hero_container">
        <div class="hero-content">
          <span class="hero-eyebrow" data-aos="fade-right" data-aos-delay="100">Study With Support</span>
          <h1 data-aos="fade-down" data-aos-delay="200">Scholarships for Education</h1>
          <p data-aos="fade-right" data-aos-delay="400">
            Financial support for students pursuing higher studies and skill development, empowering academic success and future career growth.
          </p>
          <div class="hero-btns" data-aos="fade-up" data-aos-delay="600">
            <a href="scholarships.php" class="btn timo">Scholarship Info <i class="fas fa-arrow-right"></i></a>
            <a href="https://portfolio.zebrafoundation.in" class="btn btn-outline">View Projects  <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>

    <div class="hero-slide hero-slide-3">
      <div class="hero_container">
        <div class="hero-content">
          <span class="hero-eyebrow" data-aos="fade-right" data-aos-delay="100">Digital Craftsmanship</span>
          <h1 data-aos="fade-down" data-aos-delay="200">Web Development</h1>
          <p data-aos="fade-right" data-aos-delay="400">
            We deliver professional web design and development, creating modern, responsive, user-friendly websites tailored to your brand, goals, and audience.
          </p>
          <div class="hero-btns" data-aos="fade-up" data-aos-delay="600">
            <a href="https://portfolio.zebrafoundation.in" class="btn timo">View Projects <i class="fas fa-arrow-right"></i></a>
            <a href="testimonials.html" class="btn btn-outline">Success Stories <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>

    <div class="hero-slide hero-slide-4">
      <div class="hero_container">
        <div class="hero-content">
          <span class="hero-eyebrow" data-aos="fade-right" data-aos-delay="100">Travel With Confidence</span>
          <h1 data-aos="fade-down" data-aos-delay="200">Flight Booking Services</h1>
          <p data-aos="fade-up" data-aos-delay="400">
            Reliable flight booking with affordable fares, flexible options, and smooth travel planning for a convenient, comfortable, and stress-free journey.
          </p>
          <div class="hero-btns" data-aos="fade-up" data-aos-delay="600">
            <a href="contact.php" class="btn timo">Get Assistance <i class="fas fa-arrow-right"></i></a>
            <a href="about.html" class="btn btn-outline">Learn More <i class="fas fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Dots -->
  <div class="slider-dots">
    <button class="slider-dot active" data-slide="0"></button>
    <button class="slider-dot" data-slide="1"></button>
    <button class="slider-dot" data-slide="2"></button>
    <button class="slider-dot" data-slide="3"></button>
  </div>

  <!-- Arrows -->
  <div class="slider-arrows">
    <button class="arrow prev" aria-label="Previous slide"><i class="fas fa-chevron-left"></i></button>
    <button class="arrow next" aria-label="Next slide"><i class="fas fa-chevron-right"></i></button>
  </div>

</section>

<!-- Servass Start -->
<section id="servass" class="servass" data-aos="fade-up" data-aos-duration="1000">
    <div class="container">
        <div class="servass-counter">
            <div class="single-servass-box" data-aos="fade-up" data-aos-delay="100">
                <div class="servass-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="servass-content">
                    <h2><a href="scholarships.php">Scholarships</a></h2>
                    <p>Helping students access quality education through scholarship opportunities.</p>
                </div>
            </div>

            <div class="single-servass-box" data-aos="fade-up" data-aos-delay="200">
                <div class="servass-icon"><i class="fas fa-laptop-code"></i></div>
                <div class="servass-content">
                    <h2><a href="services.html">Design Training</a></h2>
                    <p>Industry-focused training to develop practical skills for your career.</p>
                </div>
            </div>

            <div class="single-servass-box" data-aos="fade-up" data-aos-delay="300">
                <div class="servass-icon"><i class="fas fa-plane-departure"></i></div>
                <div class="servass-content">
                    <h2><a href="services.html">Travel Assistance</a></h2>
                    <p>Complete guidance for visa, flight bookings and travel support.</p>
                </div>
            </div>

            <div class="single-servass-box" data-aos="fade-up" data-aos-delay="400">
                <div class="servass-icon"><i class="fas fa-bullseye"></i></div>
                <div class="servass-content">
                    <h2><a href="about.html">Career Growth</a></h2>
                    <p>Empowering students to achieve their dreams and build a bright future.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Us -->
<!-- ZF-ABOUT:START -->
<?php include __DIR__ . '/includes/about-section.php'; ?>
<!-- ZF-ABOUT:END -->

<!-- ZF-SERVICES:START -->
<?php include __DIR__ . '/includes/services-section.php'; ?>
<!-- ZF-SERVICES:END -->

<!-- Social Proof -->
<!-- ZF-STATS:START -->
<?php include __DIR__ . '/includes/stats-section.php'; ?>
<!-- ZF-STATS:END -->

<!-- ZF-DESTINATIONS:START -->
<?php include __DIR__ . '/includes/destinations-section.php'; ?>
<!-- ZF-DESTINATIONS:END -->

<!-- Website Services Section -->
<section id="website-services" class="zf-web" aria-labelledby="services-heading">
    <div class="container">
        <div class="zf-svc__head" data-aos="fade-up">
            <h2 id="services-heading" class="zf-svc__heading">Website Services</h2>
            <p class="zf-svc__sub">At Zebra Foundation, we provide complete website solutions to help your business grow online. Our expert team delivers cutting-edge website services tailored to your unique needs.</p>
        </div>

        <div class="zf-web__grid">
                <article class="zf-web__card" data-aos="fade-up">
                    <div class="zf-web__top">
                        <span class="zf-web__icon" aria-hidden="true"><i class="fas fa-palette"></i></span>
                        <span class="zf-web__num" aria-hidden="true">01</span>
                    </div>
                    <h3 class="zf-web__title">Website Design</h3>
                    <p class="zf-web__sum">Custom, mobile-first websites that look professional and reflect your brand.</p>
                    <ul class="zf-web__list">
                        <li><i class="fas fa-check" aria-hidden="true"></i>Modern and responsive layouts</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>User-friendly navigation</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Custom branding integration</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Mobile-first approach</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>SEO-ready designs</li>
                    </ul>
                    <a href="https://portfolio.zebrafoundation.in/" class="zf-web__cta" target="_blank" rel="noopener">Get started <i class="fas fa-arrow-right" aria-hidden="true"></i><span class="zf-sr"> with Website Design (opens in a new tab)</span></a>
                </article>
                <article class="zf-web__card zf-web__card--featured" data-aos="fade-up">
                    <span class="zf-web__badge">Most popular</span>
                    <div class="zf-web__top">
                        <span class="zf-web__icon" aria-hidden="true"><i class="fas fa-cloud"></i></span>
                        <span class="zf-web__num" aria-hidden="true">02</span>
                    </div>
                    <h3 class="zf-web__title">Website Hosting</h3>
                    <p class="zf-web__sum">Reliable, secure hosting that keeps your website fast and online around the clock.</p>
                    <ul class="zf-web__list">
                        <li><i class="fas fa-check" aria-hidden="true"></i>Fast and secure hosting</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>99.9% uptime guarantee</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Free SSL certificates</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Daily backups</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>24/7 technical support</li>
                    </ul>
                    <a href="https://portfolio.zebrafoundation.in/" class="zf-web__cta" target="_blank" rel="noopener">Get started <i class="fas fa-arrow-right" aria-hidden="true"></i><span class="zf-sr"> with Website Hosting (opens in a new tab)</span></a>
                </article>
                <article class="zf-web__card" data-aos="fade-up">
                    <div class="zf-web__top">
                        <span class="zf-web__icon" aria-hidden="true"><i class="fas fa-screwdriver-wrench"></i></span>
                        <span class="zf-web__num" aria-hidden="true">03</span>
                    </div>
                    <h3 class="zf-web__title">Website Maintenance</h3>
                    <p class="zf-web__sum">Ongoing care so your website stays secure, up to date and running smoothly.</p>
                    <ul class="zf-web__list">
                        <li><i class="fas fa-check" aria-hidden="true"></i>Regular security updates</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Content and plugin updates</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Performance optimization</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Bug fixing and troubleshooting</li>
                        <li><i class="fas fa-check" aria-hidden="true"></i>Ongoing technical support</li>
                    </ul>
                    <a href="https://portfolio.zebrafoundation.in/" class="zf-web__cta" target="_blank" rel="noopener">Get started <i class="fas fa-arrow-right" aria-hidden="true"></i><span class="zf-sr"> with Website Maintenance (opens in a new tab)</span></a>
                </article>
        </div>

        <div class="zf-web__tech" data-aos="fade-up">
            <div class="zf-web__tech-text">
                <h3>Built with modern technology</h3>
                <p>Proven frameworks and languages for fast, secure and scalable websites.</p>
            </div>
            <ul class="zf-web__chips" aria-label="Technologies we use">
                <li><i class="fab fa-react" aria-hidden="true"></i>React</li>
                <li><i class="fab fa-vuejs" aria-hidden="true"></i>Vue.js</li>
                <li><i class="fab fa-angular" aria-hidden="true"></i>Angular</li>
                <li><i class="fab fa-node-js" aria-hidden="true"></i>Node.js</li>
                <li><i class="fab fa-python" aria-hidden="true"></i>Python</li>
                <li><i class="fab fa-php" aria-hidden="true"></i>PHP</li>
            </ul>
        </div>
    </div>
</section>

<!-- ZF-REVIEWS:START -->
<?php include __DIR__ . '/includes/reviews-section.php'; ?>
<!-- ZF-REVIEWS:END -->

<!-- ZF-IMPACT:START -->
<?php include __DIR__ . '/includes/impact-gallery.php'; ?>
<!-- ZF-IMPACT:END -->

<!-- ZF-CONTACT:START -->
<?php include __DIR__ . '/includes/contact-section.php'; ?>
<!-- ZF-CONTACT:END -->

<!-- ZF-FOOTER:START -->
<?php include __DIR__ . '/includes/site-footer.php'; ?>
<!-- ZF-FOOTER:END -->

<!-- Organization Structured Data -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Zebra Foundation",
  "url": "https://www.zebrafoundation.in/",
  "logo": "https://www.zebrafoundation.in/assets/img/logo.png",
  "description": "Zebra Foundation provides educational opportunities, scholarships, web development and student support.",
  "email": "zebra@zebrafoundation.in"
}
</script>

    <!-- AOS (Animate On Scroll) -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  // === Initialize AOS ===
  AOS.init({
    duration: 1000,
    once: true,
    offset: 100
  });

  // === Preloader ===
  window.addEventListener('load', function () {
    const preloader = document.getElementById('page-preloader');
    if (preloader) {
      preloader.classList.add('fade-out');
      setTimeout(() => preloader.style.display = 'none', 500);
    }
  });

  // === Mobile Navigation Toggle ===
  const hamburger = document.querySelector('.hamburger');
  const navLinks = document.querySelector('.nav-links');
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', () => {
      navLinks.classList.toggle('active');
      hamburger.innerHTML = navLinks.classList.contains('active') ?
        '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });

    document.querySelectorAll('.nav-links a').forEach(link => {
      link.addEventListener('click', () => {
        navLinks.classList.remove('active');
        hamburger.innerHTML = '<i class="fas fa-bars"></i>';
      });
    });
  }

  // === Tabs ===
  const tabBtns = document.querySelectorAll('.tab-btn');
  tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      tabBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      // Add filtering logic here if needed
    });
  });

  // === Hero Slider ===
const slides = document.querySelectorAll(".hero-slide");
const dots = document.querySelectorAll(".slider-dot");
const nextBtn = document.querySelector(".arrow.next");
const prevBtn = document.querySelector(".arrow.prev");

let currentIndex = 0;

function showSlide(index) {
  slides.forEach((slide, i) => {
    slide.classList.toggle("active", i === index);
  });

  dots.forEach(dot => dot.classList.remove("active"));
  dots[index].classList.add("active");
}

nextBtn.onclick = () => {
  currentIndex = (currentIndex + 1) % slides.length;
  showSlide(currentIndex);
};

prevBtn.onclick = () => {
  currentIndex = (currentIndex - 1 + slides.length) % slides.length;
  showSlide(currentIndex);
};

dots.forEach((dot, i) => {
  dot.onclick = () => {
    currentIndex = i;
    showSlide(i);
  };
});

setInterval(() => {
  currentIndex = (currentIndex + 1) % slides.length;
  showSlide(currentIndex);
}, 6000);

  // (Reviews wall is pure CSS — no JS needed.)

  // === Unified Scroll Listener ===
  window.addEventListener('scroll', () => {
    const scrollY = window.scrollY;

    // Header effect
    const header = document.getElementById('header');
    if (header) header.classList.toggle('scrolled', scrollY > 50);

    // Progress bar
    const progressBar = document.getElementById('progressBar');
    if (progressBar) {
      const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
      const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
      const scrolled = (winScroll / height) * 100;
      progressBar.style.width = scrolled + '%';
    }

    // Floating Action Button
    const fab = document.querySelector('.float-btn');
    if (fab) fab.classList.toggle('visible', scrollY > 300);

    // Animate visible elements
    const animatedElements = document.querySelectorAll(
      '.section-title, .proof-item, .service-card, .about-img, .about-text, .testimonial-slider, .gallery-item, .contact-info, .contact-form, .map-container, .footer-col'
    );

    animatedElements.forEach(el => {
      const rect = el.getBoundingClientRect();
      if (rect.top < window.innerHeight - 100) {
        el.classList.add('visible');
        if (el.classList.contains('about-text')) {
          document.querySelectorAll('.feature-item').forEach(item => item.classList.add('visible'));
        }
      }
    });
  });

  // === Smooth Scroll ===
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      e.preventDefault();
      const targetId = this.getAttribute('href');
      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        window.scrollTo({
          top: targetElement.offsetTop - 80,
          behavior: 'smooth'
        });
      }
    });
  });

  // === Counting Animation for Proof Items ===
  function animateCount(element, target, duration = 2000) {
    const increment = target / (duration / 16);
    let current = 0;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        clearInterval(timer);
        current = target;
      }
      const plus = element.dataset.hasPlus === 'true' ? '+' : '';
      element.textContent = Math.floor(current) + plus;
    }, 16);
  }

  function handleProofScroll() {
    const proofItems = document.querySelectorAll('.proof-item h3');
    proofItems.forEach(el => {
      const rect = el.getBoundingClientRect();
      if (rect.top <= window.innerHeight && !el.dataset.animated) {
        el.dataset.animated = 'true';
        const target = parseInt(el.dataset.target) || 0;
        if (el.textContent.includes('+')) el.dataset.hasPlus = 'true';
        el.textContent = '0';
        animateCount(el, target);
      }
    });
  }

  window.addEventListener('scroll', handleProofScroll);
  handleProofScroll();

  // === About Section Stat Counters ===
  const aboutStats = document.querySelectorAll('.about-stat-value[data-target]');
  if (aboutStats.length && 'IntersectionObserver' in window) {
    const aboutObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        const target = parseInt(el.dataset.target, 10) || 0;
        const suffix = el.dataset.suffix || '';
        const duration = 1600;
        let startTime = null;
        const tick = (now) => {
          if (!startTime) startTime = now;
          const progress = Math.min((now - startTime) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          el.textContent = Math.round(eased * target).toLocaleString() + (progress === 1 ? suffix : '');
          if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
        aboutObserver.unobserve(el);
      });
    }, { threshold: 0.4 });
    aboutStats.forEach(el => aboutObserver.observe(el));
  }

  // Login Form AJAX Submission
  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', function(e){
      e.preventDefault(); // stop page reload

      const formData = new FormData(this);

      fetch('login-ajax.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        const popup = document.getElementById('errorPopup');
        const text = document.getElementById('errorText');

        if(data.success){
          // redirect to dashboard
          window.location.href = 'user-dashboard.php';
        } else {
          // show error
          text.textContent = data.message;
          popup.style.display = 'flex';

          // hide after 3 seconds
          setTimeout(() => {
            popup.style.display = 'none';
          }, 3000);
        }
      })
      .catch(err => console.error('AJAX Error:', err));
    });
  }

});
</script>

    <script src="newsletter.js" defer></script>
<script src="cookie-consent.js" defer></script>
<script src="zf-analytics.js?v=20261106" defer></script>
<script src="zf-header.js?v=20261104b" defer></script>
<script src="zf-services.js" defer></script>
<?php /* Homepage photo popup (Admin > Homepage popup) — shows once per visitor */ include __DIR__ . '/includes/announcement-popup.php'; ?>
</body>
</html>
