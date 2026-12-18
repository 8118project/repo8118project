@extends('layouts.app')
@section('title', $article->title)

@section('content')
<section class="py-5">
    <div class="container" style="max-width:860px;">
        <a href="{{ route('berita') }}" class="text-muted-custom text-decoration-none small fw-semibold d-inline-block mb-3">&larr; Kembali ke Berita</a>
        <article class="bento-card overflow-hidden">
            <div class="p-4 p-lg-5 text-white" style="background: {{ $article->accent }};">
                <span class="badge bg-dark bg-opacity-75 font-mono mb-3">{{ $article->category }}</span>
                <h1 class="font-combat display-4 mb-2" style="line-height: 1.05;">{{ $article->title }}</h1>
                <div class="small font-mono opacity-75">{{ $article->author }} &middot; {{ $article->date_label }} &middot; {{ $article->read_time }}</div>
            </div>
            <div class="p-4 p-lg-5">
                <p class="lead fw-semibold mb-4" style="color: var(--text-primary); max-width: 68ch;">{{ $article->excerpt }}</p>
                <div style="max-width: 68ch;">
                    @foreach (($article->content ?? []) as $para)
                        <p class="text-muted-custom lh-lg mb-3">{{ $para }}</p>
                    @endforeach
                </div>
            </div>
        </article>
    </div>
</section>
@endsection
