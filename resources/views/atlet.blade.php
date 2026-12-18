@extends('layouts.app')
@section('title', 'Profil Atlet — ' . $athlete->name)

@section('content')
<section class="py-5">
    <div class="container-1440">
        <a href="{{ route('peringkat') }}" class="text-muted-custom text-decoration-none small fw-semibold d-inline-block mb-3">&larr; Kembali ke Peringkat</a>

        <div class="bento-card p-4 p-lg-5 mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge bg-danger font-mono mb-2">ATLET TERVERIFIKASI</span>
                    <h1 class="font-combat display-3 mb-1" style="color: var(--text-primary); line-height: 0.98;">{{ $athlete->name }}</h1>
                    <div class="text-muted-custom fs-6">{{ $athlete->contingent }} &middot; {{ $athlete->school }}</div>
                </div>
                <div class="col-lg-5">
                    <div class="hero-stat-strip tabular-nums">
                        <div class="hero-stat-cell text-center">
                            <div class="font-combat fs-2 lh-1 text-gold">{{ $athlete->gold }}</div>
                            <div class="small text-muted-custom mt-1">Emas</div>
                        </div>
                        <div class="hero-stat-cell text-center">
                            <div class="font-combat fs-2 lh-1" style="color: var(--text-primary);">{{ $athlete->silver }}</div>
                            <div class="small text-muted-custom mt-1">Perak</div>
                        </div>
                        <div class="hero-stat-cell text-center">
                            <div class="font-combat fs-2 lh-1" style="color: var(--text-primary);">{{ $athlete->bronze }}</div>
                            <div class="small text-muted-custom mt-1">Perunggu</div>
                        </div>
                        <div class="hero-stat-cell text-center">
                            <div class="font-combat fs-2 lh-1 text-crimson">{{ $athlete->points }}</div>
                            <div class="small text-muted-custom mt-1">Poin</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bento-card overflow-hidden">
            <div class="p-3 px-4 border-bottom" style="border-color: var(--border-hairline) !important;">
                <h2 class="font-display fw-bold fs-5 mb-0" style="color: var(--text-primary);">Riwayat Prestasi</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-818">
                    <thead><tr><th>Event</th><th>Kategori</th><th>Kelas</th><th>Medali</th></tr></thead>
                    <tbody>
                        @forelse (($athlete->history ?? []) as $h)
                            <tr>
                                <td class="fw-semibold">{{ $h['event'] }}</td>
                                <td>{{ $h['kategori'] }}</td>
                                <td>{{ $h['kelas'] }}</td>
                                <td><span class="badge bg-warning text-dark">{{ $h['medali'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted-custom">Data riwayat kejuaraan terverifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
