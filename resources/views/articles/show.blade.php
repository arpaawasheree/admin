@extends('layouts.public-articles')

@php
    $fallbackArticleImage = asset('images/karya/karya-jn.jpg');
    $imageFor = function ($item) use ($fallbackArticleImage) {
        $featured = ltrim((string) ($item->featured_image ?: ''), '/');
        if ($featured === '') {
            return $fallbackArticleImage;
        }
        if (str_starts_with($featured, 'images/')) {
            return is_file(public_path($featured)) ? asset($featured) : $fallbackArticleImage;
        }
        $storagePath = str_starts_with($featured, 'storage/') ? substr($featured, strlen('storage/')) : $featured;
        if ($storagePath === '' || str_contains($storagePath, '..') || str_contains($storagePath, '\\')) {
            return $fallbackArticleImage;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->exists($storagePath)
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($storagePath)
            : $fallbackArticleImage;
    };

    $imageUrl = $imageFor($article);
    $imageAlt = $article->image_alt ?: 'Ilustrasi artikel '.$article->title;

    $authorName = $article->user?->name ?: 'Administrator Smaga';
    $authorDivision = $article->user?->division ?: 'Tim Administrator';
    $authorInitial = mb_strtoupper(mb_substr($authorName, 0, 1));

    $publishedLabel = $article->published_at?->translatedFormat('j F Y');

    // Tambahkan id pada setiap heading agar bisa dijadikan daftar isi.
    $bodyHtml = (string) ($article->body ?? '');
    $toc = [];
    $usedIds = [];
    $bodyHtml = preg_replace_callback('/<h([23])([^>]*)>(.*?)<\/h\1>/is', function ($matches) use (&$toc, &$usedIds) {
        $level = (int) $matches[1];
        $attributes = preg_replace('/\sid="[^"]*"/i', '', $matches[2]);
        $inner = $matches[3];
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($inner)));

        if ($text === '') {
            return $matches[0];
        }

        $base = \Illuminate\Support\Str::slug($text) ?: 'bagian';
        $id = $base;
        $suffix = 2;
        while (in_array($id, $usedIds, true)) {
            $id = $base.'-'.$suffix++;
        }
        $usedIds[] = $id;
        $toc[] = ['id' => $id, 'text' => $text, 'level' => $level];

        // Jangkar untuk menyalin tautan subjudul (dibuat setelah sanitasi HTML artikel).
        $anchor = '<a class="heading-anchor" href="#'.$id.'" data-heading-link aria-label="Salin tautan bagian '.e($text).'" title="Salin tautan bagian">#</a>';

        return '<h'.$level.$attributes.' id="'.$id.'">'.$inner.$anchor.'</h'.$level.'>';
    }, $bodyHtml);

    $plainBody = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/<\/?(p|h[1-6]|li|br|div|blockquote)[^>]*>/i', ' ', $bodyHtml))));
    $wordCount = $plainBody === '' ? 0 : count(preg_split('/\s+/', $plainBody));
    $readingTime = max(1, (int) ceil($wordCount / 200));

    $tags = collect([$article->category, $article->user?->division, $article->published_at?->format('Y')])
        ->filter()
        ->unique()
        ->values();
@endphp

@section('title', $article->title)
@section('description', $article->excerpt ?: \Illuminate\Support\Str::limit($plainBody, 155))
@section('og_image', $imageUrl)

@section('content')
<div class="article-frame">
<div class="article-hero">
    <nav class="crumbs" aria-label="Remah roti">
        <a href="{{ route('home') }}">Beranda</a>
        <i aria-hidden="true">/</i>
        <a href="{{ route('works', ['filter' => 'artikel']) }}">Artikel</a>
        <i aria-hidden="true">/</i>
        <span>{{ \Illuminate\Support\Str::limit($article->title, 48) }}</span>
    </nav>

    <header class="article-head">
        <div class="chips">
            <span class="chip">{{ $article->category }}</span>
            @if($publishedLabel)
                <span class="chip soft"><time datetime="{{ $article->published_at->toIso8601String() }}">{{ $publishedLabel }}</time></span>
            @endif
            <span class="chip soft">{{ $readingTime }} menit baca</span>
        </div>

        <h1>{{ $article->title }}</h1>

        @if($article->excerpt)
            <p class="lede">{{ $article->excerpt }}</p>
        @endif

        <div class="meta-bar">
            <div class="author">
                <span class="avatar" aria-hidden="true">{{ $authorInitial }}</span>
                <div>
                    <strong>{{ $authorName }}</strong>
                    <small>{{ $authorDivision }}</small>
                </div>
            </div>
            <span class="meta-divider" aria-hidden="true"></span>
            <div class="meta-facts">
                @if($publishedLabel)
                    <span>{{ $publishedLabel }}</span>
                @endif
                <span>{{ number_format($wordCount, 0, ',', '.') }} kata</span>
            </div>
            @include('articles._share', ['shareUrl' => url()->current(), 'shareTitle' => $article->title])
        </div>
    </header>

    <figure class="hero-figure">
        <img class="hero-img" src="{{ $imageUrl }}" alt="{{ $imageAlt }}" width="1600" height="900" fetchpriority="high" decoding="async"
             style="object-position:{{ $article->focal_x ?? 50 }}% {{ $article->focal_y ?? 50 }}%">
        @if($article->image_alt)
            <figcaption>{{ $article->image_alt }}</figcaption>
        @endif
    </figure>
