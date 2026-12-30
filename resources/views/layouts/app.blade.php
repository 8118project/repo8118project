<!DOCTYPE html>
<html lang="id" data-theme="dark" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('silat.site_full_name')) | {{ config('silat.site_full_name') }}</title>
    <meta name="description" content="@yield('desc', config('silat.tagline'))">
    <meta name="keywords" content="818project, 818-project, digital scoring pencak silat, VAR pencak silat, scoring pencak silat PB IPSI, papan skor pencak silat, kejuaraan pencak silat">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- OpenGraph & WhatsApp Share Preview -->
    <meta property="og:site_name" content="818project Pencak Silat Scoring & VAR">
    <meta property="og:title" content="@yield('title', config('silat.site_full_name'))">
    <meta property="og:description" content="@yield('desc', config('silat.tagline'))">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('assets/img/logo-818project.png?v=20261219') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', config('silat.site_full_name'))">
    <meta name="twitter:description" content="@yield('desc', config('silat.tagline'))">
    <meta name="twitter:image" content="{{ asset('assets/img/logo-818project.png?v=20261219') }}">

    @php
        $orgSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => '818project — Pencak Silat Digital Scoring & VAR',
            'url' => 'https://818-project.com',
            'logo' => 'https://818-project.com/assets/img/logo-818project.png',
            'sameAs' => [config('silat.ig_url'), config('silat.youtube_url')],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => '+62-815-7599-8118',
                'contactType' => 'customer service',
                'areaServed' => 'ID',
                'availableLanguage' => 'Indonesian',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo-818project.png?v=20261219') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=JetBrains+Mono:wght@500;700&family=Source+Sans+3:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/modern-818.css?v=20261227a') }}" rel="stylesheet">
    <script>
        window.APP_BASE_URL = @json(url('/'));
        (function () {
            var t = localStorage.getItem('theme_818') || 'dark';
            document.documentElement.setAttribute('data-theme', t);
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
</head>
<body>
<div class="arena-red-aura" aria-hidden="true">
    <span class="aura-beam aura-beam-1"></span>
    <span class="aura-beam aura-beam-2"></span>
    <span class="aura-beam aura-beam-3"></span>
</div>
<div class="grain-overlay" aria-hidden="true"></div>
<div id="scrollProgressBar"></div>

@php
    $user = session('user_818');
    $isAdminSession = is_array($user) && in_array($user['role'] ?? '', ['super_admin', 'event_admin'], true);
    $dashboardHomeUrl = $isAdminSession ? route('dashboard.events') : route('dashboard');
    $waUrl = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo 818project, saya ingin konsultasi mengenai layanan Pencak Silat Digital Scoring & VAR.');
@endphp

<!-- Full-Width Modern Frosted Sticky Navbar -->
<header class="site-navbar fixed-top" id="siteNavbar">
    <div class="container-1440 d-flex align-items-center justify-content-between gap-2 gap-xxl-3">
        <!-- Brand -->
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none flex-shrink-0">
            <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="brand-logo-img">
            <div class="d-none d-sm-block">
                <span class="brand-title">818<span class="text-crimson">PROJECT</span></span>
                <span class="brand-sub">SCORING SYSTEM DAN VAR</span>
            </div>
        </a>

        <!-- Centered Clean Links -->
        <nav class="d-none d-xl-flex align-items-center gap-1">
            <a href="{{ route('home') }}" class="nav-item-link {{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('live-display.active') }}" class="nav-item-link nav-live-pill {{ request()->routeIs('live-display.active', 'live-schedule.event', 'live-schedule.display') ? 'active' : '' }}"><span class="live-dot"></span>Live Partai</a>
            <a href="{{ route('live-schedule') }}" class="nav-item-link {{ request()->routeIs('live-schedule') ? 'active' : '' }}">Live Schedule</a>
            <a href="{{ route('scoring') }}" class="nav-item-link {{ request()->routeIs('scoring') ? 'active' : '' }}">Scoring &amp; VAR</a>
            <a href="{{ route('fitur') }}" class="nav-item-link {{ request()->routeIs('fitur') ? 'active' : '' }}">Fitur</a>
            <a href="{{ route('kejuaraan') }}" class="nav-item-link {{ request()->routeIs('kejuaraan', 'event.detail') ? 'active' : '' }}">Kejuaraan</a>
            <a href="{{ route('peringkat') }}" class="nav-item-link {{ request()->routeIs('peringkat', 'atlet.detail') ? 'active' : '' }}">Peringkat</a>
            <a href="{{ route('berita') }}" class="nav-item-link {{ request()->routeIs('berita', 'berita.detail') ? 'active' : '' }}">Berita</a>
            <a href="{{ route('tentang') }}" class="nav-item-link {{ request()->routeIs('tentang') ? 'active' : '' }}">Tentang</a>
        </nav>

        <!-- Right Controls -->
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <button type="button" class="btn-icon-ghost" id="themeToggleBtn" title="Ganti Tema" aria-label="Ganti tema tampilan">
                <i class="fa-solid fa-sun theme-icon-sun" aria-hidden="true"></i>
                <i class="fa-solid fa-moon theme-icon-moon" aria-hidden="true"></i>
            </button>
            @if ($user)
                <a href="{{ $dashboardHomeUrl }}" class="btn btn-crimson btn-sm rounded-3 px-3 py-2 d-none d-sm-inline-flex align-items-center gap-2">
                    <i class="fa-solid {{ $isAdminSession ? 'fa-calendar-days' : 'fa-gauge-high' }}" aria-hidden="true"></i><span>{{ $isAdminSession ? 'Kelola Event' : 'Dashboard' }}</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 py-2 d-none d-md-inline-flex align-items-center gap-2">
                    <span>Masuk</span>
                </a>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson btn-sm rounded-3 px-3 py-2 d-none d-sm-inline-flex align-items-center gap-2">
                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i><span>Konsultasi</span>
                </a>
            @endif
            <button class="btn-icon-ghost d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenuDrawer" aria-label="Buka menu navigasi">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Drawer -->
<div class="offcanvas offcanvas-end mobile-drawer" tabindex="-1" id="mobileMenuDrawer">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25 py-2-5 px-3">
        <div class="d-flex align-items-center gap-2">
            <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" style="height:40px;width:auto;object-fit:contain;">
            <div class="lh-1">
                <div class="font-display fw-bold fs-5 text-white">818<span class="text-crimson">PROJECT</span></div>
                <div class="font-mono text-muted-custom mt-1" style="font-size:0.6rem;letter-spacing:0.08em;">SCORING &amp; VAR PENCAK SILAT</div>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between px-3 py-2 overflow-y-auto">
        <nav class="d-flex flex-column" style="gap:6px;" aria-label="Menu Mobile">
            <a href="{{ route('home') }}" class="drawer-link {{ request()->routeIs('home') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-house"></i></span>
                <span class="flex-grow-1">Beranda</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('live-display.active') }}" class="drawer-link {{ request()->routeIs('live-display.active', 'live-schedule.event', 'live-schedule.display') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-tower-broadcast text-danger"></i></span>
                <span class="flex-grow-1">Live Partai (Display)</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('live-schedule') }}" class="drawer-link {{ request()->routeIs('live-schedule') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-calendar-check"></i></span>
                <span class="flex-grow-1">Live Schedule</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('scoring') }}" class="drawer-link {{ request()->routeIs('scoring') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-tv"></i></span>
                <span class="flex-grow-1">Scoring &amp; VAR</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('fitur') }}" class="drawer-link {{ request()->routeIs('fitur') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-layer-group"></i></span>
                <span class="flex-grow-1">Fitur &amp; Modul</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('kejuaraan') }}" class="drawer-link {{ request()->routeIs('kejuaraan', 'event.detail') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-trophy"></i></span>
                <span class="flex-grow-1">Kejuaraan</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('peringkat') }}" class="drawer-link {{ request()->routeIs('peringkat', 'atlet.detail') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-medal"></i></span>
                <span class="flex-grow-1">Peringkat Atlet</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('berita') }}" class="drawer-link {{ request()->routeIs('berita', 'berita.detail') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-newspaper"></i></span>
                <span class="flex-grow-1">Berita</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
            <a href="{{ route('tentang') }}" class="drawer-link {{ request()->routeIs('tentang') ? 'active' : '' }}">
                <span class="drawer-icon"><i class="fa-solid fa-circle-info"></i></span>
                <span class="flex-grow-1">Tentang Kami</span>
                <i class="fa-solid fa-chevron-right drawer-chevron"></i>
            </a>
        </nav>
        <div class="pt-2 mt-2 border-top border-secondary border-opacity-25 d-grid gap-2">
            <a href="{{ $user ? $dashboardHomeUrl : route('login') }}" class="btn btn-crimson fw-bold rounded-3 py-2 small">
                <i class="fa-solid {{ $user ? ($isAdminSession ? 'fa-calendar-days' : 'fa-gauge-high') : 'fa-right-to-bracket' }} me-2"></i>{{ $user ? ($isAdminSession ? 'Kelola Event' : 'Dashboard Kontingen') : 'Masuk Portal Kontingen' }}
            </a>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-outline-light-custom fw-semibold rounded-3 py-2 small">
                <i class="fa-brands fa-whatsapp text-success me-2"></i>Konsultasi Event via WhatsApp
            </a>
        </div>
    </div>
</div>

<main id="mainContent">
    @yield('content')
</main>

<!-- Minimalist Modern SaaS Footer -->
<footer class="site-footer" id="contact">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="{{ asset('assets/img/logo-818project.png?v=20261219') }}" alt="818project" class="brand-logo-footer">
                    <div class="d-inline-flex flex-column">
                        <div class="font-display fw-bold fs-4 lh-1" style="letter-spacing:0.02em;">818<span class="text-crimson">PROJECT</span></div>
                        <div class="font-mono text-muted-custom w-100" style="font-size:0.51rem;letter-spacing:0;white-space:nowrap;text-align:justify;text-align-last:justify;margin-top:3px;">PENCAK SILAT SCORING &amp; VAR</div>
                    </div>
                </div>
                <p class="small text-muted-custom mb-4 lh-lg">
                    Infrastruktur Digital Scoring, VAR 4-Kamera, dan Portal Kejuaraan Pencak Silat sesuai peraturan dan regulasi PB IPSI dan PERSILAT terbaru.
                </p>
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson btn-sm rounded-3 px-4 py-2">
                    <i class="fa-brands fa-whatsapp me-2"></i>Hubungi Tim 818project
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6 class="footer-heading">Platform</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('live-schedule') }}">Live Schedule</a></li>
                    <li><a href="{{ route('scoring') }}">Scoring &amp; VAR</a></li>
                    <li><a href="{{ route('fitur') }}">Modul Fitur</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <h6 class="footer-heading">Kompetisi</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('kejuaraan') }}">Direktori Kejuaraan</a></li>
                    <li><a href="{{ route('peringkat') }}">Peringkat Atlet</a></li>
                    <li><a href="{{ route('berita') }}">Berita &amp; Regulasi</a></li>
                    <li><a href="{{ route('login') }}">Portal Kontingen</a></li>
                </ul>
            </div>
            <div class="col-md-4 col-lg-3">
                <h6 class="footer-heading">Kontak &amp; Tampilan</h6>
                <ul class="footer-contact-list">
                    <li><i class="fa-solid fa-location-dot text-crimson"></i> {{ config('silat.address') }}</li>
                    <li><i class="fa-brands fa-whatsapp text-success"></i> <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.phone') }}</a></li>
                    <li><i class="fa-brands fa-whatsapp text-success"></i> <a href="https://wa.me/{{ config('silat.wa_2') }}?text={{ rawurlencode('Halo 818project, saya ingin konsultasi mengenai layanan Pencak Silat Digital Scoring & VAR.') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.phone_2') }}</a></li>
                    <li><i class="fa-solid fa-envelope text-warning"></i> <a href="mailto:{{ config('silat.email') }}" class="text-reset text-decoration-none">{{ config('silat.email') }}</a></li>
                    <li><i class="fa-brands fa-instagram" style="color:#f472b6;"></i> <a href="{{ config('silat.ig_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.ig') }}</a></li>
                    <li><i class="fa-brands fa-youtube text-danger"></i> <a href="{{ config('silat.youtube_url') }}" target="_blank" rel="noopener" class="text-reset text-decoration-none">{{ config('silat.youtube') }}</a></li>
                </ul>
                <div class="mt-3 d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light-custom rounded-3 px-3" data-set-theme="dark"><i class="fa-solid fa-moon me-1"></i>Gelap</button>
                    <button type="button" class="btn btn-sm btn-outline-light-custom rounded-3 px-3" data-set-theme="light"><i class="fa-solid fa-sun me-1"></i>Terang</button>
                </div>
            </div>
        </div>
        <hr class="border-secondary border-opacity-25 my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small text-muted-custom">
            <div>&copy; {{ config('silat.year') }} <strong>818project Pencak Silat Scoring &amp; VAR</strong>.</div>
            <div class="font-mono" style="font-size:0.74rem;">PRESISI PENILAIAN &middot; TRANSPARANSI VAR</div>
            <a href="#mainContent" class="text-decoration-none text-crimson fw-semibold">Ke Atas &uarr;</a>
        </div>
    </div>
