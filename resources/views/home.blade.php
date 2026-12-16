@extends('layouts.app')
@section('title', 'Beranda — 818project Pencak Silat Scoring & VAR')

@section('content')
@php
    $waUrl = 'https://wa.me/' . config('silat.wa') . '?text=' . rawurlencode('Halo 818project, saya ingin konsultasi layanan Digital Scoring & VAR untuk kejuaraan Pencak Silat kami.');
@endphp

<!-- 1. FLAGSHIP COMPANY PROFILE HERO -->
<section class="hero-arena-wrap pt-4 pt-lg-5 pb-4">
    <div class="container-1440 position-relative">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <h1 class="font-combat fw-bold mb-3" style="font-size: clamp(2.55rem, 4.6vw, 4.1rem); line-height: 1.02; letter-spacing: -0.015em; color: var(--text-primary);">
                    MITRA TEKNOLOGI DIGITAL SCORING &amp; VAR PENCAK SILAT
                </h1>

                <p class="text-muted-custom mb-4" style="font-size: 1.02rem; line-height: 1.72; max-width: 620px;">
                    <strong>818project</strong> menghadirkan infrastruktur teknologi kejuaraan Pencak Silat menyeluruh—mulai dari pendaftaran online, drawing bagan otomatis, penilaian digital multi-gelanggang, <strong>Video Assistant Referee (VAR) 4-kamera</strong>, hingga tim operator onsite di GOR.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-5">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                        <i class="fa-brands fa-whatsapp me-2"></i>Konsultasi Event Gratis
                    </a>
                    @if ($openEvents->count() > 0)
                        <a href="#agenda-terbuka" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">
                            Event Dibuka ({{ $openEvents->count() }})
                        </a>
                    @else
                        <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">
                            Direktori Event ({{ $totalEvents }})
                        </a>
                    @endif
                    <a href="{{ route('scoring') }}" class="btn btn-link text-decoration-none fw-semibold px-3 py-2" style="color: var(--text-primary);">
                        Lihat Demo Scoring &amp; VAR &rarr;
                    </a>
                </div>

                <div class="hero-stat-strip">
                    <div class="hero-stat-cell">
                        <div class="font-combat fw-bold fs-2 lh-1" style="color: var(--text-primary);">300+</div>
                        <div class="small text-muted-custom mt-1 font-mono" style="font-size:0.75rem;">Event Sukses</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fw-bold fs-2 lh-1" style="color: var(--text-primary);">18+</div>
                        <div class="small text-muted-custom mt-1 font-mono" style="font-size:0.75rem;">Provinsi</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fw-bold fs-2 lh-1" style="color: var(--text-primary);">25K+</div>
                        <div class="small text-muted-custom mt-1 font-mono" style="font-size:0.75rem;">Atlet Terdata</div>
                    </div>
                    <div class="hero-stat-cell">
                        <div class="font-combat fw-bold fs-2 lh-1 text-success">99.9%</div>
                        <div class="small text-muted-custom mt-1 font-mono" style="font-size:0.75rem;">Stabilitas LAN</div>
                    </div>
                </div>
            </div>

            <!-- Interactive Broadcast Console & Brand Showcase -->
            <div class="col-lg-5">
                <div class="hero-showcase-card p-4">
                    <!-- Centerpiece Emblem -->
                    <div class="text-center py-2">
                        <img src="{{ asset('assets/img/logo-818project.png') }}" alt="Logo 818project Pencak Silat Scoring dan VAR" class="img-fluid mb-3" style="max-height: 150px;">
                        <h5 class="font-display fw-bold mb-1" style="color: var(--text-primary);">Perangkat, Software &amp; Operator Siap Tempur</h5>
                        <p class="small text-muted-custom mb-3">Ekosistem lengkap dari pendaftaran, drawing, scoring LED, hingga VAR di GOR.</p>
                    </div>

                    <!-- Mini Broadcast Scoreboard Telemetry Preview -->
                    <div class="hero-mini-board p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 font-mono" style="font-size:0.68rem;">
                            <span class="text-info fw-bold">SUDUT BIRU</span>
                            <span class="badge bg-dark border border-secondary text-gold">BABAK 2 · 01:28</span>
                            <span class="text-crimson fw-bold">SUDUT MERAH</span>
                        </div>
                        <div class="row g-2 align-items-center text-center">
                            <div class="col-4">
                                <div class="rounded-3 py-2 font-combat fw-bold fs-2 text-white" style="background: linear-gradient(135deg, #1d4ed8, #1e3a8a); box-shadow: inset 0 1px 0 rgba(255,255,255,0.2);">24</div>
                            </div>
                            <div class="col-4">
                                <div class="small font-mono text-muted-custom mb-1" style="font-size:0.64rem;">KONSENSUS JURI</div>
                                <div class="d-flex justify-content-center gap-1 font-mono" style="font-size:0.65rem;">
                                    <span class="badge bg-primary">J1</span>
                                    <span class="badge bg-primary">J2</span>
                                    <span class="badge bg-secondary bg-opacity-50">J3</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="rounded-3 py-2 font-combat fw-bold fs-2 text-white" style="background: linear-gradient(135deg, #dc2626, #991b1b); box-shadow: inset 0 1px 0 rgba(255,255,255,0.2);">21</div>
                            </div>
                        </div>
                    </div>

                    <!-- Ecosystem Feature Chips -->
                    <div class="row g-2 font-mono" style="font-size:0.7rem;">
                        <div class="col-6"><div class="px-2 py-2 rounded-3 bg-dark bg-opacity-75 border border-secondary border-opacity-25 text-center"><i class="fa-solid fa-server text-crimson me-1"></i>Server Lokal LAN</div></div>
                        <div class="col-6"><div class="px-2 py-2 rounded-3 bg-dark bg-opacity-75 border border-secondary border-opacity-25 text-center"><i class="fa-solid fa-tablet-screen-button text-info me-1"></i>Tablet Juri 1–3</div></div>
                        <div class="col-6"><div class="px-2 py-2 rounded-3 bg-dark bg-opacity-75 border border-secondary border-opacity-25 text-center"><i class="fa-solid fa-video text-warning me-1"></i>VAR 0.25x Replay</div></div>
                        <div class="col-6"><div class="px-2 py-2 rounded-3 bg-dark bg-opacity-75 border border-secondary border-opacity-25 text-center"><i class="fa-solid fa-tv text-success me-1"></i>OBS Broadcast</div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 1b. AGENDA EVENT AKAN DATANG -->
