@extends('layouts.app')
@section('title', 'Berita & Artikel Persilatan')

@section('content')
<section class="py-5">
    <div class="container">
        <div class="glass-card p-4 mb-4 text-center" style="background: linear-gradient(135deg, rgba(15,23,42,0.95), rgba(153,27,27,0.85));">
            <h1 class="font-display fw-extrabold text-white display-4 mb-1">818PROJECT NEWSROOM</h1>
            <p class="text-light opacity-75 mb-0">Berita kejuaraan, regulasi PB IPSI &amp; PERSILAT terbaru, dan teknologi VAR.</p>
        </div>
        <div class="row g-4">
            @foreach ($newsList as $n)
                <div class="col-md-6">
                    <div class="glass-card glass-card-hover h-100 overflow-hidden d-flex flex-column">
                        <div class="p-4 text-white" style="min-height:150px; background: {{ $n->accent }};">
                            <span class="badge bg-warning text-dark mb-2">{{ $n->category }}</span>
                            <h4 class="font-display fw-bold fs-3 mb-0">{{ $n->title }}</h4>
                        </div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <p class="small text-muted-custom">{{ $n->excerpt }}</p>
                            <a href="{{ route('berita.detail', $n->slug) }}" class="fw-bold text-crimson text-decoration-none small">Baca Selengkapnya &rarr;</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
