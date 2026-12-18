@extends('layouts.app')
@section('title', 'Beranda — 818project Pencak Silat Scoring & VAR')

@section('content')
@php
    $waUrl = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo 818project, saya ingin konsultasi layanan Digital Scoring & VAR untuk kejuaraan Pencak Silat kami.');
@endphp

<!-- 1. HERO: BROADCAST-GRADE ARENA OPENING -->
<section class="hero-arena-wrap pt-4 pt-lg-5 pb-5">
    <div class="container-1440 position-relative">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <h1 class="font-combat mb-3" style="font-size: clamp(3rem, 5.4vw, 4.75rem); line-height: 0.96; color: var(--text-primary);">
                    DIGITAL SCORING &amp; VAR PENCAK SILAT
                </h1>

                <p class="text-muted-custom mb-4" style="font-size: 1.08rem; line-height: 1.68; max-width: 58ch;">
                    <strong>818project</strong> menyediakan perangkat lunak, jaringan LAN lokal, <strong>VAR 4-kamera 0.25x</strong>, dan tim operator onsite untuk menjalankan kejuaraan Pencak Silat sesuai regulasi PB IPSI dan PERSILAT.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 mb-5">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                        <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>Konsultasi Event
                    </a>
                    @if ($openEvents->count() > 0)
                        <a href="#agenda-terbuka" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">
                            Lihat Event Dibuka ({{ $openEvents->count() }})
                        </a>
                    @else
                        <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">
                            Buka Direktori Event ({{ $totalEvents }})
                        </a>
                    @endif
                    <a href="{{ route('scoring') }}" class="btn btn-link text-decoration-none fw-semibold px-2 py-2" style="color: var(--text-primary);">
                        Coba Demo Scoring &rarr;
                    </a>
                </div>

                <div class="hero-stat-strip tabular-nums">
                    <div class="hero-stat-cell">
                        <div class="font-combat fs-2 lh-1" style="color: var(--text-primary);">300+</div>
                        <div class="small text-muted-custom mt-1">Event Terlaksana</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fs-2 lh-1" style="color: var(--text-primary);">18+</div>
                        <div class="small text-muted-custom mt-1">Provinsi</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fs-2 lh-1" style="color: var(--text-primary);">25K+</div>
                        <div class="small text-muted-custom mt-1">Atlet Terdata</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fs-2 lh-1 text-success">99.9%</div>
                        <div class="small text-muted-custom mt-1">Uptime LAN GOR</div>
                    </div>
                </div>
            </div>

            <!-- Interactive Broadcast Scoreboard Preview -->
            <div class="col-lg-5">
                <div class="hero-showcase-card p-4">
                    <div class="text-center pb-3 mb-3 border-bottom" style="border-color: var(--border-hairline) !important;">
                        <img src="{{ asset('assets/img/logo-818project.png?v=20261218') }}" alt="Logo 818project Pencak Silat Scoring dan VAR" class="img-fluid mb-3" style="max-height: 195px; width: auto;">
                        <div class="d-flex align-items-center justify-content-between gap-2 text-start">
                            <div>
                                <div class="font-display fw-bold small lh-1" style="color: var(--text-primary);">Simulasi Papan Skor Arena</div>
                                <div class="font-mono text-muted-custom mt-1" style="font-size: 0.68rem;">CONTOH INTERAKTIF · GELANGGANG 1</div>
                            </div>
                            <span class="font-mono px-2 py-1 rounded-2 flex-shrink-0 text-nowrap" id="heroVarBadge" style="font-size: 0.68rem; background: var(--bg-subtle); border: 1px solid var(--border-hairline); color: var(--text-secondary);">LAN READY</span>
                        </div>
                    </div>

                    <div class="hero-mini-board p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center gap-1 mb-3 font-mono tabular-nums" style="font-size: 0.68rem;">
                            <span class="text-nowrap" style="color: #60a5fa; font-weight: 700;">SUDUT BIRU</span>
                            <span class="px-2 py-1 rounded-2 text-nowrap" style="background: var(--bg-subtle); color: var(--brand-gold-text); font-weight: 700;">BABAK 2 · 01:28</span>
                            <span class="text-nowrap" style="color: #f87171; font-weight: 700;">SUDUT MERAH</span>
                        </div>

                        <div class="row g-2 align-items-center text-center">
                            <div class="col-4">
                                <div class="score-well-blue py-3 font-combat" id="heroBlueScore" aria-live="polite" style="font-size: 3rem; line-height: 1;">24</div>
                            </div>
                            <div class="col-4">
                                <div class="font-mono text-muted-custom mb-2" style="font-size: 0.64rem; letter-spacing: 0.04em;">KONSENSUS JURI</div>
                                <div class="d-flex justify-content-center gap-1 font-mono" style="font-size: 0.68rem;">
                                    <span class="badge rounded-2" id="heroJ1" style="background: #2563eb;">J1</span>
                                    <span class="badge rounded-2" id="heroJ2" style="background: #2563eb;">J2</span>
                                    <span class="badge rounded-2" id="heroJ3" style="background: #334155;">J3</span>
                                </div>
                                <div class="font-mono mt-2" id="heroScoreLog" style="font-size: 0.66rem; color: var(--text-secondary);">Tendangan +2 sah</div>
                            </div>
                            <div class="col-4">
                                <div class="score-well-red py-3 font-combat" id="heroRedScore" aria-live="polite" style="font-size: 3rem; line-height: 1;">21</div>
                            </div>
                        </div>
                    </div>

                    <!-- Interactive Demo Controls -->
                    <div class="d-grid gap-2 mb-3">
                        <div class="hero-demo-grid">
                            <button type="button" class="btn-demo-chip is-blue" data-demo-score="blue" data-points="1" data-label="Pukulan +1 Biru">+1 Biru</button>
                            <button type="button" class="btn-demo-chip is-blue" data-demo-score="blue" data-points="2" data-label="Tendangan +2 Biru">+2 Biru</button>
                            <button type="button" class="btn-demo-chip is-red" data-demo-score="red" data-points="1" data-label="Pukulan +1 Merah">+1 Merah</button>
                            <button type="button" class="btn-demo-chip is-red" data-demo-score="red" data-points="2" data-label="Tendangan +2 Merah">+2 Merah</button>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn-demo-chip is-var flex-fill" id="heroVarToggle">
                                <i class="fa-solid fa-video me-1" aria-hidden="true"></i>Simulasi VAR 0.25x
                            </button>
                            <button type="button" class="btn-demo-chip" id="heroDemoReset" aria-label="Reset simulasi skor">Reset</button>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small text-muted-custom" style="border-color: var(--border-hairline) !important;">
                        <span>Server LAN · Tablet Juri 1–3 · Overlay OBS</span>
                        <a href="{{ route('scoring') }}" class="text-crimson fw-semibold text-decoration-none">Buka Konsol Penuh &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. EVENT AKAN DATANG -->