@if (($upcomingEvents ?? collect())->count() > 0)
<section class="pt-3 pb-4" id="agenda-akan-datang">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div>
                <h2 class="font-combat fw-bold display-6 mb-0">EVENT AKAN DATANG</h2>
                <p class="small text-muted-custom mb-0 mt-1">Kejuaraan terdekat yang siap dilaksanakan bersama sistem Digital Scoring &amp; VAR 818project.</p>
            </div>
            <a href="{{ route('kejuaraan', ['status' => 'upcoming']) }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Lihat Semua Agenda ({{ $totalEvents }}) &rarr;</a>
        </div>

        <div class="row g-4">
            @foreach ($upcomingEvents as $ev)
                <div class="col-md-6">
                    <div class="bento-card glass-card-hover h-100 d-flex flex-column overflow-hidden border border-info border-opacity-50">
                        <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->level }}</span>
                                <span class="badge bg-info text-dark fw-bold rounded-pill px-3 py-2">
                                    <i class="fa-solid fa-calendar-check me-1"></i>{{ $ev->status_label }}
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:68px;height:68px;padding:6px;background:rgba(255,255,255,0.95);border:1px solid rgba(255,255,255,0.2);">
                                    <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                </div>
                                <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                    <h5 class="font-combat fw-bold fs-4 mb-0 text-white" style="line-height:1.2;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                            <div>
                                <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                <ul class="list-unstyled small text-muted-custom mb-3 d-flex flex-column gap-1 font-mono">
                                    <li><i class="fa-solid fa-calendar text-info me-2"></i><strong>Pelaksanaan:</strong> {{ $ev->date_display }}</li>
                                    <li><i class="fa-solid fa-location-dot text-crimson me-2"></i><strong>Lokasi:</strong> {{ $ev->venue }}</li>
                                </ul>
                                <div class="mb-3" data-countdown="{{ $ev->reg_deadline }}"></div>
                            </div>
                            <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-outline-info rounded-pill fw-semibold w-100">
                                Lihat Detail Event, Proposal &amp; Jadwal &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- 1c. TRUSTED REAL EVENTS CREST STRIP / ARSIP EVENT -->
