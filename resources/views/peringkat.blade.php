@extends('layouts.app')
@section('title', 'Peringkat Atlet Nasional')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <div class="mb-4">
            <h1 class="font-combat display-3 mb-2" style="color: var(--text-primary); line-height: 0.98;">PERINGKAT ATLET 818PROJECT</h1>
            <p class="text-muted-custom mb-0 tabular-nums" style="font-size: 1.02rem;">
                Akumulasi poin medali kejuaraan resmi: <strong>Emas 3</strong> &middot; <strong>Perak 2</strong> &middot; <strong>Perunggu 1</strong>
            </p>
        </div>

        <form method="get" class="bento-card p-3 mb-4">
            <div class="row g-2 align-items-center">
                <div class="col-md-6">
                    <label for="rankSearch" class="visually-hidden">Cari nama atlet atau kontingen</label>
                    <input type="text" id="rankSearch" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama atlet atau kontingen...">
                </div>
                <div class="col-md-4">
                    <label for="rankCat" class="visually-hidden">Filter kategori</label>
                    <select id="rankCat" name="cat" class="form-select">
                        <option value="all" @selected($cat==='all')>Semua Kategori</option>
                        <option value="tanding" @selected($cat==='tanding')>Tanding</option>
                        <option value="seni" @selected($cat==='seni')>Seni TGR</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-crimson rounded-3 py-2 fw-semibold">Terapkan Filter</button>
                </div>
            </div>
        </form>

        <div class="bento-card overflow-hidden">
            <div class="table-responsive">
                <table class="table table-818 tabular-nums">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Atlet</th>
                            <th>Kontingen</th>
                            <th class="d-none d-sm-table-cell">Kategori</th>
                            <th class="text-center text-gold">E</th>
                            <th class="text-center">P</th>
                            <th class="text-center">Pr</th>
                            <th class="text-end">Poin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($athletes as $idx => $a)
                            <tr>
                                <td class="font-mono fw-bold">#{{ $idx + 1 }}</td>
                                <td><a href="{{ route('atlet.detail', $a->id) }}" class="fw-semibold text-reset text-decoration-none">{{ $a->name }}</a></td>
                                <td class="small text-muted-custom">{{ $a->contingent }}</td>
                                <td class="d-none d-sm-table-cell"><span class="px-2 py-1 rounded-2 small font-mono text-uppercase" style="background:var(--bg-subtle);border:1px solid var(--border-hairline);">{{ $a->category }}</span></td>
                                <td class="text-center font-mono text-gold fw-bold">{{ $a->gold }}</td>
                                <td class="text-center font-mono">{{ $a->silver }}</td>
                                <td class="text-center font-mono">{{ $a->bronze }}</td>
                                <td class="text-end"><span class="badge bg-danger rounded-pill px-3 font-mono">{{ $a->points }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="mb-2"><i class="fa-solid fa-medal fs-2 text-muted-custom opacity-50" aria-hidden="true"></i></div>
                                    <div class="fw-semibold mb-1" style="color: var(--text-primary);">Data Peringkat Atlet Belum Tersedia</div>
                                    <div class="small text-muted-custom">Klasemen poin resmi atlet akan segera dipublikasikan dari akumulasi hasil kejuaraan 818project.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection
