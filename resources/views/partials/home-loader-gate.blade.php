@once
@php
    $handoffLogoDataUri = 'data:image/svg+xml;base64,'.base64_encode(file_get_contents(public_path('images/gemini-svg.svg')));
@endphp
<template id="smagaPixelHandoffLogoTemplate">
    @include('partials.site-logo-mark', [
        'logoClass' => 'smaga-pixel-handoff-logo',
        'logoSource' => $handoffLogoDataUri,
        'logoAlt' => '',
        'logoFetchPriority' => 'high',
    ])
</template>
<style>
    html.smaga-pixel-prepaint{background:#06182c}
    html.smaga-pixel-prepaint::after{content:"";position:fixed;inset:0;z-index:2147483000;background:#06182c;pointer-events:auto}
    .smaga-pixel-handoff-logo{position:fixed;z-index:2147483001;left:50%;top:50%;width:clamp(190px,min(36vw,56vh),320px);height:auto;
        transform:translate(-50%,-50%);filter:drop-shadow(0 14px 30px rgba(0,6,16,.4));opacity:0;pointer-events:none;user-select:none;-webkit-user-drag:none}
    /* Ruang scrollbar selalu disediakan agar konten tidak bergeser saat kunci scroll dilepas setelah transisi. */
    html{scrollbar-gutter:stable}
    /* Pil menu tidak perlu meluncur dari posisi lama saat halaman baru tiba. */
    html.home-arrived .site-header .nav-pill,
    html.home-arrived .site-header .desktop-nav a,
    html.home-loader-pending .site-header .nav-pill,
    html.home-loader-pending .site-header .desktop-nav a{transition:none !important}

    /* Tahap 2: elemen aset disembunyikan sejak paint pertama selama layar masih tertutup
       (loading screen awal atau transisi piksel). Animasi naik + stagger dijalankan mesin piksel
       saat layar sudah ~76% terbuka; elemen di bawah layar pertama menyusul lewat IntersectionObserver. */
    html.smaga-asset-pending body :where([data-rise],[data-reveal],.rel-card,.author-card,.cta,.reveal:not([data-rise-group])):not(.smaga-revealed),
    html.smaga-asset-pending body [data-rise-group] > :not(.smaga-revealed){
        opacity:0;
        transform:translateY(var(--smaga-rise-distance,32px));
    }
    @media (prefers-reduced-motion:reduce){
        html.smaga-asset-pending body :where([data-rise],[data-reveal],.rel-card,.author-card,.cta,.reveal:not([data-rise-group])),
        html.smaga-asset-pending body [data-rise-group] > *{
            opacity:1 !important;
            transform:none !important;
        }
    }
</style>
<script>
(() => {
    try {
        const root = document.documentElement;
        // Kembali/maju dari riwayat browser bukan kunjungan awal: tampilkan halaman langsung.
        try {
            const nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
            if (nav && nav.type === 'back_forward') return;
        } catch (error) {}

        // Datang dari transisi piksel menu lain: halaman tujuan langsung tertutup sejak paint pertama.
        try {
            const raw = sessionStorage.getItem('smagaPixelHandoff');
            const token = raw ? JSON.parse(raw) : null;
            if (token && token.to === (location.pathname + location.search) && Date.now() - token.t < 15000) {
                sessionStorage.removeItem('smagaPixelHandoff');
                const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (token.reduced || reduce) {
                    // Reduced motion: tanpa piksel dan tanpa animasi aset, cukup fade pendek di halaman tujuan.
                    root.classList.add('smaga-reduced-arrive');
                    window.setTimeout(() => root.classList.remove('smaga-reduced-arrive'), 210);
                    return;
                }
                const template = document.getElementById('smagaPixelHandoffLogoTemplate');
                const logo = template && template.content.firstElementChild
                    ? template.content.firstElementChild.cloneNode(true)
                    : null;
                if (!(logo instanceof HTMLImageElement)) {
                    console.error('Logo transisi piksel tidak tersedia pada template handoff.');
                    return;
                }
                logo.id = 'smagaPixelHandoffLogo';
                root.appendChild(logo);
                window.__smagaHandoffLogo = logo;
                window.__smagaPixelArrival = { dir: token.dir < 0 ? -1 : 1, mode: 'menu', startedAt: performance.now() };
                root.classList.add('smaga-pixel-prepaint', 'home-arrived', 'smaga-asset-pending');
                // Fallback darurat bila mesin piksel tidak pernah berjalan: jangan biarkan halaman gelap/tersembunyi.
                window.setTimeout(() => {
                    root.classList.remove('home-arrived');
                    if (!window.__smagaRevealActive) {
                        root.classList.remove('smaga-pixel-prepaint', 'smaga-asset-pending');
                        if (window.__smagaHandoffLogo) window.__smagaHandoffLogo.remove();
                        window.__smagaHandoffLogo = null;
                    }
                }, 6000);
                return;
            }
        } catch (error) {}

        // Pengguna reduced-motion langsung melihat konten.
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        root.classList.add('home-loader-pending', 'home-loader-lock', 'smaga-asset-pending');
        // Fallback darurat bila skrip loader di body tidak pernah berjalan.
        window.setTimeout(() => {
            if (!root.classList.contains('home-loader-pending')) return;
            root.classList.remove('home-loader-pending', 'home-loader-lock', 'smaga-asset-pending');
            const loader = document.getElementById('homeLoader');
            if (loader) loader.hidden = true;
        }, 14000);
    } catch (error) {}
})();
</script>
@endonce
