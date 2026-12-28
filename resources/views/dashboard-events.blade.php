@extends('layouts.app')
@section('title', 'Kelola Event — ' . $user->roleLabel())

@section('content')
@php
    $isSuper = $user->isSuperAdmin();
    $isEvAdmin = $user->isEventAdmin();
    $statusLabelMap = [
        'live' => ['Sedang Berjalan', 'bg-danger', 'fa-tower-broadcast'],
        'open' => ['Pendaftaran Dibuka', 'bg-warning text-dark', 'fa-clipboard-check'],
        'upcoming' => ['Akan Datang', 'bg-info text-dark', 'fa-calendar-days'],
        'finished' => ['Sudah Selesai', 'bg-success', 'fa-flag-checkered'],
    ];
    $sections = [
        [
            'key' => 'live',
            'title' => 'Event Sedang Berjalan',
            'badge' => 'SEDANG BERJALAN',
            'badgeClass' => 'bg-danger',
            'accent' => 'rgba(239,68,68,0.4)',
            'icon' => 'fa-tower-broadcast',
            'subtitle' => 'Kejuaraan yang sedang berlangsung di gelanggang saat ini.',
            'events' => $liveEvents,
            'showLiveDot' => true,
        ],
        [
            'key' => 'open',
            'title' => 'Event Sedang Dibuka Pendaftaran',
            'badge' => 'PENDAFTARAN DIBUKA',
            'badgeClass' => 'bg-warning text-dark',
            'accent' => 'rgba(245,158,11,0.4)',
            'icon' => 'fa-clipboard-check',
            'subtitle' => 'Official kontingen dapat mendaftarkan atlet secara aktif pada event ini.',
            'events' => $openEvents,
            'showLiveDot' => false,
        ],
        [
            'key' => 'upcoming',
            'title' => 'Event Akan Datang',
            'badge' => 'AKAN DATANG',
            'badgeClass' => 'bg-info text-dark',
            'accent' => 'rgba(56,189,248,0.4)',
            'icon' => 'fa-calendar-days',
            'subtitle' => 'Event terjadwal yang sedang dipersiapkan atau menunggu hari pelaksanaan.',
            'events' => $upcomingEvents,
            'showLiveDot' => false,
        ],
        [
            'key' => 'finished',
            'title' => 'Event Sudah Selesai',
            'badge' => 'SUDAH SELESAI',
            'badgeClass' => 'bg-success',
            'accent' => 'rgba(34,197,94,0.38)',
            'icon' => 'fa-flag-checkered',
            'subtitle' => 'Arsip kejuaraan yang telah rampung beserta data peserta & rekapannya.',
            'events' => $finishedEvents,
            'showLiveDot' => false,
        ],
    ];
@endphp

