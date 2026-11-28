<?php
require_once __DIR__ . '/connect.php';   // config + hardened session settings
session_start();

/* ===== Contact form (shared, hardened handler) ===== */
$zfContactTable = 'contact_messagess';
require __DIR__ . '/includes/contact-handler.php';

/* Issue a fresh anti-bot token for this render of the form */
$_SESSION['cf_token'] = bin2hex(random_bytes(16));
$_SESSION['cf_time']  = time();
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Essential Meta Tags -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Zebra Foundation | Pathankot, Punjab</title>
  <meta name="description" content="Contact Zebra Foundation in Pathankot, Punjab by email, phone or WhatsApp (+91 8968-531574) for help with scholarships, admissions, visas and travel.">
  <link rel="canonical" href="https://www.zebrafoundation.in/contact.php">
  <meta name="theme-color" content="#000000">

  <!-- Open Graph / Social Sharing -->
  <meta property="og:title" content="Contact Zebra Foundation | Pathankot, Punjab">
  <meta property="og:description" content="Contact Zebra Foundation in Pathankot, Punjab by email, phone or WhatsApp (+91 8968-531574) for help with scholarships, admissions, visas and travel.">
  <meta property="og:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">
  <meta property="og:image:alt" content="Zebra Foundation graduates celebrating">
  <meta property="og:url" content="https://www.zebrafoundation.in/contact.php">
  <meta property="og:type" content="website">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Contact Zebra Foundation | Pathankot, Punjab">
  <meta name="twitter:description" content="Contact Zebra Foundation in Pathankot, Punjab by email, phone or WhatsApp (+91 8968-531574) for help with scholarships, admissions, visas and travel.">
  <meta name="twitter:image" content="https://www.zebrafoundation.in/assets/images/review/impact/impact-a.jpg">

  <!-- Preconnect for Performance -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Google Fonts: Raleway -->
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
  <link rel="stylesheet" href="premium.css?v=20261104e">
  <!-- Site header (shared) -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mulish:wght@300;400;600;700&display=swap">
  <link rel="stylesheet" href="zf-header.css?v=20261104undo">
  <link rel="stylesheet" href="zf-sections.css?v=20261105f">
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
    <section id="home" class="hero" data-aos="fade-up" data-aos-duration="1000" style="display: none;">
       
    </section>

   <!-- Breadcrumb Section -->
    <section class="breadcrumb-section">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="index.php">
                            <i class="fas fa-home"></i>
                            Home
                        </a>
                    </li>
                    <li class="breadcrumb-separator">
                        <i class="fas fa-chevron-right"></i>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                       Contact Us
                    </li>
                </ol>
            </nav>
        </div>
    </section>
    
<!-- ZF-CONTACT:START -->
<?php include __DIR__ . '/includes/contact-section.php'; ?>
<!-- ZF-CONTACT:END -->


<!-- ZF-FOOTER:START -->
<?php include __DIR__ . '/includes/site-footer.php'; ?>
<!-- ZF-FOOTER:END -->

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
      '.section-title, .proof-item, .service-card, .about-img, .about-text, .schedule-table, .scholarship-card, .team-card, .testimonial-slider, .gallery-item, .contact-info, .contact-form, .map-container, .footer-col'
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

  // === Deadline Countdown ===
  const deadline = new Date("January 21, 2026 23:59:59").getTime();
  const deadlineDate = document.getElementById("deadline-date");
  if (deadlineDate) deadlineDate.textContent = "21 January 2026";

  const countdownInterval = setInterval(() => {
    const now = new Date().getTime();
    const t = deadline - now;

    if (t >= 0) {
      document.getElementById("days").textContent = Math.floor(t / (1000 * 60 * 60 * 24));
      document.getElementById("hours").textContent = Math.floor((t % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      document.getElementById("minutes").textContent = Math.floor((t % (1000 * 60 * 60)) / (1000 * 60));
      document.getElementById("seconds").textContent = Math.floor((t % (1000 * 60)) / 1000);
    } else {
      clearInterval(countdownInterval);
      const timer = document.getElementById("timer");
      if (timer) timer.innerHTML = "<h3>Offer Expired</h3>";
    }
  }, 1000);

  // === Logo Counter with Intersection Observer ===
  function animateCounter(el, start, end, duration) {
    let startTime = null;
    const step = (timestamp) => {
      if (!startTime) startTime = timestamp;
      const progress = Math.min((timestamp - startTime) / duration, 1);
      const value = Math.floor(progress * (end - start) + start);
      el.textContent = value.toLocaleString() + '+';
      if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  const metricsSection = document.querySelector('.achievement-metrics');
  if (metricsSection) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCounter(document.getElementById('universityCount'), 0, 50, 2000);
          animateCounter(document.getElementById('countryCount'), 0, 120, 2000);
          animateCounter(document.getElementById('studentCount'), 0, 10000, 2000);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.5 });

    observer.observe(metricsSection);
  }

});


       // Registration Popup Functionality
        const registrationPopup = document.getElementById('registrationPopup');
        const popupClose = document.getElementById('popupClose');
        const registrationForm = document.getElementById('registrationForm');
        // Only run when the popup markup exists on the page (it currently doesn't)
        if (registrationPopup && popupClose && registrationForm) {
        
        // Show popup after 10 seconds
        setTimeout(() => {
            registrationPopup.classList.add('active');
            document.body.style.overflow = 'hidden';
        }, 10000); // 10 seconds
        
        // Close popup
        popupClose.addEventListener('click', () => {
            registrationPopup.classList.remove('active');
            document.body.style.overflow = 'auto';
        });
        
        // Close popup when clicking outside
        registrationPopup.addEventListener('click', (e) => {
            if (e.target === registrationPopup) {
                registrationPopup.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
        
        // Form submission
        registrationForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const fullName = document.getElementById('fullName').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;
            
            // In a real application, you would send this data to a server
            console.log('Registration submitted:', { fullName, email, phone });
            
            // Show success message
            alert('Thank you for subscribing! We will keep you updated with our latest programs and opportunities.');
            
            // Close popup after submission
            registrationPopup.classList.remove('active');
            document.body.style.overflow = 'auto';
            registrationForm.reset();
        });
        
        // Add keyboard support (ESC key to close popup)
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && registrationPopup.classList.contains('active')) {
                registrationPopup.classList.remove('active');
                document.body.style.overflow = 'auto';
            }
        });
        
        // Prevent popup from showing again if user has already closed it
        let popupClosed = false;
        popupClose.addEventListener('click', () => {
            popupClosed = true;
        });
        
        registrationPopup.addEventListener('click', (e) => {
            if (e.target === registrationPopup) {
                popupClosed = true;
            }
        });
        }
</script>

    <script src="newsletter.js" defer></script>

<script>
</script>
<script src="zf-header.js?v=20261104b" defer></script>
<!-- Cookie consent (Consent Mode v2) + Google Analytics, loaded only after consent -->
<script src="cookie-consent.js" defer></script>
<script src="zf-analytics.js?v=20261106" defer></script>
</body>
</html>
