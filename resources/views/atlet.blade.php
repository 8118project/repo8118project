@extends('layouts.app')
@section('title', 'Profil Atlet — ' . $athlete->name)

@section('content')
<section class="py-5">
    <div class="container">
        <a href="{{ route('peringkat') }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">&larr; Kembali ke Peringkat</a>
        <div class="glass-card p-4 mb-4" style="background: linear-gradient(135deg, rgba(153,27,27,0.88), rgba(15,23,42,0.96));">
            <span class="badge bg-danger font-mono mb-2">PROFIL ATLET TERVERIFIKASI</span>
            <h1 class="font-display fw-extrabold text-white display-4 mb-1">{{ $athlete->name }}</h1>
            <div class="text-light opacity-75">{{ $athlete->contingent }} &middot; {{ $athlete->school }}</div>
        </div>
        <div class="row g-3 mb-4 text-center">
            <div class="col-3"><div class="glass-card p-3"><div class="small text-muted-custom">EMAS</div><div class="fs-2 fw-bold text-gold">{{ $athlete->gold }}</div></div></div>
            <div class="col-3"><div class="glass-card p-3"><div class="small text-muted-custom">PERAK</div><div class="fs-2 fw-bold">{{ $athlete->silver }}</div></div></div>
            <div class="col-3"><div class="glass-card p-3"><div class="small text-muted-custom">PERUNGGU</div><div class="fs-2 fw-bold">{{ $athlete->bronze }}</div></div></div>
            <div class="col-3"><div class="glass-card p-3 border-danger"><div class="small text-muted-custom">POIN</div><div class="fs-2 fw-bold text-crimson">{{ $athlete->points }}</div></div></div>
        </div>
        <div class="glass-card overflow-hidden">
            <div class="p-3 px-4 border-bottom border-secondary border-opacity-25"><h5 class="font-display fw-bold fs-4 mb-0">RIWAYAT PRESTASI</h5></div>
            <table class="table table-818">
                <thead><tr><th>Event</th><th>Kategori</th><th>Kelas</th><th>Medali</th></tr></thead>
                <tbody>
                    @forelse (($athlete->history ?? []) as $h)
                        <tr><td class="fw-bold">{{ $h['event'] }}</td><td>{{ $h['kategori'] }}</td><td>{{ $h['kelas'] }}</td><td><span class="badge bg-warning text-dark">{{ $h['medali'] }}</span></td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted-custom">Data riwayat kejuaraan terverifikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