@if (($upcomingEvents ?? collect())->count() > 0)
<section class="py-5" id="agenda-akan-datang">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
                <h2 class="font-combat display-6 mb-1" style="color: var(--text-primary);">EVENT AKAN DATANG</h2>
                <p class="text-muted-custom mb-0">Kejuaraan terdekat yang menggunakan sistem Digital Scoring &amp; VAR 818project.</p>
            </div>
            <a href="{{ route('kejuaraan', ['status' => 'upcoming']) }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 py-2">Semua Agenda ({{ $totalEvents }}) &rarr;</a>
        </div>

        @php $upColClass = $upcomingEvents->count() >= 3 ? 'col-6 col-md-6 col-lg-4' : 'col-6 col-md-6'; @endphp
        <div class="row g-2 g-sm-3 g-md-4 event-grid-2col">
            @foreach ($upcomingEvents as $ev)
                <div class="{{ $upColClass }}">
                    <article class="bento-card glass-card-hover h-100 d-flex flex-column overflow-hidden">
                        <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->level }}</span>
                                <span class="badge bg-light text-dark fw-semibold rounded-pill px-3 py-2">
                                    {{ $ev->status_label }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-3 mt-2 event-poster-head" style="min-width:0;width:100%;">
                                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 event-poster-logo" style="width:64px;height:64px;padding:6px;background:rgba(255,255,255,0.96);">
                                    <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                </div>
                                <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                    <h3 class="font-combat fs-3 mb-0 text-white event-poster-title" style="line-height:1.12;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between event-card-body">
                            <div>
                                <p class="text-muted-custom mb-3 event-card-excerpt" style="font-size: 0.95rem;">{{ $ev->excerpt }}</p>
                                <ul class="list-unstyled small text-muted-custom mb-3 d-flex flex-column gap-2 event-card-meta">
                                    <li><i class="fa-solid fa-calendar text-crimson me-2" aria-hidden="true"></i><strong>Pelaksanaan:</strong> {{ $ev->date_display }}</li>
                                    <li><i class="fa-solid fa-location-dot text-crimson me-2" aria-hidden="true"></i><strong>Lokasi:</strong> {{ $ev->venue }}</li>
                                </ul>
                                <div class="mb-3 tabular-nums" data-countdown="{{ $ev->reg_deadline }}"></div>
                            </div>
                            <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-outline-light-custom rounded-3 fw-semibold w-100 py-2 event-card-cta">
                                Detail Event &rarr;
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 3. ARSIP EVENT TERPERCAYA -->
<section class="py-4">
    <div class="container-1440">
        <div class="pt-4 border-top" style="border-color: var(--border-hairline) !important;">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="small fw-semibold text-muted-custom">Dipercaya kejuaraan resmi tingkat daerah hingga nasional</span>
                <a href="{{ route('kejuaraan', ['status' => 'finished']) }}" class="small fw-semibold text-crimson text-decoration-none">Lihat Arsip Event &rarr;</a>
            </div>
            <div class="row g-3">
                @foreach ($recentFinishedEvents as $ev)
                    <div class="col-sm-6 col-lg-3">
                        <a href="{{ route('event.detail', $ev->slug) }}" class="hero-crest-pill h-100" title="{{ $ev->title }}">
                            <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3" style="width:46px;height:46px;padding:4px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.96)' : 'var(--bg-subtle)' }};">
                                <img src="{{ $ev->logo_url }}" alt="{{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                            </div>
                            <div class="flex-grow-1 min-w-0 overflow-hidden">
                                <div class="hero-crest-title">{{ $ev->title }}</div>
                                <div class="font-mono text-muted-custom text-truncate tabular-nums" style="font-size:0.72rem;">
                                    {{ $ev->date_display }}@if ($ev->contingents_count > 0) &middot; {{ $ev->contingents_count }} Kontingen @endif
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- 4. KEUNGGULAN OPERASIONAL (ASYMMETRIC BENTO GRID) -->
<section class="py-5" id="keunggulan-bento">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
                <div class="section-kicker mb-2"><i class="fa-solid fa-grid-2 text-crimson" aria-hidden="true"></i>ARSITEKTUR ARENA 818PROJECT</div>
                <h2 class="font-combat display-5 mb-1" style="color: var(--text-primary); line-height: 1.02;">
                    DIRANCANG UNTUK TEKANAN ARENA PERTANDINGAN
                </h2>
                <p class="text-muted-custom mb-0" style="font-size: 1rem; max-width: 58ch;">
                    Setiap komponen 818project dibangun untuk mencegah jeda penilaian, sengketa skor, dan antrean partai yang menumpuk di GOR.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('fitur') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 py-2 fw-semibold">Pelajari 11 Modul</a>
                <a href="{{ route('live-schedule') }}" class="btn btn-crimson btn-sm rounded-3 px-3 py-2 fw-semibold">Buka Live Schedule &rarr;</a>
            </div>
        </div>

        <div class="bento-grid">
            <!-- Tile 1: Wide Flagship LAN Architecture (7 cols) -->
            <div class="bento-tile bento-col-7 bento-tile-accent">
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div class="bento-tile-icon text-crimson"><i class="fa-solid fa-server" aria-hidden="true"></i></div>
                    <span class="bento-metric-pill"><span class="live-dot"></span>ZERO INTERNET DEPENDENCY · &lt;15ms LAN</span>
                </div>
                <div>
                    <h3 class="font-display fw-bold fs-4 mb-2" style="color: var(--text-primary);">Berjalan Penuh di Jaringan Lokal (LAN GOR)</h3>
                    <p class="text-muted-custom mb-3" style="font-size: 0.95rem; line-height: 1.6;">Tablet Juri 1–3, Konsol Dewan, layar LED arena, dan VAR terhubung langsung ke server lokal GOR sehingga tetap responsif walau internet venue terputus.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="bento-metric-pill">Tablet Juri 1–3</span>
                        <span class="bento-metric-pill">Konsol Dewan &amp; KP</span>
                        <span class="bento-metric-pill">Overlay OBS / YouTube</span>
                    </div>
                </div>
            </div>

            <!-- Tile 2: VAR 4-Kamera (5 cols) -->
            <div class="bento-tile bento-col-5">
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div class="bento-tile-icon text-gold"><i class="fa-solid fa-video" aria-hidden="true"></i></div>
                    <span class="bento-metric-pill text-gold">4-ANGLE · 0.25x SLOW-MO</span>
                </div>
                <div>
                    <h3 class="font-display fw-bold fs-4 mb-2" style="color: var(--text-primary);">VAR 4-Kamera Putar Ulang Presisi</h3>
                    <p class="text-muted-custom mb-0" style="font-size: 0.94rem; line-height: 1.6;">Dewan dan Ketua Pertandingan meninjau ulang jatuhan maupun pelanggaran dari empat sudut kamera sekaligus lengkap dengan catatan keputusan resmi.</p>
                </div>
            </div>

            <!-- Tile 3: PB IPSI & PERSILAT (4 cols) -->
            <div class="bento-tile bento-col-4">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="bento-tile-icon text-info"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></div>
                    <span class="bento-metric-pill">REGULASI TERBARU</span>
                </div>
                <div>
                    <h3 class="font-display fw-bold fs-5 mb-2" style="color: var(--text-primary);">Sesuai PB IPSI &amp; PERSILAT</h3>
                    <p class="text-muted-custom mb-0" style="font-size: 0.92rem; line-height: 1.58;">Konsensus 3 juri dalam jendela 2 detik, Tanding Prestasi &amp; Pemasalan, serta penilaian median Seni TGR dan Solo Kreatif.</p>
                </div>
            </div>

            <!-- Tile 4: Multi-Gelanggang & Operator Onsite (4 cols) -->
            <div class="bento-tile bento-col-4">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="bento-tile-icon text-success"><i class="fa-solid fa-people-group" aria-hidden="true"></i></div>
                    <span class="bento-metric-pill">MULTI-GELANGGANG</span>
                </div>
                <div>
                    <h3 class="font-display fw-bold fs-5 mb-2" style="color: var(--text-primary);">Tim Operator Onsite Siap Tempur</h3>
                    <p class="text-muted-custom mb-0" style="font-size: 0.92rem; line-height: 1.58;">Sinkronisasi antrean partai di 2–8 gelanggang sekaligus, didampingi teknisi 818project dari instalasi hingga penyerahan medali.</p>
                </div>
            </div>

            <!-- Tile 5: Rekap Medali & Sertifikat QR (4 cols) -->
            <div class="bento-tile bento-col-4">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <div class="bento-tile-icon text-crimson"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></div>
                    <span class="bento-metric-pill">REAL-TIME REKAP</span>
                </div>
                <div>
                    <h3 class="font-display fw-bold fs-5 mb-2" style="color: var(--text-primary);">Juara Umum &amp; Sertifikat QR</h3>
                    <p class="text-muted-custom mb-0" style="font-size: 0.92rem; line-height: 1.58;">Klasemen medali terkunci otomatis setelah partai final dan langsung terhubung ke cetak sertifikat bernomor seri QR.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. ALUR KEJUARAAN (3-PHASE SEQUENTIAL WORKFLOW) -->
