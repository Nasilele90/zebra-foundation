 //Initialize AOS
        AOS.init({
            duration: 1000, // Duration of animations
            once: true, // Animations happen only once
            offset: 100 // Trigger animations 100px before element is in viewport
        });

// Preloader JS
window.addEventListener('load', function() {
    const preloader = document.getElementById('page-preloader');
    // Fade out preloader
    preloader.classList.add('fade-out');
    // Remove from DOM after transition
    setTimeout(function() {
        preloader.style.display = 'none';
    }, 500);
});
        // Mobile Navigation Toggle
        const hamburger = document.querySelector('.hamburger');
        const navLinks = document.querySelector('.nav-links');
        
        hamburger.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            hamburger.innerHTML = navLinks.classList.contains('active') ? 
                '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
        });
        
        // Close mobile menu when clicking a link
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('active');
                hamburger.innerHTML = '<i class="fas fa-bars"></i>';
            });
        });
        
        // Header scroll effect
        window.addEventListener('scroll', () => {
            const header = document.getElementById('header');
            header.classList.toggle('scrolled', window.scrollY > 50);
        });
        
        // Program tabs functionality
        const tabBtns = document.querySelectorAll('.tab-btn');
        
        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons
                tabBtns.forEach(btn => btn.classList.remove('active'));
                // Add active class to clicked button
                btn.classList.add('active');
                // Here you would filter programs based on the tab
                // This would require additional JavaScript to filter program listings
            });
        });
        
        // Hero Slider Functionality
const heroSlider = document.querySelector(".hero-slider");
const slides = document.querySelectorAll(".hero-slide");
const dots = document.querySelectorAll(".slider-dot");
const prevBtn = document.querySelector(".arrow.prev");
const nextBtn = document.querySelector(".arrow.next");

let currentIndex = 0;

// Show slide (background only)
function showSlide(index) {
  currentIndex = index;
  heroSlider.style.transform = `translateX(-${100 * index}%)`;

  // Update dots
  dots.forEach(dot => dot.classList.remove("active"));
  dots[index].classList.add("active");
}

// Next / Prev
nextBtn.addEventListener("click", () => {
  currentIndex = (currentIndex + 1) % slides.length;
  showSlide(currentIndex);
});

prevBtn.addEventListener("click", () => {
  currentIndex = (currentIndex - 1 + slides.length) % slides.length;
  showSlide(currentIndex);
});

// Dots
dots.forEach((dot, i) => {
  dot.addEventListener("click", () => showSlide(i));
});

// Auto slide
setInterval(() => {
  currentIndex = (currentIndex + 1) % slides.length;
  showSlide(currentIndex);
}, 6000);

