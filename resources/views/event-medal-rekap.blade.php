@extends('layouts.app')
@section('title', 'Rekap Medali Resmi — ' . $event->title)

@section('content')
@php
    $categories = $rekap['categories'] ?? [];
    $overall = $categories[0] ?? null;
    $overallRows = $overall['rows'] ?? [];
    $overallGold = array_sum(array_column($overallRows, 'gold'));
    $overallSilver = array_sum(array_column($overallRows, 'silver'));
    $overallBronze = array_sum(array_column($overallRows, 'bronze'));
    $overallTotal = $overallGold + $overallSilver + $overallBronze;
    $jenjangList = $rekap['jenjang_list'] ?? [];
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
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-success rounded-pill px-3 py-1 font-mono"><i class="fa-solid fa-flag-checkered me-1"></i>EVENT SELESAI · REKAP MEDALI RESMI</span>
                        <span class="badge bg-dark bg-opacity-75 font-mono px-2 py-1">{{ $event->level }}</span>
                    </div>
                    <h1 class="font-combat fw-bold fs-1 mb-1">{{ $event->title }}</h1>
                    <p class="small opacity-75 mb-2" style="max-width:860px;">{{ $event->description }}</p>
                    <div class="small opacity-75 font-mono">
                        <i class="fa-solid fa-calendar text-gold me-1"></i>{{ $event->date_display }} &middot;
                        <i class="fa-solid fa-location-dot text-gold ms-2 me-1"></i>{{ $event->venue }}
                        @if (!empty($rekap['established_date']))
                            &middot; <i class="fa-solid fa-stamp text-gold ms-2 me-1"></i>Ditetapkan: {{ $rekap['established_date'] }}
                        @endif
                    </div>
                </div>
                @if (!empty($proposal['proposal_pdf']))
                    <div class="flex-shrink-0">
                        <a href="{{ asset($proposal['proposal_pdf']) }}" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3 font-mono">
                            <i class="fa-solid fa-file-pdf me-1"></i> Proposal Event
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- 4 KPI Summary Cards -->
        @include('partials.event-extra-docs', ['event' => $event])
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">TOTAL KONTINGEN</div>
                    <div class="font-combat fw-bold display-5 text-info">{{ number_format(count($overallRows)) }}</div>
                    <div class="small text-muted-custom">{{ count($jenjangList) }} Jenjang Pertandingan</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">MEDALI EMAS</div>
                    <div class="font-combat fw-bold display-5 text-gold">{{ number_format($overallGold) }}</div>
                    <div class="small text-muted-custom">Juara 1 Kontingen</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">MEDALI PERAK</div>
                    <div class="font-combat fw-bold display-5">{{ number_format($overallSilver) }}</div>
                    <div class="small text-muted-custom">Juara 2 Kontingen</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="bento-card p-4 text-center h-100">
                    <div class="small font-mono text-muted-custom">MEDALI PERUNGGU</div>
                    <div class="font-combat fw-bold display-5" style="color:#fb923c;">{{ number_format($overallBronze) }}</div>
                    <div class="small font-mono text-muted-custom">Total {{ number_format($overallTotal) }} Medali</div>
                </div>
            </div>
        </div>

        <!-- Jenjang Selector -->
        <div class="bento-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="font-combat fw-bold fs-4 mb-0"><i class="fa-solid fa-medal text-gold me-2"></i>KLASIFIKASI PEROLEHAN MEDALI PER JENJANG</h5>
                    <div class="small text-muted-custom">Pilih tab di bawah untuk melihat klasemen keseluruhan ({{ count($jenjangList) }} Jenjang) atau masing-masing jenjang pertandingan.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2" id="rekapCatPills">
                @foreach ($categories as $idx => $cat)
                    <button type="button"
                            class="btn btn-sm rounded-3 px-3 fw-semibold {{ $idx === 0 ? 'btn-crimson' : 'btn-outline-light-custom' }}"
                            data-rcat="rcat-{{ $cat['key'] }}">
                        {{ $cat['label'] }}
                        <span class="badge bg-dark bg-opacity-50 ms-1 font-mono">{{ count($cat['rows'] ?? []) }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Per-Jenjang Panes -->
        @foreach ($categories as $idx => $cat)
            @php
                $rows = $cat['rows'] ?? [];
                $top3 = array_slice($rows, 0, 3);
                $sumGold = array_sum(array_column($rows, 'gold'));
                $sumSilver = array_sum(array_column($rows, 'silver'));
                $sumBronze = array_sum(array_column($rows, 'bronze'));
                $sumTotal = $sumGold + $sumSilver + $sumBronze;
            @endphp
            <div class="rekap-cat-pane" id="rcat-{{ $cat['key'] }}" style="{{ $idx === 0 ? '' : 'display:none;' }}">
                <!-- Top 3 Podium Cards -->
                @if (count($top3) > 0)
                <div class="row g-3 mb-4">
                    @foreach ($top3 as $pIdx => $p)
                        @php
                            $medalLabel = $pIdx === 0 ? 'JUARA UMUM 1' : ($pIdx === 1 ? 'JUARA UMUM 2' : 'JUARA UMUM 3');
                            $accentBorder = $pIdx === 0 ? 'rgba(250, 204, 21, 0.55)' : ($pIdx === 1 ? 'rgba(148, 163, 184, 0.55)' : 'rgba(251, 146, 60, 0.55)');
                            $badgeClass = $pIdx === 0 ? 'bg-warning text-dark' : ($pIdx === 1 ? 'bg-secondary text-white' : 'bg-danger text-white');
                            $iconColor = $pIdx === 0 ? '#facc15' : ($pIdx === 1 ? '#cbd5e1' : '#fb923c');
                        @endphp
                        <div class="col-md-4">
                            <div class="bento-card p-4 h-100 d-flex flex-column justify-content-between" style="border-color: {{ $accentBorder }};">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge {{ $badgeClass }} rounded-pill px-3 py-1 font-mono fw-bold">
                                            <i class="fa-solid fa-trophy me-1"></i>{{ $medalLabel }}
                                        </span>
                                        <span class="font-combat fw-bold fs-4" style="color: {{ $iconColor }};">#{{ $p['rank'] }}</span>
                                    </div>
                                    <h5 class="font-combat fw-bold fs-4 mb-3">{{ $p['contingent'] }}</h5>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25 font-mono small">
                                    <span><strong class="text-gold">{{ $p['gold'] }}</strong> Emas</span>
                                    <span><strong>{{ $p['silver'] }}</strong> Perak</span>
                                    <span><strong style="color:#fb923c;">{{ $p['bronze'] }}</strong> Perunggu</span>
                                    <span class="badge bg-dark border border-secondary px-2 py-1">Total {{ $p['gold'] + $p['silver'] + $p['bronze'] }}</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @endif

                <!-- Full Medal Table -->
                <div class="bento-card overflow-hidden mb-4">
                    <div class="p-3 px-4 border-bottom border-secondary border-opacity-25 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="font-combat fw-bold fs-5 mb-0 text-gold">{{ $cat['full_title'] }}</h6>
                            @if (!empty($cat['subtitle']))
                                <div class="small text-muted-custom mt-1">{{ $cat['subtitle'] }}</div>
                            @endif
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" class="form-control form-control-sm rekap-search" data-target="tbl-{{ $cat['key'] }}" style="max-width:230px;" placeholder="Cari nama kontingen...">
                            @if (!empty($cat['pdf_path']))
                                <a href="{{ asset($cat['pdf_path']) }}" target="_blank" class="btn btn-sm btn-crimson rounded-3 text-nowrap">
                                    <i class="fa-solid fa-file-pdf me-1"></i> Unduh PDF Resmi
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-818 align-middle mb-0" id="tbl-{{ $cat['key'] }}">
                            <thead>
                                <tr>
                                    <th style="width:110px;">Peringkat</th>
                                    <th>Kontingen</th>
                                    <th class="text-center text-gold" style="width:90px;">Emas</th>
                                    <th class="text-center" style="width:90px;">Perak</th>
                                    <th class="text-center" style="width:100px;">Perunggu</th>
                                    <th class="text-end" style="width:90px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    @php $rowTotal = $r['gold'] + $r['silver'] + $r['bronze']; @endphp
                                    <tr>
                                        <td class="font-mono fw-bold">
                                            @if ($r['rank'] === 1)
                                                <span class="badge bg-warning text-dark">#1 JUARA UMUM</span>
                                            @elseif ($r['rank'] === 2)
                                                <span class="badge bg-secondary">#2</span>
                                            @elseif ($r['rank'] === 3)
                                                <span class="badge bg-danger">#3</span>
                                            @else
                                                #{{ $r['rank'] }}
                                            @endif
                                        </td>
                                        <td class="fw-semibold">{{ $r['contingent'] }}</td>
                                        <td class="text-center font-mono fw-bold text-gold">{{ $r['gold'] }}</td>
                                        <td class="text-center font-mono">{{ $r['silver'] }}</td>
                                        <td class="text-center font-mono" style="color:#fb923c;">{{ $r['bronze'] }}</td>
                                        <td class="text-end font-mono fw-bold">{{ $rowTotal }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-top border-secondary">
                                    <td colspan="2" class="font-mono fw-bold small text-muted-custom">
                                        TOTAL ({{ count($rows) }} KONTINGEN)
                                        @if (!empty($cat['printed_at']))
                                            &middot; Dicetak {{ $cat['printed_at'] }}
                                        @endif
                                    </td>
                                    <td class="text-center font-mono fw-bold text-gold">{{ $sumGold }}</td>
                                    <td class="text-center font-mono fw-bold">{{ $sumSilver }}</td>
                                    <td class="text-center font-mono fw-bold" style="color:#fb923c;">{{ $sumBronze }}</td>
                                    <td class="text-end font-mono fw-bold">{{ $sumTotal }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- Daftar Jenjang Tercakup -->
        @if (!empty($jenjangList))
        <div class="bento-card p-4">
            <h6 class="font-combat fw-bold fs-5 mb-2"><i class="fa-solid fa-layer-group text-info me-2"></i>{{ count($jenjangList) }} JENJANG PERTANDINGAN TERCAKUP</h6>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($jenjangList as $j)
                    <span class="badge bg-dark border border-secondary px-3 py-2 font-mono">{{ $j }}</span>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pills = document.querySelectorAll('#rekapCatPills button[data-rcat]');
    const panes = document.querySelectorAll('.rekap-cat-pane');
    pills.forEach(btn => {
        btn.addEventListener('click', function () {
            const targetId = this.getAttribute('data-rcat');
            pills.forEach(b => {
                b.classList.remove('btn-crimson');
                b.classList.add('btn-outline-light-custom');
            });
            this.classList.remove('btn-outline-light-custom');
            this.classList.add('btn-crimson');
            panes.forEach(p => {
                p.style.display = (p.id === targetId) ? '' : 'none';
            });
        });
    });

    document.querySelectorAll('.rekap-search').forEach(inp => {
        inp.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const tblId = this.getAttribute('data-target');
            document.querySelectorAll('#' + tblId + ' tbody tr').forEach(tr => {
                tr.style.display = (!q || tr.textContent.toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    });
});
</script>
@endsection