<section class="py-5">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
                <h2 class="font-combat display-6 mb-1" style="color: var(--text-primary);">ALUR LENGKAP PRA-EVENT HINGGA PASCA-EVENT</h2>
                <p class="text-muted-custom mb-0">Satu alur data terhubung dari pendaftaran kontingen sampai cetak sertifikat QR.</p>
            </div>
            <a href="{{ route('fitur') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 py-2">Lihat Rincian 11 Modul &rarr;</a>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="phase-card">
                    <div>
                        <div class="phase-tag">TAHAP 1 · PRA-EVENT</div>
                        <h3 class="font-display fw-bold fs-4 mb-2" style="color: var(--text-primary);">Pendaftaran &amp; Drawing Bagan</h3>
                        <p class="text-muted-custom mb-0" style="font-size: 0.94rem;">Official kontingen mendaftarkan atlet mandiri, mengunggah berkas wajib, lalu panitia mengesahkan timbang badan dan mengacak bagan otomatis.</p>
                        <ul class="phase-list">
                            <li><i class="fa-solid fa-check text-info" aria-hidden="true"></i>Import Excel massal &amp; verifikasi berkas</li>
                            <li><i class="fa-solid fa-check text-info" aria-hidden="true"></i>ID Card digital dengan QR timbang badan</li>
                            <li><i class="fa-solid fa-check text-info" aria-hidden="true"></i>Bagan Prestasi &amp; Pemasalan multi-gelanggang</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="phase-card is-featured">
                    <div>
                        <div class="phase-tag" style="color: var(--brand-red);">TAHAP 2 · HARI-H ARENA</div>
                        <h3 class="font-display fw-bold fs-4 mb-2" style="color: var(--text-primary);">Scoring Digital, VAR &amp; Live Schedule</h3>
                        <p class="text-muted-custom mb-0" style="font-size: 0.94rem;">Layar LED gelanggang, tablet juri, konsol Dewan, dan overlay siaran YouTube/OBS bergerak serentak dengan antrean partai publik.</p>
                        <ul class="phase-list">
                            <li><i class="fa-solid fa-check text-crimson" aria-hidden="true"></i>Konsensus 3 juri &amp; penilaian Seni TGR median</li>
                            <li><i class="fa-solid fa-check text-crimson" aria-hidden="true"></i>VAR 4-kamera slow-motion 0.25x</li>
                            <li><i class="fa-solid fa-check text-crimson" aria-hidden="true"></i>Pemantauan partai publik di <a href="{{ route('live-schedule') }}" class="text-crimson fw-semibold text-decoration-none">Live Schedule</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="phase-card">
                    <div>
                        <div class="phase-tag">TAHAP 3 · PASCA-EVENT</div>
                        <h3 class="font-display fw-bold fs-4 mb-2" style="color: var(--text-primary);">Rekap Medali &amp; Sertifikat QR</h3>
                        <p class="text-muted-custom mb-0" style="font-size: 0.94rem;">Begitu partai final disahkan, klasemen Juara Umum langsung terkunci dan sertifikat pemenang siap cetak tanpa input ulang manual.</p>
                        <ul class="phase-list">
                            <li><i class="fa-solid fa-check text-success" aria-hidden="true"></i>Klasemen perolehan medali &amp; Juara Umum otomatis</li>
                            <li><i class="fa-solid fa-check text-success" aria-hidden="true"></i>Cetak massal sertifikat bernomor seri &amp; QR</li>
                            <li><i class="fa-solid fa-check text-success" aria-hidden="true"></i>Arsip hasil &amp; pembaruan peringkat atlet</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. AGENDA EVENT YANG SEDANG DIBUKA -->
