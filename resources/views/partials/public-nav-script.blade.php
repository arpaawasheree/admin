@once
<script>
(() => {
    if (window.__smagaPublicNavInit) return;
    window.__smagaPublicNavInit = true;

    // Pil aktif/hover untuk menu desktop.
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
        window.addEventListener('load', refreshPill);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(refreshPill);
        if (document.fonts && document.fonts.addEventListener) document.fonts.addEventListener('loadingdone', refreshPill);
        if (window.ResizeObserver) {
            const pillObserver = new ResizeObserver(refreshPill);
            pillObserver.observe(navBar);
            navBar.querySelectorAll('a').forEach((link) => pillObserver.observe(link));
        }
        refreshPill();
    }

    // Drawer mobile: buka/tutup, tutup saat tautan diklik, klik luar, atau Escape.
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    if (menuToggle && mobileMenu) {
        const closeBtn = document.getElementById('mobileClose');
        const focusables = () => Array.from(mobileMenu.querySelectorAll('a, button')).filter((el) => !el.hasAttribute('disabled'));
        const setOpen = (open, returnFocus = false) => {
            mobileMenu.classList.toggle('open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            if (open) {
                const first = focusables()[0];
                if (first) first.focus({ preventScroll: true });
            } else if (returnFocus) {
                menuToggle.focus({ preventScroll: true });
            }
        };
        menuToggle.addEventListener('click', () => setOpen(!mobileMenu.classList.contains('open')));
        if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false, true));
        mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && mobileMenu.classList.contains('open')) setOpen(false, true);
            if (event.key === 'Tab' && mobileMenu.classList.contains('open')) {
                const items = [menuToggle, ...focusables()].filter((el) => el.offsetParent !== null);
                if (!items.length) return;
                const first = items[0];
                const last = items[items.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        });
        document.addEventListener('click', (event) => {
            if (!mobileMenu.classList.contains('open')) return;
            if (mobileMenu.contains(event.target) || menuToggle.contains(event.target)) return;
            setOpen(false);
        });
    }
})();
</script>
@endonce
