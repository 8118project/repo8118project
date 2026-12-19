@php
    $extraDocs = is_array($event->documents ?? null) ? $event->documents : [];
    $scheduleFiles = is_array($extraDocs['schedule_files'] ?? null) ? $extraDocs['schedule_files'] : [];
    $medalFiles = is_array($extraDocs['medal_files'] ?? null) ? $extraDocs['medal_files'] : [];
    $mode = $only ?? 'both';
    $showSchedules = ($mode === 'both' || $mode === 'schedules') && count($scheduleFiles) > 0;
    $showMedals = ($mode === 'both' || $mode === 'medals') && count($medalFiles) > 0;
@endphp

@if ($showSchedules)
<div class="bento-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="font-combat fw-bold fs-4 mb-0">
                <i class="fa-solid fa-calendar-days text-info me-2" aria-hidden="true"></i>DOKUMEN JADWAL PERTANDINGAN
            </h5>
            <div class="small text-muted-custom">Unduh atau buka file resmi jadwal pertandingan per gelanggang / hari ({{ count($scheduleFiles) }} file).</div>
        </div>
        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-mono px-3 py-2">{{ count($scheduleFiles) }} FILE JADWAL</span>
    </div>
    <div class="row g-3">
        @foreach ($scheduleFiles as $idx => $sf)
            @php
                $ext = strtoupper($sf['ext'] ?? pathinfo((string)($sf['path'] ?? ''), PATHINFO_EXTENSION) ?: 'PDF');
                $isPdf = $ext === 'PDF';
                $label = $sf['label'] ?? $sf['name'] ?? ('Jadwal Pertandingan ' . ($idx + 1));
                $sizeKb = (int)($sf['size_kb'] ?? 0);
            @endphp
            <div class="col-md-6 col-xl-4">
                <a href="{{ asset($sf['path']) }}" target="_blank" rel="noopener"
                   class="d-flex flex-column justify-content-between gap-3 p-3 rounded-3 text-decoration-none h-100 w-100 overflow-hidden"
                   style="background: rgba(15,23,42,0.68); border: 1px solid rgba(56,189,248,0.24); transition: border-color .2s, transform .2s;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3"
                             style="width:42px;height:42px;background:{{ $isPdf ? 'rgba(220,38,38,0.16)' : 'rgba(16,185,129,0.16)' }};border:1px solid {{ $isPdf ? 'rgba(220,38,38,0.38)' : 'rgba(16,185,129,0.38)' }};">
                            <i class="fa-solid {{ $isPdf ? 'fa-file-pdf text-danger' : 'fa-file-excel text-success' }} fs-5" aria-hidden="true"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-white" style="font-size:0.92rem;line-height:1.35;word-break:break-word;">{{ $label }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2" style="border-top: 1px solid rgba(255,255,255,0.08);">
                        <div class="small font-mono text-muted-custom d-flex align-items-center gap-2">
                            <span class="badge {{ $isPdf ? 'bg-danger' : 'bg-success' }} bg-opacity-25 {{ $isPdf ? 'text-danger' : 'text-success' }}">{{ $ext }}</span>
                            @if ($sizeKb > 0)<span>{{ number_format($sizeKb) }} KB</span>@endif
                        </div>
                        <span class="btn btn-sm btn-outline-info rounded-pill px-3 py-1 font-mono" style="font-size:0.78rem;">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Buka
                        </span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endif

@if ($showMedals)
<div class="bento-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="font-combat fw-bold fs-4 mb-0">
                <i class="fa-solid fa-medal text-gold me-2" aria-hidden="true"></i>DOKUMEN REKAP MEDALI RESMI
            </h5>
            <div class="small text-muted-custom">Arsip file resmi perolehan medali &amp; juara umum ({{ count($medalFiles) }} file PDF / Excel).</div>
        </div>
        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 font-mono px-3 py-2">{{ count($medalFiles) }} FILE MEDALI</span>
    </div>
    <div class="row g-3">
        @foreach ($medalFiles as $idx => $mf)
            @php
                $ext = strtoupper($mf['ext'] ?? pathinfo((string)($mf['path'] ?? ''), PATHINFO_EXTENSION) ?: 'PDF');
                $isPdf = $ext === 'PDF';
                $label = $mf['label'] ?? $mf['name'] ?? ('Rekap Medali ' . ($idx + 1));
                $sizeKb = (int)($mf['size_kb'] ?? 0);
            @endphp
            <div class="col-md-6 col-xl-4">
                <a href="{{ asset($mf['path']) }}" target="_blank" rel="noopener"
                   class="d-flex flex-column justify-content-between gap-3 p-3 rounded-3 text-decoration-none h-100 w-100 overflow-hidden"
                   style="background: rgba(15,23,42,0.68); border: 1px solid rgba(250,204,21,0.24); transition: border-color .2s, transform .2s;">
                    <div class="d-flex align-items-start gap-3">
                        <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3"
                             style="width:42px;height:42px;background:{{ $isPdf ? 'rgba(220,38,38,0.16)' : 'rgba(16,185,129,0.16)' }};border:1px solid {{ $isPdf ? 'rgba(220,38,38,0.38)' : 'rgba(16,185,129,0.38)' }};">
                            <i class="fa-solid {{ $isPdf ? 'fa-file-pdf text-danger' : 'fa-file-excel text-success' }} fs-5" aria-hidden="true"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-white" style="font-size:0.92rem;line-height:1.35;word-break:break-word;">{{ $label }}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 pt-2" style="border-top: 1px solid rgba(255,255,255,0.08);">
                        <div class="small font-mono text-muted-custom d-flex align-items-center gap-2">
                            <span class="badge {{ $isPdf ? 'bg-danger' : 'bg-success' }} bg-opacity-25 {{ $isPdf ? 'text-danger' : 'text-success' }}">{{ $ext }}</span>
                            @if ($sizeKb > 0)<span>{{ number_format($sizeKb) }} KB</span>@endif
                        </div>
                        <span class="btn btn-sm btn-outline-warning rounded-pill px-3 py-1 font-mono" style="font-size:0.78rem;">
                            <i class="fa-solid fa-download me-1"></i>Unduh
                        </span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
</div>
@endif