@if ($openEvents->count() > 0)
<section class="py-5" id="agenda-terbuka">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
                <h2 class="font-combat display-6 mb-1" style="color: var(--text-primary);">PENDAFTARAN EVENT DIBUKA</h2>
                <p class="text-muted-custom mb-0">Pilih kejuaraan untuk mengunduh proposal, memeriksa kelas tanding/seni, dan mendaftarkan kontingen.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($liveEventsCount > 0)
                    <a href="{{ route('live-schedule') }}" class="btn btn-crimson btn-sm rounded-3 px-3 py-2">
                        <span class="live-dot me-1"></span>{{ $liveEventsCount }} Event Sedang Live
                    </a>
                @endif
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3 py-2">Semua Kejuaraan ({{ $totalEvents }}) &rarr;</a>
            </div>
        </div>

        <div class="row g-2 g-sm-3 g-md-4 event-grid-2col">
            @foreach ($openEvents as $ev)
                <div class="col-6 col-md-6 col-lg-4">
                    <article class="bento-card glass-card-hover h-100 d-flex flex-column overflow-hidden">
                        <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->level }}</span>
                                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-2">
                                    {{ $ev->status_label }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-3 mt-2 event-poster-head" style="min-width:0;width:100%;">
                                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 event-poster-logo" style="width:58px;height:58px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.95)' : 'rgba(15,23,42,0.55)' }};">
                                    <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                </div>
                                <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                    <h3 class="font-combat fs-4 mb-0 text-white event-poster-title" style="line-height:1.15;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between event-card-body">
                            <div>
                                <p class="small text-muted-custom mb-3 event-card-excerpt">{{ $ev->excerpt }}</p>
                                <ul class="list-unstyled small text-muted-custom mb-3 d-flex flex-column gap-1 event-card-meta">
                                    <li><i class="fa-solid fa-calendar text-crimson me-2" aria-hidden="true"></i><strong>Pelaksanaan:</strong> {{ $ev->date_display }}</li>
                                    <li><i class="fa-solid fa-hourglass-half text-gold me-2" aria-hidden="true"></i><strong>Tutup Daftar:</strong> {{ $ev->reg_deadline_display }}</li>
                                    <li><i class="fa-solid fa-location-dot text-crimson me-2" aria-hidden="true"></i><strong>Lokasi:</strong> {{ $ev->venue }}</li>
                                </ul>
                                <div class="mb-3 tabular-nums" data-countdown="{{ $ev->reg_deadline }}"></div>
                            </div>
                            <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-crimson rounded-3 fw-semibold w-100 py-2 event-card-cta">
                                Daftar Kontingen &rarr;
                            </a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 7. DIRECT CLOSING CTA BAND -->