</div>

<div class="article-shell {{ count($toc) ? '' : 'no-toc' }}">
    <div class="article-main">
        <article class="article-body">
            {!! $bodyHtml !!}
        </article>

        <div class="article-end">
            @if($tags->isNotEmpty())
                <div class="tags" aria-label="Tag artikel">
                    @foreach($tags as $tag)
                        <span class="tag">#{{ $tag }}</span>
                    @endforeach
                </div>
            @endif

            <div class="article-share-row">
                <span>Bagikan artikel</span>
                @include('articles._share', ['shareUrl' => url()->current(), 'shareTitle' => $article->title])
            </div>

            <div class="author-card">
                <span class="avatar" aria-hidden="true">{{ $authorInitial }}</span>
                <div>
                    <h3>{{ $authorName }}</h3>
                    <p>{{ $article->user?->division ? 'Menulis untuk divisi '.$article->user->division.' Administrator Smaga.' : 'Bagian dari tim Administrator Smaga.' }} Punya cerita, karya, atau ide yang layak dibagikan? Kirim lewat halaman aspirasi.</p>
                </div>
                <a class="btn btn-glass btn-sm" href="{{ route('faq') }}">Kirim aspirasi</a>
            </div>

            <nav class="pn" aria-label="Navigasi antar artikel">
                @if($previous)
                    <a href="{{ route('articles.public.show', $previous->slug) }}">
                        <small>← Artikel sebelumnya</small>
                        <strong>{{ $previous->title }}</strong>
                    </a>
                @else
                    <span class="is-empty" aria-hidden="true"></span>
                @endif

                @if($next)
                    <a class="next" href="{{ route('articles.public.show', $next->slug) }}">
                        <small>Artikel berikutnya →</small>
                        <strong>{{ $next->title }}</strong>
                    </a>
                @endif
            </nav>
        </div>
    </div>

    @if(count($toc))
        <details class="toc" id="articleToc" open>
            <summary>Daftar isi</summary>
            <ol>
                @foreach($toc as $item)
                    <li class="lvl-{{ $item['level'] }}">
                        <a href="#{{ $item['id'] }}">{{ $item['text'] }}</a>
                    </li>
                @endforeach
            </ol>
        </details>
    @endif
</div>
</div>

@if($related->isNotEmpty())
    <section aria-labelledby="relatedTitle">
        <div class="section-head">
            <h2 id="relatedTitle">Artikel terkait</h2>
            <a href="{{ route('works', ['filter' => 'artikel']) }}">Lihat semua →</a>
        </div>
        <div class="related">
            @foreach($related as $item)
                <a class="rel-card" href="{{ route('articles.public.show', $item->slug) }}">
                    <img src="{{ $imageFor($item) }}" alt="{{ $item->image_alt ?: 'Ilustrasi artikel '.$item->title }}"
                         width="800" height="500" decoding="async"
                         style="object-position:{{ $item->focal_x ?? 50 }}% {{ $item->focal_y ?? 50 }}%" loading="lazy">
                    <div class="rel-body">
                        <small>{{ $item->category }}</small>
                        <h3>{{ $item->title }}</h3>
                        @if($item->excerpt)
                            <p>{{ \Illuminate\Support\Str::limit($item->excerpt, 90) }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

<section class="cta" aria-labelledby="ctaTitle">
    <div>
        <h2 id="ctaTitle">Punya karya atau tulisan yang ingin tampil di sini?</h2>
        <p>Administrator Smaga membuka ruang untuk jurnalistik, desain grafis, dan programming. Lihat karya lain atau mulai daftar sebagai anggota.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('works') }}">Jelajahi karya</a>
        <a class="btn btn-glass" href="{{ route('recruitment') }}">Pendaftaran</a>
    </div>
</section>

<div class="lightbox" id="articleLightbox" role="dialog" aria-modal="true" aria-label="Pratinjau gambar artikel">
    <button class="lightbox-close" id="lightboxClose" type="button" aria-label="Tutup pratinjau gambar">✕</button>
    <img id="lightboxImage" width="1600" height="900" alt="">
    <figcaption id="lightboxCaption"></figcaption>
</div>
@endsection

