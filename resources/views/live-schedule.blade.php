@extends('layouts.app')
@section('title', 'Live Schedule & History Event')

@section('content')
@php
    $sessUser = session('user_818');
    $isAdminUser = is_array($sessUser) && in_array($sessUser['role'] ?? '', ['super_admin', 'event_admin'], true);
@endphp
<section class="py-5">
    <div class="container-1440">
        @if (session('status'))
            <div class="alert alert-success border-0 rounded-3 mb-4 d-flex align-items-center justify-content-between">
                <span><i class="fa-solid fa-circle-check me-2"></i>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Header -->
        <div class="mb-4">
            <h1 class="font-combat display-3 mb-2" style="color: var(--text-primary); line-height: 0.98;">LIVE SCHEDULE &amp; HISTORY EVENT</h1>
            <p class="text-muted-custom mb-0" style="font-size: 1.05rem; max-width: 62ch;">
                Pantau jadwal partai dan skor kejuaraan yang sedang berlangsung secara langsung, atau buka arsip <strong>History Event</strong> untuk melihat statistik peserta, daftar juara, dan rekap medali.
            </p>
        </div>

        @if (!empty($activeCaptures))
            @php
                $primaryCap = $activeCaptures[0];
                $capSlug = $primaryCap['event_slug'];
                $capEvent = isset($eventsBySlug) ? $eventsBySlug->get($capSlug) : null;
                $capTitle = $capEvent ? $capEvent->title : strtoupper(str_replace('-', ' ', $capSlug));
            @endphp
            <!-- SECTION 0: LIVE DISPLAY PERTANDINGAN LANGSUNG -->
            <div class="bento-card overflow-hidden mb-5" style="border-color: rgba(225, 29, 72, 0.55);">
                <div class="px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 23, 42, 0.94); border-bottom: 1px solid rgba(255,255,255,0.08);">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="live-dot"></span>
                        <h2 class="font-combat fw-bold fs-4 mb-0 text-white">LIVE PARTAI — {{ $capTitle }}</h2>
                        <span class="badge bg-danger bg-opacity-75 font-mono" style="font-size:0.7rem;">REALTIME</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($capEvent)
                            <a href="{{ route('live-schedule.event', $capEvent->slug) }}" class="btn btn-sm btn-outline-light rounded-3 px-3">
                                <i class="fa-solid fa-list-ol me-1"></i>Detail Jadwal
                            </a>
                        @endif
                        <a href="{{ route('live-schedule.display', $capSlug) }}" target="_blank" class="btn btn-sm btn-crimson rounded-3 px-3 fw-bold">
                            <i class="fa-solid fa-expand me-1"></i>Buka Layar Penuh
                        </a>
                        @if ($isAdminUser)
                            <form method="POST" action="{{ route('live-schedule.display.stop', $capSlug) }}" onsubmit="return confirm('Tutup Live Display ini dari halaman web?');" class="d-inline m-0">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning text-dark rounded-3 px-3 fw-bold">
                                    <i class="fa-solid fa-power-off me-1"></i>Tutup Live Display
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
                <div class="ratio ratio-16x9 bg-dark">
                    <iframe
                        src="{{ route('live-schedule.display', $capSlug) }}"
                        title="Live Partai {{ $capTitle }}"
                        allowfullscreen
                        style="border:0; width:100%; height:100%; background:#0b0f19;">
                    </iframe>
                </div>
            </div>
        @endif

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
                            <div class="bento-card glass-card-hover d-flex flex-column h-100 overflow-hidden" style="border-color: rgba(225, 29, 72, 0.45);">
                                <a href="{{ route('live-schedule.event', $ev->slug) }}" class="p-4 text-white position-relative text-decoration-none d-block" style="background: {{ $ev->poster_accent }};">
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
                                </a>
                                <div class="p-4 d-flex justify-content-between align-items-center flex-wrap gap-3 mt-auto">
                                    <div class="d-flex gap-3 small font-mono tabular-nums">
                                        <span><strong class="text-crimson">{{ $running }}</strong> Partai Live</span>
                                        <span><strong class="text-gold">{{ $total }}</strong> Partai Terjadwal</span>
                                        <span><strong>{{ number_format($ev->athletes_count) }}</strong> Atlet</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="{{ route('live-schedule.display', $ev->slug) }}" target="_blank" class="btn btn-outline-light-custom btn-sm rounded-3 px-3">
                                            <i class="fa-solid fa-tv me-1"></i>Live Display
                                        </a>
                                        <a href="{{ route('live-schedule.event', $ev->slug) }}" class="btn btn-crimson btn-sm rounded-3 px-3">
                                            Buka Live Schedule &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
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

            <div class="poster-event-grid">
                @foreach ($historyEvents as $ev)
                    @include('partials.event-poster-card', [
                        'ev' => $ev,
                        'url' => route('live-schedule.event', $ev->slug),
                        'showStats' => true,
                        'cta' => 'LIHAT ARSIP & REKAP',
                    ])
                @endforeach
            </div>
        </div>
    </div>
</section>
@endsection
