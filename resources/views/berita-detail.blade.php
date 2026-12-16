@extends('layouts.app')
@section('title', $article->title)

@section('content')
<section class="py-5">
    <div class="container" style="max-width:860px;">
        <a href="{{ route('berita') }}" class="text-muted-custom text-decoration-none small font-mono d-inline-block mb-3">&larr; Semua Berita</a>
        <article class="glass-card overflow-hidden">
            <div class="p-4 p-lg-5 text-white" style="background: {{ $article->accent }};">
                <span class="badge bg-warning text-dark mb-2">{{ $article->category }}</span>
                <h1 class="font-display fw-extrabold display-5 mb-2">{{ $article->title }}</h1>
                <div class="small font-mono opacity-75">{{ $article->author }} &middot; {{ $article->date_label }} &middot; {{ $article->read_time }}</div>
            </div>
            <div class="p-4 p-lg-5">
                <p class="lead fw-semibold mb-4">{{ $article->excerpt }}</p>
                @foreach (($article->content ?? []) as $para)
                    <p class="text-muted-custom lh-lg mb-3">{{ $para }}</p>
                @endforeach
            </div>
        </article>
    </div>
</section>
@endsection