@push('scripts')
<script>
(() => {
    // Skeleton gambar hero selama gambar belum selesai dimuat.
    document.querySelectorAll('.hero-figure').forEach((figure) => {
        const image = figure.querySelector('img');
        if (!image) return;
        const settle = () => figure.classList.remove('is-loading');
        if (image.complete) { settle(); return; }
        figure.classList.add('is-loading');
        image.addEventListener('load', settle, { once: true });
        image.addEventListener('error', settle, { once: true });
    });

    const progress = document.getElementById('readProgress');
    const toTop = document.getElementById('toTop');
    const toast = document.getElementById('articleToast');

    const showToast = (message) => {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.add('show');
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(() => toast.classList.remove('show'), 2200);
    };

    const onScroll = () => {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        if (progress) progress.style.width = (max > 0 ? Math.min(100, (scrollTop / max) * 100) : 0) + '%';
        if (toTop) toTop.classList.toggle('show', scrollTop > 480);
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);

    if (toTop) {
        toTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    // Salin teks ke clipboard; bila API modern menolak (izin/aktivasi), pakai fallback textarea.
    const copyText = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return;
            } catch (error) {
                // Lanjut ke fallback di bawah.
            }
        }
        const field = document.createElement('textarea');
        field.value = text;
        field.setAttribute('readonly', '');
        field.style.position = 'fixed';
        field.style.opacity = '0';
        document.body.appendChild(field);
        field.select();
        let copied = false;
        try { copied = document.execCommand('copy'); } catch (error) { copied = false; }
        field.remove();
        if (!copied) throw new Error('copy-failed');
    };

    document.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', async () => {
            const link = button.getAttribute('data-copy-link');
            try {
                await copyText(link);
                showToast('Tautan artikel disalin.');
            } catch (error) {
                showToast('Tidak bisa menyalin otomatis. Salin dari address bar.');
            }
        });
    });

    // Salin tautan subjudul lalu gulir ke bagian tersebut.
    document.querySelectorAll('[data-heading-link]').forEach((anchor) => {
        anchor.addEventListener('click', async (event) => {
            event.preventDefault();
            const hash = anchor.getAttribute('href') || '';
            const target = hash ? document.querySelector(hash) : null;
            try {
                await copyText(window.location.origin + window.location.pathname + hash);
                showToast('Tautan bagian disalin.');
            } catch (error) {
                showToast('Tidak bisa menyalin otomatis. Salin dari address bar.');
            }
            if (target) {
                window.history.replaceState(null, '', hash);
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Tombol salin pada blok kode.
    document.querySelectorAll('.article-body pre').forEach((pre) => {
        const codeText = pre.textContent;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'code-copy';
        button.textContent = 'Salin';
        button.setAttribute('aria-label', 'Salin kode');
        button.addEventListener('click', async () => {
            try {
                await copyText(codeText);
                button.textContent = 'Tersalin';
                showToast('Kode disalin.');
            } catch (error) {
                button.textContent = 'Gagal';
            }
            window.setTimeout(() => { button.textContent = 'Salin'; }, 1800);
        });
        pre.appendChild(button);
    });

    // Lightbox gambar isi artikel.
    const lightbox = document.getElementById('articleLightbox');
    const lightboxImage = document.getElementById('lightboxImage');
    const lightboxCaption = document.getElementById('lightboxCaption');
    const lightboxClose = document.getElementById('lightboxClose');
    let lastFocused = null;

    const closeLightbox = () => {
        if (!lightbox || !lightbox.classList.contains('open')) return;
        lightbox.classList.remove('open');
        document.documentElement.style.overflow = '';
        if (lightboxImage) lightboxImage.removeAttribute('src');
        if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
    };

    if (lightbox && lightboxImage) {
        document.querySelectorAll('.article-body img').forEach((image) => {
            if (image.closest('a')) return;
            image.tabIndex = 0;
            image.setAttribute('role', 'button');
            image.setAttribute('aria-label', 'Perbesar gambar' + (image.alt ? ': ' + image.alt : ''));
            const openLightbox = () => {
                lastFocused = document.activeElement;
                lightboxImage.src = image.currentSrc || image.src;
                lightboxImage.alt = image.alt || '';
                if (lightboxCaption) lightboxCaption.textContent = image.alt || '';
                lightbox.classList.add('open');
                document.documentElement.style.overflow = 'hidden';
                if (lightboxClose) lightboxClose.focus();
            };
            image.addEventListener('click', openLightbox);
            image.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openLightbox();
                }
            });
        });
        if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', (event) => { if (event.target === lightbox) closeLightbox(); });
        document.addEventListener('keydown', (event) => {
            if (!lightbox.classList.contains('open')) return;
            if (event.key === 'Escape') {
                closeLightbox();
                return;
            }
            // Jebakan fokus: satu-satunya kontrol di lightbox adalah tombol tutup.
            if (event.key === 'Tab' && lightboxClose) {
                event.preventDefault();
                lightboxClose.focus();
            }
        });
    }

    const links = Array.from(document.querySelectorAll('.toc a[href^="#"]'));
    if (links.length && 'IntersectionObserver' in window) {
        const targets = new Map();
        links.forEach((link) => {
            const target = document.querySelector(link.getAttribute('href'));
            if (target) targets.set(target, link);
        });
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                links.forEach((link) => link.classList.remove('active'));
                const active = targets.get(entry.target);
                if (active) active.classList.add('active');
            });
        }, { rootMargin: '-96px 0px -70% 0px', threshold: 0 });
        targets.forEach((link, target) => observer.observe(target));
    }
})();
</script>
@endpush
