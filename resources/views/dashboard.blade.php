@extends('layouts.app')
@section('title', 'Dashboard — ' . $user->roleLabel())

@section('content')
@php
    $isSuper = $user->isSuperAdmin();
    $isEvAdmin = $user->isEventAdmin();
    $isOfficial = $user->isOfficial();
    $canVerify = $isSuper || $isEvAdmin;
    $statusColors = [
        'Terverifikasi' => 'bg-success',
        'Menunggu Verifikasi' => 'bg-warning text-dark',
        'Perlu Revisi' => 'bg-info text-dark',
        'Ditolak' => 'bg-danger',
    ];
    $payColors = [
        'Lunas' => 'bg-success',
        'DP / Kurang' => 'bg-warning text-dark',
        'Belum Bayar' => 'bg-danger',
    ];
    $statusLabelMap = [
        'open' => ['Pendaftaran Dibuka', 'bg-warning text-dark'],
        'upcoming' => ['Akan Datang', 'bg-info text-dark'],
        'live' => ['Sedang Berlangsung', 'bg-danger'],
        'finished' => ['Selesai', 'bg-success'],
    ];
    $docLabels = [
        'photo' => ['Foto', 'fa-image'],
        'akta' => ['Akta/KK', 'fa-file-lines'],
        'ktp' => ['KTP/KIA', 'fa-id-card'],
        'health' => ['Sehat', 'fa-heart-pulse'],
        'parent_consent' => ['Izin Ortu', 'fa-file-signature'],
    ];
    $tabCount = 2 // Data Pendaftaran + Tagihan & Pembayaran
        + (($isOfficial || $isSuper) ? 1 : 0) // Daftarkan Atlet
        + ($isSuper ? 2 : 0); // Atur Kelas & Biaya + Kelola Akun (Kelola Event dipisah di halaman sendiri)
    $tabColsMd = ($tabCount === 4) ? 2 : min(3, $tabCount);
    $activeEventObj = ($isSuper && $eventFilter !== 'all') ? $allEvents->firstWhere('slug', $eventFilter) : null;
    $curTab = $activeTab ?? 'reg';
    $rp = fn ($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $exportParams = array_filter([
        'event' => $eventFilter !== 'all' ? $eventFilter : null,
        'contingent' => ($contingentFilter ?? 'all') !== 'all' ? $contingentFilter : null,
        'status' => $statusFilter !== 'all' ? $statusFilter : null,
        'payment_status' => $paymentFilter !== 'all' ? $paymentFilter : null,
        'jenjang' => $jenjangFilter !== 'all' ? $jenjangFilter : null,
        'category' => $categoryFilter !== 'all' ? $categoryFilter : null,
        'gender' => $genderFilter !== 'all' ? $genderFilter : null,
        'competition_type' => ($compTypeFilter ?? 'all') !== 'all' ? $compTypeFilter : null,
    ]);
@endphp

<style>
    .dash-tabs-bar {
        display: grid;
        grid-template-columns: repeat(var(--tab-cols, 6), minmax(0, 1fr));
        gap: 0.5rem;
    }
    .dash-tabs-bar .nav-item { display: flex; min-width: 0; }
    .dash-tabs-bar .nav-link {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        text-align: center;
        padding: 0.65rem 0.7rem !important;
        font-size: 0.84rem;
        line-height: 1.25;
        white-space: normal;
    }
    @media (max-width: 1199.98px) {
        .dash-tabs-bar { grid-template-columns: repeat(var(--tab-cols-md, 3), minmax(0, 1fr)); }
    }
    @media (max-width: 767.98px) {
        .dash-tabs-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-tabs-bar .nav-item:last-child:nth-child(odd) { grid-column: 1 / -1; }
        .dash-tabs-bar .nav-link { font-size: 0.78rem; padding: 0.55rem 0.45rem !important; }
    }
    .cont-group-card {
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 12px;
        background: rgba(15,23,42,0.42);
        overflow: hidden;
    }
    .cont-group-toggle {
        background: transparent;
        border: 0;
        color: inherit;
        text-align: left;
        padding: 0;
        cursor: pointer;
    }
    .cont-group-toggle .cont-chevron {
        transition: transform 0.2s ease;
    }
    .cont-group-toggle[aria-expanded="true"] .cont-chevron {
        transform: rotate(90deg);
    }
    .cont-group-header:hover {
        background: rgba(255,255,255,0.03);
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
                @if ($canVerify)
                    <a href="{{ route('dashboard.events') }}" class="small font-mono text-info text-decoration-none d-inline-block mb-1">
                        <i class="fa-solid fa-arrow-left me-1"></i>Kembali ke Kelola Event
                    </a>
                @endif
                <div>
                    <span class="badge {{ $isSuper ? 'bg-danger' : ($isEvAdmin ? 'bg-primary' : 'bg-success') }} font-mono mb-1">{{ strtoupper($user->roleLabel()) }}</span>
                    @if ($activeEventObj)
                        <span class="badge {{ $statusLabelMap[$activeEventObj->status][1] ?? 'bg-secondary' }} font-mono mb-1 ms-1">{{ $statusLabelMap[$activeEventObj->status][0] ?? $activeEventObj->status }}</span>
                    @endif
                </div>
                <h2 class="font-display fw-bold fs-2 mb-0">
                    @if ($isOfficial) {{ $user->contingent }}
                    @elseif ($isEvAdmin) {{ $assignedEvent->title ?? 'Belum ada event ditugaskan' }}
                    @elseif ($activeEventObj) {{ $activeEventObj->title }}
                    @else Panel Pendaftaran &amp; Keuangan
                    @endif
                </h2>
                <div class="small text-muted-custom">
                    Login sebagai <strong>{{ $user->name }}</strong> ({{ $user->email }})
                    @if ($activeEventObj)
                        · <a href="{{ route('dashboard') }}" class="text-warning text-decoration-none">Tampilkan Semua Event</a>
                    @endif
                </div>
                @if ($isEvAdmin)
                    <div class="small text-info font-mono mt-1"><i class="fa-solid fa-lock me-1"></i>Akses terbatas: memantau, memverifikasi peserta &amp; pembayaran event ini.</div>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($canVerify)
                    <a href="{{ route('dashboard.events') }}" class="btn btn-crimson btn-sm rounded-pill px-3"><i class="fa-solid fa-calendar-days me-1"></i>Kelola Event</a>
                @endif
                @if ($canVerify)
                    <a href="{{ route('dashboard.id-cards', $eventFilter !== 'all' ? ['event' => $eventFilter] : []) }}" target="_blank" class="btn btn-outline-warning btn-sm rounded-pill px-3"><i class="fa-solid fa-id-card me-1"></i>Cetak ID Card</a>
                    <a href="{{ route('dashboard.export.csv', $exportParams) }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3"><i class="fa-solid fa-file-csv me-1"></i>Export CSV</a>
                @endif
                <a href="{{ route('kejuaraan') }}" class="btn btn-outline-light-custom btn-sm rounded-pill px-3">Direktori Event</a>
                <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEditProfile"><i class="fa-solid fa-user-gear me-1"></i>Edit Profil</button>
                <form method="post" action="{{ route('logout') }}" class="d-inline m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-right-from-bracket me-1"></i>Keluar</button>
                </form>
            </div>
        </div>

        <!-- KPI Row 1: Peserta & Verifikasi -->
        <div class="row g-3 mb-3 tabular-nums">
            @foreach ([
                ['Total Atlet', $kpi['total'], 'text-gold', 'Peserta terdaftar'],
                ['Kontingen', $kpi['contingents'], 'text-info', 'Tim / Perguruan'],
                ['Terverifikasi', $kpi['verified'], 'text-success', 'Lolos verifikasi'],
                ['Menunggu', $kpi['pending'], 'text-warning', 'Belum dicek'],
                ['Revisi / Ditolak', $kpi['revision'], 'text-danger', 'Perlu perbaikan'],
            ] as $k)
                <div class="col-6 col-lg">
                    <div class="bento-card p-3 text-center h-100">
                        <div class="small text-muted-custom">{{ $k[0] }}</div>
                        <div class="font-combat display-6 {{ $k[2] }}">{{ number_format($k[1]) }}</div>
                        <div class="small text-muted-custom" style="font-size:0.72rem;">{{ $k[3] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- KPI Row 2: Keuangan & Status Bayar -->
        <div class="row g-3 mb-4 tabular-nums">
            <div class="col-md-4">
                <div class="bento-card p-3 h-100 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="small font-mono text-muted-custom">TOTAL TAGIHAN PENDAFTARAN</div>
                        <div class="font-combat fs-3 text-gold">{{ $rp($kpi['total_fee']) }}</div>
                        <div class="small text-muted-custom">{{ number_format($kpi['total']) }} atlet terdaftar</div>
                    </div>
                    <i class="fa-solid fa-file-invoice-dollar fa-2x text-gold opacity-50"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bento-card p-3 h-100 d-flex justify-content-between align-items-center" style="border-color: rgba(34,197,94,0.35);">
                    <div>
                        <div class="small font-mono text-success">SUDAH LUNAS / TERBAYAR</div>
                        <div class="font-combat fs-3 text-success">{{ $rp($kpi['total_paid']) }}</div>
                        <div class="small text-muted-custom"><strong>{{ $kpi['paid_count'] }}</strong> atlet Lunas</div>
                    </div>
                    <i class="fa-solid fa-circle-check fa-2x text-success opacity-50"></i>
                </div>
            </div>
            <div class="col-md-4">
                <div class="bento-card p-3 h-100 d-flex justify-content-between align-items-center" style="border-color: rgba(239,68,68,0.35);">
                    <div>
                        <div class="small font-mono text-danger">KURANG BAYAR / BELUM LUNAS</div>
                        <div class="font-combat fs-3 text-danger">{{ $rp($kpi['total_remaining']) }}</div>
                        <div class="small text-muted-custom"><strong>{{ $kpi['dp_count'] }}</strong> DP/Kurang · <strong>{{ $kpi['unpaid_count'] }}</strong> Belum Bayar</div>
                    </div>
                    <i class="fa-solid fa-wallet fa-2x text-danger opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Symmetrical Dynamic Navigation Tabs -->
        <ul class="nav nav-pills mb-4 dash-tabs-bar" style="--tab-cols: {{ $tabCount }}; --tab-cols-md: {{ $tabColsMd }};" role="tablist">
            <li class="nav-item"><button class="nav-link {{ $curTab === 'reg' ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#tab-reg" type="button"><i class="fa-solid fa-clipboard-list"></i><span>Data Pendaftaran ({{ $registrations->count() }})</span></button></li>
            @if ($isOfficial || $isSuper)
                <li class="nav-item"><button class="nav-link {{ $curTab === 'add' ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#tab-add" type="button"><i class="fa-solid fa-user-plus"></i><span>Daftarkan Atlet &amp; Import</span></button></li>
            @endif
            <li class="nav-item"><button class="nav-link {{ $curTab === 'billing' ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#tab-billing" type="button"><i class="fa-solid fa-money-bill-wave"></i><span>Tagihan &amp; Pembayaran ({{ count($contingentSummary) }})</span></button></li>
            @if ($isSuper)
                <li class="nav-item"><button class="nav-link {{ $curTab === 'reg-config' ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#tab-reg-config" type="button"><i class="fa-solid fa-sliders"></i><span>Atur Kelas &amp; Biaya</span></button></li>
                <li class="nav-item"><button class="nav-link {{ $curTab === 'users' ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#tab-users" type="button"><i class="fa-solid fa-users-gear"></i><span>Kelola Akun ({{ $users->count() }})</span></button></li>
            @endif
        </ul>

        <div class="tab-content">
            <!-- TAB 1: DATA PENDAFTARAN + MULTI FILTER -->
            <div class="tab-pane fade {{ $curTab === 'reg' ? 'show active' : '' }}" id="tab-reg">
                <div class="bento-card overflow-hidden">
                    <form method="get" action="{{ route('dashboard') }}" class="p-3 px-4 border-bottom border-secondary border-opacity-25">
                        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                            <h5 class="font-display fw-bold fs-4 mb-0">{{ $isOfficial ? 'ATLET KONTINGEN SAYA' : 'MONITORING PENDAFTARAN MASUK' }}</h5>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <input type="text" id="regSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:220px;" placeholder="Cari nama, kontingen, kelas, QR...">
                                @if ($canVerify && ($registrationsByContingent ?? collect())->count() > 0)
                                    <button type="button" id="btnExpandAllCont" class="btn btn-sm btn-outline-info rounded-pill px-3"><i class="fa-solid fa-angles-down me-1"></i>Buka Semua</button>
                                    <button type="button" id="btnCollapseAllCont" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fa-solid fa-angles-up me-1"></i>Tutup Semua</button>
                                @endif
                                @if ($eventFilter !== 'all' || ($contingentFilter ?? 'all') !== 'all' || $statusFilter !== 'all' || $paymentFilter !== 'all' || $jenjangFilter !== 'all' || $categoryFilter !== 'all' || $genderFilter !== 'all' || ($compTypeFilter ?? 'all') !== 'all')
                                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-light rounded-pill px-3"><i class="fa-solid fa-rotate-left me-1"></i>Reset Filter</a>
                                @endif
                            </div>
                        </div>
                        <div class="row g-2">
                            @if ($isSuper || $isOfficial)
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="event" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Semua Event</option>
                                    @foreach ($allEvents as $e)
                                        <option value="{{ $e->slug }}" @selected($eventFilter === $e->slug)>{{ \Illuminate\Support\Str::limit($e->title, 34) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            @if ($canVerify)
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="contingent" class="form-select form-select-sm bg-dark text-white border-info" onchange="this.form.submit()">
                                    <option value="all">Semua Kontingen ({{ ($filterContingents ?? collect())->count() }})</option>
                                    @foreach (($filterContingents ?? collect()) as $fcItem)
                                        <option value="{{ $fcItem['name'] }}" @selected(($contingentFilter ?? 'all') === $fcItem['name'])>
                                            {{ \Illuminate\Support\Str::limit($fcItem['name'], 26) }} ({{ $fcItem['count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @endif
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="jenjang" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Semua Jenjang</option>
                                    @foreach ($filterJenjangs as $fj)
                                        <option value="{{ $fj }}" @selected($jenjangFilter === $fj)>{{ $fj }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="category" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Semua Kategori</option>
                                    @foreach ($filterCategories as $fc)
                                        <option value="{{ $fc }}" @selected($categoryFilter === $fc)>{{ $fc }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="gender" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Semua Gender</option>
                                    <option value="Putra" @selected($genderFilter === 'Putra')>Putra (Laki-laki)</option>
                                    <option value="Putri" @selected($genderFilter === 'Putri')>Putri (Perempuan)</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="competition_type" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Pemasalan / Prestasi</option>
                                    <option value="PEMASALAN" @selected(($compTypeFilter ?? 'all') === 'PEMASALAN')>PEMASALAN</option>
                                    <option value="PRESTASI" @selected(($compTypeFilter ?? 'all') === 'PRESTASI')>PRESTASI</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Status Verifikasi</option>
                                    @foreach (array_keys($statusColors) as $st)
                                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4 col-xl-2">
                                <select name="payment_status" class="form-select form-select-sm bg-dark text-white border-secondary" onchange="this.form.submit()">
                                    <option value="all">Status Bayar</option>
                                    @foreach (array_keys($payColors) as $ps)
                                        <option value="{{ $ps }}" @selected($paymentFilter === $ps)>{{ $ps }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>

                    @if ($canVerify)
                    <div class="p-3 p-md-4" id="contingentAccordion">
                        @if (($registrationsByContingent ?? collect())->isEmpty())
                            <div class="text-center text-muted-custom py-5">Belum ada data pendaftaran yang sesuai filter.</div>
                        @else
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small text-muted-custom">
                                <span><i class="fa-solid fa-layer-group text-info me-1"></i>Menampilkan <strong>{{ $registrationsByContingent->count() }}</strong> kontingen ({{ $registrations->count() }} atlet). Klik kontingen untuk melihat daftar atlet &amp; verifikasi.</span>
                            </div>
                            <div class="d-grid gap-3">
                                @foreach ($registrationsByContingent as $gIdx => $cg)
                                    @php
                                        $isExpanded = (($contingentFilter ?? 'all') !== 'all');
                                        $allVerified = $cg['total'] > 0 && $cg['verified'] === $cg['total'];
                                    @endphp
                                    <div class="cont-group-card" data-contingent="{{ strtolower($cg['contingent']) }}" data-group="{{ $gIdx }}">
                                        <div class="cont-group-header p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                            <button type="button" class="cont-group-toggle flex-grow-1 d-flex align-items-start gap-2 min-w-0" data-bs-toggle="collapse" data-bs-target="#contCollapse-{{ $gIdx }}" aria-expanded="{{ $isExpanded ? 'true' : 'false' }}" aria-controls="contCollapse-{{ $gIdx }}">
                                                <i class="fa-solid fa-chevron-right cont-chevron text-info mt-1 flex-shrink-0"></i>
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="font-display fw-bold fs-5 text-white">{{ $cg['contingent'] }}</span>
                                                        @if (!$isEvAdmin && count($cg['events']) > 0)
                                                            @foreach (array_slice($cg['events'], 0, 2) as $evName)
                                                                <span class="badge bg-dark border border-secondary text-muted-custom fw-normal" style="font-size:0.68rem;">{{ \Illuminate\Support\Str::limit($evName, 28) }}</span>
                                                            @endforeach
                                                            @if (count($cg['events']) > 2)
                                                                <span class="badge bg-dark border border-secondary text-muted-custom fw-normal" style="font-size:0.68rem;">+{{ count($cg['events']) - 2 }} event</span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-2 mt-2 small font-mono tabular-nums">
                                                        <span class="badge bg-dark border border-secondary text-gold"><i class="fa-solid fa-users me-1"></i>{{ $cg['total'] }} Atlet</span>
                                                        <span class="badge {{ $allVerified ? 'bg-success' : 'bg-dark border border-success text-success' }}"><i class="fa-solid fa-circle-check me-1"></i>{{ $cg['verified'] }} Terverifikasi</span>
                                                        @if ($cg['pending'] > 0)
                                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>{{ $cg['pending'] }} Menunggu</span>
                                                        @endif
                                                        @if ($cg['revision'] > 0)
                                                            <span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ $cg['revision'] }} Revisi/Tolak</span>
                                                        @endif
                                                        <span class="badge bg-dark border border-secondary text-info"><i class="fa-solid fa-wallet me-1"></i>Lunas {{ $cg['lunas_count'] }}/{{ $cg['total'] }} · {{ $rp($cg['fee_total']) }}</span>
                                                    </div>
                                                </div>
                                            </button>
                                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                                @if ($allVerified)
                                                    <span class="btn btn-sm btn-outline-success rounded-pill px-3 disabled" style="opacity:0.85;"><i class="fa-solid fa-check-double me-1"></i>Semua Terverifikasi</span>
                                                @else
                                                    <form method="post" action="{{ route('dashboard.athletes.verify-bulk') }}" class="d-inline" onsubmit="return confirm('Verifikasi SEMUA {{ $cg['total'] }} atlet dari kontingen {{ addslashes($cg['contingent']) }}?');">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="mode" value="contingent_all">
                                                        <input type="hidden" name="contingent" value="{{ $cg['contingent'] }}">
                                                        <input type="hidden" name="event_slug" value="{{ $eventFilter !== 'all' ? $eventFilter : '' }}">
                                                        <input type="hidden" name="status" value="Terverifikasi">
                                                        <input type="hidden" name="payment_status" value="keep">
                                                        <button type="submit" class="btn btn-sm btn-crimson rounded-pill px-3 fw-semibold" title="Verifikasi semua atlet kontingen ini">
                                                            <i class="fa-solid fa-circle-check me-1"></i>Verifikasi Semua ({{ $cg['total'] }})
                                                        </button>
                                                    </form>
                                                @endif
                                                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3" data-bs-toggle="collapse" data-bs-target="#contCollapse-{{ $gIdx }}" aria-expanded="{{ $isExpanded ? 'true' : 'false' }}">
                                                    <i class="fa-solid fa-list me-1"></i>Lihat Atlet
                                                </button>
                                            </div>
                                        </div>

                                        <div class="collapse {{ $isExpanded ? 'show' : '' }}" id="contCollapse-{{ $gIdx }}" data-group="{{ $gIdx }}">
                                            <!-- Bulk Verification Toolbar (Sebagian & All) -->
                                            <form method="post" action="{{ route('dashboard.athletes.verify-bulk') }}" id="bulkVerifyForm-{{ $gIdx }}" class="p-3 border-top border-bottom border-secondary border-opacity-25 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background:rgba(30,41,59,0.55);">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="mode" value="selected">
                                                <input type="hidden" name="contingent" value="{{ $cg['contingent'] }}">
                                                <input type="hidden" name="event_slug" value="{{ $eventFilter !== 'all' ? $eventFilter : '' }}">
                                                <div class="bulk-hidden-ids d-none"></div>

                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <span class="badge bg-info text-dark font-mono bulk-sel-count" data-group="{{ $gIdx }}">0 dipilih</span>
                                                    <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.78rem;">
                                                        @foreach (array_keys($statusColors) as $st)
                                                            <option value="{{ $st }}" @selected($st === 'Terverifikasi')>{{ $st }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="payment_status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.78rem;">
                                                        <option value="keep">Bayar: Tidak diubah</option>
                                                        <option value="Lunas">Bayar: Lunas Semua</option>
                                                        <option value="Belum Bayar">Bayar: Belum Bayar</option>
                                                    </select>
                                                    <input type="text" name="verifier_note" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:190px;font-size:0.78rem;" placeholder="Catatan massal (opsional)">
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <button type="button" class="btn btn-sm btn-info text-dark fw-semibold rounded-pill px-3 btn-bulk-submit" data-mode="selected" data-group="{{ $gIdx }}">
                                                        <i class="fa-solid fa-check-double me-1"></i>Verifikasi Terpilih (Sebagian)
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-crimson fw-semibold rounded-pill px-3 btn-bulk-submit" data-mode="contingent_all" data-group="{{ $gIdx }}" data-total="{{ $cg['total'] }}" data-contingent="{{ $cg['contingent'] }}">
                                                        <i class="fa-solid fa-circle-check me-1"></i>Terapkan ke Semua ({{ $cg['total'] }})
                                                    </button>
                                                </div>
                                            </form>

                                            <div class="table-responsive">
                                                <table class="table table-818 align-middle mb-0 cont-ath-table" data-group="{{ $gIdx }}">
                                                    <thead>
                                                        <tr>
                                                            <th style="width:36px;">
                                                                <input type="checkbox" class="form-check-input chk-group-all" data-group="{{ $gIdx }}" title="Pilih semua atlet di kontingen ini">
                                                            </th>
                                                            <th>QR / ID</th>
                                                            <th>Atlet &amp; Berkas</th>
                                                            @unless ($isEvAdmin)<th>Event</th>@endunless
                                                            <th>Kategori / Kelas</th>
                                                            <th>Biaya &amp; Pembayaran</th>
                                                            <th>Verifikasi</th>
                                                            <th class="text-end">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($cg['athletes'] as $r)
                                                            @php
                                                                $isPutri = strcasecmp((string)$r->gender, 'Putri') === 0;
                                                                $pStatus = $r->payment_status ?: 'Belum Bayar';
                                                                $rem = $r->remaining_amount;
                                                                $docs = $r->docs;
                                                                $canEditThis = $isSuper;
                                                            @endphp
                                                            <tr data-text="{{ strtolower($r->name . ' ' . $r->contingent . ' ' . $r->class_name . ' ' . $r->category . ' ' . $r->jenjang . ' ' . $r->qr_code) }}">
                                                                <td>
                                                                    <input type="checkbox" class="form-check-input chk-group-item" data-group="{{ $gIdx }}" value="{{ $r->id }}" aria-label="Pilih {{ $r->name }}">
                                                                </td>
                                                                <td>
                                                                    <div class="font-mono small text-info fw-bold">{{ $r->qr_code }}</div>
                                                                    <a href="{{ route('dashboard.id-cards', ['id' => $r->id]) }}" target="_blank" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-0 mt-1" style="font-size:0.7rem;" title="Cetak ID Card Atlet"><i class="fa-solid fa-id-card me-1"></i>ID Card</a>
                                                                </td>
                                                                <td>
                                                                    <div class="fw-bold">{{ $r->name }}</div>
                                                                    @if ($r->nik)<div class="small font-mono text-info" style="font-size:0.7rem;">NIK: {{ $r->nik }}</div>@endif
                                                                    <div class="small">
                                                                        <span style="color: {{ $isPutri ? '#f472b6' : '#38bdf8' }};"><i class="fa-solid {{ $isPutri ? 'fa-venus' : 'fa-mars' }} me-1"></i>{{ $r->gender }}</span>
                                                                        <span class="text-muted-custom"> · {{ $r->jenjang }}</span>
                                                                    </div>
                                                                    <div class="small text-muted-custom font-mono" style="font-size:0.72rem;">
                                                                        @if ($r->age)<span>{{ $r->age }}</span>@endif
                                                                        @if ($r->height)<span> · TB {{ $r->height }}</span>@endif
                                                                        @if ($r->weight)<span> · BB {{ $r->weight }}</span>@endif
                                                                        @if ($r->birth_date)<span> · {{ $r->birth_date }}</span>@endif
                                                                    </div>
                                                                    @if ($r->school)<div class="small text-muted-custom">{{ $r->school }}</div>@endif
                                                                    @if (!empty($r->custom_fields))
                                                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                                                            @foreach ($r->custom_fields as $cfk => $cfv)
                                                                                <span class="badge bg-dark border border-secondary text-light" style="font-size:0.65rem;">{{ strtoupper(str_replace('_', ' ', $cfk)) }}: {{ $cfv }}</span>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                    @if (!empty($docs))
                                                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                                                            @foreach ($docs as $dk => $dpath)
                                                                                <a href="{{ asset($dpath) }}" target="_blank" rel="noopener" class="badge bg-dark border border-secondary text-info text-decoration-none" style="font-size:0.65rem;">
                                                                                    <i class="fa-solid {{ $docLabels[$dk][1] ?? 'fa-file' }} me-1"></i>{{ $docLabels[$dk][0] ?? $dk }}
                                                                                </a>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                                @unless ($isEvAdmin)<td class="small">{{ \Illuminate\Support\Str::limit($r->event_name, 34) }}</td>@endunless
                                                                <td>
                                                                    <span class="badge {{ stripos($r->category, 'seni') !== false || stripos($r->category, 'jurus') !== false || stripos($r->category, 'solo') !== false || stripos($r->category, 'tunggal') !== false ? 'bg-warning text-dark' : 'bg-primary' }} font-mono">{{ $r->category }}</span>
                                                                    <span class="badge {{ strtoupper((string)$r->competition_type) === 'PRESTASI' ? 'bg-danger' : 'bg-secondary' }} font-mono" style="font-size:0.65rem;">{{ $r->competition_type ?: 'PEMASALAN' }}</span>
                                                                    <div class="small text-muted-custom mt-1">{{ $r->class_name }}</div>
                                                                </td>
                                                                <td class="tabular-nums">
                                                                    <div class="small fw-bold text-gold">{{ $rp($r->fee_amount) }}</div>
                                                                    <span class="badge {{ $payColors[$pStatus] ?? 'bg-secondary' }}" style="font-size:0.68rem;">{{ $pStatus }}</span>
                                                                    @if ($rem > 0 && $r->paid_amount > 0)
                                                                        <div class="small text-warning" style="font-size:0.7rem;">Bayar: {{ $rp($r->paid_amount) }} · Kurang: {{ $rp($rem) }}</div>
                                                                    @endif
                                                                    @if ($r->payment_proof)
                                                                        <div class="mt-1"><a href="{{ asset($r->payment_proof) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0" style="font-size:0.68rem;"><i class="fa-solid fa-receipt me-1"></i>Bukti</a></div>
                                                                    @endif
                                                                    @if ($r->payment_note)
                                                                        <div class="small text-muted-custom mt-1" style="font-size:0.66rem;max-width:170px;">{{ $r->payment_note }}</div>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <span class="badge {{ $statusColors[$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                                                                    @if ($r->verifier_note)<div class="small text-muted-custom mt-1" style="max-width:170px;">&ldquo;{{ $r->verifier_note }}&rdquo;</div>@endif
                                                                    @if ($r->verified_by)<div class="small font-mono text-muted-custom" style="font-size:0.64rem;">oleh {{ $r->verified_by }}</div>@endif
                                                                </td>
                                                                <td class="text-end" style="min-width:240px;">
                                                                    <form method="post" action="{{ route('dashboard.athletes.verify', $r->id) }}" class="d-flex flex-column gap-1 align-items-end mb-1">
                                                                        @csrf @method('PATCH')
                                                                        <div class="d-flex gap-1">
                                                                            <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.75rem;">
                                                                                @foreach (array_keys($statusColors) as $st)
                                                                                    <option value="{{ $st }}" @selected($r->status === $st)>{{ $st }}</option>
                                                                                @endforeach
                                                                            </select>
                                                                            <select name="payment_status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.75rem;">
                                                                                @foreach (array_keys($payColors) as $ps)
                                                                                    <option value="{{ $ps }}" @selected($pStatus === $ps)>{{ $ps }}</option>
                                                                                @endforeach
                                                                            </select>
                                                                            <button type="submit" class="btn btn-sm btn-crimson rounded-pill px-2" title="Simpan verifikasi &amp; bayar"><i class="fa-solid fa-check"></i></button>
                                                                        </div>
                                                                        <div class="d-flex gap-1 w-100">
                                                                            <input type="number" name="paid_amount" value="{{ $r->paid_amount }}" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="max-width:110px;font-size:0.74rem;" placeholder="Terbayar Rp" title="Nominal terbayar (Rp)">
                                                                            <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="font-size:0.74rem;" placeholder="Catatan panitia">
                                                                        </div>
                                                                    </form>
                                                                    <div class="d-inline-flex gap-1">
                                                                        @if ($canEditThis)
                                                                            <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 btn-edit-athlete"
                                                                                    data-bs-toggle="modal" data-bs-target="#modalEditAthlete"
                                                                                    data-action="{{ route('dashboard.athletes.update', $r->id) }}"
                                                                                    data-event="{{ $r->event_slug }}"
                                                                                    data-nik="{{ $r->nik }}"
                                                                                    data-name="{{ $r->name }}"
                                                                                    data-category="{{ $r->category }}"
                                                                                    data-gender="{{ $r->gender }}"
                                                                                    data-jenjang="{{ $r->jenjang }}"
                                                                                    data-class="{{ $r->class_name }}"
                                                                                    data-comptype="{{ $r->competition_type ?: 'PEMASALAN' }}"
                                                                                    data-weight="{{ $r->weight }}"
                                                                                    data-height="{{ $r->height }}"
                                                                                    data-age="{{ $r->age }}"
                                                                                    data-birth="{{ $r->birth_date }}"
                                                                                    data-school="{{ $r->school }}"
                                                                                    data-customfields='@json($r->custom_fields)'
                                                                                    data-docs='@json(collect($r->docs)->map(fn($p) => asset($p)))'
                                                                                    title="Edit data atlet &amp; berkas">
                                                                                <i class="fa-solid fa-pen"></i>
                                                                            </button>
                                                                        @endif
                                                                        @if (!$isEvAdmin)
                                                                            <form method="post" action="{{ route('dashboard.athletes.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Hapus data atlet ini?');">
                                                                                @csrf @method('DELETE')
                                                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                                                            </form>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @else
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="regTable">
                            <thead>
                                <tr>
                                    <th>QR / ID</th>
                                    <th>Atlet &amp; Berkas</th>
                                    @unless ($isOfficial)<th>Kontingen</th>@endunless
                                    @unless ($isEvAdmin)<th>Event</th>@endunless
                                    <th>Kategori / Kelas</th>
                                    <th>Biaya &amp; Pembayaran</th>
                                    <th>Verifikasi</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registrations as $r)
                                    @php
                                        $isPutri = strcasecmp((string)$r->gender, 'Putri') === 0;
                                        $pStatus = $r->payment_status ?: 'Belum Bayar';
                                        $rem = $r->remaining_amount;
                                        $docs = $r->docs;
                                        $canEditThis = $isSuper || ($isOfficial && $r->status !== 'Terverifikasi');
                                    @endphp
                                    <tr data-text="{{ strtolower($r->name . ' ' . $r->contingent . ' ' . $r->class_name . ' ' . $r->category . ' ' . $r->jenjang . ' ' . $r->qr_code) }}">
                                        <td>
                                            <div class="font-mono small text-info fw-bold">{{ $r->qr_code }}</div>
                                            @if ($canVerify)
                                                <a href="{{ route('dashboard.id-cards', ['id' => $r->id]) }}" target="_blank" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-0 mt-1" style="font-size:0.7rem;" title="Cetak ID Card Atlet"><i class="fa-solid fa-id-card me-1"></i>ID Card</a>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold">{{ $r->name }}</div>
                                            @if ($r->nik)<div class="small font-mono text-info" style="font-size:0.7rem;">NIK: {{ $r->nik }}</div>@endif
                                            <div class="small">
                                                <span style="color: {{ $isPutri ? '#f472b6' : '#38bdf8' }};"><i class="fa-solid {{ $isPutri ? 'fa-venus' : 'fa-mars' }} me-1"></i>{{ $r->gender }}</span>
                                                <span class="text-muted-custom"> · {{ $r->jenjang }}</span>
                                            </div>
                                            <div class="small text-muted-custom font-mono" style="font-size:0.72rem;">
                                                @if ($r->age)<span>{{ $r->age }}</span>@endif
                                                @if ($r->height)<span> · TB {{ $r->height }}</span>@endif
                                                @if ($r->weight)<span> · BB {{ $r->weight }}</span>@endif
                                                @if ($r->birth_date)<span> · {{ $r->birth_date }}</span>@endif
                                            </div>
                                            @if ($r->school)<div class="small text-muted-custom">{{ $r->school }}</div>@endif
                                            @if (!empty($r->custom_fields))
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach ($r->custom_fields as $cfk => $cfv)
                                                        <span class="badge bg-dark border border-secondary text-light" style="font-size:0.65rem;">{{ strtoupper(str_replace('_', ' ', $cfk)) }}: {{ $cfv }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            @if (!empty($docs))
                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                    @foreach ($docs as $dk => $dpath)
                                                        <a href="{{ asset($dpath) }}" target="_blank" rel="noopener" class="badge bg-dark border border-secondary text-info text-decoration-none" style="font-size:0.65rem;">
                                                            <i class="fa-solid {{ $docLabels[$dk][1] ?? 'fa-file' }} me-1"></i>{{ $docLabels[$dk][0] ?? $dk }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        @unless ($isOfficial)<td class="small fw-semibold">{{ $r->contingent }}</td>@endunless
                                        @unless ($isEvAdmin)<td class="small">{{ \Illuminate\Support\Str::limit($r->event_name, 34) }}</td>@endunless
                                        <td>
                                            <span class="badge {{ stripos($r->category, 'seni') !== false || stripos($r->category, 'jurus') !== false || stripos($r->category, 'solo') !== false || stripos($r->category, 'tunggal') !== false ? 'bg-warning text-dark' : 'bg-primary' }} font-mono">{{ $r->category }}</span>
                                            <span class="badge {{ strtoupper((string)$r->competition_type) === 'PRESTASI' ? 'bg-danger' : 'bg-secondary' }} font-mono" style="font-size:0.65rem;">{{ $r->competition_type ?: 'PEMASALAN' }}</span>
                                            <div class="small text-muted-custom mt-1">{{ $r->class_name }}</div>
                                        </td>
                                        <td class="tabular-nums">
                                            <div class="small fw-bold text-gold">{{ $rp($r->fee_amount) }}</div>
                                            <span class="badge {{ $payColors[$pStatus] ?? 'bg-secondary' }}" style="font-size:0.68rem;">{{ $pStatus }}</span>
                                            @if ($rem > 0 && $r->paid_amount > 0)
                                                <div class="small text-warning" style="font-size:0.7rem;">Bayar: {{ $rp($r->paid_amount) }} · Kurang: {{ $rp($rem) }}</div>
                                            @endif
                                            @if ($r->payment_proof)
                                                <div class="mt-1"><a href="{{ asset($r->payment_proof) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0" style="font-size:0.68rem;"><i class="fa-solid fa-receipt me-1"></i>Bukti</a></div>
                                            @endif
                                            @if ($r->payment_note)
                                                <div class="small text-muted-custom mt-1" style="font-size:0.66rem;max-width:170px;">{{ $r->payment_note }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge {{ $statusColors[$r->status] ?? 'bg-secondary' }}">{{ $r->status }}</span>
                                            @if ($r->verifier_note)<div class="small text-muted-custom mt-1" style="max-width:170px;">&ldquo;{{ $r->verifier_note }}&rdquo;</div>@endif
                                            @if ($r->verified_by)<div class="small font-mono text-muted-custom" style="font-size:0.64rem;">oleh {{ $r->verified_by }}</div>@endif
                                        </td>
                                        <td class="text-end" style="min-width:240px;">
                                            @if ($canVerify)
                                                <form method="post" action="{{ route('dashboard.athletes.verify', $r->id) }}" class="d-flex flex-column gap-1 align-items-end mb-1">
                                                    @csrf @method('PATCH')
                                                    <div class="d-flex gap-1">
                                                        <select name="status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.75rem;">
                                                            @foreach (array_keys($statusColors) as $st)
                                                                <option value="{{ $st }}" @selected($r->status === $st)>{{ $st }}</option>
                                                            @endforeach
                                                        </select>
                                                        <select name="payment_status" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:0.75rem;">
                                                            @foreach (array_keys($payColors) as $ps)
                                                                <option value="{{ $ps }}" @selected($pStatus === $ps)>{{ $ps }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-crimson rounded-pill px-2" title="Simpan verifikasi &amp; bayar"><i class="fa-solid fa-check"></i></button>
                                                    </div>
                                                    <div class="d-flex gap-1 w-100">
                                                        <input type="number" name="paid_amount" value="{{ $r->paid_amount }}" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="max-width:110px;font-size:0.74rem;" placeholder="Terbayar Rp" title="Nominal terbayar (Rp)">
                                                        <input type="text" name="verifier_note" value="{{ $r->verifier_note }}" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="font-size:0.74rem;" placeholder="Catatan panitia">
                                                    </div>
                                                </form>
                                            @endif
                                            <div class="d-inline-flex gap-1">
                                                @if ($canEditThis)
                                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 btn-edit-athlete"
                                                            data-bs-toggle="modal" data-bs-target="#modalEditAthlete"
                                                            data-action="{{ route('dashboard.athletes.update', $r->id) }}"
                                                            data-event="{{ $r->event_slug }}"
                                                            data-nik="{{ $r->nik }}"
                                                            data-name="{{ $r->name }}"
                                                            data-category="{{ $r->category }}"
                                                            data-gender="{{ $r->gender }}"
                                                            data-jenjang="{{ $r->jenjang }}"
                                                            data-class="{{ $r->class_name }}"
                                                            data-comptype="{{ $r->competition_type ?: 'PEMASALAN' }}"
                                                            data-weight="{{ $r->weight }}"
                                                            data-height="{{ $r->height }}"
                                                            data-age="{{ $r->age }}"
                                                            data-birth="{{ $r->birth_date }}"
                                                            data-school="{{ $r->school }}"
                                                            data-customfields='@json($r->custom_fields)'
                                                            data-docs='@json(collect($r->docs)->map(fn($p) => asset($p)))'
                                                            title="Edit data atlet &amp; berkas">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                @endif
                                                @if (!$isEvAdmin && !($isOfficial && $r->status === 'Terverifikasi'))
                                                    <form method="post" action="{{ route('dashboard.athletes.destroy', $r->id) }}" class="d-inline" onsubmit="return confirm('Hapus data atlet ini?');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted-custom py-5">Belum ada data pendaftaran yang sesuai filter.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>

            <!-- TAB 2: DAFTARKAN ATLET (DROPDOWN DINAMIS + KALKULATOR BIAYA + DOKUMEN + IMPORT CSV) -->
            @if ($isOfficial || $isSuper)
            <div class="tab-pane fade {{ $curTab === 'add' ? 'show active' : '' }}" id="tab-add">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-4 mb-3"><i class="fa-solid fa-user-plus text-crimson me-2"></i>FORM PENDAFTARAN ATLET</h5>
                            @php $formEvents = $isSuper ? $allEvents->whereIn('status', ['open', 'upcoming']) : $registrableEvents; @endphp
                            @if ($formEvents->isEmpty())
                                <div class="alert alert-warning small mb-0">Belum ada event yang membuka pendaftaran saat ini.</div>
                            @else
                            <form method="post" action="{{ route('dashboard.athletes.store') }}" enctype="multipart/form-data" class="row g-3" id="addAthleteForm">
                                @csrf
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">EVENT TUJUAN</label>
                                    <select name="event_slug" id="addEventSlug" required class="form-select bg-dark text-white border-secondary">
                                        @foreach ($formEvents as $e)
                                            <option value="{{ $e->slug }}" @selected($eventFilter === $e->slug)>{{ $e->title }} — {{ $e->status_label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Master Atlet (NIK) Auto-Fill & Auto-Reuse Dokumen Permanen -->
                                <div class="col-12">
                                    <div class="p-3 rounded-3" style="background:rgba(56,189,248,0.07);border:1px solid rgba(56,189,248,0.3);">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <span class="small font-mono text-info fw-bold"><i class="fa-solid fa-id-card-clip me-1"></i>NIK ATLET (ARSIP LINTAS EVENT — KTP/AKTA/FOTO OTOMATIS)</span>
                                            @if (isset($myProfiles) && $myProfiles->count() > 0)
                                                <select id="pickSavedProfile" class="form-select form-select-sm bg-dark text-white border-info" style="max-width:260px;">
                                                    <option value="">— Pilih dari Arsip Atlet ({{ $myProfiles->count() }}) —</option>
                                                    @foreach ($myProfiles as $mp)
                                                        <option value="{{ $mp['nik'] }}">{{ $mp['name'] }} ({{ $mp['nik'] }})</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="nik" id="addNik" inputmode="numeric" pattern="[0-9]{6,20}" maxlength="20" class="form-control bg-transparent text-reset border-secondary font-mono" placeholder="Masukkan 16 digit NIK (angka saja) — opsional, agar dokumen tersimpan lintas event">
                                            <button type="button" id="btnLookupNik" class="btn btn-outline-info px-3"><i class="fa-solid fa-magnifying-glass me-1"></i>Cek Arsip NIK</button>
                                        </div>
                                        <div id="nikFoundBanner" class="alert alert-success py-2 px-3 small mt-2 mb-0" style="display:none;"></div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="small font-mono text-muted-custom">NAMA LENGKAP ATLET</label>
                                    <input type="text" name="name" id="addName" required class="form-control bg-transparent text-reset border-secondary" placeholder="Sesuai KK / Akta Kelahiran">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">TANGGAL LAHIR</label>
                                    <input type="date" name="birth_date" id="addBirthDate" class="form-control bg-transparent text-reset border-secondary">
                                </div>
                                <div class="col-md-2">
                                    <label class="small font-mono text-muted-custom">UMUR</label>
                                    <input type="text" name="age" id="addAge" class="form-control bg-transparent text-reset border-secondary" placeholder="Auto">
                                </div>
                                @if ($isSuper)
                                    <div class="col-12">
                                        <label class="small font-mono text-muted-custom">KONTINGEN</label>
                                        <input type="text" name="contingent" id="addContingent" required class="form-control bg-transparent text-reset border-secondary" placeholder="Nama kontingen / perguruan / sekolah">
                                    </div>
                                @endif
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">TINGGI BADAN (CM)</label>
                                    <input type="text" name="height" class="form-control bg-transparent text-reset border-secondary" placeholder="mis. 158 CM">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">BERAT BADAN (KG)</label>
                                    <input type="text" name="weight" id="addWeight" class="form-control bg-transparent text-reset border-secondary" placeholder="mis. 54">
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">JENIS KELAMIN</label>
                                    <select name="gender" id="addGender" required class="form-select bg-dark text-white border-secondary">
                                        <option value="Putra">Laki - Laki (Putra)</option>
                                        <option value="Putri">Perempuan (Putri)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="small font-mono text-muted-custom">TINGKAT PENDIDIKAN / JENJANG</label>
                                    <select name="jenjang" id="addJenjang" required class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-md-6">
                                    <label class="small font-mono text-muted-custom">KATEGORI LOMBA &amp; BIAYA</label>
                                    <select name="category" id="addCategory" required class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-md-8">
                                    <label class="small font-mono text-muted-custom">KATEGORI KELAS <span class="text-info" style="font-size:0.68rem;">(otomatis sesuai berat badan)</span></label>
                                    <select name="class_name" id="addClassName" required class="form-select bg-dark text-white border-secondary"></select>
                                </div>
                                <div class="col-md-4">
                                    <label class="small font-mono text-muted-custom">PEMASALAN / PRESTASI</label>
                                    <select name="competition_type" id="addCompType" required class="form-select bg-dark text-white border-secondary">
                                        <option value="PEMASALAN">PEMASALAN</option>
                                        <option value="PRESTASI">PRESTASI</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="small font-mono text-muted-custom">SEKOLAH / INSTANSI (OPSIONAL)</label>
                                    <input type="text" name="school" id="addSchool" class="form-control bg-transparent text-reset border-secondary" placeholder="mis. SMPN 1 Jepara / Universitas ...">
                                </div>

                                <!-- Kolom Tambahan Custom (Dinamis per Event) -->
                                <div class="col-12 pt-2 border-top border-secondary border-opacity-25" id="addCustomFieldsSection" style="display:none;">
                                    <div class="small font-mono text-warning fw-bold mb-2"><i class="fa-solid fa-list-check me-1"></i>KOLOM TAMBAHAN KHUSUS EVENT</div>
                                    <div class="row g-2" id="addCustomFieldsWrap"></div>
                                </div>

                                <!-- Dokumen Persyaratan Custom per Event -->
                                <div class="col-12 pt-2 border-top border-secondary border-opacity-25">
                                    <div class="small font-mono text-info fw-bold mb-2"><i class="fa-solid fa-folder-open me-1"></i>DOKUMEN PERSYARATAN ATLET (JPG/PNG/PDF maks 4 MB)</div>
                                    <div class="row g-2" id="addDocsGrid"></div>
                                    <div class="mt-2">
                                        <label class="small text-muted-custom">Bukti Transfer Individual (opsional — bisa kolektif di Tab Tagihan)</label>
                                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control form-control-sm bg-transparent text-reset border-secondary">
                                    </div>
                                </div>

                                @if ($isSuper)
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="mark_paid" value="1" id="chkMarkPaid">
                                        <label class="form-check-label small" for="chkMarkPaid">Langsung tandai <strong>LUNAS</strong></label>
                                    </div>
                                </div>
                                @endif

                                <div class="col-12 d-grid">
                                    <button type="submit" class="btn btn-crimson rounded-pill fw-bold py-2"><i class="fa-solid fa-paper-plane me-2"></i>Kirim Pendaftaran Atlet</button>
                                </div>
                            </form>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-5 d-flex flex-column gap-4">
                        <!-- Live Fee Calculator -->
                        <div class="bento-card p-4" style="border-color: rgba(250,204,21,0.35);">
                            <h5 class="font-display fw-bold fs-5 mb-3"><i class="fa-solid fa-calculator text-gold me-2"></i>ESTIMASI BIAYA PENDAFTARAN</h5>
                            <div class="p-3 rounded-3 mb-3" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-custom">Biaya Atlet Ini (<span id="calcCatName">-</span>)</span>
                                    <strong class="font-mono text-gold fs-5" id="calcThisFee">Rp 0</strong>
                                </div>
                                <hr class="border-secondary my-2">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-custom">Atlet Terdaftar di Event Ini</span>
                                    <span class="font-mono" id="calcExistCount">0 atlet</span>
                                </div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-custom">Tagihan Sebelumnya</span>
                                    <span class="font-mono" id="calcExistFee">Rp 0</span>
                                </div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted-custom">Estimasi Total Setelah Tambah</span>
                                    <strong class="font-mono text-info" id="calcNewTotal">Rp 0</strong>
                                </div>
                                <div class="d-flex justify-content-between small">
                                    <span class="text-muted-custom">Sudah Dibayar</span>
                                    <span class="font-mono text-success" id="calcPaid">Rp 0</span>
                                </div>
                            </div>
                            <div class="small text-muted-custom mb-2"><strong class="text-white">Daftar Tarif Event:</strong></div>
                            <div id="calcTarifList" class="d-flex flex-column gap-1 small mb-3"></div>
                            <div class="p-2 px-3 rounded-3 small" style="background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.25);">
                                <div class="fw-bold text-info mb-1"><i class="fa-solid fa-building-columns me-1"></i>Rekening Pembayaran</div>
                                <div id="calcBankInfo" class="font-mono">-</div>
                            </div>
                        </div>

                        <!-- Import Massal CSV -->
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-5 mb-2"><i class="fa-solid fa-file-import text-info me-2"></i>IMPORT MASSAL ATLET (CSV)</h5>
                            <p class="small text-muted-custom mb-3">Punya banyak atlet? Unduh template CSV, isi di Excel lalu simpan sebagai <code>.csv</code> dan unggah di sini. Biaya &amp; QR otomatis terhitung!</p>
                            @if ($formEvents->isNotEmpty())
                            <form method="post" action="{{ route('dashboard.athletes.import') }}" enctype="multipart/form-data" class="d-grid gap-2">
                                @csrf
                                <select name="event_slug" id="impEventSlug" required class="form-select form-select-sm bg-dark text-white border-secondary">
                                    @foreach ($formEvents as $e)
                                        <option value="{{ $e->slug }}">{{ \Illuminate\Support\Str::limit($e->title, 44) }}</option>
                                    @endforeach
                                </select>
                                @if ($isSuper)
                                    <input type="text" name="contingent" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama Kontingen">
                                @endif
                                <input type="file" name="csv_file" accept=".csv,.txt" required class="form-control form-control-sm bg-transparent text-reset border-secondary">
                                <div class="d-flex gap-2 mt-1">
                                    <a href="{{ route('dashboard.athletes.template') }}" id="btnDownloadCsvTpl" class="btn btn-outline-light btn-sm rounded-pill px-3 flex-fill"><i class="fa-solid fa-download me-1"></i>Template CSV</a>
                                    <button type="submit" class="btn btn-crimson btn-sm rounded-pill px-3 fw-bold flex-fill"><i class="fa-solid fa-upload me-1"></i>Import CSV</button>
                                </div>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- TAB 3: TAGIHAN, PEMBAYARAN KOLEKTIF & REKAP KEUANGAN -->
            <div class="tab-pane fade {{ $curTab === 'billing' ? 'show active' : '' }}" id="tab-billing">
                <div class="row g-4">
                    <div class="{{ ($isOfficial || $isSuper) ? 'col-lg-8' : 'col-12' }}">
                        <div class="bento-card overflow-hidden mb-4">
                            <div class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <h5 class="font-display fw-bold fs-4 mb-0"><i class="fa-solid fa-file-invoice-dollar text-gold me-2"></i>{{ $isOfficial ? 'INVOICE & STATUS PEMBAYARAN KONTINGEN' : 'REKAP KEUANGAN & LUNAS PER KONTINGEN' }}</h5>
                                    <div class="small text-muted-custom">Otomatis dihitung berdasarkan jumlah atlet × tarif kategori masing-masing event.</div>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-818 align-middle mb-0 tabular-nums">
                                    <thead>
                                        <tr>
                                            <th>Kontingen &amp; Event</th>
                                            <th>Rincian Atlet</th>
                                            <th class="text-end">Tagihan</th>
                                            <th class="text-end">Terbayar</th>
                                            <th class="text-end">Kurang</th>
                                            <th class="text-center">Status</th>
                                            @if ($canVerify)<th class="text-end">Konfirmasi Bayar</th>@endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($contingentSummary as $cs)
                                            <tr>
                                                <td>
                                                    <div class="fw-bold">{{ $cs['contingent'] }}</div>
                                                    <div class="small text-muted-custom">{{ \Illuminate\Support\Str::limit($cs['event_name'], 38) }}</div>
                                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                                        @foreach ($cs['proofs'] as $idx => $prf)
                                                            <a href="{{ asset($prf) }}" target="_blank" rel="noopener" class="badge bg-info text-dark text-decoration-none"><i class="fa-solid fa-receipt me-1"></i>Bukti #{{ $idx + 1 }}</a>
                                                        @endforeach
                                                        @if ($canVerify)
                                                            <a href="{{ route('dashboard.id-cards', ['event' => $cs['event_slug'], 'contingent' => $cs['contingent']]) }}" target="_blank" class="badge bg-warning text-dark text-decoration-none"><i class="fa-solid fa-id-card me-1"></i>ID Card ({{ $cs['athletes_count'] }})</a>
                                                        @endif
                                                    </div>
                                                    @if ($cs['payment_note'])
                                                        <div class="small text-muted-custom mt-1" style="font-size:0.7rem;">{{ $cs['payment_note'] }}</div>
                                                    @endif
                                                </td>
                                                <td class="small">
                                                    <div class="fw-bold">{{ $cs['athletes_count'] }} Atlet <span class="text-muted-custom fw-normal">({{ $cs['verified_count'] }} verif)</span></div>
                                                    @foreach ($cs['categories'] as $cName => $cInfo)
                                                        <div class="text-muted-custom" style="font-size:0.74rem;">{{ $cInfo['count'] }}× {{ $cName }} ({{ $rp($cInfo['fee']) }})</div>
                                                    @endforeach
                                                </td>
                                                <td class="text-end font-mono fw-bold text-gold">{{ $rp($cs['fee_total']) }}</td>
                                                <td class="text-end font-mono text-success">{{ $rp($cs['paid_total']) }}</td>
                                                <td class="text-end font-mono fw-bold {{ $cs['remaining_total'] > 0 ? 'text-danger' : 'text-muted-custom' }}">{{ $rp($cs['remaining_total']) }}</td>
                                                <td class="text-center">
                                                    <span class="badge {{ $payColors[$cs['payment_status']] ?? 'bg-secondary' }}">{{ $cs['payment_status'] }}</span>
                                                </td>
                                                @if ($canVerify)
                                                <td class="text-end" style="min-width:220px;">
                                                    <div class="d-flex flex-column gap-1 align-items-end">
                                                        @if ($cs['remaining_total'] > 0)
                                                        <form method="post" action="{{ route('dashboard.payments.verify-contingent') }}">
                                                            @csrf @method('PATCH')
                                                            <input type="hidden" name="event_slug" value="{{ $cs['event_slug'] }}">
                                                            <input type="hidden" name="contingent" value="{{ $cs['contingent'] }}">
                                                            <input type="hidden" name="mode" value="lunas_all">
                                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" style="font-size:0.74rem;"><i class="fa-solid fa-check-double me-1"></i>Tandai Lunas Semua</button>
                                                        </form>
                                                        @endif
                                                        <form method="post" action="{{ route('dashboard.payments.verify-contingent') }}" class="d-flex gap-1">
                                                            @csrf @method('PATCH')
                                                            <input type="hidden" name="event_slug" value="{{ $cs['event_slug'] }}">
                                                            <input type="hidden" name="contingent" value="{{ $cs['contingent'] }}">
                                                            <input type="hidden" name="mode" value="set_amount">
                                                            <input type="number" name="paid_total" value="{{ $cs['paid_total'] }}" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:115px;font-size:0.74rem;" placeholder="Nominal Rp">
                                                            <button type="submit" class="btn btn-sm btn-outline-info rounded-pill px-2" style="font-size:0.74rem;" title="Simpan nominal terbayar"><i class="fa-solid fa-floppy-disk"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr><td colspan="7" class="text-center text-muted-custom py-4">Belum ada data tagihan kontingen.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Rekap Distribusi Jenjang & Kategori -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bento-card p-3 h-100">
                                    <h6 class="font-display fw-bold mb-2"><i class="fa-solid fa-layer-group text-info me-1"></i>DISTRIBUSI PER JENJANG</h6>
                                    <div class="table-responsive">
                                        <table class="table table-818 table-sm align-middle mb-0 small tabular-nums">
                                            <thead><tr><th>Jenjang</th><th class="text-center">Pa</th><th class="text-center">Pi</th><th class="text-center">Lunas</th><th class="text-end">Total</th></tr></thead>
                                            <tbody>
                                                @forelse ($distJenjang as $jName => $dj)
                                                    <tr>
                                                        <td class="fw-semibold">{{ $jName }}</td>
                                                        <td class="text-center text-info">{{ $dj['putra'] }}</td>
                                                        <td class="text-center" style="color:#f472b6;">{{ $dj['putri'] }}</td>
                                                        <td class="text-center text-success">{{ $dj['lunas'] }}</td>
                                                        <td class="text-end fw-bold text-gold">{{ $dj['count'] }}</td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="5" class="text-center text-muted-custom py-3">Belum ada data.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="bento-card p-3 h-100">
                                    <h6 class="font-display fw-bold mb-2"><i class="fa-solid fa-tags text-gold me-1"></i>DISTRIBUSI PER KATEGORI</h6>
                                    <div class="table-responsive">
                                        <table class="table table-818 table-sm align-middle mb-0 small tabular-nums">
                                            <thead><tr><th>Kategori</th><th class="text-center">Atlet</th><th class="text-end">Tagihan</th><th class="text-end">Terbayar</th></tr></thead>
                                            <tbody>
                                                @forelse ($distCategory as $cName => $dc)
                                                    <tr>
                                                        <td class="fw-semibold">{{ $cName }}</td>
                                                        <td class="text-center fw-bold">{{ $dc['count'] }}</td>
                                                        <td class="text-end text-gold">{{ $rp($dc['fee']) }}</td>
                                                        <td class="text-end text-success">{{ $rp($dc['paid']) }}</td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="4" class="text-center text-muted-custom py-3">Belum ada data.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($isOfficial || $isSuper)
                    <div class="col-lg-4">
                        <div class="bento-card p-4" style="border-color: rgba(56,189,248,0.35);">
                            <h5 class="font-display fw-bold fs-5 mb-2"><i class="fa-solid fa-receipt text-info me-2"></i>UPLOAD BUKTI BAYAR KOLEKTIF</h5>
                            <p class="small text-muted-custom mb-3">Unggah 1 bukti transfer sekaligus untuk beberapa/semua atlet Anda yang belum lunas.</p>
                            @php
                                $unpaidRegs = $registrations->filter(fn ($r) => ($r->payment_status ?: 'Belum Bayar') !== 'Lunas');
                                $unpaidEventSlugs = $unpaidRegs->pluck('event_slug')->filter()->unique()->values();
                            @endphp
                            @if ($unpaidRegs->isEmpty())
                                <div class="alert alert-success small mb-0"><i class="fa-solid fa-circle-check me-1"></i>Semua atlet yang tampil saat ini sudah berstatus Lunas!</div>
                            @else
                            <form method="post" action="{{ route('dashboard.payments.collective') }}" enctype="multipart/form-data" class="d-grid gap-2">
                                @csrf
                                <label class="small font-mono text-muted-custom mb-0">EVENT TUJUAN TRANSFER:</label>
                                <select name="event_slug" id="collectiveEventSel" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    @foreach ($unpaidEventSlugs as $uSlug)
                                        <option value="{{ $uSlug }}">{{ \Illuminate\Support\Str::limit($eventConfigs[$uSlug]['title'] ?? $uSlug, 42) }}</option>
                                    @endforeach
                                </select>
                                <div id="collectiveBankBox" class="p-2 px-3 rounded-3 small" style="background:rgba(56,189,248,0.08);border:1px solid rgba(56,189,248,0.25);"></div>
                                <div class="small font-mono text-muted-custom">PILIH ATLET YANG DIBAYAR:</div>
                                <div class="p-2 rounded-3" style="max-height:220px;overflow-y:auto;background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.1);">
                                    @foreach ($unpaidRegs as $ur)
                                        <label class="d-flex justify-content-between align-items-center small py-1 px-1 border-bottom border-secondary border-opacity-25 collective-row" data-ev="{{ $ur->event_slug }}" style="cursor:pointer;">
                                            <span class="d-flex align-items-center gap-2">
                                                <input type="checkbox" name="athlete_ids[]" value="{{ $ur->id }}" class="form-check-input mt-0 chk-collective" data-ev="{{ $ur->event_slug }}" data-rem="{{ $ur->remaining_amount }}" checked>
                                                <span><strong>{{ $ur->name }}</strong> <span class="text-muted-custom">({{ $ur->category }})</span></span>
                                            </span>
                                            <span class="font-mono text-gold">{{ $rp($ur->remaining_amount) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="d-flex justify-content-between align-items-center small px-2 py-1 rounded bg-dark">
                                    <span>Total Dipilih:</span>
                                    <strong class="font-mono text-gold fs-6" id="collectiveTotalDisp">Rp 0</strong>
                                </div>
                                <input type="number" name="transfer_amount" id="collectiveTransferInput" min="0" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nominal ditransfer (Rp)">
                                <input type="text" name="payment_note" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama pengirim / catatan transfer">
                                <label class="small font-mono text-muted-custom mb-0">FILE BUKTI TRANSFER (JPG/PNG/PDF)</label>
                                <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="form-control form-control-sm bg-transparent text-reset border-secondary">
                                <button type="submit" class="btn btn-crimson btn-sm rounded-pill fw-bold mt-1 py-2"><i class="fa-solid fa-cloud-arrow-up me-1"></i>Kirim Bukti Kolektif</button>
                            </form>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- TAB 4: ATUR KELAS, KATEGORI, JENJANG & BIAYA EVENT (SUPER ADMIN DINAMIS) -->
            @if ($isSuper)
            <div class="tab-pane fade {{ $curTab === 'reg-config' ? 'show active' : '' }}" id="tab-reg-config">
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom border-secondary border-opacity-25">
                        <div>
                            <h5 class="font-display fw-bold fs-4 mb-1"><i class="fa-solid fa-sliders text-gold me-2"></i>PENGATURAN DINAMIS JENJANG, KATEGORI, KELAS &amp; BIAYA EVENT</h5>
                            <div class="small text-muted-custom">Atur jenjang, kategori, nominal biaya (Rp), dan daftar kelas yang dibuka per event. Peserta tinggal pilih lewat dropdown!</div>
                        </div>
                        <div style="min-width:280px;">
                            <label class="small font-mono text-muted-custom">PILIH EVENT:</label>
                            <select id="cfgEventSelect" class="form-select bg-dark text-white border-warning">
                                @foreach ($allEvents as $e)
                                    <option value="{{ $e->slug }}" data-id="{{ $e->id }}" @selected($eventFilter === $e->slug)>{{ $e->title }} ({{ $statusLabelMap[$e->status][0] ?? $e->status }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- 1-Click Presets -->
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                        <span class="small font-mono text-muted-custom me-1">PRESET CEPAT:</span>
                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" id="btnPresetIpsi"><i class="fa-solid fa-wand-magic-sparkles me-1"></i>IPSI Lengkap (UD1 – Dewasa)</button>
                        <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3" id="btnPresetPopda"><i class="fa-solid fa-school me-1"></i>Pelajar / POPDA (SD, SMP, SMA)</button>
                        <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" id="btnPresetPrestasiPemasalan"><i class="fa-solid fa-trophy me-1"></i>Prestasi + Pemasalan + Festival</button>
                    </div>

                    <form method="post" action="" id="regConfigForm">
                        @csrf
                        <input type="hidden" name="config_json" id="regConfigJsonInput">

                        <!-- 1. Jenjang Usia -->
                        <div class="mb-4">
                            <label class="small font-mono text-gold fw-bold d-block mb-2">1. JENJANG USIA YANG DIBUKA</label>
                            <div id="cfgJenjangChips" class="d-flex flex-wrap gap-2 mb-2"></div>
                            <div class="input-group input-group-sm" style="max-width:420px;">
                                <input type="text" id="cfgNewJenjang" class="form-control bg-transparent text-reset border-secondary" placeholder="Tambah jenjang baru (mis. Usia Dini 2A / Mahasiswa)">
                                <button type="button" id="btnAddJenjang" class="btn btn-outline-light"><i class="fa-solid fa-plus me-1"></i>Tambah</button>
                            </div>
                        </div>

                        <!-- 2. Kategori, Biaya & Daftar Kelas -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="small font-mono text-gold fw-bold mb-0">2. KATEGORI, NOMINAL BIAYA (RP) &amp; DAFTAR KELAS / NOMOR</label>
                                <button type="button" id="btnAddCategory" class="btn btn-sm btn-outline-info rounded-pill px-3"><i class="fa-solid fa-plus me-1"></i>Tambah Kategori</button>
                            </div>
                            <div id="cfgCategoriesWrap" class="row g-3"></div>
                        </div>

                        <!-- 3. Dokumen Persyaratan Custom (Permanen Lintas Event vs Per Event) -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <label class="small font-mono text-gold fw-bold mb-0">3. UPLOAD DOKUMEN PERSYARATAN CUSTOM</label>
                                    <div class="small text-muted-custom">Dokumen bertipe <strong>Permanen</strong> (seperti KTP, Akta, Foto) otomatis dipakai lagi di event berikutnya lewat NIK tanpa perlu upload ulang!</div>
                                </div>
                                <button type="button" id="btnAddDocReq" class="btn btn-sm btn-outline-info rounded-pill px-3"><i class="fa-solid fa-plus me-1"></i>Tambah Dokumen</button>
                            </div>
                            <div id="cfgDocsWrap" class="row g-2"></div>
                        </div>

                        <!-- 4. Kolom Tambahan Custom (Dinamis + Validasi Tipe Input) -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <label class="small font-mono text-gold fw-bold mb-0">4. KOLOM TAMBAHAN CUSTOM (DINAMIS &amp; VALIDASI INPUT)</label>
                                    <div class="small text-muted-custom">Tambahkan kolom khusus (mis. NISN, No. BPJS, Ukuran Kaos, Nama Pelatih) beserta aturan input: Angka saja, Abjad saja, Angka &amp; Abjad, Tanggal, atau Dropdown.</div>
                                </div>
                                <button type="button" id="btnAddCustomField" class="btn btn-sm btn-outline-warning rounded-pill px-3"><i class="fa-solid fa-plus me-1"></i>Tambah Kolom Custom</button>
                            </div>
                            <div id="cfgCustomFieldsWrap" class="row g-2"></div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-crimson rounded-pill px-4 fw-bold"><i class="fa-solid fa-floppy-disk me-2"></i>Simpan Konfigurasi Event</button>
                        </div>
                    </form>
                </div>
            </div>
            @endif

            <!-- TAB 5: KELOLA AKUN (Super Admin) -->
            @if ($isSuper)
            <div class="tab-pane fade {{ $curTab === 'users' ? 'show active' : '' }}" id="tab-users">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="bento-card overflow-hidden">
                            <div class="p-3 px-4 border-bottom border-secondary border-opacity-25"><h5 class="font-display fw-bold fs-4 mb-0">DAFTAR AKUN</h5></div>
                            <div class="table-responsive">
                                <table class="table table-818 align-middle mb-0">
                                    <thead><tr><th>Nama</th><th>Peran</th><th>Cakupan</th><th class="text-end">Aksi</th></tr></thead>
                                    <tbody>
                                        @foreach ($users as $u)
                                            <tr>
                                                <td><div class="fw-bold small">{{ $u->name }}</div><div class="small text-muted-custom">{{ $u->email }}</div></td>
                                                <td><span class="badge {{ $u->role === 'super_admin' ? 'bg-danger' : ($u->role === 'event_admin' ? 'bg-primary' : 'bg-success') }}">{{ $u->roleLabel() }}</span></td>
                                                <td class="small text-muted-custom">
                                                    @if ($u->role === 'event_admin') {{ \Illuminate\Support\Str::limit(optional($allEvents->firstWhere('slug', $u->assigned_event_slug))->title ?? $u->assigned_event_slug, 34) }}
                                                    @elseif ($u->role === 'official') {{ $u->contingent }}
                                                    @else Semua event @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 me-1 btn-open-reset-pass"
                                                            data-bs-toggle="modal" data-bs-target="#modalResetUserPass"
                                                            data-action="{{ route('dashboard.users.reset-password', $u->id) }}"
                                                            data-name="{{ $u->name }}" data-email="{{ $u->email }}"
                                                            title="Reset Kata Sandi Akun">
                                                        <i class="fa-solid fa-key"></i>
                                                    </button>
                                                    @if ($u->id !== $user->id)
                                                        <form method="post" action="{{ route('dashboard.users.destroy', $u->id) }}" class="d-inline" onsubmit="return confirm('Hapus akun ini?');">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger rounded-pill px-2" title="Hapus Akun"><i class="fa-solid fa-trash"></i></button>
                                                        </form>
                                                    @else
                                                        <span class="small text-muted-custom">Anda</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="bento-card p-4">
                            <h5 class="font-display fw-bold fs-5 mb-3">BUAT AKUN BARU</h5>
                            <form method="post" action="{{ route('dashboard.users.store') }}" class="d-grid gap-2">
                                @csrf
                                <input type="text" name="name" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama lengkap">
                                <input type="email" name="email" required class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Email">
                                <input type="password" name="password" required minlength="8" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Kata sandi (min. 8)">
                                <select name="role" id="newUserRole" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    <option value="event_admin">Admin Event (1 event)</option>
                                    <option value="official">Official Kontingen</option>
                                    <option value="super_admin">Super Admin</option>
                                </select>
                                <select name="assigned_event_slug" id="newUserEvent" class="form-select form-select-sm bg-dark text-white border-secondary">
                                    <option value="">— Event yang dipegang —</option>
                                    @foreach ($allEvents as $e)<option value="{{ $e->slug }}">{{ \Illuminate\Support\Str::limit($e->title, 44) }}</option>@endforeach
                                </select>
                                <input type="text" name="contingent" id="newUserContingent" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Nama kontingen (untuk Official)">
                                <input type="text" name="phone" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="No. WhatsApp (opsional)">
                                <button type="submit" class="btn btn-crimson btn-sm rounded-pill fw-bold mt-1">Buat Akun</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('modals')
<!-- Modal Edit Profil & Ganti Kata Sandi (Official, Admin Event, Super Admin) -->
<div class="modal fade" id="modalEditProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="{{ route('dashboard.profile.update') }}" class="modal-content bg-dark text-white border border-secondary">
            @csrf @method('PATCH')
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
                @if ($isOfficial)
                <div>
                    <label class="form-label small font-mono text-muted-custom mb-1">NAMA KONTINGEN</label>
                    <input type="text" name="contingent" value="{{ old('contingent', $user->contingent) }}" required class="form-control form-control-sm bg-transparent text-white border-secondary">
                    <div class="form-text text-muted-custom" style="font-size:0.72rem;">Jika diubah, nama kontingen pada data atlet Anda ikut disinkronkan.</div>
                </div>
                @endif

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

<!-- Modal Edit Atlet (Official & Super Admin) -->
@if ($isOfficial || $isSuper)
<div class="modal fade" id="modalEditAthlete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="" id="editAthleteForm" enctype="multipart/form-data" class="modal-content bg-dark text-white border border-secondary">
            @csrf @method('PATCH')
            <div class="modal-header border-secondary border-opacity-50">
                <h5 class="modal-title font-combat fs-4"><i class="fa-solid fa-user-pen text-info me-2"></i>EDIT DATA ATLET &amp; BERKAS</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="small font-mono text-info">NIK ATLET (ANGKA 16 DIGIT — OPSIONAL)</label>
                    <input type="text" name="nik" id="editAthNik" inputmode="numeric" maxlength="20" class="form-control form-control-sm bg-transparent text-white border-secondary font-mono" placeholder="16 digit NIK">
                </div>
                <div class="col-md-6">
                    <label class="small font-mono text-muted-custom">NAMA LENGKAP ATLET</label>
                    <input type="text" name="name" id="editAthName" required class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-md-4">
                    <label class="small font-mono text-muted-custom">TANGGAL LAHIR</label>
                    <input type="date" name="birth_date" id="editAthBirth" class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-md-2">
                    <label class="small font-mono text-muted-custom">UMUR</label>
                    <input type="text" name="age" id="editAthAge" class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-md-4">
                    <label class="small font-mono text-muted-custom">TINGGI (CM)</label>
                    <input type="text" name="height" id="editAthHeight" class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-md-4">
                    <label class="small font-mono text-muted-custom">BERAT (KG)</label>
                    <input type="text" name="weight" id="editAthWeight" class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-md-4">
                    <label class="small font-mono text-muted-custom">GENDER</label>
                    <select name="gender" id="editAthGender" required class="form-select bg-dark text-white border-secondary">
                        <option value="Putra">Laki - Laki (Putra)</option>
                        <option value="Putri">Perempuan (Putri)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="small font-mono text-muted-custom">JENJANG</label>
                    <select name="jenjang" id="editAthJenjang" required class="form-select bg-dark text-white border-secondary"></select>
                </div>
                <div class="col-md-6">
                    <label class="small font-mono text-muted-custom">KATEGORI</label>
                    <select name="category" id="editAthCategory" required class="form-select bg-dark text-white border-secondary"></select>
                </div>
                <div class="col-md-8">
                    <label class="small font-mono text-muted-custom">KELAS / NOMOR</label>
                    <select name="class_name" id="editAthClass" required class="form-select bg-dark text-white border-secondary"></select>
                </div>
                <div class="col-md-4">
                    <label class="small font-mono text-muted-custom">PEMASALAN / PRESTASI</label>
                    <select name="competition_type" id="editAthCompType" class="form-select bg-dark text-white border-secondary">
                        <option value="PEMASALAN">PEMASALAN</option>
                        <option value="PRESTASI">PRESTASI</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="small font-mono text-muted-custom">SEKOLAH / INSTANSI</label>
                    <input type="text" name="school" id="editAthSchool" class="form-control bg-transparent text-white border-secondary">
                </div>
                <div class="col-12 pt-2 border-top border-secondary border-opacity-25" id="editCustomFieldsSection" style="display:none;">
                    <div class="small font-mono text-warning fw-bold mb-2">KOLOM TAMBAHAN KHUSUS EVENT</div>
                    <div class="row g-2" id="editCustomFieldsWrap"></div>
                </div>
                <div class="col-12 pt-2 border-top border-secondary border-opacity-25">
                    <div class="small font-mono text-info fw-bold mb-2">DOKUMEN PERSYARATAN EVENT (GANTI / LENGKAPI)</div>
                    <div class="row g-2" id="editDocsGrid"></div>
                    <div class="mt-2">
                        <label class="small text-muted-custom">Bukti Bayar Individual (opsional)</label>
                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control form-control-sm bg-transparent text-white border-secondary">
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
@endif

@if ($isSuper)
<!-- Modal Reset Kata Sandi User (Super Admin) -->
<div class="modal fade" id="modalResetUserPass" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="" id="resetUserPassForm" class="modal-content bg-dark text-white border border-secondary">
            @csrf @method('PATCH')
            <div class="modal-header border-secondary border-opacity-50">
                <h5 class="modal-title font-combat fs-4"><i class="fa-solid fa-key text-warning me-2"></i>RESET KATA SANDI AKUN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted-custom mb-3">
                    Target akun: <strong class="text-white" id="resetTargetName">-</strong> (<span class="font-mono" id="resetTargetEmail">-</span>)
                </div>
                <label for="inpNewUserPass" class="form-label small fw-semibold">Kata Sandi Baru (opsional)</label>
                <input type="text" name="new_password" id="inpNewUserPass" minlength="8" class="form-control bg-transparent text-white border-secondary" placeholder="Kosongkan untuk buat otomatis (mis. 818-XXXXXX)">
                <div class="form-text text-muted-custom small mt-1">Jika dikosongkan, sistem otomatis membuat kata sandi sementara dan menampilkannya di notifikasi untuk Anda kirim via WhatsApp.</div>
            </div>
            <div class="modal-footer border-secondary border-opacity-50">
                <button type="button" class="btn btn-outline-light btn-sm rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning text-dark btn-sm fw-bold rounded-3 px-3"><i class="fa-solid fa-key me-1"></i>Reset Kata Sandi</button>
            </div>
        </form>
    </div>
</div>
@endif
@endpush

@push('scripts')
<script>
(function () {
    const EVENT_CONFIGS = @json($eventConfigs);
    const MY_BILLING = @json($myBillingByEvent);
    const MY_PROFILES = @json($myProfiles ?? []);
    const LOOKUP_NIK_URL = @json(route('dashboard.profiles.lookup'));
    const REG_CONFIG_URL_BASE = @json(url('/dashboard/events'));
    const CSV_TPL_URL = @json(route('dashboard.athletes.template'));
    let activeProfileDocs = {};
    let activeProfileDocUrls = {};

    function fmtRp(n) {
        return 'Rp ' + (parseInt(n || 0, 10)).toLocaleString('id-ID');
    }

    // 1. Search table (Official flat table & Admin contingent accordion)
    var s = document.getElementById('regSearch');
    if (s) s.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        // Official flat table
        document.querySelectorAll('#regTable tbody tr[data-text]').forEach(function (tr) {
            tr.style.display = (!q || tr.getAttribute('data-text').indexOf(q) !== -1) ? '' : 'none';
        });
        // Admin contingent accordion
        document.querySelectorAll('#contingentAccordion .cont-group-card').forEach(function (card) {
            var contName = card.getAttribute('data-contingent') || '';
            var contMatched = q !== '' && contName.indexOf(q) !== -1;
            var rows = card.querySelectorAll('tbody tr[data-text]');
            var visibleRows = 0;
            rows.forEach(function (tr) {
                var show = (!q || contMatched || (tr.getAttribute('data-text') || '').indexOf(q) !== -1);
                tr.style.display = show ? '' : 'none';
                if (show) visibleRows++;
            });
            card.style.display = (!q || contMatched || visibleRows > 0) ? '' : 'none';
            if (q && (contMatched || visibleRows > 0)) {
                var colEl = card.querySelector('.collapse');
                if (colEl && window.bootstrap && bootstrap.Collapse) {
                    bootstrap.Collapse.getOrCreateInstance(colEl, { toggle: false }).show();
                }
            }
        });
    });

    // 1b. Expand / Collapse All Contingent Accordions
    var btnExpAll = document.getElementById('btnExpandAllCont');
    var btnColAll = document.getElementById('btnCollapseAllCont');
    if (btnExpAll) btnExpAll.addEventListener('click', function () {
        document.querySelectorAll('#contingentAccordion .collapse').forEach(function (el) {
            if (window.bootstrap && bootstrap.Collapse) {
                bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show();
            }
        });
    });
    if (btnColAll) btnColAll.addEventListener('click', function () {
        document.querySelectorAll('#contingentAccordion .collapse').forEach(function (el) {
            if (window.bootstrap && bootstrap.Collapse) {
                bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide();
            }
        });
    });

    // 1c. Per-contingent Select All & Selected Counter + Bulk Verify Submit
    function updateGroupSelectedCount(gIdx) {
        var items = Array.from(document.querySelectorAll('.chk-group-item[data-group="' + gIdx + '"]'));
        var checked = items.filter(function (c) { return c.checked; });
        var badge = document.querySelector('.bulk-sel-count[data-group="' + gIdx + '"]');
        if (badge) {
            badge.textContent = checked.length + ' dipilih';
            badge.classList.toggle('bg-warning', checked.length > 0);
            badge.classList.toggle('bg-info', checked.length === 0);
        }
        var master = document.querySelector('.chk-group-all[data-group="' + gIdx + '"]');
        if (master) {
            master.checked = items.length > 0 && checked.length === items.length;
            master.indeterminate = checked.length > 0 && checked.length < items.length;
        }
    }

    document.querySelectorAll('.chk-group-all').forEach(function (master) {
        master.addEventListener('change', function () {
            var gIdx = this.getAttribute('data-group');
            var state = this.checked;
            document.querySelectorAll('.chk-group-item[data-group="' + gIdx + '"]').forEach(function (chk) {
                var tr = chk.closest('tr');
                if (!tr || tr.style.display !== 'none') {
                    chk.checked = state;
                }
            });
            updateGroupSelectedCount(gIdx);
        });
    });

    document.querySelectorAll('.chk-group-item').forEach(function (chk) {
        chk.addEventListener('change', function () {
            updateGroupSelectedCount(this.getAttribute('data-group'));
        });
    });

    document.querySelectorAll('.btn-bulk-submit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var gIdx = this.getAttribute('data-group');
            var mode = this.getAttribute('data-mode');
            var form = document.getElementById('bulkVerifyForm-' + gIdx);
            if (!form) return;
            var modeInput = form.querySelector('input[name="mode"]');
            var idsWrap = form.querySelector('.bulk-hidden-ids');
            if (!modeInput || !idsWrap) return;

            modeInput.value = mode;
            idsWrap.innerHTML = '';

            if (mode === 'selected') {
                var checked = Array.from(document.querySelectorAll('.chk-group-item[data-group="' + gIdx + '"]:checked'));
                if (checked.length === 0) {
                    alert('Pilih minimal 1 atlet terlebih dahulu untuk verifikasi sebagian.');
                    return;
                }
                checked.forEach(function (c) {
                    var inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'athlete_ids[]';
                    inp.value = c.value;
                    idsWrap.appendChild(inp);
                });
                form.submit();
            } else {
                var total = this.getAttribute('data-total') || 'semua';
                var contName = this.getAttribute('data-contingent') || '';
                if (confirm('Terapkan status ini ke SEMUA ' + total + ' atlet dari kontingen ' + contName + '?')) {
                    form.submit();
                }
            }
        });
    });

    // 2. Dynamic dropdowns & live fee calculator on Add Athlete form
    function populateEventSelects(evSlug, selJenjang, selCat, selClass, keepVals) {
        const meta = EVENT_CONFIGS[evSlug];
        if (!meta || !meta.config) return null;
        const cfg = meta.config;

        selJenjang.innerHTML = '';
        (cfg.jenjang || []).forEach(function (j) {
            const opt = document.createElement('option');
            opt.value = j; opt.textContent = j;
            if (keepVals && keepVals.jenjang === j) opt.selected = true;
            selJenjang.appendChild(opt);
        });
        if (keepVals && keepVals.jenjang && !Array.from(selJenjang.options).some(o => o.value === keepVals.jenjang)) {
            const opt = document.createElement('option');
            opt.value = keepVals.jenjang; opt.textContent = keepVals.jenjang; opt.selected = true;
            selJenjang.appendChild(opt);
        }

        selCat.innerHTML = '';
        (cfg.categories || []).forEach(function (c) {
            const opt = document.createElement('option');
            opt.value = c.name;
            opt.textContent = c.name + ' (' + fmtRp(c.fee) + ')';
            opt.dataset.fee = c.fee;
            if (keepVals && keepVals.category === c.name) opt.selected = true;
            selCat.appendChild(opt);
        });
        if (keepVals && keepVals.category && !Array.from(selCat.options).some(o => o.value === keepVals.category)) {
            const opt = document.createElement('option');
            opt.value = keepVals.category; opt.textContent = keepVals.category; opt.selected = true;
            selCat.appendChild(opt);
        }

        populateClassSelect(evSlug, selCat.value, selClass, keepVals ? keepVals.class_name : null, selJenjang.value);
        return meta;
    }

    function populateClassSelect(evSlug, catName, selClass, keepClass, jenjangVal) {
        const meta = EVENT_CONFIGS[evSlug];
        const cats = (meta && meta.config && meta.config.categories) ? meta.config.categories : [];
        const found = cats.find(c => c.name === catName) || cats[0];
        let classes = (found && found.classes) ? found.classes : [catName || 'Kelas A'];
        if (found && found.classes_by_jenjang && jenjangVal && found.classes_by_jenjang[jenjangVal]) {
            classes = found.classes_by_jenjang[jenjangVal];
        }

        selClass.innerHTML = '';
        classes.forEach(function (cl) {
            const opt = document.createElement('option');
            opt.value = cl; opt.textContent = cl;
            if (keepClass && keepClass === cl) opt.selected = true;
            selClass.appendChild(opt);
        });
        if (keepClass && !Array.from(selClass.options).some(o => o.value === keepClass)) {
            const opt = document.createElement('option');
            opt.value = keepClass; opt.textContent = keepClass; opt.selected = true;
            selClass.appendChild(opt);
        }
    }

    function autoSelectClassByWeight(weightStr, selClass) {
        const w = parseFloat(String(weightStr || '').replace(',', '.').replace(/[^0-9.]/g, ''));
        if (isNaN(w) || w <= 0 || !selClass) return;
        const opts = Array.from(selClass.options);
        for (const opt of opts) {
            const txt = opt.value.toUpperCase();
            const mUnder = txt.match(/UNDER\s*(\d+(?:\.\d+)?)/);
            if (mUnder && w < parseFloat(mUnder[1])) { selClass.value = opt.value; return; }
            const mRange = txt.match(/(\d+(?:\.\d+)?)\s*KG?\s*-\s*(\d+(?:\.\d+)?)/);
            if (mRange && w >= parseFloat(mRange[1]) && w <= parseFloat(mRange[2])) { selClass.value = opt.value; return; }
            const mAbove = txt.match(/DIATAS\s*(\d+(?:\.\d+)?)/);
            if (mAbove && w > parseFloat(mAbove[1])) { selClass.value = opt.value; return; }
        }
    }

    function calcAgeFromDob(dobStr) {
        if (!dobStr) return '';
        const d = new Date(dobStr);
        if (isNaN(d.getTime())) return '';
        const now = new Date();
        let age = now.getFullYear() - d.getFullYear();
        const m = now.getMonth() - d.getMonth();
        if (m < 0 || (m === 0 && now.getDate() < d.getDate())) age--;
        return age >= 0 ? (age + ' TAHUN') : '';
    }

    const addEv = document.getElementById('addEventSlug');
    const addJ = document.getElementById('addJenjang');
    const addC = document.getElementById('addCategory');
    const addK = document.getElementById('addClassName');

    function updateAddCalculator() {
        if (!addEv || !addC) return;
        const slug = addEv.value;
        const meta = EVENT_CONFIGS[slug];
        if (!meta) return;
        const cats = (meta.config && meta.config.categories) ? meta.config.categories : [];
        const activeCat = cats.find(c => c.name === addC.value) || cats[0];
        const thisFee = activeCat ? parseInt(activeCat.fee || 0, 10) : 0;
        const existing = MY_BILLING[slug] || { count: 0, fee: 0, paid: 0, remaining: 0 };

        const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setTxt('calcCatName', activeCat ? activeCat.name : '-');
        setTxt('calcThisFee', fmtRp(thisFee));
        setTxt('calcExistCount', existing.count + ' atlet');
        setTxt('calcExistFee', fmtRp(existing.fee));
        setTxt('calcNewTotal', fmtRp(existing.fee + thisFee));
        setTxt('calcPaid', fmtRp(existing.paid));
        setTxt('calcBankInfo', (meta.bank_name || '-') + ' · ' + (meta.bank_acc || '-') + ' a.n. ' + (meta.bank_holder || '-'));

        const tarifList = document.getElementById('calcTarifList');
        if (tarifList) {
            tarifList.innerHTML = cats.map(c =>
                '<div class="d-flex justify-content-between"><span>' + c.name + '</span><span class="font-mono text-gold">' + fmtRp(c.fee) + '</span></div>'
            ).join('');
        }

        // Render dynamic custom fields & custom docs for this event
        renderAddCustomFields(meta.config || {});
        renderAddDocs(meta.config || {});
    }

    function renderAddCustomFields(cfg) {
        const sec = document.getElementById('addCustomFieldsSection');
        const wrap = document.getElementById('addCustomFieldsWrap');
        if (!sec || !wrap) return;
        const fields = Array.isArray(cfg.custom_fields) ? cfg.custom_fields : [];
        if (fields.length === 0) {
            sec.style.display = 'none';
            wrap.innerHTML = '';
            return;
        }
        sec.style.display = '';
        wrap.innerHTML = '';
        const typeHints = {
            digits: 'Angka saja',
            alpha: 'Abjad saja',
            alphanumeric: 'Angka & Abjad',
            text: 'Teks bebas',
            date: 'Tanggal',
            select: 'Pilihan'
        };
        fields.forEach(function (cf) {
            const col = document.createElement('div');
            col.className = 'col-md-6';
            const reqMark = cf.required ? ' <span class="text-danger">*</span>' : '';
            const hint = typeHints[cf.input_type] || 'Teks';
            let inputHtml = '';
            const nm = 'custom_fields[' + cf.key + ']';
            const reqAttr = cf.required ? ' required' : '';
            if (cf.input_type === 'select') {
                const opts = (cf.options || []).map(o => '<option value="' + o.replace(/"/g, '&quot;') + '">' + o + '</option>').join('');
                inputHtml = '<select name="' + nm + '"' + reqAttr + ' class="form-select form-select-sm bg-dark text-white border-secondary"><option value="">— Pilih ' + cf.label + ' —</option>' + opts + '</select>';
            } else if (cf.input_type === 'date') {
                inputHtml = '<input type="date" name="' + nm + '"' + reqAttr + ' class="form-control form-control-sm bg-transparent text-reset border-secondary">';
            } else {
                const im = cf.input_type === 'digits' ? ' inputmode="numeric"' : '';
                const ph = (cf.placeholder || ('Masukkan ' + cf.label)).replace(/"/g, '&quot;');
                inputHtml = '<input type="text" name="' + nm + '"' + im + reqAttr + ' data-ctype="' + cf.input_type + '" class="form-control form-control-sm bg-transparent text-reset border-secondary dyn-cf-input" placeholder="' + ph + '">';
            }
            col.innerHTML = '<label class="small text-muted-custom d-flex justify-content-between"><span>' + cf.label + reqMark + '</span><span class="badge bg-dark border border-secondary text-info" style="font-size:0.62rem;">' + hint + '</span></label>' + inputHtml;
            wrap.appendChild(col);
        });
        wrap.querySelectorAll('.dyn-cf-input').forEach(function (inp) {
            inp.addEventListener('input', function () {
                const t = this.dataset.ctype;
                if (t === 'digits') this.value = this.value.replace(/[^0-9]/g, '');
                else if (t === 'alpha') this.value = this.value.replace(/[^A-Za-z\s.'\-]/g, '');
                else if (t === 'alphanumeric') this.value = this.value.replace(/[^A-Za-z0-9\s\-\/\.]/g, '');
            });
        });
    }

    function renderAddDocs(cfg) {
        const grid = document.getElementById('addDocsGrid');
        if (!grid) return;
        const docs = Array.isArray(cfg.doc_requirements) ? cfg.doc_requirements : [];
        grid.innerHTML = '';
        docs.forEach(function (dr) {
            const isPerm = dr.scope === 'permanent';
            const hasArchived = isPerm && activeProfileDocs && activeProfileDocs[dr.key];
            const archivedUrl = hasArchived ? (activeProfileDocUrls[dr.key] || '') : '';
            const mustUploadNow = dr.required && !hasArchived;
            const col = document.createElement('div');
            col.className = 'col-md-6';
            const scopeBadge = isPerm
                ? '<span class="badge bg-info text-dark ms-1" style="font-size:0.6rem;">Permanen</span>'
                : '<span class="badge bg-secondary ms-1" style="font-size:0.6rem;">Per Event</span>';
            const reqBadge = dr.required
                ? '<span class="badge bg-danger ms-1" style="font-size:0.6rem;">Wajib</span>'
                : '';
            const archivedNote = hasArchived
                ? '<div class="small text-success fw-semibold mb-1" style="font-size:0.72rem;"><i class="fa-solid fa-circle-check me-1"></i>Sudah tersedia di Arsip NIK' + (archivedUrl ? ' · <a href="' + archivedUrl + '" target="_blank" class="text-info">Lihat File</a>' : '') + ' <span class="text-muted-custom fw-normal">(opsional ganti)</span></div>'
                : '';
            col.innerHTML =
                '<div class="p-2 rounded-3 h-100" style="background:rgba(15,23,42,0.45);border:1px solid ' + (hasArchived ? 'rgba(34,197,94,0.45)' : 'rgba(255,255,255,0.1)') + ';">' +
                '<label class="small text-light d-block mb-1">' + dr.label + scopeBadge + reqBadge + '</label>' +
                archivedNote +
                '<input type="file" name="doc_files[' + dr.key + ']" accept=".jpg,.jpeg,.png,.webp,.pdf"' + (mustUploadNow ? ' required' : '') + ' class="form-control form-control-sm bg-transparent text-reset border-secondary">' +
                '</div>';
            grid.appendChild(col);
        });
    }

    function applyProfileToAddForm(p) {
        if (!p) return;
        const setVal = (id, v) => { const el = document.getElementById(id); if (el && v) el.value = v; };
        setVal('addNik', p.nik);
        setVal('addName', p.name);
        setVal('addBirthDate', p.birth_date);
        if (p.birth_date) {
            const ageVal = calcAgeFromDob(p.birth_date);
            if (ageVal) setVal('addAge', ageVal);
        }
        setVal('addGender', p.gender);
        setVal('addSchool', p.school);
        setVal('addContingent', p.default_contingent);

        activeProfileDocs = p.permanent_docs || {};
        activeProfileDocUrls = p.permanent_doc_urls || {};
        const docCount = Object.keys(activeProfileDocs).length;
        const banner = document.getElementById('nikFoundBanner');
        if (banner) {
            banner.style.display = '';
            banner.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i><strong>Arsip NIK ditemukan:</strong> ' + p.name + ' · <strong>' + docCount + ' dokumen permanen</strong> otomatis tertaut (tidak perlu upload ulang).';
        }
        if (addEv && EVENT_CONFIGS[addEv.value]) {
            renderAddDocs(EVENT_CONFIGS[addEv.value].config || {});
        }
    }

    const addNikInp = document.getElementById('addNik');
    const btnLookupNik = document.getElementById('btnLookupNik');
    const pickProfileSel = document.getElementById('pickSavedProfile');

    function doLookupNik() {
        if (!addNikInp) return;
        const nik = addNikInp.value.replace(/[^0-9]/g, '');
        addNikInp.value = nik;
        if (nik.length < 6) {
            activeProfileDocs = {}; activeProfileDocUrls = {};
            const b = document.getElementById('nikFoundBanner');
            if (b) b.style.display = 'none';
            if (addEv && EVENT_CONFIGS[addEv.value]) renderAddDocs(EVENT_CONFIGS[addEv.value].config || {});
            return;
        }
        fetch(LOOKUP_NIK_URL + '?nik=' + encodeURIComponent(nik), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if (res && res.found && res.profile) {
                    applyProfileToAddForm(res.profile);
                } else {
                    activeProfileDocs = {}; activeProfileDocUrls = {};
                    const b = document.getElementById('nikFoundBanner');
                    if (b) b.style.display = 'none';
                    if (addEv && EVENT_CONFIGS[addEv.value]) renderAddDocs(EVENT_CONFIGS[addEv.value].config || {});
                }
            }).catch(() => {});
    }

    if (addNikInp) {
        addNikInp.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length === 16) doLookupNik();
        });
        addNikInp.addEventListener('blur', doLookupNik);
    }
    if (btnLookupNik) btnLookupNik.addEventListener('click', doLookupNik);
    if (pickProfileSel) {
        pickProfileSel.addEventListener('change', function () {
            const nik = this.value;
            const found = MY_PROFILES.find(p => p.nik === nik);
            if (found) applyProfileToAddForm(found);
        });
    }

    if (addEv && addJ && addC && addK) {
        addEv.addEventListener('change', function () {
            populateEventSelects(this.value, addJ, addC, addK);
            updateAddCalculator();
        });
        addJ.addEventListener('change', function () {
            populateClassSelect(addEv.value, addC.value, addK, null, this.value);
            const wEl = document.getElementById('addWeight');
            if (wEl && wEl.value) autoSelectClassByWeight(wEl.value, addK);
        });
        addC.addEventListener('change', function () {
            populateClassSelect(addEv.value, this.value, addK, null, addJ.value);
            const wEl = document.getElementById('addWeight');
            if (wEl && wEl.value) autoSelectClassByWeight(wEl.value, addK);
            updateAddCalculator();
        });
        const addDob = document.getElementById('addBirthDate');
        const addAge = document.getElementById('addAge');
        if (addDob && addAge) {
            addDob.addEventListener('change', function () {
                const a = calcAgeFromDob(this.value);
                if (a) addAge.value = a;
            });
        }
        const addW = document.getElementById('addWeight');
        if (addW) {
            addW.addEventListener('input', function () { autoSelectClassByWeight(this.value, addK); });
        }
        populateEventSelects(addEv.value, addJ, addC, addK);
        updateAddCalculator();
    }

    // CSV Template link sync
    const impEv = document.getElementById('impEventSlug');
    const btnTpl = document.getElementById('btnDownloadCsvTpl');
    if (impEv && btnTpl) {
        function syncTpl() { btnTpl.href = CSV_TPL_URL + '?event=' + encodeURIComponent(impEv.value); }
        impEv.addEventListener('change', syncTpl);
        syncTpl();
    }

    // 3. Edit Athlete Modal (Dynamic Custom Fields, Dynamic Docs, Auto-Age & Auto-Class)
    const editJ = document.getElementById('editAthJenjang');
    const editC = document.getElementById('editAthCategory');
    const editK = document.getElementById('editAthClass');
    const editDob = document.getElementById('editAthBirth');
    const editAge = document.getElementById('editAthAge');
    const editW = document.getElementById('editAthWeight');
    let editActiveEvent = null;

    function renderEditCustomFields(cfg, savedVals) {
        const sec = document.getElementById('editCustomFieldsSection');
        const wrap = document.getElementById('editCustomFieldsWrap');
        if (!sec || !wrap) return;
        const fields = Array.isArray(cfg.custom_fields) ? cfg.custom_fields : [];
        if (fields.length === 0) { sec.style.display = 'none'; wrap.innerHTML = ''; return; }
        sec.style.display = '';
        wrap.innerHTML = '';
        const typeHints = { digits: 'Angka saja', alpha: 'Abjad saja', alphanumeric: 'Angka & Abjad', text: 'Teks bebas', date: 'Tanggal', select: 'Pilihan' };
        fields.forEach(function (cf) {
            const val = (savedVals && savedVals[cf.key]) ? String(savedVals[cf.key]) : '';
            const col = document.createElement('div');
            col.className = 'col-md-6';
            const nm = 'custom_fields[' + cf.key + ']';
            const reqAttr = cf.required ? ' required' : '';
            let inputHtml = '';
            if (cf.input_type === 'select') {
                const opts = (cf.options || []).map(o => '<option value="' + o.replace(/"/g, '&quot;') + '"' + (o === val ? ' selected' : '') + '>' + o + '</option>').join('');
                inputHtml = '<select name="' + nm + '"' + reqAttr + ' class="form-select form-select-sm bg-dark text-white border-secondary"><option value="">— Pilih ' + cf.label + ' —</option>' + opts + '</select>';
            } else if (cf.input_type === 'date') {
                inputHtml = '<input type="date" name="' + nm + '" value="' + val.replace(/"/g, '&quot;') + '"' + reqAttr + ' class="form-control form-control-sm bg-transparent text-white border-secondary">';
            } else {
                inputHtml = '<input type="text" name="' + nm + '" value="' + val.replace(/"/g, '&quot;') + '"' + reqAttr + ' data-ctype="' + cf.input_type + '" class="form-control form-control-sm bg-transparent text-white border-secondary dyn-cf-input">';
            }
            col.innerHTML = '<label class="small text-muted-custom d-flex justify-content-between"><span>' + cf.label + (cf.required ? ' <span class="text-danger">*</span>' : '') + '</span><span class="badge bg-dark border border-secondary text-info" style="font-size:0.62rem;">' + (typeHints[cf.input_type] || 'Teks') + '</span></label>' + inputHtml;
            wrap.appendChild(col);
        });
        wrap.querySelectorAll('.dyn-cf-input').forEach(function (inp) {
            inp.addEventListener('input', function () {
                const t = this.dataset.ctype;
                if (t === 'digits') this.value = this.value.replace(/[^0-9]/g, '');
                else if (t === 'alpha') this.value = this.value.replace(/[^A-Za-z\s.'\-]/g, '');
                else if (t === 'alphanumeric') this.value = this.value.replace(/[^A-Za-z0-9\s\-\/\.]/g, '');
            });
        });
    }

    function renderEditDocs(cfg, existingDocUrls) {
        const grid = document.getElementById('editDocsGrid');
        if (!grid) return;
        const docs = Array.isArray(cfg.doc_requirements) ? cfg.doc_requirements : [];
        grid.innerHTML = '';
        docs.forEach(function (dr) {
            const url = existingDocUrls && existingDocUrls[dr.key] ? existingDocUrls[dr.key] : '';
            const col = document.createElement('div');
            col.className = 'col-md-6';
            const badge = url
                ? '<div class="small text-success mb-1" style="font-size:0.72rem;"><i class="fa-solid fa-circle-check me-1"></i>Sudah diunggah · <a href="' + url + '" target="_blank" class="text-info">Lihat</a></div>'
                : '<div class="small text-muted-custom mb-1" style="font-size:0.72rem;">Belum diunggah</div>';
            col.innerHTML =
                '<div class="p-2 rounded-3" style="background:rgba(15,23,42,0.45);border:1px solid rgba(255,255,255,0.1);">' +
                '<label class="small text-light d-block mb-0">' + dr.label + (dr.required ? ' <span class="badge bg-danger" style="font-size:0.6rem;">Wajib</span>' : '') + '</label>' +
                badge +
                '<input type="file" name="doc_files[' + dr.key + ']" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control form-control-sm bg-transparent text-white border-secondary">' +
                '</div>';
            grid.appendChild(col);
        });
    }

    document.querySelectorAll('.btn-edit-athlete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = document.getElementById('editAthleteForm');
            if (form) form.action = btn.dataset.action;
            editActiveEvent = btn.dataset.event;
            const nikEl = document.getElementById('editAthNik');
            if (nikEl) nikEl.value = btn.dataset.nik || '';
            document.getElementById('editAthName').value = btn.dataset.name || '';
            document.getElementById('editAthBirth').value = btn.dataset.birth || '';
            document.getElementById('editAthAge').value = btn.dataset.age || '';
            document.getElementById('editAthHeight').value = btn.dataset.height || '';
            document.getElementById('editAthGender').value = btn.dataset.gender || 'Putra';
            document.getElementById('editAthWeight').value = btn.dataset.weight || '';
            document.getElementById('editAthSchool').value = btn.dataset.school || '';
            const ctEl = document.getElementById('editAthCompType');
            if (ctEl) ctEl.value = btn.dataset.comptype || 'PEMASALAN';
            if (editJ && editC && editK) {
                populateEventSelects(editActiveEvent, editJ, editC, editK, {
                    jenjang: btn.dataset.jenjang,
                    category: btn.dataset.category,
                    class_name: btn.dataset.class
                });
            }
            const meta = EVENT_CONFIGS[editActiveEvent];
            const cfg = (meta && meta.config) ? meta.config : {};
            let savedCf = {}, savedDocs = {};
            try { savedCf = JSON.parse(btn.dataset.customfields || '{}'); } catch (e) {}
            try { savedDocs = JSON.parse(btn.dataset.docs || '{}'); } catch (e) {}
            renderEditCustomFields(cfg, savedCf);
            renderEditDocs(cfg, savedDocs);
        });
    });
    if (editJ && editC && editK) {
        editJ.addEventListener('change', function () {
            if (editActiveEvent) populateClassSelect(editActiveEvent, editC.value, editK, null, this.value);
            if (editW && editW.value) autoSelectClassByWeight(editW.value, editK);
        });
        editC.addEventListener('change', function () {
            if (editActiveEvent) populateClassSelect(editActiveEvent, this.value, editK, null, editJ.value);
            if (editW && editW.value) autoSelectClassByWeight(editW.value, editK);
        });
    }
    if (editDob && editAge) {
        editDob.addEventListener('change', function () {
            const a = calcAgeFromDob(this.value);
            if (a) editAge.value = a;
        });
    }
    if (editW && editK) {
        editW.addEventListener('input', function () { autoSelectClassByWeight(this.value, editK); });
    }

    // 4. Collective Payment dynamic event filter, bank info & live total
    const colEvSel = document.getElementById('collectiveEventSel');
    const colBankBox = document.getElementById('collectiveBankBox');
    const chkCol = document.querySelectorAll('.chk-collective');
    const colRows = document.querySelectorAll('.collective-row');
    const colDisp = document.getElementById('collectiveTotalDisp');
    const colInp = document.getElementById('collectiveTransferInput');
    function updateCollectiveTotal() {
        const activeEv = colEvSel ? colEvSel.value : '';
        if (colBankBox && activeEv && EVENT_CONFIGS[activeEv]) {
            const m = EVENT_CONFIGS[activeEv];
            colBankBox.innerHTML = '<div class="fw-bold text-info"><i class="fa-solid fa-building-columns me-1"></i>Rekening Panitia</div><div class="font-mono">' + (m.bank_name || '-') + ' · ' + (m.bank_acc || '-') + ' a.n. ' + (m.bank_holder || '-') + '</div>';
        }
        colRows.forEach(row => {
            const show = !activeEv || row.dataset.ev === activeEv;
            row.style.display = show ? '' : 'none';
            const cb = row.querySelector('.chk-collective');
            if (cb && !show) cb.checked = false;
        });
        let sum = 0;
        chkCol.forEach(c => {
            if (c.checked && (!activeEv || c.dataset.ev === activeEv)) {
                sum += parseInt(c.dataset.rem || 0, 10);
            }
        });
        if (colDisp) colDisp.textContent = fmtRp(sum);
        if (colInp) colInp.value = sum;
    }
    if (colEvSel) {
        colEvSel.addEventListener('change', function () {
            const ev = this.value;
            chkCol.forEach(c => { c.checked = (c.dataset.ev === ev); });
            updateCollectiveTotal();
        });
    }
    if (chkCol.length) {
        chkCol.forEach(c => c.addEventListener('change', updateCollectiveTotal));
        updateCollectiveTotal();
    }

    @if ($errors->has('current_password') || $errors->has('new_password'))
    document.addEventListener('DOMContentLoaded', function () {
        var pm = document.getElementById('modalEditProfile');
        if (pm && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(pm).show();
        }
    });
    @endif

    // 5. Super Admin Dynamic Registration Configurator
    const cfgSel = document.getElementById('cfgEventSelect');
    const cfgForm = document.getElementById('regConfigForm');
    let cfgState = { jenjang: [], categories: [], required_docs: [] };

    function renderConfigBuilder() {
        const jWrap = document.getElementById('cfgJenjangChips');
        const cWrap = document.getElementById('cfgCategoriesWrap');
        if (!jWrap || !cWrap) return;

        jWrap.innerHTML = '';
        cfgState.jenjang.forEach(function (j, idx) {
            const chip = document.createElement('span');
            chip.className = 'badge bg-dark border border-info px-3 py-2 d-inline-flex align-items-center gap-2';
            chip.innerHTML = '<span>' + j + '</span><button type="button" class="btn-close btn-close-white" style="font-size:0.55rem;" aria-label="Hapus"></button>';
            chip.querySelector('button').addEventListener('click', function () {
                cfgState.jenjang.splice(idx, 1);
                renderConfigBuilder();
            });
            jWrap.appendChild(chip);
        });

        cWrap.innerHTML = '';
        cfgState.categories.forEach(function (cat, idx) {
            const col = document.createElement('div');
            col.className = 'col-md-6';
            col.innerHTML =
                '<div class="p-3 rounded-3 h-100" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.12);">' +
                '<div class="d-flex justify-content-between align-items-center gap-2 mb-2">' +
                '<input type="text" class="form-control form-control-sm bg-transparent text-white border-secondary fw-bold cfg-cat-name" placeholder="Nama Kategori (mis. Tanding)" value="' + (cat.name || '').replace(/"/g, '&quot;') + '">' +
                '<div class="input-group input-group-sm" style="max-width:170px;"><span class="input-group-text bg-dark text-gold border-secondary">Rp</span><input type="number" min="0" step="5000" class="form-control bg-transparent text-white border-secondary cfg-cat-fee" value="' + (cat.fee || 0) + '"></div>' +
                '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 cfg-cat-del" title="Hapus Kategori"><i class="fa-solid fa-trash"></i></button>' +
                '</div>' +
                '<label class="small text-muted-custom mb-1">Daftar Kelas / Nomor (pisahkan dengan koma):</label>' +
                '<textarea rows="2" class="form-control form-control-sm bg-transparent text-white border-secondary cfg-cat-classes" placeholder="Kelas A, Kelas B, Kelas C...">' + (cat.classes || []).join(', ') + '</textarea>' +
                '</div>';
            col.querySelector('.cfg-cat-name').addEventListener('input', function () { cfgState.categories[idx].name = this.value; });
            col.querySelector('.cfg-cat-fee').addEventListener('input', function () { cfgState.categories[idx].fee = parseInt(this.value || 0, 10); });
            col.querySelector('.cfg-cat-classes').addEventListener('input', function () {
                cfgState.categories[idx].classes = this.value.split(',').map(s => s.trim()).filter(Boolean);
            });
            col.querySelector('.cfg-cat-del').addEventListener('click', function () {
                cfgState.categories.splice(idx, 1);
                renderConfigBuilder();
            });
            cWrap.appendChild(col);
        });

        // Render Custom Doc Requirements Builder
        const dWrap = document.getElementById('cfgDocsWrap');
        if (dWrap) {
            dWrap.innerHTML = '';
            (cfgState.doc_requirements || []).forEach(function (dr, idx) {
                const col = document.createElement('div');
                col.className = 'col-md-6';
                col.innerHTML =
                    '<div class="p-2 px-3 rounded-3 d-flex flex-wrap align-items-center gap-2" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.12);">' +
                    '<input type="text" class="form-control form-control-sm bg-transparent text-white border-secondary flex-grow-1 cfg-dr-label" style="min-width:140px;" value="' + (dr.label || '').replace(/"/g, '&quot;') + '" placeholder="Nama dokumen">' +
                    '<select class="form-select form-select-sm bg-dark text-white border-secondary cfg-dr-scope" style="width:auto;">' +
                    '<option value="permanent"' + (dr.scope === 'permanent' ? ' selected' : '') + '>Permanen (Lintas Event)</option>' +
                    '<option value="per_event"' + (dr.scope !== 'permanent' ? ' selected' : '') + '>Khusus Per Event</option>' +
                    '</select>' +
                    '<label class="form-check form-check-inline small m-0"><input type="checkbox" class="form-check-input cfg-dr-req"' + (dr.required ? ' checked' : '') + '> Wajib</label>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 cfg-dr-del"><i class="fa-solid fa-trash"></i></button>' +
                    '</div>';
                col.querySelector('.cfg-dr-label').addEventListener('input', function () {
                    cfgState.doc_requirements[idx].label = this.value;
                    if (!dr._lockedKey) {
                        cfgState.doc_requirements[idx].key = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') || ('doc_' + idx);
                    }
                });
                col.querySelector('.cfg-dr-scope').addEventListener('change', function () { cfgState.doc_requirements[idx].scope = this.value; });
                col.querySelector('.cfg-dr-req').addEventListener('change', function () { cfgState.doc_requirements[idx].required = this.checked; });
                col.querySelector('.cfg-dr-del').addEventListener('click', function () { cfgState.doc_requirements.splice(idx, 1); renderConfigBuilder(); });
                dWrap.appendChild(col);
            });
        }

        // Render Custom Fields Builder
        const cfWrap = document.getElementById('cfgCustomFieldsWrap');
        if (cfWrap) {
            cfWrap.innerHTML = '';
            (cfgState.custom_fields || []).forEach(function (cf, idx) {
                const col = document.createElement('div');
                col.className = 'col-md-6';
                col.innerHTML =
                    '<div class="p-3 rounded-3" style="background:rgba(15,23,42,0.55);border:1px solid rgba(255,255,255,0.12);">' +
                    '<div class="d-flex gap-2 align-items-center mb-2">' +
                    '<input type="text" class="form-control form-control-sm bg-transparent text-white border-secondary fw-semibold cfg-cf-label" value="' + (cf.label || '').replace(/"/g, '&quot;') + '" placeholder="Nama Kolom (mis. NISN / Ukuran Kaos)">' +
                    '<select class="form-select form-select-sm bg-dark text-white border-secondary cfg-cf-type" style="max-width:170px;">' +
                    '<option value="digits"' + (cf.input_type === 'digits' ? ' selected' : '') + '>Angka Saja (0-9)</option>' +
                    '<option value="alpha"' + (cf.input_type === 'alpha' ? ' selected' : '') + '>Abjad Saja (A-Z)</option>' +
                    '<option value="alphanumeric"' + (cf.input_type === 'alphanumeric' ? ' selected' : '') + '>Angka &amp; Abjad</option>' +
                    '<option value="text"' + (cf.input_type === 'text' ? ' selected' : '') + '>Teks Bebas</option>' +
                    '<option value="date"' + (cf.input_type === 'date' ? ' selected' : '') + '>Tanggal</option>' +
                    '<option value="select"' + (cf.input_type === 'select' ? ' selected' : '') + '>Dropdown Pilihan</option>' +
                    '</select>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 cfg-cf-del"><i class="fa-solid fa-trash"></i></button>' +
                    '</div>' +
                    '<div class="d-flex gap-2 align-items-center">' +
                    '<input type="text" class="form-control form-control-sm bg-transparent text-white border-secondary cfg-cf-opts" style="display:' + (cf.input_type === 'select' ? '' : 'none') + ';" value="' + (cf.options || []).join(', ').replace(/"/g, '&quot;') + '" placeholder="Opsi dropdown dipisah koma (mis. S, M, L, XL)">' +
                    '<label class="form-check form-check-inline small m-0 text-nowrap"><input type="checkbox" class="form-check-input cfg-cf-req"' + (cf.required ? ' checked' : '') + '> Wajib diisi</label>' +
                    '</div>' +
                    '</div>';
                col.querySelector('.cfg-cf-label').addEventListener('input', function () {
                    cfgState.custom_fields[idx].label = this.value;
                    cfgState.custom_fields[idx].key = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '') || ('field_' + idx);
                });
                col.querySelector('.cfg-cf-type').addEventListener('change', function () {
                    cfgState.custom_fields[idx].input_type = this.value;
                    col.querySelector('.cfg-cf-opts').style.display = this.value === 'select' ? '' : 'none';
                });
                col.querySelector('.cfg-cf-opts').addEventListener('input', function () {
                    cfgState.custom_fields[idx].options = this.value.split(',').map(s => s.trim()).filter(Boolean);
                });
                col.querySelector('.cfg-cf-req').addEventListener('change', function () { cfgState.custom_fields[idx].required = this.checked; });
                col.querySelector('.cfg-cf-del').addEventListener('click', function () { cfgState.custom_fields.splice(idx, 1); renderConfigBuilder(); });
                cfWrap.appendChild(col);
            });
        }
    }

    function loadEventConfigToBuilder(slug) {
        const meta = EVENT_CONFIGS[slug];
        if (!meta || !cfgForm) return;
        cfgForm.action = REG_CONFIG_URL_BASE + '/' + meta.id + '/reg-config';
        cfgState = JSON.parse(JSON.stringify(meta.config));
        if (!Array.isArray(cfgState.doc_requirements)) cfgState.doc_requirements = [];
        if (!Array.isArray(cfgState.custom_fields)) cfgState.custom_fields = [];
        cfgState.doc_requirements.forEach(d => { d._lockedKey = true; });
        renderConfigBuilder();
    }

    if (cfgSel && cfgForm) {
        cfgSel.addEventListener('change', function () { loadEventConfigToBuilder(this.value); });
        loadEventConfigToBuilder(cfgSel.value);

        const btnAddJ = document.getElementById('btnAddJenjang');
        const inpAddJ = document.getElementById('cfgNewJenjang');
        if (btnAddJ && inpAddJ) {
            btnAddJ.addEventListener('click', function () {
                const v = inpAddJ.value.trim();
                if (v && !cfgState.jenjang.includes(v)) {
                    cfgState.jenjang.push(v);
                    inpAddJ.value = '';
                    renderConfigBuilder();
                }
            });
        }

        const btnAddC = document.getElementById('btnAddCategory');
        if (btnAddC) {
            btnAddC.addEventListener('click', function () {
                cfgState.categories.push({ name: 'Kategori Baru', fee: 250000, classes: ['Kelas A', 'Kelas B', 'Kelas C'] });
                renderConfigBuilder();
            });
        }

        const btnAddDoc = document.getElementById('btnAddDocReq');
        if (btnAddDoc) {
            btnAddDoc.addEventListener('click', function () {
                if (!Array.isArray(cfgState.doc_requirements)) cfgState.doc_requirements = [];
                cfgState.doc_requirements.push({ key: 'dokumen_baru_' + Date.now(), label: 'Dokumen Baru', required: false, scope: 'per_event' });
                renderConfigBuilder();
            });
        }

        const btnAddCf = document.getElementById('btnAddCustomField');
        if (btnAddCf) {
            btnAddCf.addEventListener('click', function () {
                if (!Array.isArray(cfgState.custom_fields)) cfgState.custom_fields = [];
                cfgState.custom_fields.push({ key: 'kolom_' + Date.now(), label: 'Kolom Baru', input_type: 'digits', required: false, options: [], placeholder: '' });
                renderConfigBuilder();
            });
        }

        // Presets
        const pIpsi = document.getElementById('btnPresetIpsi');
        if (pIpsi) pIpsi.addEventListener('click', function () {
            cfgState = {
                jenjang: ['Usia Dini 1', 'Usia Dini 2', 'Pra Remaja', 'Remaja', 'Dewasa'],
                categories: [
                    { name: 'Tanding', fee: 250000, classes: ['Kelas Under A', 'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I', 'Kelas J', 'Kelas Bebas'] },
                    { name: 'Seni Tunggal', fee: 250000, classes: ['Tunggal Tangan Kosong', 'Tunggal Bersenjata', 'Tunggal Lengkap'] },
                    { name: 'Seni Ganda', fee: 400000, classes: ['Ganda Tangan Kosong', 'Ganda Bersenjata', 'Ganda Lengkap'] },
                    { name: 'Seni Regu', fee: 550000, classes: ['Regu Putra / Putri (3 Atlet)'] },
                    { name: 'Solo Kreatif', fee: 250000, classes: ['Solo Kreatif'] }
                ],
                required_docs: ['photo', 'akta', 'ktp', 'health', 'parent_consent']
            };
            renderConfigBuilder();
        });

        const pPopda = document.getElementById('btnPresetPopda');
        if (pPopda) pPopda.addEventListener('click', function () {
            cfgState = {
                jenjang: ['SD / MI', 'SMP / MTs', 'SMA / SMK / MA'],
                categories: [
                    { name: 'Tanding Prestasi', fee: 0, classes: ['Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I'] },
                    { name: 'Jurus Tunggal Prestasi', fee: 0, classes: ['Jurus Tunggal Baku IPSI'] }
                ],
                required_docs: ['photo', 'akta', 'ktp', 'health', 'parent_consent']
            };
            renderConfigBuilder();
        });

        const pMix = document.getElementById('btnPresetPrestasiPemasalan');
        if (pMix) pMix.addEventListener('click', function () {
            cfgState = {
                jenjang: ['Usia Dini 1', 'Usia Dini 2A', 'Usia Dini 2B', 'Pra Remaja', 'Remaja', 'Dewasa / Mahasiswa'],
                categories: [
                    { name: 'Tanding Pemasalan', fee: 300000, classes: ['Kelas Under A', 'Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 'Kelas F', 'Kelas G', 'Kelas H'] },
                    { name: 'Tanding Prestasi', fee: 300000, classes: ['Kelas A', 'Kelas B', 'Kelas C', 'Kelas D', 'Kelas E', 'Kelas F', 'Kelas G', 'Kelas H', 'Kelas I', 'Kelas J', 'Kelas Bebas'] },
                    { name: 'Seni Tunggal', fee: 300000, classes: ['Tunggal Tangan Kosong', 'Tunggal Bersenjata', 'Tunggal Lengkap'] },
                    { name: 'Seni Ganda', fee: 500000, classes: ['Ganda Tangan Kosong', 'Ganda Bersenjata', 'Ganda Lengkap'] },
                    { name: 'Seni Regu', fee: 700000, classes: ['Regu (3 Atlet)'] },
                    { name: 'Festival / Solo Kreatif', fee: 300000, classes: ['Solo Kreatif', 'Festival Perorangan', 'Festival Beregu'] }
                ],
                required_docs: ['photo', 'akta', 'ktp', 'health', 'parent_consent']
            };
            renderConfigBuilder();
        });

        cfgForm.addEventListener('submit', function () {
            document.getElementById('regConfigJsonInput').value = JSON.stringify(cfgState);
        });
    }

    // 6. Kelola Akun Role toggle & Reset Password Modal
    var role = document.getElementById('newUserRole');
    function syncRole() {
        if (!role) return;
        var ev = document.getElementById('newUserEvent'), ct = document.getElementById('newUserContingent');
        ev.style.display = role.value === 'event_admin' ? '' : 'none';
        ct.style.display = role.value === 'official' ? '' : 'none';
    }
    if (role) { role.addEventListener('change', syncRole); syncRole(); }
    document.querySelectorAll('.btn-open-reset-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById('resetUserPassForm');
            if (form) form.action = btn.getAttribute('data-action');
            var nm = document.getElementById('resetTargetName');
            if (nm) nm.textContent = btn.getAttribute('data-name') || '-';
            var em = document.getElementById('resetTargetEmail');
            if (em) em.textContent = btn.getAttribute('data-email') || '-';
            var inp = document.getElementById('inpNewUserPass');
            if (inp) inp.value = '';
        });
    });
})();
</script>
@endpush
