document.addEventListener('DOMContentLoaded', function () {
    const gpaForm = document.getElementById('gpa-form');
    if (gpaForm) {
        gpaForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const grades = document.querySelectorAll('.gpa-grade');
            let total = 0, count = 0; grades.forEach(g => { const v = parseFloat(g.value); if (!isNaN(v)) { total += v; count++ } });
            const out = document.getElementById('gpa-result');
            if (count === 0) { out.textContent = 'Enter at least one grade.'; return }
            out.textContent = 'GPA: ' + (total / count).toFixed(2);
        })
    }

    const serviceForm = document.getElementById('service-request-form');
    if (serviceForm) {
        serviceForm.addEventListener('submit', function () {
            serviceForm.querySelector('button').textContent = 'Processing...';
        });
    }

    const pwd = document.getElementById('pwd-input');
    if (pwd) {
        const meter = document.getElementById('pwd-meter');
        pwd.addEventListener('input', function () {
            const val = pwd.value; let score = 0;
            if (!val) { meter.textContent = 'Enter a password'; meter.style.color = '#888'; return; }
            if (val.length >= 8) score++; if (/[A-Z]/.test(val)) score++; if (/[0-9]/.test(val)) score++; if (/[^A-Za-z0-9]/.test(val)) score++;
            meter.textContent = ['Very weak', 'Weak', 'OK', 'Good', 'Strong'][score];
            meter.style.color = ['#ff4d4f', '#ff7a59', '#ffd24d', '#7cffb2', '#39FF14'][score];
        })
    }

    // --- Mobile Menu Toggle ---
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const adminMenuBtn = document.getElementById('admin-menu-btn');
    const navLinks = document.querySelector('.nav-links');
    const adminNav = document.querySelector('.admin-nav');

    if (mobileMenuBtn && navLinks) {
        mobileMenuBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });
    }
    if (adminMenuBtn && adminNav) {
        adminMenuBtn.addEventListener('click', () => {
            adminNav.classList.toggle('active');
        });
    }

    // highlight active nav links globally (header and footer)
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item').forEach(a => {
        try {
            const href = new URL(a.href).pathname;
            if (href === path || (href === '/' && (path === '' || path === '/index.php' || path === '/'))) {
                a.classList.add('active');
            } else {
                a.classList.remove('active');
            }
        } catch (e) { }
    });

    // --- Intersection Observer for Scroll Reveals ---
    const observerOptions = {
        threshold: 0.15,
        rootMargin: "0px 0px -50px 0px"
    };

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
            } else {
                entry.target.classList.remove('is-visible');
            }
        });
    }, observerOptions);

    document.querySelectorAll('.reveal-on-scroll').forEach(el => revealObserver.observe(el));

    // --- Random Glitch for Hero Text ---
    const glitchText = document.querySelector('.glitch-content');
    if (glitchText) {
        const runGlitch = () => {
            glitchText.classList.add('is-glitching');
            setTimeout(() => {
                glitchText.classList.remove('is-glitching');
                // Set next random interval (3-7 seconds)
                setTimeout(runGlitch, Math.random() * 4000 + 3000);
            }, 400); // Match CSS animation duration
        };
        // Start the cycle shortly after page load
        setTimeout(runGlitch, 1500);
    }
});
