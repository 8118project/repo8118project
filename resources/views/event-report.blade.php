@extends('layouts.app')
@section('title', 'Laporan Event — ' . $event->title)

@section('content')
@php
    $totAtlet = max(1, (int)($report['athletes'] ?? $event->athletes_count));
    $putra = (int)($report['putra'] ?? 0);
    $putri = (int)($report['putri'] ?? 0);
    $pctPutra = round(($putra / $totAtlet) * 100, 1);
    $pctPutri = round(100 - $pctPutra, 1);
    $tanding = (int)($report['tanding'] ?? 0);
    $seni = (int)($report['seni'] ?? 0);
    $pctTanding = round(($tanding / $totAtlet) * 100, 1);
    $pctSeni = round(100 - $pctTanding, 1);
    $byType = $report['by_type'] ?? [];
    $byAge = $report['by_age'] ?? [];
    $topKont = $report['top_contingents'] ?? [];
@endphp
<section class="py-4">
    <div class="container-1440">
        <a href="{{ route('kejuaraan', ['status' => 'finished']) }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Direktori Kejuaraan Selesai
        </a>

        <!-- Hero Kop Event -->
        <div class="bento-card p-3 p-md-4 mb-4 text-white" style="background: {{ $event->poster_accent }};">
            <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center gap-3">
                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow" style="width:96px;height:96px;padding:8px;background:{{ $event->has_custom_logo ? 'rgba(255,255,255,0.95)' : 'rgba(15,23,42,0.55)' }};border:2px solid rgba(255,255,255,0.25);">
                    <img src="{{ $event->logo_url }}" alt="Logo {{ $event->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                </div>
                <div class="min-w-0">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-success rounded-pill px-3 py-1 font-mono"><i class="fa-solid fa-flag-checkered me-1"></i>EVENT SELESAI · REKAP RESMI</span>
                        <span class="badge bg-dark bg-opacity-75 font-mono px-2 py-1">{{ $event->level }}</span>
                    </div>
                    <h1 class="font-combat fw-bold fs-1 mb-1">{{ $event->title }}</h1>
                    <p class="small opacity-75 mb-2" style="max-width:820px;">{{ $event->description }}</p>
                    <div class="small opacity-75 font-mono">
                        <i class="fa-solid fa-calendar text-gold me-1"></i>{{ $event->date_display }} &middot;
                        <i class="fa-solid fa-location-dot text-gold ms-2 me-1"></i>{{ $event->venue }}
                    </div>
                    @if (!empty($reportPdf))
                        <div class="mt-3">
                            <a href="{{ asset($reportPdf) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light rounded-3 px-3 fw-semibold">
                                <i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i>Unduh Report Resmi (PDF)
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @include('partials.event-extra-docs', ['event' => $event])

        <!-- 4 KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">TOTAL PESERTA</div>
                    <div class="font-combat fw-bold display-5 text-gold">{{ number_format($totAtlet) }}</div>
                    <div class="small font-mono"><span style="color:#38bdf8;">Putra {{ number_format($putra) }}</span> &middot; <span style="color:#f472b6;">Putri {{ number_format($putri) }}</span></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">TOTAL KONTINGEN</div>
                    <div class="font-combat fw-bold display-5 text-info">{{ number_format((int)($report['contingents'] ?? $event->contingents_count)) }}</div>
                    <div class="small text-muted-custom">Tim / Perguruan / Sekolah</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">TOTAL KATEGORI</div>
                    <div class="font-combat fw-bold display-5 text-success">{{ number_format((int)($report['categories'] ?? 0)) }}</div>
                    <div class="small text-muted-custom">Kelas Tanding &amp; Jurus</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">PROPORSI GENDER</div>
                    <div class="font-combat fw-bold display-5" style="color:#38bdf8;">{{ $pctPutra }}%</div>
                    <div class="small font-mono"><span style="color:#38bdf8;">Putra</span> &middot; <span style="color:#f472b6;">{{ $pctPutri }}% Putri</span></div>
                </div>
            </div>
        </div>

        <!-- Rekap Jenis Pertandingan & Kelompok Usia -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="bento-card p-4 h-100">
                    <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-layer-group text-info me-2"></i>REKAP JENIS PERTANDINGAN</h5>
                    <div class="table-responsive mb-3">
                        <table class="table table-818 align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jenis Pertandingan</th>
                                    <th class="text-center">Kategori</th>
                                    <th class="text-center">Peserta</th>
                                    <th class="text-end">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($byType as $bt)
                                    <tr>
                                        <td class="fw-semibold">{{ $bt['label'] }}</td>
                                        <td class="text-center font-mono">{{ number_format($bt['kelas']) }}</td>
                                        <td class="text-center font-mono fw-bold text-gold">{{ number_format($bt['peserta']) }}</td>
                                        <td class="text-end font-mono small">{{ $bt['pct'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1"><span>Tanding vs Seni / Jurus</span><strong class="font-mono text-info">{{ $pctTanding }}% Tanding &middot; {{ $pctSeni }}% Seni</strong></div>
                        <div class="progress" style="height:10px;">
                            <div class="progress-bar bg-primary" style="width:{{ $pctTanding }}%"></div>
                            <div class="progress-bar bg-warning" style="width:{{ $pctSeni }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between small mb-1"><span>Komposisi Putra vs Putri</span><strong class="font-mono"><span style="color:#38bdf8;">{{ $pctPutra }}% Putra</span> &middot; <span style="color:#f472b6;">{{ $pctPutri }}% Putri</span></strong></div>
                        <div class="progress" style="height:10px;">
                            <div class="progress-bar" style="width:{{ $pctPutra }}%;background:#38bdf8;"></div>
                            <div class="progress-bar" style="width:{{ $pctPutri }}%;background:#f472b6;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="bento-card p-4 h-100">
                    <h5 class="font-combat fw-bold fs-4 mb-3"><i class="fa-solid fa-users-line text-gold me-2"></i>REKAP KELOMPOK USIA</h5>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kelompok Usia</th>
                                    <th class="text-center">Kategori</th>
                                    <th class="text-center">Peserta</th>
                                    <th class="text-end">Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($byAge as $ba)
                                    <tr>
                                        <td class="fw-semibold">{{ $ba['label'] }}</td>
                                        <td class="text-center font-mono">{{ number_format($ba['kelas']) }}</td>
                                        <td class="text-center font-mono fw-bold text-info">{{ number_format($ba['peserta']) }}</td>
                                        <td class="text-end font-mono small">{{ $ba['pct'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rekap Medali & Juara Umum per Jenjang (jika tersedia) -->
        @if (!empty($medalRekap['categories']))
        <div class="bento-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="font-combat fs-3 mb-0"><i class="fa-solid fa-trophy text-gold me-2" aria-hidden="true"></i>KLASEMEN MEDALI &amp; JUARA UMUM</h2>
                    <div class="small text-muted-custom">Pilih jenjang untuk melihat perolehan medali Emas, Perak, dan Perunggu resmi.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-4" id="rptMedalTabs">
                @foreach ($medalRekap['categories'] as $mIdx => $mCat)
                    <button type="button"
                            class="btn btn-sm rounded-3 px-3 fw-semibold {{ $mIdx === 0 ? 'btn-crimson' : 'btn-outline-light-custom' }}"
                            data-mcat="mcat-{{ $mCat['key'] }}">
                        {{ $mCat['label'] }}
                        <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ count($mCat['rows'] ?? []) }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($medalRekap['categories'] as $mIdx => $mCat)
                @php
                    $mRows = $mCat['rows'] ?? [];
                    $mTop3 = array_slice($mRows, 0, 3);
                @endphp
                <div class="rpt-medal-pane" id="mcat-{{ $mCat['key'] }}" style="{{ $mIdx === 0 ? '' : 'display:none;' }}">
                    @if (count($mTop3) > 0)
                    <div class="row g-3 mb-4">
                        @foreach ($mTop3 as $pIdx => $p)
                            @php
                                $rkCls = $pIdx === 0 ? 'rank-1' : ($pIdx === 1 ? 'rank-2' : 'rank-3');
                                $rkLbl = $pIdx === 0 ? 'JUARA UMUM 1' : ($pIdx === 1 ? 'JUARA UMUM 2' : 'JUARA UMUM 3');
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
                        <table class="table table-818 align-middle mb-0 tabular-nums">
                            <thead>
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th>Kontingen</th>
                                    <th class="text-center text-gold">Emas</th>
                                    <th class="text-center">Perak</th>
                                    <th class="text-center">Perunggu</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mRows as $mr)
                                    <tr>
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

        <!-- Daftar Kontingen Terbesar -->
        @if (!empty($topKont))
        <div class="bento-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="font-combat fw-bold fs-4 mb-0"><i class="fa-solid fa-ranking-star text-crimson me-2"></i>KONTINGEN PESERTA TERBESAR (DARI {{ number_format((int)($report['contingents'] ?? $event->contingents_count)) }} KONTINGEN)</h5>
                <input type="text" id="rptKontSearch" class="form-control form-control-sm bg-transparent text-reset border-secondary" style="max-width:250px;" placeholder="Cari nama kontingen...">
            </div>
            <div class="table-responsive">
                <table class="table table-818 align-middle mb-0" id="rptKontTable">
                    <thead>
                        <tr>
                            <th style="width:60px;">#</th>
                            <th>Nama Kontingen</th>
                            <th class="text-center" style="color:#38bdf8;">Putra (L)</th>
                            <th class="text-center" style="color:#f472b6;">Putri (P)</th>
                            <th class="text-center">Total Pesilat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topKont as $idx => $tk)
                            <tr>
                                <td class="font-mono text-muted-custom">{{ $idx + 1 }}</td>
                                <td class="fw-semibold">{{ $tk['name'] }}</td>
                                <td class="text-center font-mono" style="color:#38bdf8;">{{ number_format($tk['putra']) }}</td>
                                <td class="text-center font-mono" style="color:#f472b6;">{{ number_format($tk['putri']) }}</td>
                                <td class="text-center"><span class="badge bg-warning text-dark font-mono px-3 py-2">{{ number_format($tk['total']) }} Pesilat</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inp = document.getElementById('rptKontSearch');
    if (inp) {
        inp.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#rptKontTable tbody tr').forEach(tr => {
                tr.style.display = (!q || tr.textContent.toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    }
    document.querySelectorAll('#rptMedalTabs [data-mcat]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = this.getAttribute('data-mcat');
            document.querySelectorAll('#rptMedalTabs [data-mcat]').forEach(function (b) {
                b.classList.remove('btn-crimson');
                b.classList.add('btn-outline-light-custom');
            });
            this.classList.remove('btn-outline-light-custom');
            this.classList.add('btn-crimson');
            document.querySelectorAll('.rpt-medal-pane').forEach(function (p) {
                p.style.display = p.id === target ? '' : 'none';
            });
        });
    });
});
</script>
@endsection