<style>
    .ev-stat-card {
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .ev-stat-card:hover {
        transform: translateY(-2px);
        color: inherit;
    }
    .ev-stat-card.is-active {
        box-shadow: 0 0 0 1px currentColor inset;
    }
    .ev-item-card {
        transition: border-color 0.16s ease, transform 0.16s ease;
    }
    .ev-item-card:hover {
        border-color: rgba(255,255,255,0.22);
    }
    .ev-thumb {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        background: #fff;
        flex-shrink: 0;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .ev-thumb img {
        width: 100%;
        height: 100%;
    }
</style>

<section class="py-4">
    <div class="container-1440">

        @if (session('toast'))
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                <i class="fa-solid fa-circle-check me-1"></i>{{ session('toast') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger small">{{ $errors->first() }}</div>
        @endif

        <!-- Header -->
        <div class="bento-card p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <span class="badge {{ $isSuper ? 'bg-danger' : 'bg-primary' }} font-mono mb-1">{{ strtoupper($user->roleLabel()) }}</span>
                <h1 class="font-display fw-bold fs-2 mb-0">
                    {{ $isSuper ? 'Kelola Event Kejuaraan' : 'Daftar Event & Panel Admin' }}
                </h1>
                <div class="small text-muted-custom">
                    Login sebagai <strong>{{ $user->name }}</strong> ({{ $user->email }})
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($isSuper)
                    <button type="button" class="btn btn-crimson btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalAddEvent">
                        <i class="fa-solid fa-calendar-plus me-1"></i>Tambah Event Baru
                    </button>
                    <a href="{{ route('dashboard.publisher') }}" class="btn btn-outline-warning btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i>Upload Event &amp; Rekapan Instan
                    </a>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-clipboard-list me-1"></i>Panel Pendaftaran &amp; Keuangan
                    </a>
                    <a href="{{ route('dashboard', ['tab' => 'users']) }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-users-gear me-1"></i>Kelola Akun
                    </a>
                @elseif ($assignedEvent)
                    <a href="{{ route('dashboard') }}" class="btn btn-crimson btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-clipboard-check me-1"></i>Masuk Panel Event Saya
                    </a>
                @endif
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3">Direktori Publik</a>
                <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEditProfile">
                    <i class="fa-solid fa-user-gear me-1"></i>Edit Profil
                </button>
                <form method="post" action="{{ route('logout') }}" class="d-inline m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="fa-solid fa-right-from-bracket me-1"></i>Keluar
                    </button>
                </form>
            </div>
        </div>

        <!-- Highlight Event Ditugaskan (Khusus Admin Event) -->
        @if ($isEvAdmin)
            <div class="bento-card p-4 mb-4" style="border-color: rgba(56,189,248,0.45); background: linear-gradient(135deg, rgba(37,99,235,0.12), rgba(15,23,42,0.55));">
                @if ($assignedEvent)
                    @php
                        $aStat = $regStats->get($assignedEvent->slug);
                        $aThumb = $assignedEvent->has_custom_logo ? $assignedEvent->logo_url : ($assignedEvent->poster_image_url ?: $assignedEvent->logo_url);
                        $aIsPoster = !$assignedEvent->has_custom_logo && !empty($assignedEvent->poster_image_url);
                    @endphp
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ev-thumb" style="width:64px;height:64px;">
                                <img src="{{ $aThumb }}" alt="" style="object-fit:{{ $aIsPoster ? 'cover' : 'contain' }};padding:{{ $aIsPoster ? '0' : '4px' }};">
                            </div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge bg-primary font-mono"><i class="fa-solid fa-shield-halved me-1"></i>EVENT YANG ANDA KELOLA</span>
                                    <span class="badge {{ $statusLabelMap[$assignedEvent->status][1] ?? 'bg-secondary' }}">{{ $statusLabelMap[$assignedEvent->status][0] ?? $assignedEvent->status }}</span>
                                </div>
                                <h2 class="font-display fw-bold fs-4 mb-0">{{ $assignedEvent->title }}</h2>
                                <div class="small text-muted-custom font-mono">
                                    {{ $assignedEvent->date_display }} · {{ $assignedEvent->city }} · {{ $assignedEvent->venue }}
                                </div>
                                <div class="d-flex flex-wrap gap-3 mt-2 small font-mono tabular-nums">
                                    <span class="text-gold"><i class="fa-solid fa-users me-1"></i>{{ (int) ($aStat->total ?? 0) }} Atlet</span>
                                    <span class="text-info"><i class="fa-solid fa-flag me-1"></i>{{ (int) ($aStat->contingents ?? 0) }} Kontingen</span>
                                    <span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>{{ (int) ($aStat->verified ?? 0) }} Terverifikasi</span>
                                    <span class="text-warning"><i class="fa-solid fa-clock me-1"></i>{{ (int) ($aStat->pending ?? 0) }} Menunggu</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('dashboard') }}" class="btn btn-crimson rounded-pill px-4 fw-bold">
                                <i class="fa-solid fa-clipboard-check me-2"></i>Kelola Pendaftaran &amp; Verifikasi
                            </a>
                        </div>
                    </div>
                @else
                    <div class="d-flex align-items-center gap-2 text-warning small">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>Akun Admin Event Anda belum ditugaskan ke event tertentu. Hubungi Super Admin untuk penugasan event.</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- 4 Status Summary / Quick Filter Cards -->
        <div class="row g-3 mb-4 tabular-nums">
            <div class="col-6 col-lg-3">
                <a href="{{ route('dashboard.events', array_filter(['status' => $statusFilter === 'live' ? null : 'live', 'q' => $q])) }}"
                   class="bento-card p-3 h-100 ev-stat-card {{ $statusFilter === 'live' ? 'is-active text-danger' : '' }}"
                   style="border-color: rgba(239,68,68,0.4);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small font-mono text-danger fw-bold"><span class="live-dot me-1"></span>SEDANG BERJALAN</span>
                        <i class="fa-solid fa-tower-broadcast text-danger opacity-50"></i>
                    </div>
                    <div class="font-combat display-6 text-danger">{{ number_format($counts['live']) }}</div>
                    <div class="small text-muted-custom" style="font-size:0.74rem;">Event berlangsung saat ini</div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('dashboard.events', array_filter(['status' => $statusFilter === 'open' ? null : 'open', 'q' => $q])) }}"
                   class="bento-card p-3 h-100 ev-stat-card {{ $statusFilter === 'open' ? 'is-active text-warning' : '' }}"
                   style="border-color: rgba(245,158,11,0.4);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small font-mono text-warning fw-bold">PENDAFTARAN DIBUKA</span>
                        <i class="fa-solid fa-clipboard-check text-warning opacity-50"></i>
                    </div>
                    <div class="font-combat display-6 text-gold">{{ number_format($counts['open']) }}</div>
                    <div class="small text-muted-custom" style="font-size:0.74rem;">Sedang menerima pendaftaran</div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('dashboard.events', array_filter(['status' => $statusFilter === 'upcoming' ? null : 'upcoming', 'q' => $q])) }}"
                   class="bento-card p-3 h-100 ev-stat-card {{ $statusFilter === 'upcoming' ? 'is-active text-info' : '' }}"
                   style="border-color: rgba(56,189,248,0.4);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small font-mono text-info fw-bold">AKAN DATANG</span>
                        <i class="fa-solid fa-calendar-days text-info opacity-50"></i>
                    </div>
                    <div class="font-combat display-6 text-info">{{ number_format($counts['upcoming']) }}</div>
                    <div class="small text-muted-custom" style="font-size:0.74rem;">Terjadwal / persiapan</div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('dashboard.events', array_filter(['status' => $statusFilter === 'finished' ? null : 'finished', 'q' => $q])) }}"
                   class="bento-card p-3 h-100 ev-stat-card {{ $statusFilter === 'finished' ? 'is-active text-success' : '' }}"
                   style="border-color: rgba(34,197,94,0.38);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small font-mono text-success fw-bold">SUDAH SELESAI</span>
                        <i class="fa-solid fa-flag-checkered text-success opacity-50"></i>
                    </div>
                    <div class="font-combat display-6 text-success">{{ number_format($counts['finished']) }}</div>
                    <div class="small text-muted-custom" style="font-size:0.74rem;">Arsip kejuaraan selesai</div>
                </a>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bento-card p-3 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex flex-wrap gap-2 tabular-nums">
                    <a href="{{ route('dashboard.events', array_filter(['q' => $q])) }}"
                       class="btn btn-sm rounded-pill px-3 fw-semibold {{ $statusFilter === 'all' ? 'btn-crimson' : 'btn-outline-light-custom' }}">
                        Semua Event <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $counts['all'] }}</span>
                    </a>
                    <a href="{{ route('dashboard.events', array_filter(['status' => 'live', 'q' => $q])) }}"
                       class="btn btn-sm rounded-pill px-3 fw-semibold {{ $statusFilter === 'live' ? 'btn-danger' : 'btn-outline-light-custom' }}">
                        <span class="live-dot me-1"></span>Sedang Berjalan <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $counts['live'] }}</span>
                    </a>
                    <a href="{{ route('dashboard.events', array_filter(['status' => 'open', 'q' => $q])) }}"
                       class="btn btn-sm rounded-pill px-3 fw-semibold {{ $statusFilter === 'open' ? 'btn-warning text-dark' : 'btn-outline-light-custom' }}">
                        Pendaftaran Dibuka <span class="badge bg-dark bg-opacity-50 text-white ms-1 font-mono">{{ $counts['open'] }}</span>
                    </a>
                    <a href="{{ route('dashboard.events', array_filter(['status' => 'upcoming', 'q' => $q])) }}"
                       class="btn btn-sm rounded-pill px-3 fw-semibold {{ $statusFilter === 'upcoming' ? 'btn-info text-dark' : 'btn-outline-light-custom' }}">
                        Akan Datang <span class="badge bg-dark bg-opacity-50 text-white ms-1 font-mono">{{ $counts['upcoming'] }}</span>
                    </a>
                    <a href="{{ route('dashboard.events', array_filter(['status' => 'finished', 'q' => $q])) }}"
                       class="btn btn-sm rounded-pill px-3 fw-semibold {{ $statusFilter === 'finished' ? 'btn-success' : 'btn-outline-light-custom' }}">
                        Sudah Selesai <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ $counts['finished'] }}</span>
                    </a>
                </div>
                <form method="get" action="{{ route('dashboard.events') }}" class="d-flex gap-2 align-items-center" style="min-width:260px;flex:1;max-width:360px;">
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                    @endif
                    <input type="text" name="q" id="eventQuickSearch" value="{{ $q }}" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Cari nama event, kota, GOR...">
                    @if ($q !== '')
                        <a href="{{ route('dashboard.events', $statusFilter !== 'all' ? ['status' => $statusFilter] : []) }}" class="btn btn-sm btn-outline-light rounded-pill px-2" title="Reset"><i class="fa-solid fa-xmark"></i></a>
                    @endif
                </form>
            </div>
        </div>

        <!-- Categorized Event Sections -->
        @foreach ($sections as $sec)
            @if ($statusFilter === 'all' || $statusFilter === $sec['key'])
                <div class="mb-5 ev-section-block" data-section="{{ $sec['key'] }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge {{ $sec['badgeClass'] }} rounded-pill px-3 py-2 fw-bold font-mono">
                                @if ($sec['showLiveDot'])<span class="live-dot me-1"></span>@else<i class="fa-solid {{ $sec['icon'] }} me-1"></i>@endif
                                {{ $sec['badge'] }}
                            </span>
                            <div>
                                <h2 class="font-display fw-bold fs-4 mb-0">{{ $sec['title'] }}</h2>
                                <div class="small text-muted-custom">{{ $sec['subtitle'] }}</div>
                            </div>
                        </div>
                        <span class="small font-mono text-muted-custom tabular-nums">{{ $sec['events']->count() }} Event</span>
                    </div>

                    @if ($sec['events']->isEmpty())
                        <div class="bento-card p-3 px-4 text-muted-custom small d-flex align-items-center gap-2">
                            <i class="fa-regular fa-folder-open opacity-50"></i>
                            <span>Belum ada event dengan status <strong>{{ strtolower($sec['badge']) }}</strong>{{ $q !== '' ? ' yang cocok dengan pencarian "' . $q . '"' : '' }}.</span>
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($sec['events'] as $e)
                                @php
                                    $evThumb = $e->has_custom_logo ? $e->logo_url : ($e->poster_image_url ?: $e->logo_url);
                                    $evIsPoster = !$e->has_custom_logo && !empty($e->poster_image_url);
                                    $st = $regStats->get($e->slug);
                                    $regTotal = (int) ($st->total ?? 0);
                                    $regContingents = (int) ($st->contingents ?? 0);
                                    $regPending = (int) ($st->pending ?? 0);
                                    $isMyAssigned = $isEvAdmin && $user->assigned_event_slug === $e->slug;
                                @endphp
                                <div class="col-12 col-xl-6 ev-card-col" data-search="{{ strtolower($e->title . ' ' . $e->city . ' ' . $e->venue . ' ' . $e->organizer . ' ' . $e->level . ' ' . $e->date_display) }}">
                                    <div class="bento-card p-3 h-100 ev-item-card d-flex flex-column justify-content-between gap-3" style="border-left: 3px solid {{ $sec['accent'] }};">
                                        <div class="d-flex align-items-start gap-3">
                                            <div class="ev-thumb">
                                                <img src="{{ $evThumb }}" alt="" style="object-fit:{{ $evIsPoster ? 'cover' : 'contain' }};padding:{{ $evIsPoster ? '0' : '3px' }};">
                                            </div>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                    <span class="badge {{ $sec['badgeClass'] }}" style="font-size:0.65rem;">{{ $statusLabelMap[$e->status][0] ?? $e->status }}</span>
                                                    @if ($e->level)
                                                        <span class="badge bg-dark border border-secondary text-light" style="font-size:0.65rem;">{{ $e->level }}</span>
                                                    @endif
                                                    @if ($isMyAssigned)
                                                        <span class="badge bg-primary" style="font-size:0.65rem;"><i class="fa-solid fa-star me-1"></i>Event Anda</span>
                                                    @endif
                                                </div>
                                                <h3 class="font-display fw-bold fs-6 mb-1 text-truncate" title="{{ $e->title }}">{{ $e->title }}</h3>
                                                <div class="small text-muted-custom font-mono" style="font-size:0.75rem;">
                                                    <i class="fa-regular fa-calendar me-1"></i>{{ $e->date_display }}
                                                    <span class="mx-1">·</span>
                                                    <i class="fa-solid fa-location-dot me-1"></i>{{ $e->city }}
                                                </div>
                                                @if ($e->venue || $e->organizer)
                                                    <div class="small text-muted-custom text-truncate" style="font-size:0.75rem;">
                                                        {{ $e->venue }}@if ($e->venue && $e->organizer) · @endif{{ $e->organizer }}
                                                    </div>
                                                @endif
                                                <div class="d-flex flex-wrap gap-2 mt-2 small font-mono tabular-nums" style="font-size:0.72rem;">
                                                    <span class="badge bg-dark border border-secondary text-gold"><i class="fa-solid fa-users me-1"></i>{{ $regTotal }} Atlet Daftar</span>
                                                    <span class="badge bg-dark border border-secondary text-info"><i class="fa-solid fa-flag me-1"></i>{{ $regContingents }} Kontingen</span>
                                                    @if ($regPending > 0)
                                                        <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>{{ $regPending }} Menunggu</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Action Footer -->
                                        <div class="pt-2 border-top border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            @if ($isSuper)
                                                <div class="d-flex flex-wrap gap-1">
                                                    <a href="{{ route('dashboard', ['event' => $e->slug]) }}" class="btn btn-sm btn-crimson rounded-pill px-3" title="Kelola Pendaftaran &amp; Pembayaran Event Ini">
                                                        <i class="fa-solid fa-clipboard-list me-1"></i>Kelola Peserta
                                                    </a>
                                                    <a href="{{ route('dashboard', ['event' => $e->slug, 'tab' => 'reg-config']) }}" class="btn btn-sm btn-outline-warning rounded-pill px-2" title="Atur Kelas &amp; Biaya">
                                                        <i class="fa-solid fa-sliders"></i>
                                                    </a>
                                                    <a href="{{ route('dashboard.publisher', ['tab' => 'edit', 'slug' => $e->slug]) }}" class="btn btn-sm btn-outline-info rounded-pill px-2" title="Edit Event &amp; Upload Dokumen">
                                                        <i class="fa-solid fa-pen-to-square"></i>
                                                    </a>
                                                    <a href="{{ route('event.detail', $e->slug) }}" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-2" title="Lihat Halaman Publik">
                                                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                    </a>
                                                </div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <form method="post" action="{{ route('dashboard.events.status', $e->id) }}" class="d-inline-flex gap-1">
                                                        @csrf @method('PATCH')
                                                        <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.74rem;" aria-label="Ubah status event">
                                                            @foreach ($statusLabelMap as $sv => $sl)
                                                                <option value="{{ $sv }}" @selected($e->status === $sv)>{{ $sl[0] }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2" title="Simpan Status"><i class="fa-solid fa-check"></i></button>
                                                    </form>
                                                    <form method="post" action="{{ route('dashboard.events.destroy', $e->id) }}" class="d-inline" onsubmit="return confirm('Hapus event {{ addslashes($e->title) }} beserta data tampilannya?');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus Event"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                </div>
                                            @else
                                                <div class="d-flex flex-wrap gap-2 w-100 justify-content-between align-items-center">
                                                    @if ($isMyAssigned)
                                                        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-crimson rounded-pill px-3">
                                                            <i class="fa-solid fa-clipboard-check me-1"></i>Kelola Pendaftaran &amp; Verifikasi
                                                        </a>
                                                    @else
                                                        <span class="small text-muted-custom"><i class="fa-solid fa-lock me-1"></i>Hanya lihat (dikelola Super Admin)</span>
                                                    @endif
                                                    <a href="{{ route('event.detail', $e->slug) }}" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                                        Lihat Publik <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        @endforeach

    </div>
</section>
@endsection

@push('modals')
@if ($isSuper)
<!-- Modal Tambah Event Baru (Super Admin) -->
<div class="modal fade" id="modalAddEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="{{ route('dashboard.events.store') }}" enctype="multipart/form-data" class="modal-content bg-dark text-white border border-secondary">
            @csrf
            <div class="modal-header border-secondary border-opacity-50">
                <h5 class="modal-title font-combat fs-4"><i class="fa-solid fa-calendar-plus text-crimson me-2"></i>TAMBAH EVENT BARU</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body d-grid gap-2">
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">NAMA EVENT</label>
                    <input type="text" name="title" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Nama kejuaraan">
                </div>
                <div class="row g-2">
                    <div class="col-md-7">
                        <label class="form-label small font-mono text-muted-custom mb-1">PENYELENGGARA</label>
                        <input type="text" name="organizer" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Nama penyelenggara">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small font-mono text-muted-custom mb-1">TINGKAT</label>
                        <input type="text" name="level" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Nasional / Provinsi">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">STATUS EVENT</label>
                        <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary">
                            @foreach ($statusLabelMap as $sv => $sl)
                                <option value="{{ $sv }}" @selected($sv === 'open')>{{ $sl[0] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">TANGGAL PELAKSANAAN</label>
                        <input type="text" name="date_display" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="10 – 12 Januari 2027">
                    </div>
                </div>
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">LOKASI / GOR</label>
                    <input type="text" name="venue" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="GOR / Gedung Pertandingan">
                </div>
                <div class="row g-2">
                    <div class="col-7">
                        <label class="form-label small font-mono text-muted-custom mb-1">KOTA</label>
                        <input type="text" name="city" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Kota / Kabupaten">
                    </div>
                    <div class="col-5">
                        <label class="form-label small font-mono text-muted-custom mb-1">GELANGGANG</label>
                        <input type="number" name="arenas" min="1" max="12" value="2" required class="form-control form-control-sm bg-transparent text-white border-secondary">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">BIAYA TANDING (RP)</label>
                        <input type="number" name="fee_tanding" min="0" value="250000" class="form-control form-control-sm bg-transparent text-white border-secondary">
                    </div>
                    <div class="col-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">BIAYA SENI (RP)</label>
                        <input type="number" name="fee_seni" min="0" value="250000" class="form-control form-control-sm bg-transparent text-white border-secondary">
                    </div>
                </div>
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">DESKRIPSI SINGKAT</label>
                    <textarea name="excerpt" rows="2" required class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Ringkasan kejuaraan..."></textarea>
                </div>
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">LOGO EVENT (OPSIONAL)</label>
                    <input type="file" name="logo" accept="image/*" class="form-control form-control-sm bg-transparent text-white border-secondary">
                </div>
                <div class="small text-muted-custom mt-1">
                    Butuh upload Proposal PDF, Cover Poster, atau Excel Rekap Medali otomatis? Gunakan <a href="{{ route('dashboard.publisher') }}" class="text-warning">Upload Event &amp; Rekapan Instan</a>.
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-50">
                <button type="button" class="btn btn-outline-light btn-sm rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-crimson btn-sm fw-bold rounded-3 px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Event</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal Edit Profil & Ganti Kata Sandi -->
<div class="modal fade" id="modalEditProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="{{ route('dashboard.profile.update') }}" class="modal-content bg-dark text-white border border-secondary">
            @csrf @method('PATCH')
            <input type="hidden" name="redirect_to" value="events">
            <div class="modal-header border-secondary border-opacity-50">
                <h5 class="modal-title font-combat fs-4"><i class="fa-solid fa-user-gear text-info me-2"></i>EDIT PROFIL &amp; KATA SANDI</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body d-grid gap-3">
                <div class="small font-mono text-info fw-bold">DATA AKUN {{ strtoupper($user->roleLabel()) }}</div>
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">NAMA LENGKAP</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-control form-control-sm bg-transparent text-white border-secondary">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">EMAIL</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control form-control-sm bg-transparent text-white border-secondary">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">NO. WHATSAPP / HP</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <hr class="border-secondary my-1">
                <div class="small font-mono text-warning fw-bold"><i class="fa-solid fa-key me-1"></i>GANTI KATA SANDI (OPSIONAL — KOSONGKAN JIKA TIDAK DIUBAH)</div>
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">KATA SANDI SAAT INI</label>
                    <input type="password" name="current_password" class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Wajib diisi jika ingin mengganti sandi">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">KATA SANDI BARU</label>
                        <input type="password" name="new_password" minlength="8" class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Min. 8 karakter">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small font-mono text-muted-custom mb-1">KONFIRMASI SANDI BARU</label>
                        <input type="password" name="new_password_confirmation" minlength="8" class="form-control form-control-sm bg-transparent text-white border-secondary" placeholder="Ulangi sandi baru">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-50">
                <button type="button" class="btn btn-outline-light btn-sm rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-crimson btn-sm fw-bold rounded-3 px-4"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
(function () {
    const inp = document.getElementById('eventQuickSearch');
    if (!inp) return;
    inp.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.ev-card-col').forEach(function (card) {
            const hay = card.getAttribute('data-search') || '';
            card.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
        });
    });
})();
</script>
@endpush
