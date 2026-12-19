@extends('layouts.app')
@section('title', $ev->title)

@section('content')
<section class="py-5" style="background: {{ $ev->poster_accent }};">
    <div class="container-1440 text-white">
        <a href="{{ route('kejuaraan') }}" class="text-white-50 text-decoration-none small fw-semibold d-inline-block mb-3">&larr; Semua Kejuaraan</a>
        <div class="row g-4 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 mb-3">
                    <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-3" style="width:84px;height:84px;padding:8px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.96)' : 'rgba(15,23,42,0.55)' }};">
                        <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                    </div>
                    <div>
                        <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-2 mb-2">{{ $ev->status_label }}</span>
                        <h1 class="font-combat display-4 mb-0" style="line-height: 1.02;">{{ $ev->title }}</h1>
                    </div>
                </div>
                <p class="opacity-75 mb-3" style="max-width: 64ch;">{{ $ev->description }}</p>
                <div class="d-flex flex-wrap gap-3 small mb-4">
                    <span><i class="fa-solid fa-calendar text-gold me-1" aria-hidden="true"></i>{{ $ev->date_display }}</span>
                    <span><i class="fa-solid fa-location-dot text-gold me-1" aria-hidden="true"></i>{{ $ev->venue }}</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-gold rounded-3 px-4 py-2 fw-bold">Daftarkan Kontingen</a>
                    <a href="{{ route('live-schedule') }}" class="btn btn-outline-light rounded-3 px-4 py-2">Live Match Schedule</a>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="p-4 rounded-3 bg-dark bg-opacity-50 border border-white border-opacity-25 text-center tabular-nums">
                    <div class="small font-mono text-gold mb-2">BATAS PENDAFTARAN: {{ $ev->reg_deadline_display }}</div>
                    <div data-countdown="{{ $ev->reg_deadline }}" class="mb-3"></div>
                    <div class="small font-mono">Rekening: <strong>{{ $ev->bank_name }} {{ $ev->bank_acc }}</strong></div>
                    <button type="button" class="btn btn-sm btn-outline-light rounded-3 mt-2 px-3" data-copy-text="{{ $ev->bank_acc }}">Salin Rekening</button>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container-1440">
        @include('partials.event-extra-docs', ['event' => $ev])
        <div class="row g-4">
            <div class="{{ $ev->poster_image_url ? 'col-lg-8' : 'col-lg-7' }}">
                <div class="bento-card p-4 h-100">
                    <h2 class="font-display fw-bold fs-4 mb-3" style="color: var(--text-primary);">Syarat Berkas &amp; Dokumen</h2>
                    <ul class="small text-muted-custom mb-0">
                        @foreach (($ev->requirements ?? []) as $req)
                            <li class="mb-2">{{ $req }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="{{ $ev->poster_image_url ? 'col-lg-4' : 'col-lg-5' }}">
                @if ($ev->poster_image_url)
                    <div class="bento-card p-3">
                        <div class="small font-mono text-muted-custom text-center mb-2">POSTER RESMI KEJUARAAN</div>
                        <img src="{{ $ev->poster_image_url }}" alt="Poster {{ $ev->title }}" class="img-fluid rounded-3 shadow w-100">
                    </div>
                @else
                <div class="bento-card overflow-hidden">
                    <div class="p-3 px-4 border-bottom" style="border-color: var(--border-hairline) !important;"><h2 class="font-display fw-bold fs-5 mb-0" style="color: var(--text-primary);">Perolehan Medali</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-818 tabular-nums">
                            <thead><tr><th>#</th><th>Kontingen</th><th class="text-center text-gold">E</th><th class="text-center">P</th><th class="text-center">Pr</th></tr></thead>
                            <tbody>
                                @foreach ($medals as $m)
                                    <tr><td class="font-mono">{{ $m['rank'] }}</td><td class="small">{{ $m['contingent'] }}</td><td class="text-center text-gold fw-bold">{{ $m['gold'] }}</td><td class="text-center">{{ $m['silver'] }}</td><td class="text-center">{{ $m['bronze'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
