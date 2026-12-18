/**
 * 818project — Pencak Silat Scoring & VAR
 * Shared Modern UI & Animation Engine
 * (Theme Toggle, Scroll Progress, Scroll Reveal, Cursor Spotlight, Live Hero Demo, Countdowns)
 */

(function () {
    'use strict';

    // 1. Theme Switcher
    function setTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('theme_818', theme);
    }

    var toggleBtn = document.getElementById('themeToggleBtn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            var current = document.documentElement.getAttribute('data-theme') || 'dark';
            setTheme(current === 'dark' ? 'light' : 'dark');
        });
    }

    document.querySelectorAll('[data-set-theme]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            setTheme(this.getAttribute('data-set-theme'));
        });
    });

    // 2. Lenis Smooth Scroll + GSAP ScrollTrigger Integration
    var progressBar = document.getElementById('scrollProgressBar');
    var navbarEl    = document.getElementById('siteNavbar');
    var backBtn     = document.getElementById('btnBackToTop');
    var lenis       = null;
    var hasGsap     = typeof window.gsap !== 'undefined';
    var hasST       = typeof window.ScrollTrigger !== 'undefined';

    if (hasGsap && hasST) {
        gsap.registerPlugin(ScrollTrigger);
    }

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var isFinePointer  = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

    if (typeof window.Lenis !== 'undefined' && !prefersReduced) {
        lenis = new Lenis({
            duration: 1.15,
            lerp: 0.09,
            easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
            orientation: 'vertical',
            smoothWheel: true,
            syncTouch: false,
            wheelMultiplier: 1,
            touchMultiplier: 1.4
        });
        window.lenis818 = lenis;

        if (hasGsap && hasST) {
            lenis.on('scroll', ScrollTrigger.update);
            gsap.ticker.add(function (time) {
                lenis.raf(time * 1000);
            });
            gsap.ticker.lagSmoothing(0);
        } else {
            (function raf(time) {
                lenis.raf(time);
                requestAnimationFrame(raf);
            })(performance.now());
        }

        // Pause Lenis when Bootstrap modal or offcanvas is open
        document.addEventListener('shown.bs.modal', function () { lenis.stop(); });
        document.addEventListener('hidden.bs.modal', function () { lenis.start(); });
        document.addEventListener('shown.bs.offcanvas', function () { lenis.stop(); });
        document.addEventListener('hidden.bs.offcanvas', function () { lenis.start(); });
    }

    function updateScrollUI(scrollTop) {
        var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        var pct = docHeight > 0 ? Math.min(100, (scrollTop / docHeight) * 100) : 0;

        if (progressBar && !hasST) {
            progressBar.style.width = pct + '%';
        }
        if (navbarEl) {
            if (scrollTop > 24) navbarEl.classList.add('is-scrolled');
            else navbarEl.classList.remove('is-scrolled');
        }
        if (backBtn) {
            if (scrollTop > 300) backBtn.classList.add('show');
            else backBtn.classList.remove('show');
        }
    }

    if (lenis) {
        lenis.on('scroll', function (e) {
            updateScrollUI(e.scroll);
        });
    } else {
        var scrollTicking = false;
        window.addEventListener('scroll', function () {
            if (!scrollTicking) {
                scrollTicking = true;
                window.requestAnimationFrame(function () {
                    scrollTicking = false;
                    updateScrollUI(window.scrollY || document.documentElement.scrollTop);
                });
            }
        }, { passive: true });
    }
    updateScrollUI(window.scrollY || document.documentElement.scrollTop);

    if (backBtn) {
        backBtn.addEventListener('click', function () {
            if (lenis) {
                lenis.scrollTo(0, { duration: 1.1 });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    // Smooth anchor links via Lenis
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            var href = this.getAttribute('href');
            if (!href || href === '#' || this.hasAttribute('data-bs-toggle')) return;
            var target = document.querySelector(href);
            if (target && lenis) {
                e.preventDefault();
                lenis.scrollTo(target, { offset: -84, duration: 1.05 });
            }
        });
    });

    // 3. GSAP + ScrollTrigger Animations (Progress, Hero, Section Headings, Parallax, Footer)
    if (hasGsap && hasST) {
        if (progressBar) {
            gsap.to(progressBar, {
                width: '100%',
                ease: 'none',
                scrollTrigger: {
                    trigger: document.documentElement,
                    start: 'top top',
                    end: 'bottom bottom',
                    scrub: 0.15
                }
            });
        }

        // Above-the-fold Hero Entrance (restrained, from visible default — never hides paragraphs)
        var heroSection = document.querySelector('main > section:first-child');
        if (heroSection && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            var firstH1 = heroSection.querySelector('h1');
            if (firstH1) {
                gsap.fromTo(
                    firstH1,
                    { y: 12, opacity: 0.88 },
                    { y: 0, opacity: 1, duration: 0.45, ease: 'power3.out', clearProps: 'transform,opacity' }
                );
            }
            var heroStage = heroSection.querySelector('.hero-showcase-card, .arena-white-stage');
            if (heroStage) {
                gsap.fromTo(
                    heroStage,
                    { y: 14, opacity: 0.92 },
                    { y: 0, opacity: 1, duration: 0.5, delay: 0.06, ease: 'power3.out', clearProps: 'transform,opacity' }
                );
            }
        }

        // ScrollTrigger Section Headings Reveal (from visible default so mobile scroll never looks dim)
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.querySelectorAll('main section:not(:first-child) h2, main .section-heading').forEach(function (heading) {
                gsap.fromTo(heading,
                    { y: 10, opacity: 0.9 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.45,
                        ease: 'power2.out',
                        clearProps: 'transform,opacity',
                        scrollTrigger: {
                            trigger: heading,
                            start: 'top 92%',
                            once: true
                        }
                    }
                );
            });
        }

        // ScrollTrigger Subtle Scrub Parallax on Arena Stages, Bento Grid & Hero Showcase
        if (!prefersReduced) {
            document.querySelectorAll('main section:not(:first-child) .arena-white-stage, .arena-black-tablet').forEach(function (stage) {
                gsap.fromTo(stage,
                    { y: 18 },
                    {
                        y: -14,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: stage,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: 0.6
                        }
                    }
                );
            });

            // ScrollTrigger subtle depth scrub on Bento Grid tiles & Event Grids
            document.querySelectorAll('.bento-grid .bento-tile').forEach(function (tile, idx) {
                var offset = (idx % 2 === 0) ? 14 : -10;
                gsap.fromTo(tile,
                    { y: offset },
                    {
                        y: -offset * 0.6,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: tile.closest('.bento-grid'),
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: 0.75
                        }
                    }
                );
            });

            // ScrollTrigger velocity-reactive micro-tilt on desktop event grids
            if (isFinePointer) {
                var scrollSkewTargets = document.querySelectorAll('.event-grid-2col .bento-card');
                if (scrollSkewTargets.length) {
                    var clampSkew = gsap.utils.clamp(-1.4, 1.4);
                    var resetTimer = null;
                    ScrollTrigger.create({
                        onUpdate: function (self) {
                            var skew = clampSkew(self.getVelocity() / -950);
                            gsap.to(scrollSkewTargets, {
                                skewY: skew,
                                duration: 0.35,
                                ease: 'power3.out',
                                overwrite: 'auto'
                            });
                            clearTimeout(resetTimer);
                            resetTimer = setTimeout(function () {
                                gsap.to(scrollSkewTargets, {
                                    skewY: 0,
                                    duration: 0.45,
                                    ease: 'power3.out',
                                    overwrite: 'auto'
                                });
                            }, 90);
                        }
                    });
                }
            }
        }

        // Footer columns stagger
        var footerCols = document.querySelectorAll('.site-footer .row > div');
        if (footerCols.length) {
            gsap.from(footerCols, {
                y: 20,
                opacity: 0,
                duration: 0.6,
                stagger: 0.08,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: '.site-footer',
                    start: 'top 90%',
                    once: true
                }
            });
        }

        // Refresh ScrollTrigger when Bootstrap tabs or collapses change layout height
        document.addEventListener('shown.bs.tab', function () { ScrollTrigger.refresh(); });
        document.addEventListener('shown.bs.collapse', function () { ScrollTrigger.refresh(); });
        document.addEventListener('hidden.bs.collapse', function () { ScrollTrigger.refresh(); });
    }

    // 4. GSAP Interactive Mouse Hover (3D Micro-Tilt + Specular Spotlight Glow)
    // Skip tall data/scoring table cards to prevent GPU compositing flicker while scrolling.
    var interactiveCards = document.querySelectorAll(
        'main .glass-card-hover, main .bento-tile, main .phase-card, main .podium-card, main .hero-showcase-card, main .poster-card'
    );
    interactiveCards.forEach(function (card) {
        if (card.closest('.modal, .offcanvas')) return;
        if (card.querySelector('table, .table-responsive') || card.offsetHeight > 640) return;

        var rxTo = (hasGsap && isFinePointer && !prefersReduced)
            ? gsap.quickTo(card, 'rotationX', { duration: 0.38, ease: 'power3.out' }) : null;
        var ryTo = (hasGsap && isFinePointer && !prefersReduced)
            ? gsap.quickTo(card, 'rotationY', { duration: 0.38, ease: 'power3.out' }) : null;
        var yTo = (hasGsap && isFinePointer && !prefersReduced)
            ? gsap.quickTo(card, 'y', { duration: 0.35, ease: 'power3.out' }) : null;

        card.addEventListener('pointerenter', function () {
            card.style.setProperty('--spot-o', '1');
            if (yTo && !card.classList.contains('hero-showcase-card')) {
                yTo(-5);
            }
        });

        card.addEventListener('pointermove', function (e) {
            var r = card.getBoundingClientRect();
            var x = e.clientX - r.left;
            var y = e.clientY - r.top;
            card.style.setProperty('--mx', x + 'px');
            card.style.setProperty('--my', y + 'px');
            card.style.setProperty('--spot-o', '1');

            if (rxTo && ryTo && r.width > 0 && r.height > 0) {
                var maxTilt = card.classList.contains('hero-showcase-card') ? 2.2 : 4.2;
                var nx = (x / r.width) - 0.5;
                var ny = (y / r.height) - 0.5;
                rxTo(-ny * maxTilt * 2);
                ryTo(nx * maxTilt * 2);
                gsap.set(card, { transformPerspective: 900 });
            }
        });

        card.addEventListener('pointerleave', function () {
            card.style.setProperty('--spot-o', '0');
            if (rxTo) rxTo(0);
            if (ryTo) ryTo(0);
            if (yTo) yTo(0);
        });
    });

    // 5. Live Ticking Hero Scoreboard Preview on Homepage
    var heroTimerEl = document.getElementById('heroTimer');
    if (heroTimerEl) {
        var heroSec = 88; // 01:28
        setInterval(function () {
            heroSec = heroSec > 1 ? heroSec - 1 : 120;
            var mm = String(Math.floor(heroSec / 60)).padStart(2, '0');
            var ss = String(heroSec % 60).padStart(2, '0');
            heroTimerEl.textContent = mm + ' : ' + ss;
        }, 1000);
    }

    // 6. Global Toast Helper
    window.showToast818 = function (msg) {
        var toastEl = document.getElementById('globalToast');
        var msgEl   = document.getElementById('globalToastMsg');
        if (!toastEl || !msgEl || typeof bootstrap === 'undefined') return;
        msgEl.textContent = msg;
        bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2600 }).show();
    };

    // 7. Copy to Clipboard Helper
    document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = this.getAttribute('data-copy-text');
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function () {
                    window.showToast818('Disalin: ' + text);
                });
            } else {
                window.showToast818('Salin manual: ' + text);
            }
        });
    });

    // 8. Live Countdown Timers
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
        var target = new Date(el.getAttribute('data-countdown').replace(' ', 'T')).getTime();
        function update() {
            var diff = target - Date.now();
            if (isNaN(target) || diff <= 0) {
                el.innerHTML = '<span class="badge bg-secondary px-3 py-2">Pendaftaran Telah Ditutup</span>';
                return;
            }
            var d = Math.floor(diff / 86400000);
            var h = Math.floor((diff / 3600000) % 24);
            var m = Math.floor((diff / 60000) % 60);
            var s = Math.floor((diff / 1000) % 60);
            el.innerHTML =
                '<div class="d-flex gap-2 justify-content-center font-mono">' +
                '<div class="bg-dark bg-opacity-75 border border-secondary border-opacity-25 rounded-3 px-2 py-1 text-center"><div class="fs-5 fw-bold text-gold">' + d + '</div><div style="font-size:10px">HARI</div></div>' +
                '<div class="bg-dark bg-opacity-75 border border-secondary border-opacity-25 rounded-3 px-2 py-1 text-center"><div class="fs-5 fw-bold text-white">' + String(h).padStart(2, '0') + '</div><div style="font-size:10px">JAM</div></div>' +
                '<div class="bg-dark bg-opacity-75 border border-secondary border-opacity-25 rounded-3 px-2 py-1 text-center"><div class="fs-5 fw-bold text-white">' + String(m).padStart(2, '0') + '</div><div style="font-size:10px">MNT</div></div>' +
                '<div class="bg-dark bg-opacity-75 border border-secondary border-opacity-25 rounded-3 px-2 py-1 text-center"><div class="fs-5 fw-bold text-crimson">' + String(s).padStart(2, '0') + '</div><div style="font-size:10px">DTK</div></div>' +
                '</div>';
        }
        update();
        setInterval(update, 1000);
    });
})();