// Init
showSlide(0);

        
        // Testimonial slider
        const testimonials = [
            {
                text: "The Zebra Foundation scholarship allowed me to pursue my degree in graphic design without the financial burden. The training program gave me the skills I needed to land my dream job at a top design agency.",
                name: "Jessica L.",
                role: "Graphic Designer, 2022 Graduate",
                img: "https://randomuser.me/api/portraits/women/32.jpg",
                rating: 5
            },
            {
                text: "Thanks to the travel assistance program, I was able to attend an international design conference that completely transformed my career perspective. The connections I made there led to multiple job offers.",
                name: "Michael T.",
                role: "Web Developer, 2021 Program Participant",
                img: "https://randomuser.me/api/portraits/men/45.jpg",
                rating: 5
            },
            {
                text: "As a first-generation college student, the financial support from Zebra Foundation made all the difference. The mentorship program helped me navigate the challenges of higher education.",
                name: "Sarah J.",
                role: "University Student, Scholarship Recipient",
                img: "https://randomuser.me/api/portraits/women/68.jpg",
                rating: 5
            }
        ];
        
        let currentTestimonial = 0;
        const testimonialContainer = document.querySelector('.testimonial-slider');
        const testimonialDots = document.querySelectorAll('.testimonial-dot');
        
        function showTestimonial(index) {
            const testimonial = testimonials[index];
            const stars = '&#9733;'.repeat(testimonial.rating);
            
            testimonialContainer.innerHTML = `
                <div class="testimonial-item">
                    <div class="testimonial-text">
                        ${testimonial.text}
                    </div>
                    <div class="testimonial-author">
                        <div class="author-img">
                            <img src="${testimonial.img}" alt="${testimonial.name}">
                        </div>
                        <div class="author-info">
                            <h4>${testimonial.name}</h4>
                            <div class="author-role">${testimonial.role}</div>
                            <div class="rating">
                                ${stars}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Update dots
            testimonialDots.forEach(dot => dot.classList.remove('active'));
            testimonialDots[index].classList.add('active');
        }
        
        // Click events for testimonial dots
        testimonialDots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                currentTestimonial = index;
                showTestimonial(currentTestimonial);
            });
        });
        
        // Initial testimonial display
        showTestimonial(currentTestimonial);
        
        // Rotate testimonials every 5 seconds
        setInterval(() => {
            currentTestimonial = (currentTestimonial + 1) % testimonials.length;
            showTestimonial(currentTestimonial);
        }, 5000);

        // Scroll progress bar
        window.addEventListener('scroll', function() {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            document.getElementById('progressBar').style.width = scrolled + '%';
        });

        // Floating Action Button visibility
        const fab = document.querySelector('.float-btn');
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                fab.classList.add('visible');
            } else {
                fab.classList.remove('visible');
            }
        });

        // Scroll animation for elements
        const animateOnScroll = function() {
            const elements = document.querySelectorAll('.section-title, .proof-item, .service-card, .about-img, .about-text, .schedule-table, .scholarship-card, .team-card, .testimonial-slider, .gallery-item, .contact-info, .contact-form, .map-container, .footer-col');
            
            elements.forEach(element => {
                const elementPosition = element.getBoundingClientRect().top;
                const windowHeight = window.innerHeight;
                
                if (elementPosition < windowHeight - 100) {
                    element.classList.add('visible');
                    
                    // Animate feature items separately
                    if (element.classList.contains('about-text')) {
                        const featureItems = document.querySelectorAll('.feature-item');
                        featureItems.forEach(item => {
                            item.classList.add('visible');
                        });
                    }
                }
            });
        };

        // Run on initial load
        animateOnScroll();

        // Run on scroll
        window.addEventListener('scroll', animateOnScroll);

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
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

        // Counting animation for social proof section
        function initCountingAnimation() {
            const proofItems = document.querySelectorAll('.proof-item');
            
            // Function to check if element is in viewport
            function isInViewport(element) {
                const rect = element.getBoundingClientRect();
                return (
                    rect.top <= (window.innerHeight || document.documentElement.clientHeight) &&
                    rect.bottom >= 0
                );
            }

            // Function to animate counting
            function animateCount(element, target, duration = 2000) {
                const start = 0;
                const increment = target / (duration / 16);
                let current = start;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        clearInterval(timer);
                        current = target;
                        // Add '+' suffix if needed
                        if (element.dataset.hasPlus) {
                            element.textContent = Math.floor(current) + '+';
                        } else {
                            element.textContent = Math.floor(current);
                        }
                    } else {
                        element.textContent = Math.floor(current);
                    }
                }, 16);
            }

            // Function to handle scroll events
            function handleScroll() {
                proofItems.forEach(item => {
                    if (isInViewport(item)) {
                        const numberElement = item.querySelector('h3');
                        if (!numberElement.dataset.animated) {
                            numberElement.dataset.animated = 'true';
                            
                            // Get target from data attribute
                            const target = parseInt(numberElement.dataset.target) || 0;
                            
                            // Check if we need to add '+' at the end
                            if (numberElement.textContent.includes('+')) {
                                numberElement.dataset.hasPlus = 'true';
                            }
                            
                            // Reset to 0 before animating
                            numberElement.textContent = '0';
                            
                            // Start counting animation
                            animateCount(numberElement, target);
                        }
                    }
                });
            }

            // Add scroll event listener
            window.addEventListener('scroll', handleScroll);
            
            // Check on initial load
            handleScroll();
        }

        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            initCountingAnimation();
        });


// Set the deadline (you can change the date)
  const deadline = new Date("January 21, 2026 23:59:59").getTime();
  document.getElementById("deadline-date").textContent = "21 January 2026";

  // Update countdown every second
  const x = setInterval(function() {
    const now = new Date().getTime();
    const t = deadline - now;

    if (t >= 0) {
      const days = Math.floor(t / (1000 * 60 * 60 * 24));
      const hours = Math.floor((t % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const minutes = Math.floor((t % (1000 * 60 * 60)) / (1000 * 60));
      const seconds = Math.floor((t % (1000 * 60)) / 1000);

      document.getElementById("days").textContent = days;
      document.getElementById("hours").textContent = hours;
      document.getElementById("minutes").textContent = minutes;
      document.getElementById("seconds").textContent = seconds;
    } else {
      clearInterval(x);
      document.getElementById("timer").innerHTML = "<h3>Offer Expired</h3>";
    }
  }, 1000);
         






   // Counter animation function // logo slider 
           // Counter animation function
        function animateCounter(element, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const value = Math.floor(progress * (end - start) + start);
                element.textContent = value.toLocaleString() + '+';
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        // Intersection Observer to trigger animation when in view
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // Add counting animation class
                    entry.target.classList.add('counting-animation');
                    
                    // Start counter animations
                    animateCounter(document.getElementById('universityCount'), 0, 50, 2000);
                    animateCounter(document.getElementById('countryCount'), 0, 120, 2000);
                    animateCounter(document.getElementById('studentCount'), 0, 10000, 2000);
                    
                    // Stop observing after animation triggers
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        // Observe the metrics section
        const metricsSection = document.querySelector('.achievement-metrics');
        observer.observe(metricsSection);









