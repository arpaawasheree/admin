@php
    $navArtikelAktif = request()->routeIs('articles.public.*')
        || (request()->routeIs('works') && request()->query('filter') === 'artikel');
    $navKaryaAktif = request()->routeIs('works') && ! $navArtikelAktif;
    $navAktif = static fn (bool $aktif): string => $aktif ? 'active' : '';
@endphp
<header class="site-header" id="top">
    <nav class="nav glass" aria-label="Navigasi utama">
        <a class="brand" href="{{ route('home') }}">
            <img class="brand-logo" src="{{ asset('images/logo-administrator.png') }}" width="50" height="50" decoding="async" alt="Logo Administrator Smaga" onload="this.classList.add('show')" onerror="this.remove()">
            <span class="brand-fallback" id="brandFallback">
                <span class="brand-text"><strong>ADMINISTRATOR</strong><small>SMAGA · CREATIVE TECH CLUB</small></span>
            </span>
        </a>
        <div class="desktop-nav" id="desktopNav">
            <a href="{{ route('home') }}" class="{{ $navAktif(request()->routeIs('home')) }}">Beranda</a>
            <a href="{{ route('vision') }}" class="{{ $navAktif(request()->routeIs('vision')) }}">Visi &amp; Misi</a>
            <a href="{{ route('members') }}" class="{{ $navAktif(request()->routeIs('members')) }}">Anggota</a>
            <a href="{{ route('faq') }}" class="{{ $navAktif(request()->routeIs('faq')) }}">FAQ &amp; Aspirasi</a>
            <a href="{{ route('works') }}" class="{{ $navAktif($navKaryaAktif) }}">Karya</a>
            <a href="{{ route('works', ['filter' => 'artikel']) }}" class="{{ $navAktif($navArtikelAktif) }}">Artikel</a>
        </div>
        <div class="nav-actions">
            <button class="icon-button menu-toggle" id="menuToggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu">☰</button>
        </div>
    </nav>
    <div class="mobile-menu" id="mobileMenu">
        <a href="{{ route('home') }}">Beranda</a>
        <a href="{{ route('vision') }}">Visi &amp; Misi</a>
        <a href="{{ route('members') }}">Anggota</a>
        <a href="{{ route('faq') }}">FAQ &amp; Aspirasi</a>
        <a href="{{ route('works') }}">Karya</a>
        <a href="{{ route('works', ['filter' => 'artikel']) }}">Artikel</a>
    </div>
</header>
