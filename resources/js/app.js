import Alpine from 'alpinejs';
import bookingSchedule from './booking-schedule';
import galleryEditor from './gallery-editor';
import homeSection from './home-section';
import loadingActions from './loading-actions';

window.Alpine = Alpine;
Alpine.data('bookingSchedule', bookingSchedule);
Alpine.data('galleryEditor', galleryEditor);
Alpine.data('homeSection', homeSection);
Alpine.start();

loadingActions();

// Progressive scroll-reveal animations + animated impact counters
document.documentElement.classList.add('js-scroll-ready');

document.addEventListener('DOMContentLoaded', () => {
    const animatedEls = document.querySelectorAll('[data-animate]');
    const counterEls = document.querySelectorAll('[data-count-to]');

    const animateCounter = (el) => {
        if (el.dataset.counted === 'true') return;
        el.dataset.counted = 'true';

        const target = parseInt(el.dataset.countTo || '0', 10);
        const suffix = el.dataset.countSuffix || '';
        if (!target || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            el.textContent = target.toLocaleString('en-IN') + suffix;
            return;
        }

        const duration = 1200;
        const start = performance.now();

        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = Math.floor(eased * target);
            el.textContent = current.toLocaleString('en-IN') + suffix;
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = target.toLocaleString('en-IN') + suffix;
            }
        };

        requestAnimationFrame(step);
    };

    if (!('IntersectionObserver' in window)) {
        animatedEls.forEach((el) => el.classList.add('is-visible'));
        counterEls.forEach(animateCounter);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
    );

    animatedEls.forEach((el) => observer.observe(el));

    const counterObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    counterObserver.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.4 }
    );

    counterEls.forEach((el) => counterObserver.observe(el));
});
