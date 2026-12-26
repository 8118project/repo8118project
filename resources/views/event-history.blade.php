@extends('layouts.app')
@section('title', 'History Event — ' . $event->title)

@section('content')
@php
    $totAtlet = max(1, (int)$event->athletes_count);
    $pctTanding = round(($stats['tanding'] / $totAtlet) * 100);
    $pctSeni = 100 - $pctTanding;
    $pctPutra = round(($stats['putra'] / $totAtlet) * 100);
    $pctPutri = 100 - $pctPutra;
@endphp
<section class="py-4">
    <div class="container-1440">
        <a href="{{ route('live-schedule') }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Live Schedule &amp; History Event
        </a>

        <!-- History Event Hero -->
        <div class="bento-card p-3 p-md-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow" style="width:92px;height:92px;padding:8px;background:{{ $event->has_custom_logo ? 'rgba(255,255,255,0.95)' : 'rgba(15,23,42,0.55)' }};border:2px solid rgba(255,255,255,0.25);">
                    <img src="{{ $event->logo_url }}" alt="Logo {{ $event->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-success rounded-pill px-3 py-1 font-mono"><i class="fa-solid fa-flag-checkered me-1"></i>HISTORY EVENT · SELESAI</span>
                        <span class="badge bg-dark bg-opacity-75 font-mono px-2 py-1">{{ $event->level }}</span>
                    </div>
                    <h1 class="font-combat fw-bold fs-1 mb-1">{{ $event->title }}</h1>
                    <p class="small opacity-75 mb-2" style="max-width:780px;">{{ $event->description }}</p>
                    <div class="small opacity-75">
                        <i class="fa-solid fa-calendar text-gold me-1"></i>{{ $event->date_display }} &middot;
                        <i class="fa-solid fa-location-dot text-gold ms-2 me-1"></i>{{ $event->venue }}
                    </div>
                </div>
            </div>
        </div>

        @include('partials.event-extra-docs', ['event' => $event])

        <style>
            .event-tabs-bar {
                display: grid;
                grid-template-columns: repeat(var(--tab-cols, 5), minmax(0, 1fr));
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
                    grid-template-columns: repeat(3, minmax(0, 1fr));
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

        <!-- 5 Navigation Tabs (Dynamic Symmetrical Grid) -->
        <ul class="nav nav-pills mb-4 event-tabs-bar" style="--tab-cols: 5;" role="tablist">
            <li class="nav-item"><button class="nav-link active rounded-3" data-bs-toggle="pill" data-bs-target="#hist-stats" type="button"><i class="fa-solid fa-chart-pie"></i><span>1. Statistik</span></button></li>
            <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#hist-juara" type="button"><i class="fa-solid fa-trophy"></i><span>2. Daftar Juara ({{ count($winners) }})</span></button></li>
            <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#hist-medali" type="button"><i class="fa-solid fa-medal"></i><span>3. Rekapan Medali ({{ count($medals) }})</span></button></li>
            <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#hist-bagan" type="button"><i class="fa-solid fa-sitemap"></i><span>4. Bagan ({{ count($bracketsByClass) }} Kelas)</span></button></li>
            <li class="nav-item"><button class="nav-link rounded-3" data-bs-toggle="pill" data-bs-target="#hist-matches" type="button"><i class="fa-solid fa-list-check"></i><span>5. Hasil Scoring ({{ $matches->count() }})</span></button></li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: STATISTIK PESERTA -->
            <div class="tab-pane fade show active" id="hist-stats">
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3"><div class="bento-card p-4 text-center"><div class="small font-mono text-muted-custom">TOTAL PESERTA</div><div class="font-combat fw-bold display-5 text-gold">{{ number_format($event->athletes_count) }}</div><div class="small text-muted-custom">Pesilat Terdaftar</div></div></div>
                    <div class="col-6 col-lg-3"><div class="bento-card p-4 text-center"><div class="small font-mono text-muted-custom">KONTINGEN</div><div class="font-combat fw-bold display-5 text-info">{{ $event->contingents_count }}</div><div class="small text-muted-custom">Kabupaten / Kota</div></div></div>
                    <div class="col-6 col-lg-3"><div class="bento-card p-4 text-center"><div class="small font-mono text-muted-custom">TOTAL PARTAI</div><div class="font-combat fw-bold display-5 text-crimson">{{ number_format($stats['total_matches']) }}</div><div class="small text-muted-custom">Partai Selesai</div></div></div>
                    <div class="col-6 col-lg-3"><div class="bento-card p-4 text-center"><div class="small font-mono text-muted-custom">KELAS / NOMOR</div><div class="font-combat fw-bold display-5 text-success">{{ $stats['brackets'] ?? 22 }}</div><div class="small text-muted-custom">Tanding &amp; Jurus</div></div></div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold fs-4 mb-3">DISTRIBUSI KATEGORI</h5>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1"><span>Kategori Tanding</span><strong class="font-mono text-info">{{ number_format($stats['tanding']) }} Atlet ({{ $pctTanding }}%)</strong></div>
                                <div class="progress" style="height:10px;"><div class="progress-bar bg-primary" style="width:{{ $pctTanding }}%"></div></div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between small mb-1"><span>Kategori Seni / Jurus (Tunggal, Ganda, Regu)</span><strong class="font-mono text-gold">{{ number_format($stats['seni']) }} Atlet ({{ $pctSeni }}%)</strong></div>
                                <div class="progress" style="height:10px;"><div class="progress-bar bg-warning" style="width:{{ $pctSeni }}%"></div></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="bento-card p-4 h-100">
                            <h5 class="font-combat fw-bold fs-4 mb-3">KOMPOSISI PUTRA &amp; PUTRI</h5>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1"><span>Pesilat Putra</span><strong class="font-mono text-crimson">{{ number_format($stats['putra']) }} Atlet ({{ $pctPutra }}%)</strong></div>
                                <div class="progress" style="height:10px;"><div class="progress-bar bg-danger" style="width:{{ $pctPutra }}%"></div></div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between small mb-1"><span>Pesilat Putri</span><strong class="font-mono text-success">{{ number_format($stats['putri']) }} Atlet ({{ $pctPutri }}%)</strong></div>
                                <div class="progress" style="height:10px;"><div class="progress-bar bg-success" style="width:{{ $pctPutri }}%"></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: DAFTAR JUARA (FILTER KATEGORI + MEDALI + SEARCH) -->
            <div class="tab-pane fade" id="hist-juara">
                <div class="bento-card overflow-hidden">
                    <div class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm" id="winnerRankFilter">
                                <button type="button" class="btn btn-crimson" data-rank="all">Semua ({{ count($winners) }})</button>
                                <button type="button" class="btn btn-outline-light" data-rank="1">Juara 1 Emas</button>
                                <button type="button" class="btn btn-outline-light" data-rank="2">Juara 2 Perak</button>
                                <button type="button" class="btn btn-outline-light" data-rank="3">Juara 3 Bersama</button>
                            </div>
                            @if (!empty($catCounts))
                                <select id="winnerCatSelect" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;">
                                    <option value="all">Semua Kategori</option>
                                    @foreach ($catCounts as $cName => $cQty)
                                        <option value="{{ $cName }}">{{ $cName }} ({{ $cQty }})</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <input type="text" id="juaraSearch" class="form-control form-control-sm bg-dark text-white border-secondary" style="max-width:250px;" placeholder="Cari atlet, kontingen, atau kelas...">
                    </div>
                    <div class="table-responsive" style="max-height:560px; overflow-y:auto;">
                        <table class="table table-sm table-818" id="histJuaraTable">
                            <thead><tr><th>No</th><th>Nama Atlet</th><th>Kontingen</th><th>Kategori</th><th>Kelas</th><th>Medali</th></tr></thead>
                            <tbody>
                                @foreach ($winners as $idx => $w)
                                    <tr data-rank="{{ $w['rank'] }}" data-cat="{{ $w['cat_group'] ?? strtoupper($w['kategori']) }}">
                                        <td class="font-mono">{{ $idx + 1 }}</td>
                                        <td class="fw-bold">{{ $w['name'] }}</td>
                                        <td class="small text-muted-custom">{{ $w['contingent'] }}</td>
                                        <td><span class="badge bg-secondary bg-opacity-25 font-mono">{{ $w['cat_group'] ?? $w['kategori'] }}</span></td>
                                        <td class="small font-mono">KELAS {{ $w['kelas'] }} {{ $w['gender'] }}</td>
                                        <td>
                                            <span class="badge {{ $w['rank'] == 1 ? 'bg-warning text-dark' : ($w['rank'] == 2 ? 'bg-secondary' : 'bg-danger') }}">
                                                {{ $w['medal'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 3: REKAPAN MEDALI (KLASIFIKASI PER KATEGORI + KESELURUHAN) -->
            <div class="tab-pane fade" id="hist-medali">
                <div class="bento-card p-3 p-md-4 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="font-combat fw-bold fs-4 mb-0">KLASIFIKASI REKAPAN MEDALI BERDASARKAN KATEGORI</h5>
                            <div class="small text-muted-custom">Pilih kategori usia / kelompok untuk melihat klasemen Juara Umum masing-masing kategori.</div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2" id="medalCatPills">
                        <button type="button" class="btn btn-sm btn-crimson rounded-3 px-3 fw-semibold" data-mcat="mcat-all">
                            Semua Kategori (Keseluruhan)
                        </button>
                        @foreach (array_keys($medalsByCategory ?? []) as $mcIdx => $mcName)
                            <button type="button" class="btn btn-sm btn-outline-light-custom rounded-3 px-3 fw-semibold" data-mcat="mcat-{{ $mcIdx }}">
                                {{ $mcName }} ({{ count($medalsByCategory[$mcName]) }})
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Overall Medal Table -->
                <div class="bento-card overflow-hidden medal-cat-pane" id="mcat-all">
                    <div class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                        <h6 class="font-combat fw-bold fs-5 mb-0 text-gold">REKAPAN MEDALI KESELURUHAN (SEMUA KATEGORI)</h6>
                        <span class="badge bg-dark border border-secondary font-mono">{{ count($medals) }} Kontingen</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818">
                            <thead><tr><th>Peringkat</th><th>Kontingen</th><th class="text-center text-gold">Emas</th><th class="text-center">Perak</th><th class="text-center">Perunggu</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @foreach ($medals as $m)
                                    <tr>
                                        <td class="font-mono fw-bold">#{{ $m['rank'] }}</td>
                                        <td class="fw-semibold">{{ $m['contingent'] }}</td>
                                        <td class="text-center font-mono fw-bold text-gold">{{ $m['gold'] }}</td>
                                        <td class="text-center font-mono">{{ $m['silver'] }}</td>
                                        <td class="text-center font-mono">{{ $m['bronze'] }}</td>
                                        <td class="text-end font-mono fw-bold">{{ $m['gold'] + $m['silver'] + $m['bronze'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Per-Category Medal Tables -->
                @foreach (($medalsByCategory ?? []) as $mcName => $mcRows)
                    @php $mcIdx = array_search($mcName, array_keys($medalsByCategory), true); @endphp
                    <div class="bento-card overflow-hidden medal-cat-pane" id="mcat-{{ $mcIdx }}" style="display:none;">
                        <div class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
                            <h6 class="font-combat fw-bold fs-5 mb-0 text-gold">JUARA UMUM KATEGORI: {{ $mcName }}</h6>
                            <span class="badge bg-dark border border-secondary font-mono">{{ count($mcRows) }} Kontingen</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-818">
                                <thead><tr><th>Peringkat</th><th>Kontingen</th><th class="text-center text-gold">Emas</th><th class="text-center">Perak</th><th class="text-center">Perunggu</th><th class="text-end">Total</th></tr></thead>
                                <tbody>
                                    @foreach ($mcRows as $m)
                                        <tr>
                                            <td class="font-mono fw-bold">
                                                @if ($m['rank'] === 1)
                                                    <span class="badge bg-warning text-dark">#1 JUARA UMUM</span>
                                                @else
                                                    #{{ $m['rank'] }}
                                                @endif
                                            </td>
                                            <td class="fw-semibold">{{ $m['contingent'] }}</td>
                                            <td class="text-center font-mono fw-bold text-gold">{{ $m['gold'] }}</td>
                                            <td class="text-center font-mono">{{ $m['silver'] }}</td>
                                            <td class="text-center font-mono">{{ $m['bronze'] }}</td>
                                            <td class="text-end font-mono fw-bold">{{ $m['gold'] + $m['silver'] + $m['bronze'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- TAB 4: BAGAN PERTANDINGAN (INTERAKTIF PER KELAS) -->
            <div class="tab-pane fade" id="hist-bagan">
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                        <div>
                            <h5 class="font-combat fw-bold fs-4 mb-0">BAGAN PERTANDINGAN PER KELAS</h5>
                            <div class="small text-muted-custom">Pilih kelas untuk melihat alur pertandingan dari Penyisihan hingga Final beserta skor akhirnya.</div>
                        </div>
                        <select id="bracketClassSelect" class="form-select form-select-sm bg-dark text-white border-secondary" style="max-width: 340px;">
                            <option value="all" selected>Semua Kelas ({{ count($bracketsByClass) }} Bagan)</option>
                            @foreach (array_keys($bracketsByClass) as $idx => $clsName)
                                <option value="bcls-{{ $idx }}">{{ $clsName }}</option>
                            @endforeach
                        </select>
                    </div>

                    @forelse ($bracketsByClass as $clsName => $rounds)
                        @php
                            $bIdx = array_search($clsName, array_keys($bracketsByClass), true);
                            $lastRoundKey = array_key_last($rounds);
                            $finalMatches = $rounds[$lastRoundKey] ?? [];
                            $finalMatch = !empty($finalMatches) ? (array)$finalMatches[0] : null;
                            $champName = '';
                            $champKont = '';
                            if ($finalMatch) {
                                $wc = $finalMatch['winner_corner'] ?? null;
                                if ($wc === 'blue') { $champName = $finalMatch['blue_name'] ?? ''; $champKont = $finalMatch['blue_contingent'] ?? ''; }
                                elseif ($wc === 'red') { $champName = $finalMatch['red_name'] ?? ''; $champKont = $finalMatch['red_contingent'] ?? ''; }
                            }
                        @endphp
                        <div class="bracket-class-pane mb-4 pb-4 border-bottom border-secondary border-opacity-25" id="bcls-{{ $bIdx }}">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-combat fw-bold fs-5 mb-0 text-gold"><i class="fa-solid fa-sitemap text-crimson me-2"></i>{{ $clsName }}</h6>
                                <span class="badge bg-dark border border-secondary font-mono">{{ count($rounds) }} Babak</span>
                            </div>
                            <div class="overflow-auto pb-2">
                                <div class="bracket-tree-stage position-relative d-inline-flex align-items-stretch" style="gap: 44px; min-width: 100%; padding: 6px 4px;">
                                    <svg class="bracket-svg-layer position-absolute top-0 start-0 w-100 h-100" style="pointer-events:none; z-index:1;"></svg>

                                    @foreach ($rounds as $roundNum => $rMatches)
                                        @php
                                            $firstInRound = (array)$rMatches[0];
                                            $stageTitle = $firstInRound['stage'] ?? ('Babak ' . $roundNum);
                                        @endphp
                                        <div class="d-flex flex-column position-relative" style="width: 245px; flex-shrink: 0; z-index: 2;">
                                            <div class="badge bg-dark border border-warning border-opacity-50 text-gold font-mono mb-3 py-2 w-100 text-uppercase">
                                                {{ $stageTitle }}
                                            </div>
                                            <div class="d-flex flex-column justify-content-around flex-grow-1 gap-3">
                                                @foreach ($rMatches as $bmRaw)
                                                    @php
                                                        $bm = is_array($bmRaw) ? $bmRaw : $bmRaw->toArray();
                                                        $wc = $bm['winner_corner'] ?? null;
                                                        $blueLose = ($wc === 'red');
                                                        $redLose  = ($wc === 'blue');
                                                        $mId = $bm['id'] ?? '';
                                                        $nextId = $bm['next_match_id'] ?? '';
                                                    @endphp
                                                    <div class="bracket-node-card rounded-3 overflow-hidden shadow-sm"
                                                         data-match-id="{{ $mId }}"
                                                         data-next-id="{{ $nextId }}"
                                                         data-win-slot="{{ $bm['winner_to_slot'] ?? '' }}"
                                                         style="background: var(--bg-card-solid); border: 1px solid var(--border-hairline);">
                                                        <div class="d-flex justify-content-between align-items-center px-2 py-2 border-start border-4 border-primary {{ $wc === 'blue' ? 'bg-success bg-opacity-10 fw-bold' : ($blueLose ? 'opacity-50' : '') }}" style="border-bottom: 1px solid var(--border-hairline);">
                                                            <div class="text-truncate pe-2" style="max-width:185px;">
                                                                <div class="small text-truncate {{ $blueLose ? 'text-decoration-line-through' : '' }}">{{ $bm['blue_name'] ?? '-' }}</div>
                                                                <div class="text-muted-custom text-truncate {{ $blueLose ? 'text-decoration-line-through' : '' }}" style="font-size:10px">{{ $bm['blue_contingent'] ?? '' }}</div>
                                                            </div>
                                                            <span class="font-mono fw-bold {{ $wc === 'blue' ? 'text-gold' : ($blueLose ? 'text-muted-custom text-decoration-line-through' : 'text-info') }}">{{ $bm['blue_score'] ?? 0 }}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between align-items-center px-2 py-2 border-start border-4 border-danger {{ $wc === 'red' ? 'bg-success bg-opacity-10 fw-bold' : ($redLose ? 'opacity-50' : '') }}">
                                                            <div class="text-truncate pe-2" style="max-width:185px;">
                                                                <div class="small text-truncate {{ $redLose ? 'text-decoration-line-through' : '' }}">{{ $bm['red_name'] ?? '-' }}</div>
                                                                <div class="text-muted-custom text-truncate {{ $redLose ? 'text-decoration-line-through' : '' }}" style="font-size:10px">{{ $bm['red_contingent'] ?? '' }}</div>
                                                            </div>
                                                            <span class="font-mono fw-bold {{ $wc === 'red' ? 'text-gold' : ($redLose ? 'text-muted-custom text-decoration-line-through' : 'text-danger') }}">{{ $bm['red_score'] ?? 0 }}</span>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                    @if ($champName !== '')
                                        <div class="d-flex flex-column position-relative" style="width: 220px; flex-shrink: 0; z-index: 2;">
                                            <div class="badge bg-warning text-dark font-mono mb-3 py-2 w-100 fw-bold">
                                                <i class="fa-solid fa-crown me-1"></i>JUARA 1 (EMAS)
                                            </div>
                                            <div class="d-flex flex-column justify-content-around flex-grow-1">
                                                <div class="bracket-champ-card p-3 rounded-3 text-center"
                                                     data-final-id="{{ $finalMatch['id'] ?? '' }}"
                                                     style="background: linear-gradient(135deg, rgba(245,158,11,0.2), rgba(225,29,72,0.12)); border: 1.5px solid rgba(245,158,11,0.65);">
                                                    <div class="font-mono text-gold fw-bold" style="font-size:10px;">CHAMPION</div>
                                                    <div class="fw-bold small mt-1">{{ $champName }}</div>
                                                    <div class="text-muted-custom" style="font-size:11px;">{{ $champKont }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted-custom py-4">Belum ada data bagan pertandingan.</div>
                    @endforelse
                </div>
            </div>

            <!-- TAB 5: HASIL SCORING TANDING & JURUS (FORMAT ACUAN 818PROJECT) -->
            <div class="tab-pane fade" id="hist-matches">
                @php
                    $hTandingTot = $tandingTotal ?? 0;
                    $hJurusTot   = $jurusTotal ?? 0;
                    $defaultJurusOnly = ($hTandingTot === 0 && $hJurusTot > 0);
                    $mLookup = $medalLookup ?? [];

                    $findMedal = function ($name, $cont) use ($mLookup) {
                        $nm = strtoupper(trim((string)$name));
                        $kt = strtoupper(trim((string)$cont));
                        if ($nm === '' || $nm === '-' || $nm === 'BYE') return 0;
                        if (isset($mLookup[$nm . '|' . $kt])) return (int)$mLookup[$nm . '|' . $kt];
                        if (isset($mLookup[$nm])) return (int)$mLookup[$nm];
                        return 0;
                    };

                    $renderMedalBadge = function (int $rank): string {
                        if ($rank === 1) {
                            return '<span class="badge rounded-pill font-mono px-2 py-1" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#0f172a;font-weight:800;font-size:0.7rem;">&#129351; EMAS</span>';
                        }
                        if ($rank === 2) {
                            return '<span class="badge rounded-pill font-mono px-2 py-1" style="background:linear-gradient(135deg,#e2e8f0,#94a3b8);color:#0f172a;font-weight:800;font-size:0.7rem;">&#129352; PERAK</span>';
                        }
                        if ($rank === 3) {
                            return '<span class="badge rounded-pill font-mono px-2 py-1" style="background:linear-gradient(135deg,#d97706,#92400e);color:#fff;font-weight:800;font-size:0.7rem;">&#129353; PERUNGGU</span>';
                        }
                        return '';
                    };
                @endphp
                <div class="bento-card p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn {{ !$defaultJurusOnly ? 'btn-crimson' : 'btn-outline-danger' }} rounded-pill px-4 fw-semibold hist-sched-tab" data-target="hist-sched-tanding">
                                <i class="fa-solid fa-fist-raised me-1"></i> Hasil Tanding ({{ number_format($hTandingTot) }})
                            </button>
                            <button type="button" class="btn {{ $defaultJurusOnly ? 'btn-warning text-dark' : 'btn-outline-warning' }} rounded-pill px-4 fw-semibold hist-sched-tab" data-target="hist-sched-jurus">
                                <i class="fa-solid fa-yin-yang me-1"></i> Hasil Jurus / Seni ({{ number_format($hJurusTot) }})
                            </button>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if (!empty($catCounts))
                                <select id="histCatFilter" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;min-width:170px;">
                                    <option value="all">Semua Klasifikasi</option>
                                    @foreach ($catCounts as $cName => $cQty)
                                        <option value="{{ strtolower($cName) }}">{{ $cName }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @if (($arenas ?? collect())->count() > 1)
                                <select id="histArenaFilter" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;min-width:160px;">
                                    <option value="all">Semua Gelanggang ({{ $arenas->count() }})</option>
                                    @foreach ($arenas as $ar)
                                        <option value="{{ $ar }}">{{ $ar }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <input type="text" id="matchSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="width:230px;" placeholder="Cari pesilat, kontingen, kelas...">
                        </div>
                    </div>

                    <!-- SUB-TAB A: HASIL TANDING -->
                    <div id="hist-sched-tanding" class="hist-sched-pane" style="{{ $defaultJurusOnly ? 'display:none;' : '' }}">
                        @forelse (($tandingByArena ?? []) as $arName => $arMatches)
                            <div class="hist-arena-block mb-4" data-arena="{{ $arName }}">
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
                                                @php
                                                    $partaiInt = (int)ltrim((string)$m->match_number, '0') ?: (int)$m->match_number;
                                                    $mBlueLose = ($m->winner_corner === 'red');
                                                    $mRedLose  = ($m->winner_corner === 'blue');
                                                    $stgUp = strtoupper(trim((string)$m->stage));
                                                    $isQuarter = str_contains($stgUp, 'PEREMPAT') || str_contains($stgUp, 'QUARTER') || str_contains($stgUp, '1/4') || str_contains($stgUp, 'DELAPAN') || str_contains($stgUp, '1/8');
                                                    $isSemi = str_contains($stgUp, 'SEMI') || str_contains($stgUp, '1/2');
                                                    $isFinal = str_contains($stgUp, 'FINAL') && !$isSemi && !$isQuarter;
                                                    $bMedal = 0; $rMedal = 0;
                                                    if ($isFinal) {
                                                        if ($m->winner_corner === 'blue') { $bMedal = 1; $rMedal = 2; }
                                                        elseif ($m->winner_corner === 'red') { $rMedal = 1; $bMedal = 2; }
                                                        else { $bMedal = $findMedal($m->blue_name, $m->blue_contingent); $rMedal = $findMedal($m->red_name, $m->red_contingent); }
                                                    } elseif ($isSemi) {
                                                        if ($m->winner_corner === 'blue') { $rMedal = 3; }
                                                        elseif ($m->winner_corner === 'red') { $bMedal = 3; }
                                                    }
                                                @endphp
                                                <tr class="hist-match-row" data-text="{{ strtolower($partaiInt . ' ' . $m->match_number . ' ' . $m->class_name . ' ' . $m->stage . ' ' . $m->blue_name . ' ' . $m->blue_contingent . ' ' . $m->red_name . ' ' . $m->red_contingent) }}">
                                                    <td class="text-center font-mono fw-bold text-gold">{{ $partaiInt }}</td>
                                                    <td class="text-center small font-mono">{{ $m->stage }}</td>
                                                    <td class="text-center">
                                                        <div class="fw-bold text-info {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_name }}</div>
                                                        <div class="small text-muted-custom {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_contingent }}</div>
                                                        @if ($bMedal > 0)<div class="mt-1">{!! $renderMedalBadge($bMedal) !!}</div>@endif
                                                    </td>
                                                    <td class="text-center small fw-semibold">{{ $m->class_name }}</td>
                                                    <td class="text-center">
                                                        <div class="fw-bold text-crimson {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_name }}</div>
                                                        <div class="small text-muted-custom {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_contingent }}</div>
                                                        @if ($rMedal > 0)<div class="mt-1">{!! $renderMedalBadge($rMedal) !!}</div>@endif
                                                    </td>
                                                    <td class="text-center font-mono fw-bold fs-6 text-info {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_score }}</td>
                                                    <td class="text-center font-mono fw-bold fs-6 text-danger {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_score }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted-custom py-4">Belum ada arsip hasil Tanding untuk event ini.</div>
                        @endforelse
                    </div>

                    <!-- SUB-TAB B: HASIL JURUS / SENI -->
                    <div id="hist-sched-jurus" class="hist-sched-pane" style="{{ $defaultJurusOnly ? '' : 'display:none;' }}">
                        @forelse (($jurusByArena ?? []) as $arName => $groups)
                            <div class="hist-arena-block mb-4" data-arena="{{ $arName }}">
                                <div class="text-center py-2 px-3 rounded-3 mb-3" style="background: linear-gradient(90deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); border: 1px solid rgba(255,255,255,0.12); border-bottom: 2px solid #dc2626;">
                                    <span class="badge bg-danger rounded-pill px-4 py-2 font-mono fw-bold text-uppercase fs-6">{{ $arName }}</span>
                                </div>

                                @foreach ($groups as $poolHeading => $poolMatches)
                                    @php
                                        $isBattleGroup = false;
                                        foreach ($poolMatches as $chkM) {
                                            if ($chkM->red_name && !in_array(trim($chkM->red_name), ['-', '—', '— (Tunggal/Pool)', 'Penampilan Seni'], true)) {
                                                $isBattleGroup = true;
                                                break;
                                            }
                                        }
                                    @endphp
                                    <div class="hist-jurus-group mb-4">
                                        <div class="text-center fw-bold font-display py-2 px-3 rounded-top-3 text-gold d-flex align-items-center justify-content-center gap-2" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12); border-bottom: none; letter-spacing: 0.4px;">
                                            <span>{{ $poolHeading }}</span>
                                            @if ($isBattleGroup)
                                                <span class="badge bg-danger bg-opacity-75 font-mono" style="font-size:0.68rem;">SISTEM BATTLE</span>
                                            @endif
                                        </div>
                                        <div class="table-responsive">
                                            @if ($isBattleGroup)
                                                {{-- FORMAT JURUS BATTLE (SEPERTI TANDING: SUDUT BIRU VS SUDUT MERAH) --}}
                                                <table class="table table-818 align-middle mb-0" style="border: 1px solid rgba(255,255,255,0.12);">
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
                                                        @foreach ($poolMatches as $m)
                                                            @php
                                                                $partaiInt = (int)ltrim((string)$m->match_number, '0') ?: (int)$m->match_number;
                                                                $mBlueLose = ($m->winner_corner === 'red');
                                                                $mRedLose  = ($m->winner_corner === 'blue');
                                                                $jStgUp = strtoupper(trim((string)$m->stage));
                                                                $jIsQuarter = str_contains($jStgUp, 'PEREMPAT') || str_contains($jStgUp, 'QUARTER') || str_contains($jStgUp, '1/4') || str_contains($jStgUp, 'DELAPAN') || str_contains($jStgUp, '1/8');
                                                                $jIsSemi = str_contains($jStgUp, 'SEMI') || str_contains($jStgUp, '1/2');
                                                                $jIsFinal = str_contains($jStgUp, 'FINAL') && !$jIsSemi && !$jIsQuarter;
                                                                $jbMedal = 0; $jrMedal = 0;
                                                                if ($jIsFinal) {
                                                                    if ($m->winner_corner === 'blue') { $jbMedal = 1; $jrMedal = 2; }
                                                                    elseif ($m->winner_corner === 'red') { $jrMedal = 1; $jbMedal = 2; }
                                                                } elseif ($jIsSemi) {
                                                                    if ($m->winner_corner === 'blue') { $jrMedal = 3; }
                                                                    elseif ($m->winner_corner === 'red') { $jbMedal = 3; }
                                                                }
                                                            @endphp
                                                            <tr class="hist-match-row" data-text="{{ strtolower($partaiInt . ' ' . $m->match_number . ' ' . $poolHeading . ' ' . $m->stage . ' ' . $m->blue_name . ' ' . $m->blue_contingent . ' ' . $m->red_name . ' ' . $m->red_contingent) }}">
                                                                <td class="text-center font-mono fw-bold text-gold">{{ $partaiInt }}</td>
                                                                <td class="text-center small font-mono">{{ $m->stage }}</td>
                                                                <td class="text-center">
                                                                    <div class="fw-bold text-info {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_name }}</div>
                                                                    <div class="small text-muted-custom {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_contingent }}</div>
                                                                    @if ($jbMedal > 0)<div class="mt-1">{!! $renderMedalBadge($jbMedal) !!}</div>@endif
                                                                </td>
                                                                <td class="text-center small fw-semibold">{{ $m->class_name }}</td>
                                                                <td class="text-center">
                                                                    <div class="fw-bold text-crimson {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_name }}</div>
                                                                    <div class="small text-muted-custom {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_contingent }}</div>
                                                                    @if ($jrMedal > 0)<div class="mt-1">{!! $renderMedalBadge($jrMedal) !!}</div>@endif
                                                                </td>
                                                                <td class="text-center font-mono fw-bold fs-6 text-info {{ $mBlueLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->blue_score }}</td>
                                                                <td class="text-center font-mono fw-bold fs-6 text-danger {{ $mRedLose ? 'opacity-50 text-decoration-line-through' : '' }}">{{ $m->red_score }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @else
                                                {{-- FORMAT JURUS POOL (SINGLE PERFORMER PER BARIS) --}}
                                                <table class="table table-818 align-middle mb-0" style="border: 1px solid rgba(255,255,255,0.12);">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center" style="width:8%;background:#1e3a5f;">PARTAI</th>
                                                            <th class="text-center" style="width:32%;background:#1e3a5f;">NAMA</th>
                                                            <th class="text-center" style="width:28%;background:#1e3a5f;">KONTINGEN</th>
                                                            <th class="text-center" style="width:10%;background:#1e3a5f;">WAKTU</th>
                                                            <th class="text-center" style="width:11%;background:#1e3a5f;">NILAI</th>
                                                            <th class="text-center" style="width:11%;background:#1e3a5f;">KET</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($poolMatches as $m)
                                                            @php
                                                                $partaiInt = (int)ltrim((string)$m->match_number, '0') ?: (int)$m->match_number;
                                                                $waktuDisp = ($m->timer_display && $m->timer_display !== '00:00') ? $m->timer_display : '—';
                                                                $jbMedal = $findMedal($m->blue_name, $m->blue_contingent);
                                                            @endphp
                                                            <tr class="hist-match-row" data-text="{{ strtolower($partaiInt . ' ' . $m->match_number . ' ' . $poolHeading . ' ' . $m->blue_name . ' ' . $m->blue_contingent) }}">
                                                                <td class="text-center font-mono fw-bold text-gold">{{ $partaiInt }}</td>
                                                                <td class="text-center fw-bold">{{ strtoupper($m->blue_name) }}</td>
                                                                <td class="text-center small text-muted-custom">{{ strtoupper($m->blue_contingent) }}</td>
                                                                <td class="text-center font-mono small text-muted-custom">{{ $waktuDisp }}</td>
                                                                <td class="text-center font-mono fw-bold fs-6 text-gold">{{ $m->blue_score }}</td>
                                                                <td class="text-center">
                                                                    @if ($jbMedal > 0)
                                                                        {!! $renderMedalBadge($jbMedal) !!}
                                                                    @else
                                                                        <span class="badge bg-dark border border-secondary font-mono">{{ $m->stage }}</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @empty
                            <div class="text-center text-muted-custom py-4">Belum ada arsip hasil Jurus / Seni untuk event ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var activeRank = 'all';
    var activeCat = 'all';
    var qWinner = '';

    function filterWinners() {
        document.querySelectorAll('#histJuaraTable tbody tr').forEach(function (tr) {
            var matchRank = (activeRank === 'all' || tr.getAttribute('data-rank') === activeRank);
            var matchCat  = (activeCat === 'all' || tr.getAttribute('data-cat') === activeCat);
            var matchText = (qWinner === '' || tr.textContent.toLowerCase().indexOf(qWinner) !== -1);
            tr.style.display = (matchRank && matchCat && matchText) ? '' : 'none';
        });
    }

    document.querySelectorAll('#winnerRankFilter [data-rank]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#winnerRankFilter button').forEach(function (b) { b.className = 'btn btn-outline-light'; });
            this.className = 'btn btn-crimson';
            activeRank = this.getAttribute('data-rank');
            filterWinners();
        });
    });

    var wcSelect = document.getElementById('winnerCatSelect');
    if (wcSelect) {
        wcSelect.addEventListener('change', function () {
            activeCat = this.value;
            filterWinners();
        });
    }

    document.querySelectorAll('#medalCatPills [data-mcat]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = this.getAttribute('data-mcat');
            document.querySelectorAll('#medalCatPills button').forEach(function (b) {
                b.className = 'btn btn-sm btn-outline-light-custom rounded-3 px-3 fw-semibold';
            });
            this.className = 'btn btn-sm btn-crimson rounded-3 px-3 fw-semibold';
            document.querySelectorAll('.medal-cat-pane').forEach(function (pane) {
                pane.style.display = pane.id === targetId ? '' : 'none';
            });
        });
    });

    var jsInput = document.getElementById('juaraSearch');
    if (jsInput) {
        jsInput.addEventListener('input', function () {
            qWinner = this.value.toLowerCase();
            filterWinners();
        });
    }

    // Sub-tab Hasil Tanding vs Hasil Jurus/Seni
    var hSchedBtns = document.querySelectorAll('.hist-sched-tab');
    var hSchedPanes = document.querySelectorAll('.hist-sched-pane');
    hSchedBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = this.getAttribute('data-target');
            hSchedBtns.forEach(function (b) {
                var bt = b.getAttribute('data-target');
                if (bt === target) {
                    b.className = (target === 'hist-sched-jurus')
                        ? 'btn btn-warning text-dark rounded-pill px-4 fw-semibold hist-sched-tab'
                        : 'btn btn-crimson rounded-pill px-4 fw-semibold hist-sched-tab';
                } else {
                    b.className = (bt === 'hist-sched-jurus')
                        ? 'btn btn-outline-warning rounded-pill px-4 fw-semibold hist-sched-tab'
                        : 'btn btn-outline-danger rounded-pill px-4 fw-semibold hist-sched-tab';
                }
            });
            hSchedPanes.forEach(function (p) {
                p.style.display = (p.id === target) ? '' : 'none';
            });
        });
    });

    var msInput = document.getElementById('matchSearch');
    var hArenaSel = document.getElementById('histArenaFilter');
    var hCatSel = document.getElementById('histCatFilter');
    function filterHistMatches() {
        var q = msInput ? msInput.value.trim().toLowerCase() : '';
        var ar = hArenaSel ? hArenaSel.value : 'all';
        var ct = hCatSel ? hCatSel.value : 'all';
        document.querySelectorAll('.hist-arena-block').forEach(function (block) {
            var okA = (ar === 'all' || block.getAttribute('data-arena') === ar);
            block.style.display = okA ? '' : 'none';
            if (!okA) return;
            block.querySelectorAll('tr.hist-match-row').forEach(function (tr) {
                var txt = tr.getAttribute('data-text') || tr.textContent.toLowerCase();
                var okQ = (!q || txt.indexOf(q) !== -1);
                var okC = (ct === 'all' || txt.indexOf(ct) !== -1);
                tr.style.display = (okQ && okC) ? '' : 'none';
            });
            block.querySelectorAll('.hist-jurus-group').forEach(function (grp) {
                var anyVis = Array.prototype.some.call(grp.querySelectorAll('tr.hist-match-row'), function (tr) {
                    return tr.style.display !== 'none';
                });
                grp.style.display = anyVis ? '' : 'none';
            });
        });
    }
    if (msInput) msInput.addEventListener('input', filterHistMatches);
    if (hArenaSel) hArenaSel.addEventListener('change', filterHistMatches);
    if (hCatSel) hCatSel.addEventListener('change', filterHistMatches);

    function drawAllBracketConnectors() {
        document.querySelectorAll('.bracket-tree-stage').forEach(function (stage) {
            var svg = stage.querySelector('.bracket-svg-layer');
            if (!svg) return;
            var sRect = stage.getBoundingClientRect();
            if (sRect.width === 0 || sRect.height === 0) return;

            svg.setAttribute('viewBox', '0 0 ' + sRect.width + ' ' + sRect.height);
            var paths = [];

            // Connect each match card to its exact next_match_id card
            stage.querySelectorAll('.bracket-node-card[data-next-id]').forEach(function (card) {
                var nextId = card.getAttribute('data-next-id');
                if (!nextId) return;
                var target = stage.querySelector('.bracket-node-card[data-match-id="' + nextId + '"]');
                if (!target) return;

                var cRect = card.getBoundingClientRect();
                var tRect = target.getBoundingClientRect();
                var x1 = cRect.right - sRect.left;
                var y1 = cRect.top + (cRect.height / 2) - sRect.top;
                var x2 = tRect.left - sRect.left;
                var slot = card.getAttribute('data-win-slot');
                var y2 = tRect.top + (slot === '1' ? tRect.height * 0.27 : (slot === '2' ? tRect.height * 0.73 : tRect.height * 0.5)) - sRect.top;
                var midX = x1 + ((x2 - x1) * 0.5);

                paths.push('<path d="M ' + x1 + ' ' + y1 + ' H ' + midX + ' V ' + y2 + ' H ' + x2 + '" fill="none" stroke="rgba(148,163,184,0.55)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>');
            });

            // Connect Final match card to Champion Gold card
            var champ = stage.querySelector('.bracket-champ-card[data-final-id]');
            if (champ) {
                var fid = champ.getAttribute('data-final-id');
                var fCard = stage.querySelector('.bracket-node-card[data-match-id="' + fid + '"]');
                if (fCard) {
                    var fcRect = fCard.getBoundingClientRect();
                    var chRect = champ.getBoundingClientRect();
                    var fx1 = fcRect.right - sRect.left;
                    var fy1 = fcRect.top + (fcRect.height / 2) - sRect.top;
                    var fx2 = chRect.left - sRect.left;
                    var fy2 = chRect.top + (chRect.height / 2) - sRect.top;
                    var fMid = fx1 + ((fx2 - fx1) * 0.5);
                    paths.push('<path d="M ' + fx1 + ' ' + fy1 + ' H ' + fMid + ' V ' + fy2 + ' H ' + fx2 + '" fill="none" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>');
                }
            }

            svg.innerHTML = paths.join('');
        });
    }

    var bcSelect = document.getElementById('bracketClassSelect');
    if (bcSelect) {
        bcSelect.addEventListener('change', function () {
            var targetId = this.value;
            document.querySelectorAll('.bracket-class-pane').forEach(function (pane) {
                pane.style.display = (targetId === 'all' || pane.id === targetId) ? '' : 'none';
            });
            setTimeout(drawAllBracketConnectors, 30);
        });
    }

    // Redraw SVG connectors when Bagan tab is shown or window resizes
    var baganTabBtn = document.querySelector('[data-bs-target="#hist-bagan"]');
    if (baganTabBtn) {
        baganTabBtn.addEventListener('shown.bs.tab', function () {
            setTimeout(drawAllBracketConnectors, 40);
        });
    }
    window.addEventListener('resize', drawAllBracketConnectors);
})();
</script>
@endpush
