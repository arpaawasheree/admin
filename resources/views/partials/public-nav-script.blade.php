@once
<script>
(() => {
    if (window.__smagaPublicNavInit) return;
    window.__smagaPublicNavInit = true;

    // Pil kaca mengikuti menu aktif/hover.
    const navBar = document.getElementById('desktopNav');
    if (navBar) {
        let pill = navBar.querySelector('.nav-pill');
        if (!pill) {
            pill = document.createElement('span');
            pill.className = 'nav-pill';
            pill.setAttribute('aria-hidden', 'true');
            navBar.prepend(pill);
        }
        const movePill = (link) => {
            if (!link) { pill.style.opacity = '0'; return; }
            pill.style.opacity = '1';
            pill.style.left = link.offsetLeft + 'px';
            pill.style.width = link.offsetWidth + 'px';
        };
        const refreshPill = () => movePill(navBar.querySelector('a.active'));
        navBar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('pointerenter', () => movePill(link));
            link.addEventListener('focus', () => movePill(link));
        });
        navBar.addEventListener('pointerleave', refreshPill);
        window.addEventListener('resize', refreshPill);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(refreshPill);
        refreshPill();
    }

    // Menu mobile: buka/tutup, tutup saat tautan diklik, klik luar, atau Escape.
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    if (menuToggle && mobileMenu) {
        const closeMenu = () => {
            mobileMenu.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu');
        };
        menuToggle.addEventListener('click', () => {
            const open = mobileMenu.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        });
        mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            if (!link.hasAttribute('data-typing-challenge-trigger')) closeMenu();
        }));
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
        document.addEventListener('click', (event) => {
            if (!mobileMenu.classList.contains('open')) return;
            if (mobileMenu.contains(event.target) || menuToggle.contains(event.target)) return;
            closeMenu();
        });
    }
})();
</script>
@endonce
