/**
 * PMB STIT Mambaul Hikmah - Main Application Script
 * Institutional Excellence Design System
 */

// Intersection Observer for scroll-based animations
document.addEventListener('DOMContentLoaded', () => {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Animate elements on scroll
    const animateOnScroll = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                animateOnScroll.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    document.querySelectorAll('[data-animate]').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = `opacity 0.6s ease ${el.dataset.delay || '0s'}, transform 0.6s ease ${el.dataset.delay || '0s'}`;
        animateOnScroll.observe(el);
    });

    // Counter animation for statistics
    document.querySelectorAll('[data-count]').forEach(counter => {
        const target = parseInt(counter.dataset.count);
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const interval = setInterval(() => {
                        current += step;
                        if (current >= target) {
                            current = target;
                            clearInterval(interval);
                        }
                        counter.textContent = Math.floor(current).toLocaleString('id-ID');
                    }, 16);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        observer.observe(counter);
    });
});

const sidebarToggle = document.querySelector('#sidebar-toggle');
const sidebar = document.querySelector('#sidebar');
const sidebarOverlay = document.querySelector('#sidebar-overlay');

if (sidebarToggle && sidebar && sidebarOverlay) {
    const desktop = window.matchMedia('(min-width: 768px)');

    function setSidebar(open, restoreFocus = false) {
        const modal = open && !desktop.matches;
        sidebar.classList.toggle('-translate-x-full', !modal);
        sidebarOverlay.classList.toggle('hidden', !modal);
        sidebar.inert = !modal && !desktop.matches;
        sidebarToggle.setAttribute('aria-expanded', String(modal));
        sidebarToggle.setAttribute('aria-label', modal ? 'Tutup menu' : 'Buka menu');
        document.body.classList.toggle('portal-menu-open', modal);

        if (modal) {
            sidebar.querySelector('a')?.focus();
        } else if (restoreFocus && !desktop.matches) {
            sidebarToggle.focus();
        }
    }

    sidebarToggle.addEventListener('click', () => {
        const open = sidebarToggle.getAttribute('aria-expanded') === 'false';
        setSidebar(open, !open);
    });
    sidebarOverlay.addEventListener('click', () => setSidebar(false, true));
    sidebar.addEventListener('click', (event) => {
        if (event.target.closest('a') && !desktop.matches) {
            setSidebar(false, true);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
            setSidebar(false, true);
        }
    });
    desktop.addEventListener('change', () => setSidebar(false));
    setSidebar(false);
}