<section class="py-4">
    <div class="container-1440">
        <div class="pt-4 border-top border-secondary border-opacity-25">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="small font-mono text-muted-custom text-uppercase"><i class="fa-solid fa-trophy text-gold me-2"></i>Dipercaya Event Resmi &amp; Kejuaraan Besar</span>
                <a href="{{ route('kejuaraan') }}" class="small font-mono text-info text-decoration-none">Lihat Semua Arsip Event &rarr;</a>
            </div>
            <div class="row g-3">
                @foreach ([
                    ['porprov-jateng-xvii-2026', 'porprov-jateng-xvii-2026.png', 'PORPROV XVII Jateng 2026', '35 Kab/Kota · 22 Kelas'],
                    ['piala-panglima-2026', 'piala-panglima-2026.png', 'Piala Panglima 2026', '1.780 Atlet · 242 Kontingen'],
                    ['batu-championship-3-2026', 'batu-championship-3-2026.png', 'Batu Championship 3', '1.604 Atlet · 106 Kontingen'],
                    ['irj-championship-2026', 'irj-championship-2026.png', 'IRJ Championship 2026', '1.577 Atlet · 165 Kontingen'],
                    ['surabaya-championship-2-2026', 'surabaya-championship-2-2026.jpg', 'Surabaya Championship 2', '1.234 Atlet · 122 Kontingen'],
                    ['purwokerto-championship-4-2026', 'purwokerto-championship-4-2026.png', 'Purwokerto Championship 4', '1.189 Atlet · 130 Kontingen'],
                    ['dandim-cup-jepara-ii-2026', 'dandim-cup-jepara-ii-2026.png', 'Dandim Cup Jepara II 2026', '1.164 Atlet · 861 Partai'],
                    ['gedungsongo-championship-2026', 'gedungsongo-championship-2026.png', 'Gedungsongo Championship', '1.000 Atlet · 120 Kontingen'],
                ] as $crest)
                    <div class="col-sm-6 col-lg-3">
                        <a href="{{ route('event.detail', $crest[0]) }}" class="hero-crest-pill h-100">
                            <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3" style="width:48px;height:48px;padding:4px;background:rgba(255,255,255,0.95);">
                                <img src="{{ asset('assets/img/events/' . $crest[1]) }}" alt="{{ $crest[2] }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                            </div>
                            <div class="min-w-0">
                                <div class="fw-bold small text-truncate">{{ $crest[2] }}</div>
                                <div class="font-mono text-muted-custom" style="font-size:0.7rem;">{{ $crest[3] }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- 2. KEUNGGULAN UTAMA 818PROJECT -->
<section class="py-5">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div>
                <h2 class="font-combat fw-bold display-6 mb-1">KEUNGGULAN TEKNOLOGI &amp; OPERASIONAL</h2>
                <p class="text-muted-custom small mb-0">Dirancang khusus untuk meniadakan hambatan klasik panitia dan menjamin objektivitas penuh di setiap partai.</p>
            </div>
        </div>

        <div class="row g-3">
            @foreach ([
                ['01', '100% Stabil di Jaringan Lokal (LAN)', 'Scoring Juri 1–3, Konsol Dewan, Display LED, dan VAR berjalan di jaringan lokal GOR sehingga bebas lag meski internet venue tidak stabil.'],
                ['02', 'VAR 4-Kamera Slow-Motion 0.25x', 'Validasi instan setiap dugaan jatuhan dan pelanggaran krusial dengan putar ulang multi-sudut serta log keputusan resmi Dewan.'],
                ['03', 'Regulasi PB IPSI & PERSILAT Terbaru', 'Mendukung konsensus 3 juri (jendela 2 detik), Tanding Prestasi & Pemasalan, serta Seni TGR (Tunggal, Ganda, Regu, Solo Kreatif).'],
                ['04', 'Dukungan Multi-Event & Tim Onsite', 'Mampu menjalankan beberapa kejuaraan secara bersamaan dengan live match schedule terpisah dan didampingi teknisi berpengalaman.'],
            ] as $adv)
                <div class="col-md-6 col-lg-3">
                    <div class="bento-card glass-card-hover p-4 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="font-mono small text-crimson fw-bold mb-3">{{ $adv[0] }}</div>
                            <h5 class="font-display fw-bold fs-5 mb-2">{{ $adv[1] }}</h5>
                            <p class="small text-muted-custom mb-0 lh-base">{{ $adv[2] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- 3. INFORMASI FITUR-FITUR LENGKAP (BENTO GRID) -->
<section class="py-5">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div>
                <h2 class="font-combat fw-bold display-6 mb-0">FITUR LENGKAP DARI PRA-EVENT HINGGA PASCA-EVENT</h2>
            </div>
            <a href="{{ route('fitur') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Detail 11 Modul &rarr;</a>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="bento-card glass-card-hover p-4 h-100">
                    <div class="font-mono small text-info fw-bold mb-2">01 · PRA-EVENT</div>
                    <h4 class="font-display fw-bold mb-2">Pendaftaran Online, Portal Kontingen &amp; Drawing Bagan</h4>
                    <p class="small text-muted-custom mb-3">Manajer kontingen mendaftarkan atlet mandiri, unggah berkas wajib, verifikasi pembayaran, scan QR timbang badan, hingga generate bagan gugur &amp; jadwal multi-gelanggang dalam hitungan menit.</p>
                    <div class="d-flex flex-wrap gap-2 small font-mono">
                        <span class="badge bg-dark border border-secondary border-opacity-50">Import Excel Massal</span>
                        <span class="badge bg-dark border border-secondary border-opacity-50">ID Card Digital QR</span>
                        <span class="badge bg-dark border border-secondary border-opacity-50">Bagan Prestasi &amp; Pemasalan</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="bento-card glass-card-hover p-4 h-100" style="border-color: rgba(225,29,72,0.32);">
                    <div class="font-mono small text-crimson fw-bold mb-2">02 · HARI-H PERTANDINGAN</div>
                    <h4 class="font-display fw-bold mb-2">Digital Scoring Tanding/Seni, Konsol Dewan &amp; VAR 4-Kamera</h4>
                    <p class="small text-muted-custom mb-3">Tampilan LED arena tajam berstandar broadcast, tablet juri responsif, panel Ketua Pertandingan/Dewan, overlay live streaming OBS/YouTube, serta sinkronisasi jadwal &amp; skor live ke halaman Live Match.</p>
                    <div class="d-flex flex-wrap gap-2 small font-mono">
                        <span class="badge bg-dark border border-secondary border-opacity-50">Konsensus 3 Juri</span>
                        <span class="badge bg-dark border border-secondary border-opacity-50">VAR 0.25x Replay</span>
                        <span class="badge bg-dark border border-secondary border-opacity-50">Seni TGR Median</span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="bento-card glass-card-hover p-4 h-100">
                    <div class="font-mono small text-gold fw-bold mb-2">03 · PASCA-EVENT</div>
                    <h5 class="font-display fw-bold mb-1">Rekap Medali &amp; Juara Umum</h5>
                    <p class="small text-muted-custom mb-0">Prediksi kebutuhan medali sebelum hari-H dan klasemen Juara Umum otomatis begitu partai final disahkan.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bento-card glass-card-hover p-4 h-100">
                    <div class="font-mono small text-success fw-bold mb-2">04 · OTOMATISASI</div>
                    <h5 class="font-display fw-bold mb-1">Sertifikat QR Instan</h5>
                    <p class="small text-muted-custom mb-0">Cetak massal sertifikat pemenang, peserta, dan official lengkap dengan nomor seri &amp; QR verifikasi tanpa salah ketik.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bento-card glass-card-hover p-4 h-100">
                    <div class="font-mono small text-info fw-bold mb-2">05 · MULTI-EVENT LIVE</div>
                    <h5 class="font-display fw-bold mb-1">Live Match Schedule Terpisah</h5>
                    <p class="small text-muted-custom mb-0">Pantau antrean partai &amp; skor dari beberapa kejuaraan yang sedang berjalan bersamaan melalui menu <a href="{{ route('live-schedule') }}" class="text-crimson fw-semibold text-decoration-none">Live Schedule</a>.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. AGENDA EVENT YANG SEDANG DIBUKA PENDAFTARANNYA -->
@if ($openEvents->count() > 0)
<section class="py-5" id="agenda-terbuka">
    <div class="container-1440">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div>
                <h2 class="font-combat fw-bold display-6 mb-0">AGENDA EVENT YANG SEDANG DIBUKA</h2>
                <p class="small text-muted-custom mb-0 mt-1">Pilih kejuaraan di bawah untuk melihat proposal, kelas tanding/seni, rincian biaya, dan pendaftaran kontingen.</p>
            </div>
            <div class="d-flex gap-2">
                @if ($liveEventsCount > 0)
                    <a href="{{ route('live-schedule') }}" class="btn btn-crimson btn-sm rounded-3 px-3">
                        <span class="live-dot me-1"></span>Lihat {{ $liveEventsCount }} Event Sedang Live
                    </a>
                @endif
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Semua Kejuaraan ({{ $totalEvents }}) &rarr;</a>
            </div>
        </div>

        @if ($openEvents->isEmpty())
            <div class="bento-card p-5 text-center">
                <h5 class="font-display fw-bold">Belum ada event yang membuka pendaftaran saat ini</h5>
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-3 mt-2">Lihat Arsip Kejuaraan</a>
            </div>
        @else
            <div class="row g-4">
                @foreach ($openEvents as $ev)
                    <div class="col-md-6 col-lg-4">
                        <div class="bento-card glass-card-hover h-100 d-flex flex-column overflow-hidden">
                            <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->level }}</span>
                                    <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-2">
                                        <i class="fa-solid fa-circle-check me-1"></i>{{ $ev->status_label }}
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                    <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:60px;height:60px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                        <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                    </div>
                                    <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                        <h5 class="font-combat fw-bold fs-4 mb-0 text-white" style="line-height:1.2;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                <div>
                                    <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                    <ul class="list-unstyled small text-muted-custom mb-3 d-flex flex-column gap-1">
                                        <li><i class="fa-solid fa-calendar text-crimson me-2"></i><strong>Pelaksanaan:</strong> {{ $ev->date_display }}</li>
                                        <li><i class="fa-solid fa-hourglass-half text-gold me-2"></i><strong>Tutup Daftar:</strong> {{ $ev->reg_deadline_display }}</li>
                                        <li><i class="fa-solid fa-location-dot text-crimson me-2"></i><strong>Lokasi:</strong> {{ $ev->venue }}</li>
                                    </ul>
                                    <div class="mb-3" data-countdown="{{ $ev->reg_deadline }}"></div>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-crimson rounded-3 fw-semibold">
                                        Info Lengkap &amp; Daftar Kontingen &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif

<!-- 5. CTA KONSULTASI PANITIA -->
<section class="py-4">
    <div class="container-1440">
        <div class="bento-card p-4 p-lg-5 text-center" style="border-color: rgba(225,29,72,0.35);">
            <h2 class="font-combat fw-bold display-5 mb-2" style="color: var(--text-primary);">INGIN MENGGELAR KEJUARAAN BERSAMA 818PROJECT?</h2>
            <p class="text-muted-custom mx-auto mb-4" style="max-width:620px;">
                Diskusikan kebutuhan jumlah gelanggang, sistem VAR 4-kamera, portal pendaftaran online, serta tim operator arena bersama kami secara gratis.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-3 px-4 py-2 fw-semibold">
                    <i class="fa-brands fa-whatsapp me-2"></i>Konsultasi via WhatsApp
                </a>
                <a href="{{ route('tentang') }}" class="btn btn-outline-light-custom rounded-3 px-4 py-2 fw-semibold">Profil &amp; Kontak Lengkap</a>
            </div>
        </div>
    </div>
</section>
@endsection
