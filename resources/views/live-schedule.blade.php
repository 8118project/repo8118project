@extends('layouts.app')
@section('title', 'Live Schedule & History Event')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <!-- Header -->
        <div class="mb-5">
            <h1 class="font-combat display-3 mb-2" style="color: var(--text-primary); line-height: 0.98;">LIVE SCHEDULE &amp; HISTORY EVENT</h1>
            <p class="text-muted-custom mb-0" style="font-size: 1.05rem; max-width: 62ch;">
                Pantau jadwal partai dan skor kejuaraan yang sedang berlangsung secara langsung, atau buka arsip <strong>History Event</strong> untuk melihat statistik peserta, daftar juara, dan rekap medali.
            </p>
        </div>

        <!-- SECTION 1: EVENT SEDANG BERJALAN (LIVE) -->
        <div class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="live-dot"></span>
                    <h2 class="font-combat fw-bold fs-3 mb-0">EVENT SEDANG BERJALAN ({{ $liveEvents->count() }})</h2>
                </div>
                <span class="small font-mono text-muted-custom">Klik event untuk membuka Live Match Schedule</span>
            </div>

            @if ($liveEvents->isEmpty())
                <div class="bento-card p-4 text-center text-muted-custom">Saat ini tidak ada event yang sedang berlangsung.</div>
            @else
                <div class="row g-4">
                    @foreach ($liveEvents as $ev)
                        @php
                            $cnt = $matchCounts->get($ev->slug);
                            $running = $cnt ? (int)$cnt->running : 0;
                            $total = $cnt ? (int)$cnt->total : 0;
                        @endphp
                        <div class="col-md-6">
                            <a href="{{ route('live-schedule.event', $ev->slug) }}" class="bento-card glass-card-hover text-decoration-none text-reset d-flex flex-column h-100 overflow-hidden" style="border-color: rgba(225, 29, 72, 0.45);">
                                <div class="p-4 text-white position-relative" style="background: {{ $ev->poster_accent }};">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                        <span class="badge bg-danger rounded-pill px-3 py-2 font-mono">
                                            <span class="live-dot me-2" style="background:#fff"></span>SEDANG BERJALAN
                                        </span>
                                        <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->arenas }} Gelanggang</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3" style="min-width:0;width:100%;">
                                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:68px;height:68px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                            <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                        </div>
                                        <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                            <h3 class="font-combat fw-bold fs-2 mb-1" style="white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h3>
                                            <div class="small opacity-75"><i class="fa-solid fa-location-dot text-gold me-1"></i>{{ $ev->venue }} &middot; {{ $ev->date_display }}</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                                    <div class="d-flex gap-3 small font-mono tabular-nums">
                                        <span><strong class="text-crimson">{{ $running }}</strong> Partai Live</span>
                                        <span><strong class="text-gold">{{ $total }}</strong> Partai Terjadwal</span>
                                        <span><strong>{{ number_format($ev->athletes_count) }}</strong> Atlet</span>
                                    </div>
                                    <span class="btn btn-crimson btn-sm rounded-3 px-3">
                                        Buka Live Schedule &rarr;
                                    </span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- SECTION 2: HISTORY EVENT (SUDAH SELESAI) -->
        <div>
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-gold fs-5"></i>
                    <h2 class="font-combat fw-bold fs-3 mb-0">HISTORY EVENT ({{ $historyEvents->count() }})</h2>
                </div>
                <span class="small font-mono text-muted-custom">Klik event untuk melihat statistik, juara, medali &amp; riwayat skor</span>
            </div>

            <div class="row g-4">
                @foreach ($historyEvents as $ev)
                    <div class="col-md-6">
                        <a href="{{ route('live-schedule.event', $ev->slug) }}" class="bento-card glass-card-hover text-decoration-none text-reset d-flex flex-column h-100 overflow-hidden">
                            <div class="p-4 text-white" style="background: {{ $ev->poster_accent }};">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <span class="badge bg-success rounded-pill px-3 py-1 font-mono"><i class="fa-solid fa-flag-checkered me-1"></i>SELESAI</span>
                                    <span class="badge bg-dark bg-opacity-75 font-mono">{{ $ev->level }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-3" style="min-width:0;width:100%;">
                                    <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3 shadow-sm" style="width:68px;height:68px;padding:6px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.94)' : 'rgba(15,23,42,0.55)' }};border:1px solid rgba(255,255,255,0.2);">
                                        <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                                    </div>
                                    <div class="flex-grow-1" style="min-width:0;overflow-wrap:break-word;">
                                        <h4 class="font-combat fw-bold fs-3 mb-1" style="white-space:normal;overflow-wrap:break-word;">{{ $ev->title }}</h4>
                                        <div class="small opacity-75">{{ $ev->venue }} &middot; {{ $ev->date_display }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                                <div class="d-flex flex-wrap gap-2 mb-3 small font-mono tabular-nums">
                                    <span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);"><i class="fa-solid fa-chart-pie text-info me-1" aria-hidden="true"></i>{{ number_format($ev->athletes_count) }} Atlet</span>
                                    <span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);"><i class="fa-solid fa-trophy text-gold me-1" aria-hidden="true"></i>Daftar Juara</span>
                                    <span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);"><i class="fa-solid fa-medal text-crimson me-1" aria-hidden="true"></i>Rekap Medali</span>
                                    <span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);"><i class="fa-solid fa-list-check text-success me-1" aria-hidden="true"></i>History Skor</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small text-muted-custom tabular-nums">{{ $ev->contingents_count }} Kontingen &middot; {{ $ev->arenas }} Gelanggang</span>
                                    <span class="btn btn-outline-light-custom btn-sm rounded-3 px-3">Lihat Hasil &amp; Arsip &rarr;</span>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endsection