<section class="py-4">
    <div class="container-1440">
        <div class="cta-arena-band d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4">
            <div style="max-width: 60ch;">
                <h2 class="font-combat display-5 mb-2" style="color: var(--text-primary); line-height: 1.02;">SIAPKAN GELANGGANG KEJUARAAN ANDA</h2>
                <p class="text-muted-custom mb-0" style="font-size: 1rem;">
                    Sampaikan jumlah gelanggang, target peserta, dan tanggal pelaksanaan untuk mendapatkan estimasi perangkat, VAR 4-kamera, serta tim operator arena.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                    <i class="fa-brands fa-whatsapp me-2" aria-hidden="true"></i>Konsultasi via WhatsApp
                </a>
                <a href="{{ route('tentang') }}" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">Profil &amp; Kontak</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var blueEl = document.getElementById('heroBlueScore');
    var redEl = document.getElementById('heroRedScore');
    var logEl = document.getElementById('heroScoreLog');
    var varBadge = document.getElementById('heroVarBadge');
    var varBtn = document.getElementById('heroVarToggle');
    var resetBtn = document.getElementById('heroDemoReset');
    var j1 = document.getElementById('heroJ1');
    var j2 = document.getElementById('heroJ2');
    var j3 = document.getElementById('heroJ3');
    if (!blueEl || !redEl) return;

    var blueScore = 24;
    var redScore = 21;
    var varActive = false;

    function setJudges(color) {
        var activeBg = color === 'blue' ? '#2563eb' : '#dc2626';
        j1.style.background = activeBg;
        j2.style.background = activeBg;
        j3.style.background = '#334155';
    }

    document.querySelectorAll('[data-demo-score]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var side = btn.getAttribute('data-demo-score');
            var pts = parseInt(btn.getAttribute('data-points'), 10) || 1;
            var label = btn.getAttribute('data-label') || 'Poin sah';
            if (side === 'blue') {
                blueScore += pts;
                blueEl.textContent = blueScore;
                setJudges('blue');
            } else {
                redScore += pts;
                redEl.textContent = redScore;
                setJudges('red');
            }
            if (logEl) logEl.textContent = label + ' · Konsensus 2/3';
        });
    });

    if (varBtn) {
        varBtn.addEventListener('click', function () {
            varActive = !varActive;
            varBtn.classList.toggle('is-active', varActive);
            if (varActive) {
                varBadge.textContent = 'VAR REVIEW 0.25x';
                varBadge.style.color = 'var(--brand-gold-text)';
                varBadge.style.borderColor = 'rgba(217, 119, 6, 0.55)';
                if (logEl) logEl.textContent = 'Dewan meninjau 4 kamera';
            } else {
                varBadge.textContent = 'LAN READY';
                varBadge.style.color = '';
                varBadge.style.borderColor = '';
                if (logEl) logEl.textContent = 'Keputusan VAR disahkan';
            }
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            blueScore = 24;
            redScore = 21;
            varActive = false;
            blueEl.textContent = blueScore;
            redEl.textContent = redScore;
            setJudges('blue');
            varBtn.classList.remove('is-active');
            varBadge.textContent = 'LAN READY';
            varBadge.style.color = '';
            varBadge.style.borderColor = '';
            if (logEl) logEl.textContent = 'Tendangan +2 sah';
        });
    }
});
</script>
@endpush
