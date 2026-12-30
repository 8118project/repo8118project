@extends('layouts.app')
@section('title', 'Live Schedule — ' . $event->title)

@section('content')
@php
    $sessUser = session('user_818');
    $isAdminUser = is_array($sessUser) && in_array($sessUser['role'] ?? '', ['super_admin', 'event_admin'], true);
@endphp
<section class="py-4">
    <div class="container-1440">
        <!-- Back + Multi-Event Quick Switcher -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="{{ route('live-schedule') }}" class="text-muted-custom text-decoration-none small font-mono">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Daftar Event Live &amp; History
            </a>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="small text-muted-custom font-mono">Event Live Lainnya:</span>
                @foreach ($otherLiveEvents as $oe)
                    <a href="{{ route('live-schedule.event', $oe->slug) }}" class="btn btn-sm {{ $oe->slug === $event->slug ? 'btn-crimson' : 'btn-outline-light-custom' }} rounded-3 py-1 px-3" style="font-size:0.75rem;">
                        <span class="live-dot me-1"></span>{{ \Illuminate\Support\Str::limit($oe->title, 26) }}
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Event Live Header Banner -->
        <div class="bento-card p-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <span class="badge bg-danger rounded-pill px-3 py-2 font-mono mb-2">
                        <span class="live-dot me-2" style="background:#fff"></span>SEDANG BERJALAN &middot; AUTO-SYNC 5 DETIK
                    </span>
                    <h1 class="font-combat fw-bold display-6 mb-1">{{ $event->title }}</h1>
                    <div class="small opacity-75"><i class="fa-solid fa-location-dot text-gold me-1"></i>{{ $event->venue }} &middot; {{ $event->date_display }}</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select id="arenaFilter" class="form-select form-select-sm bg-dark text-white border-secondary rounded-3 px-3" style="width:auto;">
                        <option value="all">Semua Gelanggang ({{ $event->arenas }} Mat)</option>
                        <option value="Arena A">Arena A</option>
                        <option value="Arena B">Arena B</option>
                        <option value="Arena C">Arena C</option>
                        <option value="Arena D">Arena D</option>
                    </select>
                    <span class="badge bg-dark border border-success text-success font-mono py-2 px-3" id="lastSyncBadge">Sync: {{ now()->format('H:i:s') }}</span>
                    @if ($isAdminUser)
                        <button type="button" class="btn btn-gold btn-sm rounded-3 px-3 fw-bold" id="btnTestPushSync">
                            <i class="fa-solid fa-bolt me-1"></i>Simulasi Push Skor
                        </button>
                    @endif
                </div>
            </div>
        </div>

        @include('partials.event-extra-docs', ['event' => $event])

        <!-- LIVE DISPLAY ARENA (EXACT DISPLAY_APP/DISPLAY REALTIME) -->
        <div class="bento-card overflow-hidden mb-4" style="border-color: rgba(225, 29, 72, 0.45);">
            <div class="px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: rgba(15, 23, 42, 0.92); border-bottom: 1px solid rgba(255,255,255,0.08);">
                <div class="d-flex align-items-center gap-2">
                    <span class="live-dot"></span>
                    <h2 class="font-combat fw-bold fs-4 mb-0 text-white">LIVE DISPLAY PERTANDINGAN (REALTIME)</h2>
                    <span class="badge bg-danger bg-opacity-75 font-mono" style="font-size:0.7rem;">SYNC 1.5 DETIK</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light rounded-3 px-3" id="btnReloadLiveDisplay">
                        <i class="fa-solid fa-rotate me-1"></i>Refresh Layar
                    </button>
                    <a href="{{ route('live-schedule.display', $event->slug) }}" target="_blank" class="btn btn-sm btn-crimson rounded-3 px-3 fw-bold">
                        <i class="fa-solid fa-up-right-from-square me-1"></i>Buka Layar Penuh
                    </a>
                    @if ($isAdminUser)
                        <form method="POST" action="{{ route('live-schedule.display.stop', $event->slug) }}" onsubmit="return confirm('Tutup Live Display ini dari halaman web?');" class="d-inline m-0">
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
                    id="liveDisplayIframe"
                    src="{{ route('live-schedule.display', $event->slug) }}"
                    title="Live Display {{ $event->title }}"
                    allowfullscreen
                    style="border:0; width:100%; height:100%; background:#0b0f19;">
                </iframe>
            </div>
        </div>

        <!-- Live Match Grid -->
        <div class="row g-3 mb-5" id="liveScheduleGrid">
            @foreach ($matches as $m)
                <div class="col-md-6 col-lg-4">
                    <div class="bento-card glass-card-hover p-3 h-100">
                        <div class="d-flex justify-content-between align-items-center mb-2 small font-mono tabular-nums">
                            <span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);">{{ $m->arena }} · PARTAI #{{ $m->match_number }}</span>
                            <span class="badge {{ $m->status === 'live' ? 'bg-danger' : ($m->status === 'next' ? 'bg-warning text-dark' : 'bg-success') }} text-uppercase">{{ $m->status }}</span>
                        </div>
                        <div class="small fw-semibold mb-1">{{ $m->class_name }} <span class="text-muted-custom">· {{ $m->stage }}</span></div>
                        <div class="small font-mono text-gold mb-2 tabular-nums">Babak {{ $m->round }} · Timer {{ $m->timer_display }} · {{ $m->source_app }}</div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 mb-2 small">
                            <div><div class="fw-bold">{{ $m->blue_name }}</div><div class="text-muted-custom" style="font-size:12px">{{ $m->blue_contingent }}</div></div>
                            <span class="font-mono fw-bold fs-4 text-info tabular-nums">{{ $m->blue_score }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 small">
                            <div><div class="fw-bold">{{ $m->red_name }}</div><div class="text-muted-custom" style="font-size:12px">{{ $m->red_contingent }}</div></div>
                            <span class="font-mono fw-bold fs-4 text-danger tabular-nums">{{ $m->red_score }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($isAdminUser)
            <!-- Event-Specific API Sync Box (Admin Only) -->
            <div class="bento-card p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="font-combat fw-bold fs-4 mb-0">INTEGRASI API SINKRONISASI UNTUK EVENT INI</h5>
                    <button type="button" class="btn btn-sm btn-outline-light-custom rounded-3 px-3" data-copy-text="{{ $apiKey }}">Salin API Key</button>
                </div>
                <div class="small font-mono text-muted-custom mb-1">
                    Live Capture (Auto-Screenshot): kirim <code>event_slug: "{{ $event->slug }}"</code> + file <code>image</code> ke <code>POST {{ url('/api/v1/sync/display-capture') }}</code> (Header <code>X-API-KEY</code>).
                </div>
                <div class="small font-mono text-muted-custom mb-1">
                    Live Display Bridge (GOR): kirim <code>event_slug: "{{ $event->slug }}"</code> ke <code>POST {{ url('/api/v1/sync/display') }}</code> (Header <code>X-API-KEY</code>).
                </div>
                <div class="small font-mono text-muted-custom mb-0">
                    Jadwal &amp; Skor Partai: <code>POST {{ url('/api/v1/sync/schedule') }}</code> atau <code>POST {{ url('/api/v1/sync/score') }}</code>.
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var eventSlug = @json($event->slug);
    var firstMatchKey = @json(optional($matches->first())->match_key ?? 'PANGLIMA-A-024');
    var grid = document.getElementById('liveScheduleGrid');
    var badge = document.getElementById('lastSyncBadge');
    var filter = document.getElementById('arenaFilter');

    function renderMatches(list) {
        if (!grid) return;
        if (!list.length) {
            grid.innerHTML = '<div class="col-12"><div class="bento-card p-4 text-center text-muted-custom">Belum ada partai di gelanggang yang dipilih.</div></div>';
            return;
        }
        grid.innerHTML = list.map(function (m) {
            var bCls = m.status === 'live' ? 'bg-danger' : (m.status === 'next' ? 'bg-warning text-dark' : 'bg-success');
            return '<div class="col-md-6 col-lg-4"><div class="bento-card glass-card-hover p-3 h-100">' +
                '<div class="d-flex justify-content-between align-items-center mb-2 small font-mono tabular-nums">' +
                '<span class="px-2 py-1 rounded-2" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);color:var(--text-primary);">' + m.arena + ' · PARTAI #' + m.match_number + '</span>' +
                '<span class="badge ' + bCls + ' text-uppercase">' + m.status + '</span></div>' +
                '<div class="small fw-semibold mb-1">' + m.class_name + ' <span class="text-muted-custom">· ' + m.stage + '</span></div>' +
                '<div class="small font-mono text-gold mb-2 tabular-nums">Babak ' + m.round + ' · Timer ' + m.timer_display + ' · ' + m.source_app + '</div>' +
                '<div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-primary bg-opacity-10 border border-primary border-opacity-25 mb-2 small">' +
                '<div><div class="fw-bold">' + m.blue_name + '</div><div class="text-muted-custom" style="font-size:12px">' + m.blue_contingent + '</div></div>' +
                '<span class="font-mono fw-bold fs-4 text-info tabular-nums">' + m.blue_score + '</span></div>' +
                '<div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 small">' +
                '<div><div class="fw-bold">' + m.red_name + '</div><div class="text-muted-custom" style="font-size:12px">' + m.red_contingent + '</div></div>' +
                '<span class="font-mono fw-bold fs-4 text-danger tabular-nums">' + m.red_score + '</span></div></div></div>';
        }).join('');
    }

    function formatLocalTimeNow() {
        var now = new Date();
        var h = String(now.getHours()).padStart(2, '0');
        var m = String(now.getMinutes()).padStart(2, '0');
        var s = String(now.getSeconds()).padStart(2, '0');
        var off = -now.getTimezoneOffset();
        var tz = off === 420 ? 'WIB' : (off === 480 ? 'WITA' : (off === 540 ? 'WIT' : ''));
        return h + ':' + m + ':' + s + (tz ? ' ' + tz : '');
    }
    if (badge) badge.textContent = 'Sync: ' + formatLocalTimeNow();

    function pollSchedule() {
        var arena = filter ? filter.value : 'all';
        fetch((window.APP_BASE_URL || '') + '/api/v1/live-schedule?event=' + encodeURIComponent(eventSlug) + '&arena=' + encodeURIComponent(arena))
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.ok) {
                    renderMatches(res.matches);
                    if (badge) badge.textContent = 'Sync: ' + formatLocalTimeNow();
                }
            });
    }

    if (filter) filter.addEventListener('change', pollSchedule);
    setInterval(pollSchedule, 5000);

    var btnReloadDisplay = document.getElementById('btnReloadLiveDisplay');
    var liveDisplayIframe = document.getElementById('liveDisplayIframe');
    if (btnReloadDisplay && liveDisplayIframe) {
        btnReloadDisplay.addEventListener('click', function () {
            liveDisplayIframe.src = liveDisplayIframe.src;
        });
    }

    @if ($isAdminUser)
    var demoBlue = 24, demoRed = 21;
    var btnTestPush = document.getElementById('btnTestPushSync');
    if (btnTestPush) {
        btnTestPush.addEventListener('click', function () {
            demoBlue += 2; demoRed += 1;
            fetch((window.APP_BASE_URL || '') + '/api/v1/sync/score', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-API-KEY': @json($apiKey) },
                body: JSON.stringify({ match_key: firstMatchKey, round: 2, status: 'live', blue_score: demoBlue, red_score: demoRed, timer_display: '01:08' })
            }).then(function () {
                pollSchedule();
                showToast818('Push API sukses untuk ' + firstMatchKey + ' (' + demoBlue + ' - ' + demoRed + ')');
            });
        });
    }
    @endif
})();
</script>
@endpush
