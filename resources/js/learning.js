import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

// Learning UI motion: archive entrances, progress draw, and stage parallax.
// Every effect is transform/opacity only and is skipped for reduced motion.
(function () {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const armOrbits = () => {
        document.querySelectorAll('[data-orbit][data-orbit-value]').forEach((el) => {
            const target = Math.max(0, Math.min(100, Number(el.dataset.orbitValue) || 0));
            if (reduced) {
                el.style.setProperty('--orbit-value', target);
                return;
            }
            el.style.setProperty('--orbit-value', 0);
            el.dataset.orbitTarget = target;
        });
    };

    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                el.classList.add('is-visible');
                if (el.hasAttribute('data-reveal')) {
                    gsap.to(el, {
                        opacity: 1, y: 0, duration: 0.55, ease: 'power2.out',
                        delay: Number(el.dataset.revealDelay || 0) / 1000,
                    });
                }
                if (el.dataset.orbitTarget !== undefined) {
                    gsap.to(el, {
                        '--orbit-value': Number(el.dataset.orbitTarget),
                        duration: 0.9, ease: 'power2.out',
                    });
                    delete el.dataset.orbitTarget;
                }
                observer.unobserve(el);
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' })
        : null;

    const armReveals = () => {
        if (!reduced) document.documentElement.classList.add('learning-motion');
        document.querySelectorAll('[data-reveal]').forEach((el) => {
            // Hero stages stay pinned to the top edge: never offset or fade the stage itself.
            if (el.matches('.orbit-stage, .lu-hero, .schedule-hero, .lu-masthead')) {
                el.classList.add('is-visible');
                return;
            }
            if (reduced || !observer) {
                el.classList.add('is-visible');
                return;
            }
            const siblings = el.parentElement
                ? Array.from(el.parentElement.children).filter((child) => child.hasAttribute('data-reveal'))
                : [el];
            const index = Math.min(siblings.indexOf(el), 5);
            el.dataset.revealDelay = String(index * 60);
            gsap.set(el, { opacity: 0, y: 16 });
            observer.observe(el);
        });
    };

    const armOrbitObserver = () => {
        if (!observer) {
            document.querySelectorAll('[data-orbit][data-orbit-value]').forEach((el) => {
                el.style.setProperty('--orbit-value', el.dataset.orbitTarget ?? el.dataset.orbitValue);
            });
            return;
        }
        document.querySelectorAll('[data-orbit][data-orbit-value]').forEach((el) => observer.observe(el));
    };

    const initParallax = () => {
        const stage = document.querySelectorAll('[data-parallax]');
        if (reduced || !stage.length || !window.matchMedia('(pointer: fine)').matches || window.innerWidth < 1024) return;
        stage.forEach((el) => {
            gsap.to(el, {
                yPercent: 8,
                ease: 'none',
                scrollTrigger: {
                    trigger: el.closest('.orbit-stage, .lu-hero, .schedule-hero') || el,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
        });
    };

    // Atlas entrance: shell rule, masthead title, then the first plates.
    const atlasEntrance = () => {
        if (reduced) return;
        const hero = document.querySelector('.learning-ui .orbit-stage, .learning-ui .lu-hero, .learning-ui .schedule-hero');
        if (hero) {
            gsap.fromTo(hero.querySelectorAll('h1, p, .orbit-stage__actions, .orbit-stage__meta'),
                { opacity: 0, y: 18 }, { opacity: 1, y: 0, duration: 0.55, stagger: 0.07, delay: 0.18, ease: 'power2.out' });
        }
        const masthead = document.querySelector('.learning-ui .lu-masthead');
        if (masthead && !hero) {
            gsap.fromTo(masthead.children, { opacity: 0, y: 12 }, { opacity: 1, y: 0, duration: 0.5, stagger: 0.08, ease: 'power2.out' });
        }
    };

    const boot = () => {
        armOrbits();
        armReveals();
        armOrbitObserver();
        initParallax();
        atlasEntrance();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
