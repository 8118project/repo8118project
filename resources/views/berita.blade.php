@extends('layouts.app')
@section('title', 'Berita & Artikel Persilatan')

@section('content')
<section class="py-5">
    <div class="container-1440">
        <div class="mb-5">
            <h1 class="font-combat display-3 mb-2" style="color: var(--text-primary); line-height: 0.98;">818PROJECT NEWSROOM</h1>
            <p class="text-muted-custom mb-0" style="font-size: 1.05rem; max-width: 60ch;">
                Laporan kejuaraan, pembaruan regulasi PB IPSI &amp; PERSILAT, serta perkembangan teknologi VAR Pencak Silat.
            </p>
        </div>

        <div class="row g-4">
            @foreach ($newsList as $n)
                <div class="col-md-6">
                    <article class="bento-card glass-card-hover h-100 overflow-hidden d-flex flex-column">
                        <div class="p-4 text-white" style="min-height:156px; background: {{ $n->accent }};">
                            <span class="badge bg-dark bg-opacity-75 font-mono mb-3">{{ $n->category }}</span>
                            <h2 class="font-combat fs-2 mb-0" style="line-height: 1.1;">{{ $n->title }}</h2>
                        </div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <p class="text-muted-custom mb-4" style="font-size: 0.95rem;">{{ $n->excerpt }}</p>
                            <a href="{{ route('berita.detail', $n->slug) }}" class="fw-semibold text-crimson text-decoration-none small">Baca Artikel &rarr;</a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
