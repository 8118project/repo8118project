@extends('layouts.app')
@php $isFinished = ($event->status === 'finished'); @endphp
@section('title', $event->title . ($isFinished ? ' — Laporan & Rekap Resmi' : ' — Pendaftaran Ditutup'))

@section('content')
@php
    $totAtlet = max(1, (int)($stats['athletes'] ?? $event->athletes_count));
    $tandingCnt = (int)($stats['tanding'] ?? 0);
    $seniCnt = (int)($stats['seni'] ?? 0);
    $putraCnt = (int)($stats['putra'] ?? 0);
    $putriCnt = (int)($stats['putri'] ?? 0);
    $pctTanding = round(($tandingCnt / $totAtlet) * 100);
    $pctSeni = 100 - $pctTanding;
    $pctPutra = round(($putraCnt / $totAtlet) * 100);
    $pctPutri = 100 - $pctPutra;
    $byJenjang = $stats['by_jenjang'] ?? [];
    $jenjangDetail = $stats['jenjang_detail'] ?? [];
    $klasifikasi = $stats['klasifikasi'] ?? [];
    $gelLoad = $stats['gelanggang_load'] ?? [];
    $medaliJenjang = $stats['medali_by_jenjang'] ?? [];
    $totMedaliAll = array_sum(array_column($medaliJenjang, 'total'));
    $totEmasAll = array_sum(array_column($medaliJenjang, 'emas'));
    $totPerakAll = array_sum(array_column($medaliJenjang, 'perak'));
    $totPerungguAll = array_sum(array_column($medaliJenjang, 'perunggu'));
    $totPoolAll = array_sum(array_column($medaliJenjang, 'pool'));
    $catDisplayCount = count($categories) > 0 ? count($categories) : (int)($stats['categories'] ?? 0);
    $matchDisplayCount = $matches->count() > 0 ? $matches->count() : (int)($stats['total_matches'] ?? 0);
    $contingentDisplayCount = count($contingents) > 0 ? count($contingents) : (int)($stats['contingents'] ?? $event->contingents_count);
    $kontHasKategori = !empty($contingents) && array_key_exists('kategori', $contingents[0]);
    $eventDocs = is_array($event->documents) ? $event->documents : [];
    $scheduleFiles = is_array($eventDocs['schedule_files'] ?? null) ? $eventDocs['schedule_files'] : [];
    $medalFiles = is_array($eventDocs['medal_files'] ?? null) ? $eventDocs['medal_files'] : [];
@endphp
<section class="py-4">
    <div class="container-1440">
        <a href="{{ route('kejuaraan', ['status' => $isFinished ? 'finished' : 'upcoming']) }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Direktori Kejuaraan
        </a>

        <!-- Hero Kop Event -->
        <div class="bento-card p-3 p-md-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                        @php $kopUsePoster = !$event->has_custom_logo && !empty($event->poster_image_url); @endphp
                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow overflow-hidden" style="width:96px;height:96px;padding:{{ $kopUsePoster ? '0' : '8px' }};background:{{ $event->has_custom_logo ? 'rgba(255,255,255,0.95)' : 'rgba(15,23,42,0.55)' }};border:2px solid rgba(255,255,255,0.25);">
                            <img src="{{ $kopUsePoster ? $event->poster_image_url : $event->logo_url }}" alt="Logo {{ $event->title }}" style="{{ $kopUsePoster ? 'width:100%;height:100%;object-fit:cover;' : 'max-width:100%;max-height:100%;object-fit:contain;' }}">
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @if ($isFinished)
                                    <span class="badge bg-success rounded-pill px-3 py-1 font-mono fw-bold"><i class="fa-solid fa-flag-checkered me-1"></i>EVENT SELESAI · REPORT DATA &amp; REKAP RESMI</span>
                                @else
                                    <span class="badge bg-info text-dark rounded-pill px-3 py-1 font-mono fw-bold"><i class="fa-solid fa-lock me-1"></i>PENDAFTARAN DITUTUP · MENUNGGU PELAKSANAAN</span>
                                @endif
                                <span class="badge bg-dark bg-opacity-75 font-mono px-2 py-1">{{ $event->level }}</span>
                                @if (!empty($stats['technical_delegate']))
                                    <span class="badge bg-warning text-dark font-mono px-2 py-1">TD: {{ $stats['technical_delegate'] }}</span>
                                @endif
                            </div>
                            <h1 class="font-combat fw-bold fs-1 mb-1">{{ $event->title }}</h1>
                            <p class="small opacity-75 mb-2" style="max-width:740px;">{{ $event->description }}</p>
                            <div class="small opacity-75 font-mono">
                                <i class="fa-solid fa-calendar text-gold me-1"></i>{{ $event->date_display }} &middot;
                                <i class="fa-solid fa-location-dot text-gold ms-2 me-1"></i>{{ $event->venue }}
                            </div>
                            @if (!empty($proposal['proposal_pdf']) || !empty($proposal['report_pdf']) || count($scheduleFiles) > 0 || count($medalFiles) > 0)
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    @if (!empty($proposal['proposal_pdf']))
                                        <a href="{{ asset($proposal['proposal_pdf']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-crimson rounded-pill px-3 fw-semibold">
                                            <i class="fa-solid fa-file-pdf me-1"></i>Proposal Resmi (PDF)
                                        </a>
                                    @endif
                                    @if (!empty($proposal['report_pdf']))
                                        <a href="{{ asset($proposal['report_pdf']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold">
                                            <i class="fa-solid fa-file-lines me-1"></i>Report Data &amp; Rekap (PDF)
                                        </a>
                                    @endif
                                    @if (count($scheduleFiles) > 0)
                                        <button type="button" onclick="document.querySelector('[data-bs-target=\'#up-jadwal\']')?.click(); document.getElementById('up-jadwal')?.scrollIntoView({behavior:'smooth'});" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
                                            <i class="fa-solid {{ $isFinished ? 'fa-scoreboard' : 'fa-calendar-days' }} me-1"></i>{{ $isFinished ? 'Hasil Skor & Jadwal' : 'Jadwal Pertandingan' }} ({{ $isFinished && $matches->count() > 0 ? $matches->count() . ' Partai' : count($scheduleFiles) . ' File' }})
                                        </button>
                                    @endif
                                    @if (count($medalFiles) > 0)
                                        <button type="button" onclick="document.querySelector('[data-bs-target=\'#up-medali\']')?.click(); document.getElementById('up-medali')?.scrollIntoView({behavior:'smooth'});" class="btn btn-sm btn-outline-warning rounded-pill px-3 fw-semibold">
                                            <i class="fa-solid fa-medal me-1"></i>Rekap Medali ({{ count($medalFiles) }} File)
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 rounded-4 bg-dark bg-opacity-50 border border-white border-opacity-25 text-center">
                        @if ($isFinished)
                            <div class="small font-mono text-success fw-bold mb-1"><i class="fa-solid fa-circle-check me-1"></i>SELESAI DILAKSANAKAN</div>
                            <div class="small opacity-75 mb-2">{{ $event->date_display }}</div>
                            <div class="font-combat fw-bold fs-2 text-gold mb-1">{{ number_format($totAtlet) }} PESILAT</div>
                            <div class="small font-mono text-light opacity-75 mb-0">
                                {{ number_format($contingentDisplayCount) }} Kontingen &middot; {{ number_format($matchDisplayCount) }} Partai &middot; {{ $event->arenas }} Gelanggang
                            </div>
                        @else
                            <div class="small font-mono text-info fw-bold mb-1"><i class="fa-solid fa-clock me-1"></i>MENUJU HARI PELAKSANAAN</div>
                            <div class="small opacity-75 mb-2">{{ $event->date_display }}</div>
                            <div data-countdown="{{ $event->reg_deadline }}" class="mb-2"></div>
                            <div class="small text-light opacity-75 mb-0">
                                <i class="fa-solid fa-circle-info text-info me-1"></i>Pendaftaran ditutup. Jadwal &amp; kontingen siap dipantau.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @php
            $hasMedalRekap = !empty($medalRekap['categories']) || count($medalFiles) > 0;
            $hasJadwalTab = $matches->count() > 0 || count($scheduleFiles) > 0;
            $medalDefaultActive = $hasMedalRekap && $event->status === 'finished';
            $tabCount = 2
                + ($hasMedalRekap ? 1 : 0)
                + (count($categories) > 0 ? 1 : 0)
                + ($hasJadwalTab ? 1 : 0)
                + (!empty($proposal) ? 1 : 0);
            $tabColsMd = ($tabCount === 4) ? 2 : min(3, $tabCount);
        @endphp

        <style>
            .event-tabs-bar {
                display: grid;
                grid-template-columns: repeat(var(--tab-cols, 6), minmax(0, 1fr));
                gap: 0.5rem;
            }
            .event-tabs-bar .nav-item {
                display: flex;
                min-width: 0;
            }
            .event-tabs-bar .nav-link {
                width: 100%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.35rem;
                text-align: center;
                padding: 0.65rem 0.75rem !important;
                font-size: 0.85rem;
                line-height: 1.25;
                white-space: normal;
            }
            @media (max-width: 1199.98px) {
                .event-tabs-bar {
                    grid-template-columns: repeat(var(--tab-cols-md, 3), minmax(0, 1fr));
                }
            }
            @media (max-width: 767.98px) {
                .event-tabs-bar {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
                .event-tabs-bar .nav-link {
                    font-size: 0.8rem;
                    padding: 0.55rem 0.5rem !important;
                }
            }
        </style>

        <!-- Navigation Tabs (Dynamic Symmetrical Grid) -->
        <ul class="nav nav-pills mb-4 event-tabs-bar" style="--tab-cols: {{ $tabCount }}; --tab-cols-md: {{ $tabColsMd }};" role="tablist">
            @if ($hasMedalRekap)
                <li class="nav-item"><button class="nav-link {{ $medalDefaultActive ? 'active' : '' }} rounded-3" data-bs-toggle="pill" data-bs-target="#up-medali" type="button"><i class="fa-solid fa-trophy"></i><span>Rekap Medali &amp; Juara Umum</span></button></li>
            @endif
            <li class="nav-item"><button class="nav-link {{ $medalDefaultActive ? '' : 'active' }} rounded-3" data-bs-toggle="pill" data-bs-target="#up-stats" type="button"><i class="fa-solid fa-chart-pie"></i><span>1. Statistik Peserta</span></button></li>
            <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#up-kontingen" type="button"><i class="fa-solid fa-users"></i><span>2. Daftar Kontingen ({{ count($contingents) }})</span></button></li>
            @if (count($categories) > 0)
                <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#up-kelas" type="button"><i class="fa-solid fa-layer-group"></i><span>3. Kelas &amp; Kategori ({{ count($categories) }})</span></button></li>
            @endif
            @if ($hasJadwalTab)
                <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#up-jadwal" type="button"><i class="fa-solid {{ $isFinished ? 'fa-list-ol' : 'fa-calendar-days' }}"></i><span>{{ $isFinished ? '4. Hasil Skor & Jadwal' : '4. Jadwal Pertandingan' }} @if ($matches->count() > 0)({{ $matches->count() }})@elseif (count($scheduleFiles) > 0)({{ count($scheduleFiles) }} File)@endif</span></button></li>
            @endif
            @if (!empty($proposal))
                <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#up-proposal" type="button"><i class="fa-solid fa-file-contract"></i><span>Proposal &amp; Info Panitia</span></button></li>
            @endif
        </ul>

        <div class="tab-content">
            @if ($hasMedalRekap)
            <!-- TAB 0: REKAP MEDALI & JUARA UMUM -->
            <div class="tab-pane fade {{ $medalDefaultActive ? 'show active' : '' }}" id="up-medali">
                @include('partials.event-extra-docs', ['event' => $event, 'only' => 'medals'])
                @if (!empty($medalRekap['categories']))
                <div class="bento-card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="font-combat fs-3 mb-0"><i class="fa-solid fa-trophy text-gold me-2" aria-hidden="true"></i>KLASEMEN MEDALI &amp; JUARA UMUM</h2>
                            <div class="small text-muted-custom">Pilih kategori Juara Favorit atau jenjang usia untuk melihat perolehan medali Emas, Perak, dan Perunggu resmi.</div>
                        </div>
                        <input type="text" id="upMedalSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="max-width:260px;" placeholder="Cari nama kontingen..." aria-label="Cari nama kontingen di rekap medali">
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4" id="upMedalTabs">
                        @foreach ($medalRekap['categories'] as $mIdx => $mCat)
                            <button type="button"
                                    class="btn btn-sm rounded-3 px-3 fw-semibold {{ $mIdx === 0 ? 'btn-crimson' : 'btn-outline-light-custom' }}"
                                    data-mcat="up-mcat-{{ $mCat['key'] }}">
                                {{ $mCat['label'] }}
                                <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ count($mCat['rows'] ?? []) }}</span>
                            </button>
                        @endforeach
                    </div>

                    @foreach ($medalRekap['categories'] as $mIdx => $mCat)
                        @php
                            $mRows = $mCat['rows'] ?? [];
                            $mTop3 = array_slice($mRows, 0, 3);
                            $isFav = ($mCat['key'] ?? '') === 'juara-favorit';
                        @endphp
                        <div class="up-medal-pane" id="up-mcat-{{ $mCat['key'] }}" style="{{ $mIdx === 0 ? '' : 'display:none;' }}">
                            @if (count($mTop3) > 0)
                            <div class="row g-3 mb-4">
                                @foreach ($mTop3 as $pIdx => $p)
                                    @php
                                        $rkCls = $pIdx === 0 ? 'rank-1' : ($pIdx === 1 ? 'rank-2' : 'rank-3');
                                        $rkBase = $isFav ? 'JUARA FAVORIT' : 'JUARA UMUM';
                                        $rkLbl = $rkBase . ' ' . ($pIdx + 1);
                                    @endphp
                                    <div class="col-md-4">
                                        <div class="podium-card h-100">
                                            <div class="podium-rank-badge {{ $rkCls }}">#{{ $p['rank'] }}</div>
                                            <div class="small font-mono text-muted-custom mb-1">{{ $rkLbl }}</div>
                                            <div class="font-display fw-bold fs-5 mb-2" style="color: var(--text-primary);">{{ $p['contingent'] }}</div>
                                            <div class="d-flex justify-content-center gap-3 small font-mono tabular-nums">
                                                <span class="text-gold fw-bold">{{ $p['gold'] }} Emas</span>
                                                <span>{{ $p['silver'] }} Perak</span>
                                                <span style="color:#fb923c;">{{ $p['bronze'] }} Perunggu</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @endif

                            <div class="table-responsive">
                                <table class="table table-818 align-middle mb-0 tabular-nums up-medal-table">
                                    <thead>
                                        <tr>
                                            <th style="width:64px;">#</th>
                                            <th>Kontingen</th>
                                            <th class="text-center text-gold">Emas</th>
                                            <th class="text-center">Perak</th>
                                            <th class="text-center">Perunggu</th>
                                            <th class="text-end">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($mRows as $mr)
                                            <tr data-text="{{ strtolower($mr['contingent']) }}">
                                                <td class="font-mono fw-bold">#{{ $mr['rank'] }}</td>
                                                <td class="fw-semibold">{{ $mr['contingent'] }}</td>
                                                <td class="text-center font-mono text-gold fw-bold">{{ $mr['gold'] }}</td>
                                                <td class="text-center font-mono">{{ $mr['silver'] }}</td>
                                                <td class="text-center font-mono">{{ $mr['bronze'] }}</td>
                                                <td class="text-end font-mono fw-bold">{{ $mr['gold'] + $mr['silver'] + $mr['bronze'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
                @endif

                @if (!empty($medalRekap['winners']))
                @php
                    $rekapWinners = $medalRekap['winners'];
                    $winnerJenjangs = array_values(array_unique(array_column($rekapWinners, 'jenjang')));
                @endphp
                <div class="bento-card p-3 p-md-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="font-combat fs-3 mb-0"><i class="fa-solid fa-medal text-gold me-2" aria-hidden="true"></i>DAFTAR PERAIH MEDALI ({{ count($rekapWinners) }} ATLET)</h2>
                            <div class="small text-muted-custom">Rekap resmi juara Emas, Perak, dan Perunggu per kelas pertandingan.</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <select id="upWinnerJenjang" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;min-width:160px;">
                                <option value="all">Semua Jenjang</option>
                                @foreach ($winnerJenjangs as $wj)
                                    <option value="{{ strtolower($wj) }}">{{ $wj }}</option>
                                @endforeach
                            </select>
                            <input type="text" id="upWinnerSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:240px;" placeholder="Cari atlet, kontingen, kelas...">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="upWinnerTable">
                            <thead>
                                <tr>
                                    <th style="width:120px;">Medali</th>
                                    <th>Nama Atlet</th>
                                    <th>Kontingen / Sekolah</th>
                                    <th>Jenjang</th>
                                    <th>Kategori / Kelas</th>
                                    <th class="text-center">Gender</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rekapWinners as $w)
                                    @php
                                        $wRank = (int)($w['rank'] ?? 3);
                                        $wBadge = $wRank === 1 ? 'bg-warning text-dark' : ($wRank === 2 ? 'bg-secondary text-white' : 'bg-danger bg-opacity-75 text-white');
                                        $wLabel = $wRank === 1 ? 'Emas' : ($wRank === 2 ? 'Perak' : 'Perunggu');
                                    @endphp
                                    <tr data-jenjang="{{ strtolower((string)($w['jenjang'] ?? '')) }}" data-text="{{ strtolower(($w['name'] ?? '') . ' ' . ($w['contingent'] ?? '') . ' ' . ($w['jenjang'] ?? '') . ' ' . ($w['kelas'] ?? '') . ' ' . ($w['jenis'] ?? '') . ' ' . ($w['gender'] ?? '')) }}">
                                        <td><span class="badge {{ $wBadge }} rounded-pill px-3 py-1 font-mono fw-bold">{{ $wLabel }}</span></td>
                                        <td class="fw-bold">{{ $w['name'] ?? '-' }}</td>
                                        <td class="small">{{ $w['contingent'] ?? '-' }}</td>
                                        <td class="small font-mono text-info">{{ $w['jenjang'] ?? '-' }}</td>
                                        <td class="small"><span class="badge bg-dark border border-secondary font-mono me-1">{{ $w['jenis'] ?? 'Tanding' }}</span>Kelas {{ $w['kelas'] ?? '-' }}</td>
                                        <td class="text-center small font-mono">{{ $w['gender'] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
            @endif

            <!-- TAB 1: STATISTIK PESERTA (EXECUTIVE REPORT) -->
            <div class="tab-pane fade {{ $medalDefaultActive ? '' : 'show active' }}" id="up-stats">
                <div class="row g-3 mb-4">
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">TOTAL PESERTA</div><div class="font-combat fw-bold display-6 text-gold">{{ number_format($totAtlet) }}</div><div class="small text-muted-custom">Putra {{ number_format($putraCnt) }} · Putri {{ number_format($putriCnt) }}</div></div></div>
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">KONTINGEN</div><div class="font-combat fw-bold display-6 text-info">{{ number_format($contingentDisplayCount) }}</div><div class="small text-muted-custom">Perguruan Terdaftar</div></div></div>
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">KELAS / NOMOR</div><div class="font-combat fw-bold display-6 text-success">{{ number_format($catDisplayCount) }}</div><div class="small text-muted-custom">Tanding &amp; Jurus</div></div></div>
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">TOTAL PARTAI</div><div class="font-combat fw-bold display-6 text-crimson">{{ number_format($matchDisplayCount) }}</div><div class="small text-muted-custom">{{ $event->arenas }} Gelanggang</div></div></div>
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">TOTAL POOL</div><div class="font-combat fw-bold display-6 text-primary">{{ number_format($totPoolAll) }}</div><div class="small text-muted-custom">Pool Pertandingan</div></div></div>
                    <div class="col-6 col-xl-2"><div class="bento-card p-3 text-center h-100"><div class="small font-mono text-muted-custom">MEDALI DIPEREBUTKAN</div><div class="font-combat fw-bold display-6 text-warning">{{ number_format($totMedaliAll) }}</div><div class="small text-muted-custom">E:{{ $totEmasAll }} · P:{{ $totPerakAll }} · Pr:{{ $totPerungguAll }}</div></div></div>
                </div>

                <!-- 1. Rekapitulasi Peserta & Partai per Jenjang Usia -->
                @if (!empty($jenjangDetail))
                <div class="bento-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h5 class="font-combat fw-bold fs-4 mb-0"><i class="fa-solid fa-table-list text-gold me-2"></i>REKAPITULASI PESERTA &amp; PARTAI PER JENJANG USIA</h5>
                        <span class="small font-mono text-muted-custom">Rincian Tanding, Jurus, Gender &amp; Partai</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jenjang Usia</th>
                                    <th class="text-center">Tanding Prestasi</th>
                                    <th class="text-center">Tanding Pemasalan</th>
                                    <th class="text-center">Jurus Prestasi</th>
                                    <th class="text-center">Jurus Pemasalan</th>
                                    <th class="text-center">Putra</th>
                                    <th class="text-center">Putri</th>
                                    <th class="text-center">Total Peserta</th>
                                    <th class="text-center">Partai Tanding</th>
                                    <th class="text-center">Partai Jurus</th>
                                    <th class="text-center">Total Partai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $sumTP=0; $sumTM=0; $sumJP=0; $sumJM=0; $sumPa=0; $sumPi=0; $sumPes=0; $sumPT=0; $sumPJ=0; $sumPAll=0;
                                @endphp
                                @foreach ($jenjangDetail as $jd)
                                    @php
                                        $sumTP += $jd['tanding_prestasi']; $sumTM += $jd['tanding_pemasalan'];
                                        $sumJP += $jd['jurus_prestasi']; $sumJM += $jd['jurus_pemasalan'];
                                        $sumPa += $jd['putra']; $sumPi += $jd['putri']; $sumPes += $jd['total_peserta'];
                                        $sumPT += $jd['partai_tanding']; $sumPJ += $jd['partai_jurus']; $sumPAll += $jd['total_partai'];
                                    @endphp
                                    <tr>
                                        <td class="fw-bold">{{ $jd['jenjang'] }}</td>
                                        <td class="text-center font-mono">{{ $jd['tanding_prestasi'] }}</td>
                                        <td class="text-center font-mono text-info">{{ number_format($jd['tanding_pemasalan']) }}</td>
                                        <td class="text-center font-mono">{{ $jd['jurus_prestasi'] }}</td>
                                        <td class="text-center font-mono text-warning">{{ number_format($jd['jurus_pemasalan']) }}</td>
                                        <td class="text-center font-mono" style="color:#38bdf8;">{{ number_format($jd['putra']) }}</td>
                                        <td class="text-center font-mono" style="color:#f472b6;">{{ number_format($jd['putri']) }}</td>
                                        <td class="text-center font-mono fw-bold text-gold">{{ number_format($jd['total_peserta']) }}</td>
                                        <td class="text-center font-mono">{{ number_format($jd['partai_tanding']) }}</td>
                                        <td class="text-center font-mono">{{ number_format($jd['partai_jurus']) }}</td>
                                        <td class="text-center font-mono fw-bold text-crimson">{{ number_format($jd['total_partai']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold" style="background: rgba(255,255,255,0.06);">
                                    <td>TOTAL KESELURUHAN</td>
                                    <td class="text-center font-mono">{{ number_format($sumTP) }}</td>
                                    <td class="text-center font-mono text-info">{{ number_format($sumTM) }}</td>
                                    <td class="text-center font-mono">{{ number_format($sumJP) }}</td>
                                    <td class="text-center font-mono text-warning">{{ number_format($sumJM) }}</td>
                                    <td class="text-center font-mono" style="color:#38bdf8;">{{ number_format($sumPa) }}</td>
                                    <td class="text-center font-mono" style="color:#f472b6;">{{ number_format($sumPi) }}</td>
                                    <td class="text-center font-mono text-gold">{{ number_format($sumPes) }}</td>
                                    <td class="text-center font-mono">{{ number_format($sumPT) }}</td>
                                    <td class="text-center font-mono">{{ number_format($sumPJ) }}</td>
                                    <td class="text-center font-mono text-crimson">{{ number_format($sumPAll) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif

                <div class="row g-4 mb-4">
                    <!-- 2. Rekap per Klasifikasi (Prestasi vs Pemasalan) -->
                    <div class="col-lg-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-layer-group text-info me-2"></i>REKAPITULASI PER KLASIFIKASI</h5>
                            <div class="table-responsive mb-3">
                                <table class="table table-818 align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Klasifikasi</th>
                                            <th class="text-center">Kelas</th>
                                            <th class="text-center">Peserta</th>
                                            <th class="text-center">Partai</th>
                                            <th class="text-center">Porsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($klasifikasi as $kl)
                                            @php $klPct = $totAtlet > 0 ? round(($kl['peserta'] / $totAtlet) * 100, 1) : 0; @endphp
                                            <tr>
                                                <td class="fw-semibold">{{ $kl['label'] }}</td>
                                                <td class="text-center font-mono">{{ number_format($kl['kelas']) }}</td>
                                                <td class="text-center font-mono fw-bold text-gold">{{ number_format($kl['peserta']) }}</td>
                                                <td class="text-center font-mono text-info">{{ number_format($kl['partai']) }}</td>
                                                <td class="text-center font-mono small">{{ $klPct }}%</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small mb-1"><span>Tanding vs Seni</span><strong class="font-mono text-info">{{ $pctTanding }}% Tanding · {{ $pctSeni }}% Seni</strong></div>
                                <div class="progress" style="height:10px;">
                                    <div class="progress-bar bg-primary" style="width:{{ $pctTanding }}%"></div>
                                    <div class="progress-bar bg-warning" style="width:{{ $pctSeni }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between small mb-1"><span>Komposisi Putra vs Putri</span><strong class="font-mono text-success">{{ $pctPutra }}% Putra · {{ $pctPutri }}% Putri</strong></div>
                                <div class="progress" style="height:10px;">
                                    <div class="progress-bar bg-danger" style="width:{{ $pctPutra }}%"></div>
                                    <div class="progress-bar bg-success" style="width:{{ $pctPutri }}%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Beban & Estimasi Durasi per Gelanggang -->
                    <div class="col-lg-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-ring text-crimson me-2"></i>DISTRIBUSI BEBAN PER GELANGGANG</h5>
                            @if (!empty($gelLoad))
                                <div class="table-responsive">
                                    <table class="table table-818 align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Gelanggang</th>
                                                <th class="text-center">Partai Tanding</th>
                                                <th class="text-center">Partai Jurus</th>
                                                <th class="text-center">Total Partai</th>
                                                <th class="text-end">Estimasi Durasi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $sumGT=0; $sumGJ=0; $sumGAll=0; $sumGMin=0; @endphp
                                            @foreach ($gelLoad as $gl)
                                                @php
                                                    $sumGT += $gl['tanding_partai']; $sumGJ += $gl['jurus_partai'];
                                                    $sumGAll += $gl['total_partai']; $sumGMin += $gl['total_menit'];
                                                    $hrs = intdiv($gl['total_menit'], 60);
                                                    $mins = $gl['total_menit'] % 60;
                                                @endphp
                                                <tr>
                                                    <td class="fw-bold"><span class="badge bg-dark border border-secondary font-mono me-2">{{ $gl['kode'] }}</span>{{ $gl['nama'] }}</td>
                                                    <td class="text-center font-mono text-info">{{ number_format($gl['tanding_partai']) }}</td>
                                                    <td class="text-center font-mono text-warning">{{ number_format($gl['jurus_partai']) }}</td>
                                                    <td class="text-center font-mono fw-bold text-crimson">{{ number_format($gl['total_partai']) }}</td>
                                                    <td class="text-end font-mono small">{{ $hrs }}j {{ $mins }}m</td>
                                                </tr>
                                            @endforeach
                                            <tr class="fw-bold" style="background: rgba(255,255,255,0.06);">
                                                <td>TOTAL GELANGGANG</td>
                                                <td class="text-center font-mono text-info">{{ number_format($sumGT) }}</td>
                                                <td class="text-center font-mono text-warning">{{ number_format($sumGJ) }}</td>
                                                <td class="text-center font-mono text-crimson">{{ number_format($sumGAll) }}</td>
                                                <td class="text-end font-mono small">{{ intdiv($sumGMin, 60) }}j {{ $sumGMin % 60 }}m</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                @php
                                    $pTanding = (int)($stats['partai_tanding'] ?? 0);
                                    $pJurus = (int)($stats['partai_jurus'] ?? 0);
                                    $pTot = max(1, $pTanding + $pJurus);
                                    $pctPT = round(($pTanding / $pTot) * 100, 1);
                                    $pctPJ = round(100 - $pctPT, 1);
                                @endphp
                                <div class="row g-3 mb-3">
                                    <div class="col-4"><div class="p-3 rounded-3 text-center" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);"><div class="small font-mono text-muted-custom">GELANGGANG</div><div class="font-combat fw-bold fs-2 text-gold">{{ $event->arenas }}</div><div class="small text-muted-custom">G1 – G{{ $event->arenas }}</div></div></div>
                                    <div class="col-4"><div class="p-3 rounded-3 text-center" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);"><div class="small font-mono text-muted-custom">PARTAI TANDING</div><div class="font-combat fw-bold fs-2 text-info">{{ number_format($pTanding) }}</div><div class="small text-muted-custom">{{ $pctPT }}% partai</div></div></div>
                                    <div class="col-4"><div class="p-3 rounded-3 text-center" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);"><div class="small font-mono text-muted-custom">PARTAI JURUS</div><div class="font-combat fw-bold fs-2 text-warning">{{ number_format($pJurus) }}</div><div class="small text-muted-custom">{{ $pctPJ }}% partai</div></div></div>
                                </div>
                                <div class="small text-muted-custom p-3 rounded-3" style="background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.2);">
                                    <i class="fa-solid fa-circle-info text-info me-1"></i>Sebaran detail partai per gelanggang (G1–G{{ $event->arenas }}) akan difinalisasi setelah Technical Meeting &amp; pengundian bagan resmi.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 4. Prediksi Kebutuhan Medali per Jenjang -->
                @if (!empty($medaliJenjang))
                <div class="bento-card p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h5 class="font-combat fw-bold fs-4 mb-0"><i class="fa-solid fa-medal text-warning me-2"></i>PREDIKSI KEBUTUHAN MEDALI PER JENJANG</h5>
                        <span class="small font-mono text-muted-custom">Dihitung otomatis dari jumlah pool &amp; peserta per kelas</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jenjang Usia</th>
                                    <th class="text-center">Jumlah Kelas</th>
                                    <th class="text-center">Jumlah Pool</th>
                                    <th class="text-center text-warning">Emas</th>
                                    <th class="text-center">Perak</th>
                                    <th class="text-center">Perunggu</th>
                                    <th class="text-center">Total Keping</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $sumMK=0; @endphp
                                @foreach ($medaliJenjang as $mj)
                                    @php $sumMK += $mj['kelas']; @endphp
                                    <tr>
                                        <td class="fw-bold">{{ $mj['jenjang'] }}</td>
                                        <td class="text-center font-mono">{{ number_format($mj['kelas']) }}</td>
                                        <td class="text-center font-mono text-info">{{ number_format($mj['pool']) }}</td>
                                        <td class="text-center font-mono fw-bold text-warning">{{ number_format($mj['emas']) }}</td>
                                        <td class="text-center font-mono">{{ number_format($mj['perak']) }}</td>
                                        <td class="text-center font-mono" style="color:#f59e0b;">{{ number_format($mj['perunggu']) }}</td>
                                        <td class="text-center font-mono fw-bold text-gold">{{ number_format($mj['total']) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="fw-bold" style="background: rgba(255,255,255,0.06);">
                                    <td>TOTAL KEBUTUHAN MEDALI</td>
                                    <td class="text-center font-mono">{{ number_format($sumMK) }}</td>
                                    <td class="text-center font-mono text-info">{{ number_format($totPoolAll) }}</td>
                                    <td class="text-center font-mono text-warning">{{ number_format($totEmasAll) }}</td>
                                    <td class="text-center font-mono">{{ number_format($totPerakAll) }}</td>
                                    <td class="text-center font-mono" style="color:#f59e0b;">{{ number_format($totPerungguAll) }}</td>
                                    <td class="text-center font-mono text-gold">{{ number_format($totMedaliAll) }} Keping</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>

            <!-- TAB 2: DAFTAR KONTINGEN -->
            <div class="tab-pane fade" id="up-kontingen">
                <div class="bento-card p-4">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-md-7">
                            <h4 class="font-combat fw-bold mb-0">DAFTAR KONTINGEN TERDAFTAR ({{ count($contingents) }})</h4>
                            <span class="small font-mono text-muted-custom">Diurutkan berdasarkan jumlah atlet terbanyak</span>
                        </div>
                        <div class="col-md-5">
                            <input type="text" id="upKontSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Cari nama kontingen / sekolah / perguruan...">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="upKontTable">
                            <thead>
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th>Nama Kontingen</th>
                                    @if ($kontHasKategori)
                                        <th class="text-center">Kategori / Kelas</th>
                                    @else
                                        <th class="text-center">Tanding</th>
                                        <th class="text-center">Seni / Jurus</th>
                                    @endif
                                    <th class="text-center">Putra</th>
                                    <th class="text-center">Putri</th>
                                    <th class="text-center">Total Atlet</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($contingents as $idx => $c)
                                    <tr data-text="{{ strtolower($c['name']) }}">
                                        <td class="font-mono text-muted-custom">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold">{{ $c['name'] }}</td>
                                        @if ($kontHasKategori)
                                            <td class="text-center font-mono text-info">{{ number_format($c['kategori'] ?? 0) }}</td>
                                        @else
                                            <td class="text-center font-mono text-primary">{{ number_format($c['tanding'] ?? 0) }}</td>
                                            <td class="text-center font-mono text-warning">{{ number_format($c['seni'] ?? 0) }}</td>
                                        @endif
                                        <td class="text-center font-mono" style="color:#38bdf8;">{{ number_format($c['putra']) }}</td>
                                        <td class="text-center font-mono" style="color:#f472b6;">{{ number_format($c['putri']) }}</td>
                                        <td class="text-center"><span class="badge bg-warning text-dark font-mono px-3 py-2">{{ number_format($c['athletes']) }} Atlet</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: KELAS & KATEGORI -->
            <div class="tab-pane fade" id="up-kelas">
                <div class="bento-card p-4">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-4"><h4 class="font-combat fw-bold mb-0">DAFTAR KELAS &amp; KATEGORI ({{ count($categories) }})</h4></div>
                        <div class="col-md-4 col-lg-2">
                            <select id="upKatJenis" class="form-select form-select-sm bg-dark text-white border-secondary">
                                <option value="all">Semua Jenis</option>
                                <option value="Tanding">Tanding</option>
                                <option value="Seni">Seni / Jurus</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-lg-2">
                            <select id="upKatGender" class="form-select form-select-sm bg-dark text-white border-secondary">
                                <option value="all">Semua Gender</option>
                                <option value="putra">Putra</option>
                                <option value="putri">Putri</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-lg-4">
                            <input type="text" id="upKatSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" placeholder="Cari kelas / jenjang (mis. Pra Remaja, Kelas A)...">
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="upKatTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Jenjang</th>
                                    <th>Jenis</th>
                                    <th>Kelas / Nomor</th>
                                    <th>Gender</th>
                                    <th>Sub Kategori</th>
                                    <th class="text-center">Peserta</th>
                                    <th class="text-center">Partai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $idx => $kat)
                                    @php
                                        $isPutri = str_contains(strtolower($kat['gender']), 'putri');
                                        $gKey = $isPutri ? 'putri' : 'putra';
                                    @endphp
                                    <tr data-jenis="{{ $kat['jenis'] }}" data-gender="{{ $gKey }}" data-text="{{ strtolower($kat['jenjang'] . ' ' . $kat['nama'] . ' ' . $kat['gender'] . ' ' . $kat['sub_kategori']) }}" style="border-left: 3px solid {{ $isPutri ? '#f472b6' : '#38bdf8' }}; background: {{ $isPutri ? 'rgba(244,114,182,0.04)' : 'rgba(56,189,248,0.04)' }};">
                                        <td class="font-mono text-muted-custom">{{ $idx + 1 }}</td>
                                        <td class="small font-mono">{{ $kat['jenjang'] }}</td>
                                        <td><span class="badge {{ $kat['jenis'] === 'Seni' ? 'bg-warning text-dark' : 'bg-primary' }} font-mono">{{ $kat['jenis'] }}</span></td>
                                        <td class="fw-semibold">{{ $kat['nama'] }}</td>
                                        <td>
                                            @if ($isPutri)
                                                <span class="badge rounded-pill font-mono px-3 py-1" style="background:rgba(244,114,182,0.18);color:#f472b6;border:1px solid rgba(244,114,182,0.45);"><i class="fa-solid fa-venus me-1"></i>{{ $kat['gender'] }}</span>
                                            @else
                                                <span class="badge rounded-pill font-mono px-3 py-1" style="background:rgba(56,189,248,0.18);color:#38bdf8;border:1px solid rgba(56,189,248,0.45);"><i class="fa-solid fa-mars me-1"></i>{{ $kat['gender'] }}</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted-custom">{{ $kat['sub_kategori'] ?: '-' }}</td>
                                        <td class="text-center font-mono">{{ $kat['athletes'] }}</td>
                                        <td class="text-center font-mono text-info">{{ $kat['matches'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 4: JADWAL PARTAI TERJADWAL (FORMAT TANDING & JURUS PENCAKSILAT) -->
            @if ($hasJadwalTab)
            <div class="tab-pane fade" id="up-jadwal">
                @include('partials.event-extra-docs', ['event' => $event, 'only' => 'schedules'])
                @if ($matches->count() > 0)
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-crimson rounded-pill px-4 fw-semibold up-sched-tab" data-target="sched-tanding">
                                <i class="fa-solid fa-fist-raised me-1"></i> {{ $isFinished ? 'Hasil Skor Tanding' : 'Jadwal Tanding' }} ({{ number_format($tandingTotal ?? 0) }})
                            </button>
                            <button type="button" class="btn btn-outline-warning rounded-pill px-4 fw-semibold up-sched-tab" data-target="sched-jurus">
                                <i class="fa-solid fa-yin-yang me-1"></i> {{ $isFinished ? 'Hasil Skor Jurus / Seni' : 'Jadwal Jurus / Seni' }} ({{ number_format($jurusTotal ?? 0) }})
                            </button>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <select id="upArenaFilter" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;min-width:170px;">
                                <option value="all">Semua Gelanggang ({{ $arenas->count() }})</option>
                                @foreach ($arenas as $ar)
                                    <option value="{{ $ar }}">{{ $ar }}</option>
                                @endforeach
                            </select>
                            <input type="text" id="upMatchSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:240px;" placeholder="Cari pesilat, kontingen, partai...">
                        </div>
                    </div>

                    <!-- SUB-TAB A: JADWAL TANDING -->
                    <div id="sched-tanding" class="up-sched-pane">
                        @foreach (($tandingByArena ?? []) as $arName => $arMatches)
                            <div class="up-arena-block mb-4" data-arena="{{ $arName }}">
                                <div class="d-flex align-items-center justify-content-between px-3 py-2 rounded-top-3 mb-0" style="background: linear-gradient(90deg, #0f172a 0%, #1e293b 100%); border: 1px solid rgba(255,255,255,0.12); border-bottom: 2px solid #dc2626;">
                                    <span class="badge bg-danger rounded-pill px-3 py-2 font-mono fw-bold text-uppercase">{{ $arName }}</span>
                                    <span class="small font-mono text-muted-custom">{{ count($arMatches) }} Partai Tanding</span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-818 align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="text-center" style="width:7%;">PARTAI</th>
                                                <th class="text-center" style="width:12%;">BABAK</th>
                                                <th class="text-center" style="width:26%;background:#1d4ed8;color:#fff;">SUDUT BIRU</th>
                                                <th class="text-center" style="width:19%;">KATEGORI / KELAS</th>
                                                <th class="text-center" style="width:26%;background:#dc2626;color:#fff;">SUDUT MERAH</th>
                                                <th class="text-center" style="width:5%;background:#1d4ed8;color:#fff;">NILAI</th>
                                                <th class="text-center" style="width:5%;background:#dc2626;color:#fff;">NILAI</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($arMatches as $m)
                                                @php $partaiInt = (int)ltrim((string)$m->match_number, '0') ?: (int)$m->match_number; @endphp
                                                <tr class="up-match-row" data-text="{{ strtolower($partaiInt . ' ' . $m->match_number . ' ' . $m->class_name . ' ' . $m->stage . ' ' . $m->blue_name . ' ' . $m->blue_contingent . ' ' . $m->red_name . ' ' . $m->red_contingent) }}">
                                                    <td class="text-center font-mono fw-bold text-gold">{{ $partaiInt }}</td>
                                                    <td class="text-center small font-mono">
                                                        <div>{{ $m->stage }}</div>
                                                        @if ($m->status === 'finished' && !empty($m->timer_display))
                                                            <div class="text-muted-custom" style="font-size:0.68rem;">{{ $m->timer_display }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="fw-bold text-info">
                                                            {{ $m->blue_name }}
                                                            @if ($m->winner_corner === 'blue')<span class="badge bg-warning text-dark ms-1 font-mono" style="font-size:0.65rem;">WIN</span>@endif
                                                        </div>
                                                        <div class="small text-muted-custom">{{ $m->blue_contingent }}</div>
                                                    </td>
                                                    @php
                                                        $clsParts = explode(' · ', (string)$m->class_name, 2);
                                                        $clsTop = $clsParts[0] ?? $m->class_name;
                                                        $clsBot = $clsParts[1] ?? '';
                                                    @endphp
                                                    <td class="text-center small">
                                                        <div class="fw-semibold">{{ $clsTop }}</div>
                                                        @if ($clsBot !== '')<div class="text-muted-custom font-mono" style="font-size:0.72rem;">{{ $clsBot }}</div>@endif
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="fw-bold text-crimson">
                                                            {{ $m->red_name }}
                                                            @if ($m->winner_corner === 'red')<span class="badge bg-warning text-dark ms-1 font-mono" style="font-size:0.65rem;">WIN</span>@endif
                                                        </div>
                                                        <div class="small text-muted-custom">{{ $m->red_contingent }}</div>
                                                    </td>
                                                    @if ($m->status === 'finished')
                                                        <td class="text-center font-mono fw-bold {{ $m->winner_corner === 'blue' ? 'text-gold' : 'text-info' }}">{{ $m->blue_score }}</td>
                                                        <td class="text-center font-mono fw-bold {{ $m->winner_corner === 'red' ? 'text-gold' : 'text-crimson' }}">{{ $m->red_score }}</td>
                                                    @else
                                                        <td class="text-center font-mono text-muted-custom">&mdash;</td>
                                                        <td class="text-center font-mono text-muted-custom">&mdash;</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- SUB-TAB B: JADWAL JURUS / SENI (PER KELAS & POOL SEPERTI PENCAKSILAT) -->
                    <div id="sched-jurus" class="up-sched-pane" style="display:none;">
                        @foreach (($jurusByArena ?? []) as $arName => $groups)
                            <div class="up-arena-block mb-4" data-arena="{{ $arName }}">
                                <div class="text-center py-2 px-3 rounded-3 mb-3" style="background: linear-gradient(90deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); border: 1px solid rgba(255,255,255,0.12); border-bottom: 2px solid #dc2626;">
                                    <span class="badge bg-danger rounded-pill px-4 py-2 font-mono fw-bold text-uppercase fs-6">{{ $arName }}</span>
                                </div>

                                @foreach ($groups as $poolHeading => $poolMatches)
                                    <div class="up-jurus-group mb-4">
                                        <div class="text-center fw-bold font-display py-2 px-3 rounded-top-3 text-gold" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12); border-bottom: none; letter-spacing: 0.4px;">
                                            {{ $poolHeading }}
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-818 align-middle mb-0" style="border: 1px solid rgba(255,255,255,0.12);">
                                                <thead>
                                                    <tr>
                                                        <th class="text-center" style="width:8%;background:#1e3a5f;">PARTAI</th>
                                                        <th class="text-center" style="width:32%;background:#1e3a5f;">NAMA</th>
                                                        <th class="text-center" style="width:30%;background:#1e3a5f;">KONTINGEN</th>
                                                        <th class="text-center" style="width:10%;background:#1e3a5f;">WAKTU</th>
                                                        <th class="text-center" style="width:10%;background:#1e3a5f;">NILAI</th>
                                                        <th class="text-center" style="width:10%;background:#1e3a5f;">KET</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($poolMatches as $m)
                                                        @php $partaiInt = (int)ltrim((string)$m->match_number, '0') ?: (int)$m->match_number; @endphp
                                                        <tr class="up-match-row" data-text="{{ strtolower($partaiInt . ' ' . $m->match_number . ' ' . $poolHeading . ' ' . $m->blue_name . ' ' . $m->blue_contingent) }}">
                                                            <td class="text-center font-mono fw-bold text-gold">{{ $partaiInt }}</td>
                                                            <td class="text-center fw-bold">{{ strtoupper($m->blue_name) }}</td>
                                                            <td class="text-center small text-muted-custom">{{ strtoupper($m->blue_contingent) }}</td>
                                                            <td class="text-center font-mono text-muted-custom">&mdash;</td>
                                                            @if ($m->status === 'finished')
                                                                <td class="text-center font-mono fw-bold text-gold">{{ $m->blue_score }}</td>
                                                                <td class="text-center small font-mono">
                                                                    @if (str_contains((string)$m->timer_display, 'Emas'))
                                                                        <span class="badge bg-warning text-dark">Emas</span>
                                                                    @elseif (str_contains((string)$m->timer_display, 'Perak'))
                                                                        <span class="badge bg-secondary">Perak</span>
                                                                    @elseif (str_contains((string)$m->timer_display, 'Perunggu'))
                                                                        <span class="badge bg-danger bg-opacity-75">Perunggu</span>
                                                                    @else
                                                                        <span class="text-muted-custom">Selesai</span>
                                                                    @endif
                                                                </td>
                                                            @else
                                                                <td class="text-center font-mono text-muted-custom">&mdash;</td>
                                                                <td class="text-center font-mono text-muted-custom">&mdash;</td>
                                                            @endif
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
            @endif
            @if (!empty($proposal))
            <!-- TAB PROPOSAL & INFORMASI PANITIA -->
            <div class="tab-pane fade" id="up-proposal">
                <div class="row g-4">
                    <div class="col-lg-7">
                        @if (!empty($proposal['timeline']))
                        <div class="bento-card p-4 mb-4">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-timeline text-info me-2"></i>JADWAL &amp; TAHAPAN KEGIATAN</h5>
                            <div class="row g-3">
                                @foreach ($proposal['timeline'] as $idx => $tl)
                                    <div class="col-md-6">
                                        <div class="p-3 rounded-3 h-100" style="background: rgba(15,23,42,0.55); border: 1px solid rgba(255,255,255,0.08);">
                                            <div class="small font-mono text-crimson fw-bold mb-1">0{{ $idx + 1 }} · {{ strtoupper($tl['label']) }}</div>
                                            <div class="fw-bold mb-1">{{ $tl['date'] }}</div>
                                            <div class="small text-muted-custom">{{ $tl['note'] }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        @if (!empty($proposal['fees']))
                        <div class="bento-card p-4 mb-4">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-receipt text-warning me-2"></i>BIAYA PENDAFTARAN &amp; REKENING</h5>
                            <div class="table-responsive mb-3">
                                <table class="table table-818 align-middle mb-0">
                                    <thead>
                                        <tr><th>Kategori Pertandingan</th><th class="text-end">Biaya</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($proposal['fees'] as $fee)
                                            <tr>
                                                <td class="fw-semibold">{{ $fee['kategori'] }}</td>
                                                <td class="text-end font-mono fw-bold text-gold">{{ $fee['biaya'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if (!empty($event->bank_acc))
                                <div class="p-3 rounded-3 small font-mono" style="background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.28);">
                                    <span class="text-info fw-bold">{{ $event->bank_name }}</span> &middot;
                                    No. Rek: <strong class="text-white">{{ $event->bank_acc }}</strong> &middot;
                                    a.n. {{ $event->bank_holder }}
                                </div>
                            @endif
                        </div>
                        @endif
                    </div>

                    <div class="col-lg-5">
                        @if (!empty($proposal['contacts']))
                        <div class="bento-card p-4 mb-4">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-brands fa-whatsapp text-success me-2"></i>KONTAK PANITIA</h5>
                            <ul class="list-unstyled small mb-3 d-flex flex-column gap-2">
                                @foreach ($proposal['contacts'] as $ct)
                                    <li class="d-flex justify-content-between gap-2">
                                        <span><strong class="text-white">{{ $ct['name'] }}</strong> <span class="text-muted-custom">({{ $ct['role'] }})</span></span>
                                        <span class="font-mono text-info">{{ $ct['phone'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            @if (!empty($proposal['secretariat']))
                                <div class="small text-muted-custom pt-2 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-location-dot text-crimson me-1"></i><strong>Sekretariat:</strong> {{ $proposal['secretariat'] }}
                                </div>
                            @endif
                        </div>
                        @endif

                        <div class="bento-card p-4">
                            <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-folder-open text-gold me-2"></i>DOKUMEN RESMI (PDF)</h5>
                            <div class="d-grid gap-2">
                                @if (!empty($proposal['proposal_pdf']))
                                    <a href="{{ asset($proposal['proposal_pdf']) }}" target="_blank" rel="noopener" class="btn btn-crimson rounded-pill fw-semibold">
                                        <i class="fa-solid fa-file-pdf me-2"></i>Unduh Proposal Kejuaraan (PDF)
                                    </a>
                                @endif
                                @if (!empty($proposal['report_pdf']))
                                    <a href="{{ asset($proposal['report_pdf']) }}" target="_blank" rel="noopener" class="btn btn-outline-info rounded-pill fw-semibold">
                                        <i class="fa-solid fa-file-lines me-2"></i>Unduh Report Data &amp; Rekapitulasi (PDF)
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Filter Kontingen
    const kontSearch = document.getElementById('upKontSearch');
    const kontRows = document.querySelectorAll('#upKontTable tbody tr');
    if (kontSearch) {
        kontSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            kontRows.forEach(tr => {
                tr.style.display = (!q || tr.dataset.text.includes(q)) ? '' : 'none';
            });
        });
    }
    // Filter Kategori
    const katJenis = document.getElementById('upKatJenis');
    const katGender = document.getElementById('upKatGender');
    const katSearch = document.getElementById('upKatSearch');
    const katRows = document.querySelectorAll('#upKatTable tbody tr');
    function filterKat() {
        const j = katJenis.value;
        const g = katGender ? katGender.value : 'all';
        const q = katSearch.value.trim().toLowerCase();
        katRows.forEach(tr => {
            const okJ = (j === 'all' || tr.dataset.jenis === j);
            const okG = (g === 'all' || tr.dataset.gender === g);
            const okQ = (!q || tr.dataset.text.includes(q));
            tr.style.display = (okJ && okG && okQ) ? '' : 'none';
        });
    }
    if (katJenis && katSearch) {
        katJenis.addEventListener('change', filterKat);
        if (katGender) katGender.addEventListener('change', filterKat);
        katSearch.addEventListener('input', filterKat);
    }

    // Sub-tab Jadwal Tanding vs Jurus
    const schedBtns = document.querySelectorAll('.up-sched-tab');
    const schedPanes = document.querySelectorAll('.up-sched-pane');
    schedBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.dataset.target;
            schedBtns.forEach(b => {
                if (b.dataset.target === target) {
                    b.className = (target === 'sched-jurus')
                        ? 'btn btn-warning text-dark rounded-pill px-4 fw-semibold up-sched-tab'
                        : 'btn btn-crimson rounded-pill px-4 fw-semibold up-sched-tab';
                } else {
                    b.className = (b.dataset.target === 'sched-jurus')
                        ? 'btn btn-outline-warning rounded-pill px-4 fw-semibold up-sched-tab'
                        : 'btn btn-outline-danger rounded-pill px-4 fw-semibold up-sched-tab';
                }
            });
            schedPanes.forEach(p => {
                p.style.display = (p.id === target) ? '' : 'none';
            });
        });
    });

    // Filter Jadwal Partai (Gelanggang + Search)
    const arSel = document.getElementById('upArenaFilter');
    const mSearch = document.getElementById('upMatchSearch');
    function filterMatches() {
        const ar = arSel ? arSel.value : 'all';
        const q = mSearch ? mSearch.value.trim().toLowerCase() : '';

        document.querySelectorAll('.up-arena-block').forEach(block => {
            const okA = (ar === 'all' || block.dataset.arena === ar);
            block.style.display = okA ? '' : 'none';
            if (!okA) return;

            block.querySelectorAll('tr.up-match-row').forEach(tr => {
                const okQ = (!q || tr.dataset.text.includes(q));
                tr.style.display = okQ ? '' : 'none';
            });

            // Hide empty Jurus pool groups when searching
            block.querySelectorAll('.up-jurus-group').forEach(grp => {
                const anyVisible = Array.from(grp.querySelectorAll('tr.up-match-row')).some(tr => tr.style.display !== 'none');
                grp.style.display = anyVisible ? '' : 'none';
            });
        });
    }
    if (arSel) arSel.addEventListener('change', filterMatches);
    if (mSearch) mSearch.addEventListener('input', filterMatches);

    // Tab Rekap Medali & Filter Kontingen Medali
    const medalTabs = document.querySelectorAll('#upMedalTabs [data-mcat]');
    const medalPanes = document.querySelectorAll('.up-medal-pane');
    const medalSearch = document.getElementById('upMedalSearch');
    medalTabs.forEach(btn => {
        btn.addEventListener('click', function () {
            const target = this.dataset.mcat;
            medalTabs.forEach(b => {
                b.classList.toggle('btn-crimson', b.dataset.mcat === target);
                b.classList.toggle('btn-outline-light-custom', b.dataset.mcat !== target);
            });
            medalPanes.forEach(p => {
                p.style.display = (p.id === target) ? '' : 'none';
            });
        });
    });
    if (medalSearch) {
        medalSearch.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.up-medal-table tbody tr').forEach(tr => {
                tr.style.display = (!q || (tr.dataset.text || '').includes(q)) ? '' : 'none';
            });
        });
    }

    // Filter Daftar Peraih Medali (Atlet)
    const wJenjang = document.getElementById('upWinnerJenjang');
    const wSearch = document.getElementById('upWinnerSearch');
    function filterWinners() {
        const j = wJenjang ? wJenjang.value : 'all';
        const q = wSearch ? wSearch.value.trim().toLowerCase() : '';
        document.querySelectorAll('#upWinnerTable tbody tr').forEach(tr => {
            const okJ = (j === 'all' || tr.dataset.jenjang === j);
            const okQ = (!q || (tr.dataset.text || '').includes(q));
            tr.style.display = (okJ && okQ) ? '' : 'none';
        });
    }
    if (wJenjang) wJenjang.addEventListener('change', filterWinners);
    if (wSearch) wSearch.addEventListener('input', filterWinners);
});
</script>
@endsection
