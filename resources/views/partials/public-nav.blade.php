@php
    $navArtikelAktif = request()->routeIs('articles.public.*')
        || (request()->routeIs('works') && request()->query('filter') === 'artikel');
    $navKaryaAktif = request()->routeIs('works') && ! $navArtikelAktif;
    $navLinks = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Visi & Misi', 'href' => route('vision'), 'active' => request()->routeIs('vision')],
        ['label' => 'Anggota', 'href' => route('members'), 'active' => request()->routeIs('members')],
        ['label' => 'FAQ & Aspirasi', 'href' => route('faq'), 'active' => request()->routeIs('faq')],
        ['label' => 'Karya', 'href' => route('works'), 'active' => $navKaryaAktif],
        ['label' => 'Artikel', 'href' => route('works', ['filter' => 'artikel']), 'active' => $navArtikelAktif],
    ];
@endphp
<header class="site-header" id="top">
    <nav class="nav" aria-label="Navigasi utama">
        <a class="brand" href="{{ route('home') }}" aria-label="Administrator Smaga — Beranda">
            <img class="brand-logo" src="{{ asset('images/logo-administrator.png') }}" alt="" width="44" height="44" onload="this.classList.add('show')" onerror="this.remove()">
            <span class="brand-fallback" id="brandFallback">
                <span class="brand-text"><strong>ADMINISTRATOR</strong><small>SMAGA · CREATIVE TECH CLUB</small></span>
            </span>
        </a>
        <div class="desktop-nav" id="desktopNav">
            @foreach ($navLinks as $link)
                <a href="{{ $link['href'] }}" class="{{ $link['active'] ? 'active' : '' }}"@if ($link['active']) aria-current="page"@endif>{{ $link['label'] }}</a>
            @endforeach
        </div>
        <div class="nav-actions">
            <a class="nav-cta" href="{{ route('works') }}">Lihat Karya <span class="nav-cta-arrow" aria-hidden="true">→</span></a>
            <button class="icon-button menu-toggle" id="menuToggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobileMenu" aria-haspopup="true">
                <span class="menu-bars" aria-hidden="true"><i></i><i></i><i></i></span>
            </button>
        </div>
    </nav>
    <div class="mobile-menu" id="mobileMenu" aria-label="Menu navigasi seluler">
        <div class="mobile-menu-head">
            <span>Menu</span>
            <button class="mobile-close" id="mobileClose" type="button" aria-label="Tutup menu">×</button>
        </div>
        <div class="mobile-menu-links">
            @foreach ($navLinks as $link)
                <a href="{{ $link['href'] }}" class="{{ $link['active'] ? 'active' : '' }}"@if ($link['active']) aria-current="page"@endif>{{ $link['label'] }}</a>
            @endforeach
        </div>
        <a class="mobile-cta" href="{{ route('works') }}">Lihat Karya <span aria-hidden="true">→</span></a>
    </div>
</header>
