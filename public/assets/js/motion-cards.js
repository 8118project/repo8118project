/**
 * 818project — Motion Card Entrance & Hover Animations
 * Uses Motion (motion.dev) ESM for hardware-accelerated card reveal & spring hover.
 */
import { animate, inView, hover } from 'https://cdn.jsdelivr.net/npm/motion@latest/+esm';

const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (!prefersReducedMotion) {
    const entranceCards = Array.from(
        document.querySelectorAll('main .glass-card, main .bento-card, main .podium-card, main .card')
    ).filter((el) => !el.closest('.modal, .offcanvas'));

    const entranceEasing = [0.22, 1, 0.36, 1];

    function revealCard(el, delay = 0) {
        if (el.dataset.motionRevealed === '1') return;
        el.dataset.motionRevealed = '1';

        animate(
            el,
            {
                opacity: [0, 1],
                y: [24, 0],
                scale: [0.97, 1]
            },
            {
                duration: 0.55,
                delay,
                ease: entranceEasing
            }
        );
    }

    entranceCards.forEach((card, idx) => {
        const inactivePane = card.closest('.tab-pane:not(.active)');
        if (inactivePane) {
            card.dataset.motionPendingTab = '1';
            return;
        }

        const rect = card.getBoundingClientRect();
        const isAboveFold = rect.top < window.innerHeight * 0.92;

        card.style.opacity = '0';

        if (isAboveFold) {
            revealCard(card, Math.min(idx * 0.06, 0.24));
        } else {
            inView(
                card,
                () => {
                    revealCard(card, (idx % 4) * 0.055);
                },
                { amount: 0.08 }
            );
        }
    });

    // Animate cards inside Bootstrap tabs when a tab becomes active
    document.addEventListener('shown.bs.tab', (e) => {
        const targetSel = e.target?.getAttribute('data-bs-target') || e.target?.getAttribute('href');
        if (!targetSel) return;
        const pane = document.querySelector(targetSel);
        if (!pane) return;

        const tabCards = pane.querySelectorAll('.glass-card, .bento-card, .podium-card, .card');
        tabCards.forEach((card, idx) => {
            if (card.dataset.motionRevealed === '1') return;
            card.style.opacity = '0';
            revealCard(card, (idx % 4) * 0.05);
        });
    });

    // Spring Hover Animation for Interactive Cards
    const hoverCards = document.querySelectorAll('main .glass-card-hover, main .bento-card, main .podium-card');
    if (hoverCards.length) {
        hover(hoverCards, (element) => {
            animate(
                element,
                { y: -6, scale: 1.012 },
                { type: 'spring', stiffness: 380, damping: 24 }
            );

            return () => {
                animate(
                    element,
                    { y: 0, scale: 1 },
                    { type: 'spring', stiffness: 340, damping: 26 }
                );
            };
        });
    }
}
