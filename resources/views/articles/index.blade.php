@extends('layouts.public-articles')

@section('title', 'Artikel')
@section('description', 'Artikel yang dipublikasikan oleh Administrator Smaga.')

@section('content')
<header>
    <p class="muted">Administrator Smaga · Publikasi</p>
    <h1>Artikel</h1>
    <p class="lede">Catatan, liputan, dan tulisan yang sudah kami terbitkan.</p>
</header>

<div class="grid">
    @forelse($articles as $article)
        <article class="card">
            @if($article->featured_image)
                @php
                    $imageUrl = str_starts_with($article->featured_image, 'images/')
                        ? asset($article->featured_image)
                        : \Illuminate\Support\Facades\Storage::disk('public')->url($article->featured_image);
                @endphp
                <a href="{{ route('articles.public.show', $article->slug) }}">
                    <img src="{{ $imageUrl }}" alt="{{ $article->image_alt ?? '' }}" width="800" height="450" loading="lazy" decoding="async" style="object-position: {{ $article->focal_x ?? 50 }}% {{ $article->focal_y ?? 50 }}%">
                </a>
            @endif
            <div class="card-content">
                <p class="date">{{ $article->published_at?->translatedFormat('j F Y') ?? 'Artikel' }} · {{ $article->category }}</p>
                <h2><a href="{{ route('articles.public.show', $article->slug) }}">{{ $article->title }}</a></h2>
                @if($article->excerpt)<p class="excerpt">{{ $article->excerpt }}</p>@endif
            </div>
        </article>
    @empty
        <p class="muted">Belum ada artikel yang dipublikasikan.</p>
    @endforelse
</div>

<div class="pager">
    @if($articles->previousPageUrl())<a href="{{ $articles->previousPageUrl() }}">‹ Artikel terbaru</a>@else<span></span>@endif
    @if($articles->nextPageUrl())<a href="{{ $articles->nextPageUrl() }}">Artikel berikutnya ›</a>@endif
</div>
@endsection
