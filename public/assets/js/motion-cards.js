/**
 * 818project — Motion Card Entrance Animations
 * Uses Motion (motion.dev) ESM for hardware-accelerated card reveal with stagger.
 * Hover 3D tilt & scroll choreography are handled by GSAP in app.js to prevent transform conflicts.
 */
import { animate, inView } from 'https://cdn.jsdelivr.net/npm/motion@latest/+esm';

const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion) {
    const CARD_SELECTOR = [
        'main .glass-card',
        'main .bento-card',
        'main .bento-tile',
        'main .phase-card',
        'main .podium-card',
        'main .poster-card',
        'main .hero-crest-pill',
        'main .card'
    ].join(', ');

    const entranceCards = Array.from(document.querySelectorAll(CARD_SELECTOR))
        .filter((el) => !el.closest('.modal, .offcanvas') && !el.querySelector('table, .table-responsive'));

    const entranceEasing = [0.16, 1, 0.3, 1];

    function revealCard(el, delay = 0) {
        if (el.dataset.motionRevealed === '1') return;
        el.dataset.motionRevealed = '1';

        const controls = animate(
            el,
            {
                opacity: [0, 1],
                y: [44, 0],
                scale: [0.95, 1]
            },
            {
                duration: 1.15,
                delay,
                ease: entranceEasing
            }
        );

        controls.finished.then(() => {
            el.style.opacity = '';
            el.style.transform = '';
        }).catch(() => {
            el.style.opacity = '1';
            el.style.transform = '';
        });
    }

    entranceCards.forEach((card, idx) => {
        const inactivePane = card.closest('.tab-pane:not(.active)');
        if (inactivePane) {
            card.dataset.motionPendingTab = '1';
            return;
        }

        const rect = card.getBoundingClientRect();
        const isAboveFold = rect.top < window.innerHeight * 0.94;

        card.style.opacity = '0';

        if (isAboveFold) {
            revealCard(card, Math.min(idx * 0.11, 0.45));
        } else {
            inView(
                card,
                () => {
                    revealCard(card, (idx % 4) * 0.13);
                },
                { amount: 0.14 }
            );
        }
    });

    // Animate cards inside Bootstrap tabs when a tab becomes active
    document.addEventListener('shown.bs.tab', (e) => {
        const targetSel = e.target?.getAttribute('data-bs-target') || e.target?.getAttribute('href');
        if (!targetSel) return;
        const pane = document.querySelector(targetSel);
        if (!pane) return;

        const tabCards = pane.querySelectorAll(CARD_SELECTOR);
        tabCards.forEach((card, idx) => {
            if (card.dataset.motionRevealed === '1') return;
            if (card.querySelector('table, .table-responsive')) {
                card.dataset.motionRevealed = '1';
                card.style.opacity = '';
                return;
            }
            card.style.opacity = '0';
            revealCard(card, (idx % 4) * 0.11);
        });
    });

    // Fail-safe: ensure no visible card well inside viewport is ever stuck at opacity 0
    window.addEventListener('scroll', () => {
        entranceCards.forEach((card, idx) => {
            if (card.dataset.motionRevealed === '1') return;
            if (card.closest('.tab-pane:not(.active)')) return;
            const r = card.getBoundingClientRect();
            if (r.top < window.innerHeight * 0.86 && r.bottom > 0) {
                revealCard(card, (idx % 4) * 0.11);
            }
        });
    }, { passive: true });
}
