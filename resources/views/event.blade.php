@extends('layouts.app')
@section('title', $ev->title)

@section('content')
<section class="py-5" style="background: {{ $ev->poster_accent }};">
    <div class="container text-white">
        <a href="{{ route('kejuaraan') }}" class="text-white-50 text-decoration-none small font-mono d-inline-block mb-3">&larr; Semua Kejuaraan</a>
        <div class="row g-4 align-items-center">
            <div class="col-lg-8">
                <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-3 mb-3">
                    <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-4 shadow" style="width:88px;height:88px;padding:8px;background:{{ $ev->has_custom_logo ? 'rgba(255,255,255,0.95)' : 'rgba(15,23,42,0.55)' }};border:2px solid rgba(255,255,255,0.25);">
                        <img src="{{ $ev->logo_url }}" alt="Logo {{ $ev->title }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                    </div>
                    <div>
                        <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-2 mb-2">{{ $ev->status_label }}</span>
                        <h1 class="font-display fw-extrabold display-5 mb-0">{{ $ev->title }}</h1>
                    </div>
                </div>
                <p class="opacity-75 mb-3">{{ $ev->description }}</p>
                <div class="d-flex flex-wrap gap-3 small mb-4">
                    <span><i class="fa-solid fa-calendar text-gold me-1"></i>{{ $ev->date_display }}</span>
                    <span><i class="fa-solid fa-location-dot text-gold me-1"></i>{{ $ev->venue }}</span>
                </div>
                <a href="{{ route('dashboard') }}" class="btn btn-gold rounded-pill px-4 fw-bold">Daftarkan Kontingen</a>
                <a href="{{ route('live-schedule') }}" class="btn btn-outline-light rounded-pill px-4">Live Match Schedule</a>
            </div>
            <div class="col-lg-4">
                <div class="p-4 rounded-4 bg-dark bg-opacity-50 border border-white border-opacity-25 text-center">
                    <div class="small font-mono text-gold mb-2">BATAS PENDAFTARAN: {{ $ev->reg_deadline_display }}</div>
                    <div data-countdown="{{ $ev->reg_deadline }}" class="mb-3"></div>
                    <div class="small font-mono">Rekening: <strong>{{ $ev->bank_name }} {{ $ev->bank_acc }}</strong></div>
                    <button type="button" class="btn btn-sm btn-outline-light rounded-pill mt-2" data-copy-text="{{ $ev->bank_acc }}">Salin Rekening</button>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="glass-card p-4 h-100">
                    <h5 class="font-display fw-bold fs-4 mb-3">SYARAT BERKAS &amp; DOKUMEN</h5>
                    <ul class="small text-muted-custom">
                        @foreach (($ev->requirements ?? []) as $req)
                            <li class="mb-1">{{ $req }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="glass-card overflow-hidden">
                    <div class="p-3 px-4 border-bottom border-secondary border-opacity-25"><h5 class="font-display fw-bold fs-4 mb-0">PEROLEHAN MEDALI</h5></div>
                    <table class="table table-sm table-818">
                        <thead><tr><th>#</th><th>Kontingen</th><th class="text-center text-gold">E</th><th class="text-center">P</th><th class="text-center">Pr</th></tr></thead>
                        <tbody>
                            @foreach ($medals as $m)
                                <tr><td class="font-mono">{{ $m['rank'] }}</td><td class="small">{{ $m['contingent'] }}</td><td class="text-center text-gold fw-bold">{{ $m['gold'] }}</td><td class="text-center">{{ $m['silver'] }}</td><td class="text-center">{{ $m['bronze'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
