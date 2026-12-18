@php
    $cardUrl = $url ?? route('event.detail', $ev->slug);
    $posterUrl = $ev->poster_image_url;
    $cal = $ev->calendar_badge;
    $status = $ev->status;

    if ($status === 'open') {
        $pillClass = 'is-open';
        $pillIcon = 'fa-solid fa-fire';
        $pillText = 'DIBUKA';
        $ctaLabel = $cta ?? 'DAFTAR & DETAIL';
    } elseif ($status === 'live') {
        $pillClass = 'is-live';
        $pillIcon = 'fa-solid fa-circle fa-beat-fade';
        $pillText = 'LIVE';
        $ctaLabel = $cta ?? 'BUKA LIVE SCHEDULE';
    } elseif ($status === 'upcoming') {
        $pillClass = 'is-closed';
        $pillIcon = 'fa-solid fa-lock';
        $pillText = 'DITUTUP';
        $ctaLabel = $cta ?? 'LIHAT DETAIL';
    } else {
        $pillClass = 'is-finished';
        $pillIcon = 'fa-solid fa-flag-checkered';
        $pillText = 'SELESAI';
        $ctaLabel = $cta ?? 'LIHAT REKAP & ARSIP';
    }
@endphp

<a href="{{ $cardUrl }}" class="poster-card text-decoration-none d-flex flex-column h-100" title="{{ $ev->title }}">
    <div class="poster-card-frame" style="background: {{ $ev->poster_accent }};">
        @if ($posterUrl)
            <img src="{{ $posterUrl }}" alt="Poster {{ $ev->title }}" class="poster-card-img" loading="lazy">
            <div class="poster-card-scrim"></div>
        @else
            <div class="poster-auto-art">
                <div class="poster-auto-grid"></div>
                <div class="poster-auto-logo-wrap {{ $ev->has_custom_logo ? 'is-light' : '' }}">
                    <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" loading="lazy">
                </div>
                <div class="poster-auto-caption">
                    <span class="poster-auto-level">{{ $ev->level }}</span>
                    <div class="poster-auto-title">{{ $ev->title }}</div>
                </div>
            </div>
        @endif

        <!-- Top-Left Status Pill -->
        <span class="poster-status-pill {{ $pillClass }}">
            <i class="{{ $pillIcon }}" aria-hidden="true"></i>
            <span>{{ $pillText }}</span>
        </span>

        <!-- Top-Right Mini Calendar Badge -->
        <div class="poster-cal-badge tabular-nums" aria-hidden="true">
            <span class="poster-cal-month">{{ $cal['month'] }}</span>
            <span class="poster-cal-day">{{ $cal['day'] }}</span>
        </div>
    </div>

    <!-- Clean Borderless Info Stack Below Poster -->
    <div class="poster-card-info d-flex flex-column flex-grow-1 justify-content-between">
        <div>
            <h3 class="poster-card-title">{{ $ev->title }}</h3>
            <div class="poster-card-sub" title="{{ $ev->venue }}">{{ $ev->venue }}</div>
            <div class="poster-card-date tabular-nums">
                <i class="fa-regular fa-calendar text-crimson" aria-hidden="true"></i>
                <span>{{ $ev->date_display }}</span>
            </div>
            @if (!empty($showStats) && ($ev->athletes_count > 0 || $ev->contingents_count > 0))
                <div class="poster-card-stats tabular-nums">
                    <span><strong style="color: var(--text-primary);">{{ number_format($ev->athletes_count) }}</strong> Atlet</span>
                    <span>&middot;</span>
                    <span><strong style="color: var(--text-primary);">{{ number_format($ev->contingents_count) }}</strong> Kontingen</span>
                </div>
            @endif
        </div>
        <div class="poster-card-cta">
            <span>{{ $ctaLabel }}</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </div>
    </div>
</a>
