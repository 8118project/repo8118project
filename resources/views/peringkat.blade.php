@extends('layouts.app')
@section('title', 'Peringkat Atlet Nasional')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="glass-card p-4 mb-4 text-center" style="background: linear-gradient(135deg, rgba(153,27,27,0.85), rgba(15,23,42,0.95));">
            <h1 class="font-display fw-extrabold text-white display-4 mb-1">PERINGKAT ATLET 818PROJECT</h1>
            <p class="text-light opacity-75 mb-0">Akumulasi Poin: Emas 3 · Perak 2 · Perunggu 1</p>
        </div>

        <form method="get" class="glass-card p-3 mb-4">
            <div class="row g-2">
                <div class="col-md-6"><input type="text" name="q" value="{{ $q }}" class="form-control bg-transparent text-reset border-secondary border-opacity-50" placeholder="Cari nama atlet atau kontingen..."></div>
                <div class="col-md-4">
                    <select name="cat" class="form-select bg-dark text-white border-secondary border-opacity-50">
                        <option value="all" @selected($cat==='all')>Semua Kategori</option>
                        <option value="tanding" @selected($cat==='tanding')>Tanding</option>
                        <option value="seni" @selected($cat==='seni')>Seni TGR</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-crimson rounded-pill">Filter</button></div>
            </div>
        </form>

        <div class="glass-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-818">
                    <thead><tr><th>#</th><th>Nama Atlet</th><th>Kontingen</th><th>Kategori</th><th class="text-center text-gold">E</th><th class="text-center">P</th><th class="text-center">Pr</th><th class="text-end">Poin</th></tr></thead>
                    <tbody>
                        @foreach ($athletes as $idx => $a)
                            <tr>
                                <td class="font-mono fw-bold">#{{ $idx + 1 }}</td>
                                <td><a href="{{ route('atlet.detail', $a->id) }}" class="fw-bold text-reset text-decoration-none">{{ $a->name }}</a></td>
                                <td class="small text-muted-custom">{{ $a->contingent }}</td>
                                <td><span class="badge bg-secondary bg-opacity-25 text-uppercase font-mono">{{ $a->category }}</span></td>
                                <td class="text-center font-mono text-gold fw-bold">{{ $a->gold }}</td>
                                <td class="text-center font-mono">{{ $a->silver }}</td>
                                <td class="text-center font-mono">{{ $a->bronze }}</td>
                                <td class="text-end"><span class="badge bg-danger rounded-pill px-3 font-mono">{{ $a->points }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
