@extends('layouts.app')
@section('title', 'Direktori Kejuaraan Pencak Silat')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <div class="text-center mb-4">
            <div class="section-kicker justify-content-center mb-1"><i class="fa-solid fa-trophy"></i> Direktori Event</div>
            <h1 class="section-heading display-4">DIREKTORI KEJUARAAN PENCAK SILAT</h1>
            <p class="text-muted-custom mx-auto" style="max-width:680px;">Pilih kategori kejuaraan yang sedang dibuka pendaftarannya, sedang berlangsung live, atau lihat arsip lengkap event yang telah selesai.</p>
        </div>

        {{-- Navigasi Cepat Status Event --}}
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="{{ route('kejuaraan', array_filter(['q' => $q])) }}"
               class="btn rounded-pill px-4 fw-semibold {{ $status === 'all' ? 'btn-crimson' : 'btn-outline-secondary text-reset' }}">
                <i class="fa-solid fa-layer-group me-1"></i> Semua Event
                <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $totalMatching }}</span>
            </a>
            @if ($openEvents->count() > 0)
            <a href="{{ route('kejuaraan', array_filter(['status' => 'open', 'q' => $q])) }}"
               class="btn rounded-pill px-4 fw-semibold {{ $status === 'open' ? 'btn-warning text-dark' : 'btn-outline-warning' }}">
                <i class="fa-solid fa-clipboard-check me-1"></i> Pendaftaran Dibuka
                <span class="badge {{ $status === 'open' ? 'bg-dark text-white' : 'bg-warning text-dark' }} ms-1 font-mono">{{ $openEvents->count() }}</span>
            </a>
            @endif
            @if ($upcomingEvents->count() > 0)
            <a href="{{ route('kejuaraan', array_filter(['status' => 'upcoming', 'q' => $q])) }}"
               class="btn rounded-pill px-4 fw-semibold {{ $status === 'upcoming' ? 'btn-info text-dark' : 'btn-outline-info' }}">
                <i class="fa-solid fa-calendar-check me-1"></i> Pendaftaran Ditutup · Akan Datang
                <span class="badge {{ $status === 'upcoming' ? 'bg-dark text-white' : 'bg-info text-dark' }} ms-1 font-mono">{{ $upcomingEvents->count() }}</span>
            </a>
            @endif
            @if ($liveEvents->count() > 0)
            <a href="{{ route('kejuaraan', array_filter(['status' => 'live', 'q' => $q])) }}"
               class="btn rounded-pill px-4 fw-semibold {{ $status === 'live' ? 'btn-danger' : 'btn-outline-danger' }}">
                <span class="d-inline-block rounded-circle bg-white me-1" style="width:8px;height:8px;vertical-align:middle;{{ $status !== 'live' ? 'background:#ef4444!important;' : '' }}"></span>
                Sedang Berlangsung
                <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $liveEvents->count() }}</span>
            </a>
            @endif
            <a href="{{ route('kejuaraan', array_filter(['status' => 'finished', 'q' => $q])) }}"
               class="btn rounded-pill px-4 fw-semibold {{ $status === 'finished' ? 'btn-success' : 'btn-outline-success' }}">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Event Selesai (History)
                <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $finishedEvents->count() }}</span>
            </a>
        </div>

        {{-- Form Pencarian --}}
        <form method="get" action="{{ route('kejuaraan') }}" class="glass-card p-3 mb-5">
            @if ($status !== 'all')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="row g-2 align-items-center">
                <div class="col-md-9">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-50 text-muted-custom"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="q" value="{{ $q }}" class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Cari nama kejuaraan, kota, atau GOR...">
                    </div>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-crimson rounded-pill flex-grow-1">Cari Event</button>
                    @if ($q !== '')
                        <a href="{{ route('kejuaraan', $status !== 'all' ? ['status' => $status] : []) }}" class="btn btn-outline-secondary rounded-pill" title="Reset Pencarian"><i class="fa-solid fa-xmark"></i></a>
                    @endif
                </div>
            </div>
        </form>

        @php
            $showOpen = ($status === 'all' || $status === 'open');
            $showUpcoming = ($status === 'all' || $status === 'upcoming');
            $showLive = ($status === 'all' || $status === 'live');
            $showFinished = ($status === 'all' || $status === 'finished');
            $anyShown = false;
        @endphp

        {{-- KELOMPOK 1: EVENT SEDANG DIBUKA PENDAFTARAN --}}
        @if ($showOpen && $openEvents->count() > 0)
            @php $anyShown = true; @endphp
            <div id="section-open" class="mb-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-4 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fw-bold"><i class="fa-solid fa-clipboard-check me-1"></i> PENDAFTARAN DIBUKA</span>
                        <h2 class="font-display fw-bold fs-3 mb-0">Event Sedang Dibuka Pendaftaran</h2>
                    </div>
                    <span class="small font-mono text-muted-custom">{{ $openEvents->count() }} Kejuaraan Aktif</span>
                </div>

                <div class="row g-4">
                    @foreach ($openEvents as $ev)
                        <div class="col-md-6 col-lg-4">
                            <div class="glass-card glass-card-hover h-100 d-flex flex-column overflow-hidden">
                                <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-dark font-mono">{{ $ev->level }}</span>
                                        <span class="badge bg-warning text-dark rounded-pill fw-semibold"><i class="fa-solid fa-door-open me-1"></i>{{ $ev->status_label }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:64px;height:64px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                            <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;word-wrap:break-word;">
                                            <h5 class="font-display fw-bold fs-5 mb-0 text-white" style="line-height:1.25;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex flex-column gap-1 small text-muted-custom mb-3 font-mono">
                                            <div><i class="fa-regular fa-calendar text-warning me-2"></i>{{ $ev->date_display }}</div>
                                            <div><i class="fa-solid fa-location-dot text-crimson me-2"></i>{{ $ev->venue }}</div>
                                            @if ($ev->reg_deadline_display)
                                                <div><i class="fa-solid fa-hourglass-half text-info me-2"></i>Batas Daftar: {{ $ev->reg_deadline_display }}</div>
                                            @endif
                                        </div>
                                        <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                    </div>
                                    <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-crimson w-100 rounded-pill fw-semibold">
                                        <i class="fa-solid fa-user-plus me-1"></i> Info &amp; Pendaftaran
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- KELOMPOK 2: EVENT PENDAFTARAN DITUTUP · MENUNGGU PELAKSANAAN --}}
        @if ($showUpcoming && $upcomingEvents->count() > 0)
            @php $anyShown = true; @endphp
            <div id="section-upcoming" class="mb-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-4 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-info text-dark rounded-pill px-3 py-2 fw-bold"><i class="fa-solid fa-calendar-check me-1"></i> PENDAFTARAN DITUTUP</span>
                        <h2 class="font-display fw-bold fs-3 mb-0">Event Menunggu Pelaksanaan</h2>
                    </div>
                    <span class="small font-mono text-muted-custom">{{ $upcomingEvents->count() }} Kejuaraan Terjadwal</span>
                </div>

                <div class="row g-4">
                    @foreach ($upcomingEvents as $ev)
                        <div class="col-md-6 col-lg-4">
                            <div class="glass-card glass-card-hover h-100 d-flex flex-column overflow-hidden border border-info border-opacity-50">
                                <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-dark font-mono">{{ $ev->level }}</span>
                                        <span class="badge bg-info text-dark rounded-pill fw-semibold"><i class="fa-solid fa-lock me-1"></i>{{ $ev->status_label }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:64px;height:64px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                            <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;word-wrap:break-word;">
                                            <h5 class="font-display fw-bold fs-5 mb-0 text-white" style="line-height:1.25;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex flex-column gap-1 small text-muted-custom mb-3 font-mono">
                                            <div><i class="fa-regular fa-calendar text-info me-2"></i>Pelaksanaan: {{ $ev->date_display }}</div>
                                            <div><i class="fa-solid fa-location-dot text-crimson me-2"></i>{{ $ev->venue }}</div>
                                            <div><i class="fa-solid fa-users text-warning me-2"></i>{{ number_format($ev->athletes_count) }} Atlet · {{ number_format($ev->contingents_count) }} Kontingen · {{ $ev->arenas }} Gelanggang</div>
                                        </div>
                                        <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                    </div>
                                    <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-outline-info w-100 rounded-pill fw-semibold">
                                        <i class="fa-solid fa-list-ul me-1"></i> Lihat Peserta, Kontingen &amp; Jadwal
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- KELOMPOK 3: EVENT SEDANG BERLANGSUNG (LIVE) --}}
        @if ($showLive && $liveEvents->count() > 0)
            @php $anyShown = true; @endphp
            <div id="section-live" class="mb-5">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-4 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-danger rounded-pill px-3 py-2 fw-bold"><i class="fa-solid fa-tower-broadcast me-1"></i> LIVE SEKARANG</span>
                        <h2 class="font-display fw-bold fs-3 mb-0">Event Sedang Berlangsung</h2>
                    </div>
                    <span class="small font-mono text-muted-custom">{{ $liveEvents->count() }} Kejuaraan Live</span>
                </div>

                <div class="row g-4">
                    @foreach ($liveEvents as $ev)
                        <div class="col-md-6 col-lg-4">
                            <div class="glass-card glass-card-hover h-100 d-flex flex-column overflow-hidden border border-danger border-opacity-50">
                                <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-dark font-mono">{{ $ev->level }}</span>
                                        <span class="badge bg-danger rounded-pill fw-semibold"><i class="fa-solid fa-circle fa-beat-fade me-1" style="font-size:0.55rem;"></i>{{ $ev->status_label }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:64px;height:64px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                            <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;word-wrap:break-word;">
                                            <h5 class="font-display fw-bold fs-5 mb-0 text-white" style="line-height:1.25;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex flex-column gap-1 small text-muted-custom mb-3 font-mono">
                                            <div><i class="fa-regular fa-calendar text-danger me-2"></i>{{ $ev->date_display }}</div>
                                            <div><i class="fa-solid fa-location-dot text-crimson me-2"></i>{{ $ev->venue }}</div>
                                            <div><i class="fa-solid fa-users text-info me-2"></i>{{ number_format($ev->athletes_count) }} Atlet · {{ $ev->arenas }} Gelanggang</div>
                                        </div>
                                        <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('live-schedule.event', $ev->slug) }}" class="btn btn-danger flex-grow-1 rounded-pill fw-semibold">
                                            <i class="fa-solid fa-tv me-1"></i> Live Schedule
                                        </a>
                                        <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-outline-secondary rounded-pill px-3" title="Detail Event">
                                            <i class="fa-solid fa-circle-info"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- KELOMPOK 3: EVENT SELESAI (HISTORY & REKAPAN) --}}
        @if ($showFinished && $finishedEvents->count() > 0)
            @php $anyShown = true; @endphp
            <div id="section-finished" class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-4 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success rounded-pill px-3 py-2 fw-bold"><i class="fa-solid fa-flag-checkered me-1"></i> SELESAI</span>
                        <h2 class="font-display fw-bold fs-3 mb-0">Event Selesai &amp; Arsip Hasil</h2>
                    </div>
                    <span class="small font-mono text-muted-custom">{{ $finishedEvents->count() }} History Event</span>
                </div>

                <div class="row g-4">
                    @foreach ($finishedEvents as $ev)
                        <div class="col-md-6 col-lg-4">
                            <div class="glass-card glass-card-hover h-100 d-flex flex-column overflow-hidden">
                                <div class="event-poster-box" style="background: {{ $ev->poster_accent }};">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="badge bg-dark font-mono">{{ $ev->level }}</span>
                                        <span class="badge bg-success rounded-pill fw-semibold"><i class="fa-solid fa-check-circle me-1"></i>{{ $ev->status_label }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 mt-2" style="min-width:0;width:100%;">
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:64px;height:64px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                            <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;word-wrap:break-word;">
                                            <h5 class="font-display fw-bold fs-5 mb-0 text-white" style="line-height:1.25;white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h5>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                                    <div>
                                        <div class="d-flex flex-column gap-1 small text-muted-custom mb-3 font-mono">
                                            <div><i class="fa-regular fa-calendar text-success me-2"></i>{{ $ev->date_display }}</div>
                                            <div><i class="fa-solid fa-location-dot text-crimson me-2"></i>{{ $ev->venue }}</div>
                                            <div><i class="fa-solid fa-medal text-warning me-2"></i>{{ number_format($ev->athletes_count) }} Atlet · {{ number_format($ev->contingents_count) }} Kontingen</div>
                                        </div>
                                        <p class="small text-muted-custom mb-3">{{ $ev->excerpt }}</p>
                                    </div>
                                    <a href="{{ route('event.detail', $ev->slug) }}" class="btn btn-outline-success w-100 rounded-pill fw-semibold">
                                        <i class="fa-solid fa-chart-column me-1"></i> Lihat Rekap, Juara &amp; Bagan
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if (!$anyShown)
            <div class="glass-card p-5 text-center">
                <i class="fa-solid fa-calendar-xmark fa-3x text-muted-custom mb-3 opacity-50"></i>
                <h4 class="font-display fw-bold">Tidak Ada Event Ditemukan</h4>
                <p class="text-muted-custom mb-3">Belum ada kejuaraan yang cocok dengan filter atau kata kunci pencarian Anda.</p>
                <a href="{{ route('kejuaraan') }}" class="btn btn-crimson rounded-pill px-4">Tampilkan Semua Event</a>
            </div>
        @endif
    </div>
</section>
@endsection