</footer>

<div class="floating-nav-dock">
    <a href="{{ route('home') }}" id="btnMobileHome" class="btn-mobile-home d-lg-none {{ request()->routeIs('home') ? '' : 'always-show show' }}" data-is-home="{{ request()->routeIs('home') ? '1' : '0' }}" title="Kembali ke Beranda" aria-label="Kembali ke Beranda"><i class="fa-solid fa-house" aria-hidden="true"></i></a>
    <button type="button" id="btnBackToTop" class="btn-back-top" title="Kembali ke atas" aria-label="Kembali ke atas"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></button>
</div>
<div class="position-fixed bottom-0 start-50 translate-middle-x p-3" style="z-index: 1090;">
    <div id="globalToast" class="toast align-items-center text-bg-dark border border-danger border-opacity-50" role="alert">
        <div class="d-flex">
            <div class="toast-body fw-medium" id="globalToastMsg">{{ session('toast', 'Berhasil!') }}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

@stack('modals')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#mainContent .modal').forEach(function (m) {
        document.body.appendChild(m);
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.29/dist/lenis.min.js"></script>
<script src="{{ asset('assets/js/app.js?v=20261219a') }}"></script>
<script type="module" src="{{ asset('assets/js/motion-cards.js?v=20261218o') }}"></script>
@if (session('toast'))
<script>document.addEventListener('DOMContentLoaded', function(){ showToast818(@json(session('toast'))); });</script>
@endif
@stack('scripts')
</body>
</html>
