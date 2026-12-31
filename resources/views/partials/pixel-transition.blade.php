@once
@php
    $pixelLogoSrc = asset('images/gemini-svg.svg');
@endphp
<style>
    /* Layar sementara sebelum skrip piksel siap: menutup halaman tujuan agar tidak sempat terlihat. */
    html.smaga-pixel-prepaint{background:var(--pixel-navy,#06182c)}
    html.smaga-pixel-prepaint::after{content:"";position:fixed;inset:0;z-index:2147483000;background:#06182c;pointer-events:auto}
    html.smaga-pixel-prepaint,html.smaga-pixel-prepaint body,
    html.smaga-transitioning,html.smaga-transitioning body{overflow:hidden}

    /* Overlay piksel: satu canvas fullscreen + logo SVG yang sama dengan loading screen. */
    .pixel-transition{position:fixed;inset:0;z-index:2147483000;display:none;overflow:hidden;background:transparent;pointer-events:none;contain:strict}
    .pixel-transition.is-active{display:block}
    .pixel-transition.is-blocking{pointer-events:auto}
    .pixel-transition__canvas{position:absolute;inset:0;display:block;width:100%;height:100%}

    .pixel-transition__logo{position:absolute;left:50%;top:50%;width:clamp(190px,min(36vw,56vh),320px);aspect-ratio:1;
        transform:translate(-50%,-50%);opacity:0;pointer-events:none;will-change:opacity;
        transition:opacity var(--smaga-logo-fade,56ms) linear}
    .pixel-transition.has-logo .pixel-transition__logo{opacity:1}
    .pixel-transition.has-logo.is-logo-out .pixel-transition__logo{opacity:0}

    /* Setiap lapisan memakai aset logo yang sama dengan loading screen, dipotong per bagian agar muncul bertahap. */
    .pt-logo__layer{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:contain;opacity:0;
        pointer-events:none;user-select:none;-webkit-user-drag:none}
    .pt-logo__line-top{clip-path:inset(24.8% 5% 70.4% 6%)}
    .pt-logo__line-bottom{clip-path:inset(71.6% 5% 25.4% 6%)}
    .pt-logo__text-admin{clip-path:inset(29.5% 5% 55.5% 5%)}
    .pt-logo__text-sma3{clip-path:inset(44.5% 40% 32% 5%)}
    .pt-logo__text-term{clip-path:inset(44.5% 5% 32% 70%)}
    .pt-logo__bars{clip-path:inset(68.5% 29.5% 28.5% 6%)}
    .pt-logo__tagline{position:absolute;left:50%;top:76%;margin:0;transform:translate(-50%,10px);opacity:0;
        font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;font-size:12px;font-weight:500;line-height:1.3;
        letter-spacing:3px;text-transform:uppercase;color:#8fd8f5;white-space:nowrap;text-shadow:0 1px 10px rgba(2,10,20,.5)}
    .pixel-transition__logo.is-static .pt-logo__layer{opacity:1;transform:none}
    .pixel-transition__logo.is-static .pt-logo__tagline{opacity:1;transform:translate(-50%,0)}

    /* Reduced motion: tanpa piksel, hanya fade pendek 160 ms. */
    html.smaga-reduced-arrive::after{content:"";position:fixed;inset:0;z-index:2147483000;background:#06182c;pointer-events:none;
        animation:smagaReducedFade 160ms linear both}
    @keyframes smagaReducedFade{from{opacity:1}to{opacity:0}}
    @media (prefers-reduced-motion:reduce){
        .pixel-transition{display:none !important}
        html.smaga-pixel-prepaint::after{display:none !important}
    }
</style>

<div class="pixel-transition" id="smagaPixelTransition" aria-hidden="true" data-state="idle">
    <canvas class="pixel-transition__canvas" aria-hidden="true"></canvas>
    <div class="pixel-transition__logo" aria-hidden="true">
        <img class="pt-logo__layer pt-logo__line-top" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <img class="pt-logo__layer pt-logo__line-bottom" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <img class="pt-logo__layer pt-logo__text-admin" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <img class="pt-logo__layer pt-logo__text-sma3" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <img class="pt-logo__layer pt-logo__text-term" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <img class="pt-logo__layer pt-logo__bars" src="{{ $pixelLogoSrc }}" alt="" decoding="async" draggable="false">
        <span class="pt-logo__tagline">SMAN 3 SURAKARTA</span>
    </div>
</div>

<script>
(() => {
    if (window.__smagaPixelEngine) return;
    const overlay = document.getElementById('smagaPixelTransition');
    if (!overlay) return;

    // Semua parameter transisi piksel dikumpulkan di satu objek.
    const CONFIG = {
        duration: 1400,
        cell: {
            minPx: 40,
            maxPx: 72,
            vwRatio: 0.05,
            maxDpr: 2,
            maxCells: 1600,
        },
        colors: {
            cyan: '#00b4e6',
            navy: '#06182c',
        },
        phases: {
            cyanIn: [0.04, 0.32],
            navyIn: [0.10, 0.48],
            logoIn: [0.46, 0.64],
            logoOut: [0.64, 0.68],
            swap: 0.58,
            navyOut: [0.68, 0.92],
            cyanOut: [0.70, 1.00],
        },
        popRatio: 0.06,
        navyJitterRatio: 0.02,
        logo: {
            staggerMs: 16,
            lineMs: 110,
            textMs: 100,
            barMs: 110,
            taglineMs: 90,
            fadeMs: 56,
            layers: [
                { sel: '.pt-logo__line-top', kind: 'clip', dur: 'lineMs', delay: 0, from: 'inset(24.8% 94% 70.4% 6%)', to: 'inset(24.8% 5% 70.4% 6%)' },
                { sel: '.pt-logo__line-bottom', kind: 'clip', dur: 'lineMs', delay: 1, from: 'inset(71.6% 94% 25.4% 6%)', to: 'inset(71.6% 5% 25.4% 6%)' },
                { sel: '.pt-logo__text-admin', kind: 'rise', dur: 'textMs', delay: 1, from: 'translateY(12px)' },
                { sel: '.pt-logo__text-sma3', kind: 'rise', dur: 'textMs', delay: 2, from: 'translateY(12px)' },
                { sel: '.pt-logo__text-term', kind: 'rise', dur: 'textMs', delay: 2, from: 'translateY(10px)' },
                { sel: '.pt-logo__bars', kind: 'clip', dur: 'barMs', delay: 3, from: 'inset(68.5% 94% 28.5% 6%)', to: 'inset(68.5% 29.5% 28.5% 6%)' },
                { sel: '.pt-logo__tagline', kind: 'rise', dur: 'taglineMs', delay: 4, from: 'translateY(8px)' },
            ],
        },
        // Tahap 2: animasi naik aset (opacity 0->1, translateY 32px->0) yang mulai saat piksel ~76% terbuka.
        reveal: {
            startAt: 0.76,
            duration: 800,
            distance: 32,
            stagger: 70,
            maxStagger: 600,
            ease: 'cubic-bezier(.22,1,.36,1)',
            foldRatio: 0.96,
            threshold: 0.02,
            rootMargin: '0px 0px -6% 0px',
        },
        loaderExitHoldMs: 160,
        arrivalHoldMs: 140,
        assetTimeoutMs: 1500,
        handoffKey: 'smagaPixelHandoff',
        handoffMaxAgeMs: 15000,
        lastPathKey: 'smagaPixelLastPath',
        lastDirKey: 'smagaPixelLastDir',
        reducedFadeMs: 170,
    };

    const root = document.documentElement;
    const canvas = overlay.querySelector('.pixel-transition__canvas');
    const logo = overlay.querySelector('.pixel-transition__logo');
    const ctx = canvas.getContext('2d');
    const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
    const reducedQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const prefersReduced = () => !!(reducedQuery && reducedQuery.matches);

    let grid = null;
    let activeState = null;
    let rafId = 0;
    let locked = false;
    let logoAnims = [];
    let resizeTimer = 0;

    root.style.setProperty('--smaga-logo-fade', CONFIG.logo.fadeMs + 'ms');
    root.style.setProperty('--smaga-rise-distance', CONFIG.reveal.distance + 'px');

    const clamp = (value, min, max) => (value < min ? min : value > max ? max : value);
    const frac = (value) => value - Math.floor(value);
    const normalizePath = (value) => value.replace(/\/+$/, '') || '/';
    const currentHref = () => location.pathname + location.search;

    // cubic-bezier(.65,0,.35,1) untuk tiap kotak yang membesar/mengecil dari titik tengah.
    const makeCubicBezier = (x1, y1, x2, y2) => {
        const coefA = (a1, a2) => 1 - 3 * a2 + 3 * a1;
        const coefB = (a1, a2) => 3 * a2 - 6 * a1;
        const coefC = (a1) => 3 * a1;
        const calc = (t, a1, a2) => ((coefA(a1, a2) * t + coefB(a1, a2)) * t + coefC(a1)) * t;
        const slope = (t, a1, a2) => 3 * coefA(a1, a2) * t * t + 2 * coefB(a1, a2) * t + coefC(a1);
        return (x) => {
            if (x <= 0) return 0;
            if (x >= 1) return 1;
            let t = x;
            for (let i = 0; i < 8; i++) {
                const diff = calc(t, x1, x2) - x;
                if (Math.abs(diff) < 1e-5) break;
                const d = slope(t, x1, x2);
                if (Math.abs(d) < 1e-6) break;
                t -= diff / d;
            }
            return calc(clamp(t, 0, 1), y1, y2);
        };
    };
    const easePop = makeCubicBezier(0.65, 0, 0.35, 1);

    const isPublicPath = (pathname) => {
        const clean = normalizePath(pathname);
        if (clean === '/') return true;
        if (clean === '/artikel' || /^\/artikel\/[^/]+$/.test(clean)) return true;
        return /^\/(?:visi-misi|anggota|faq|karya|pendaftaran)$/.test(clean);
    };

    // Urutan menu kiri -> kanan untuk menentukan arah sapuan.
    const menuOrder = (href) => {
        try {
            const url = new URL(href, location.href);
            const path = normalizePath(url.pathname);
            if (path === '/') return 0;
            if (path === '/visi-misi') return 1;
            if (path === '/anggota') return 2;
            if (path === '/faq') return 3;
            if (path === '/karya') return url.searchParams.get('filter') === 'artikel' ? 5 : 4;
            if (path === '/artikel' || /^\/artikel\/.+/.test(path)) return 5;
            if (path === '/pendaftaran') return 6;
        } catch (error) {}
        return 4;
    };

    const storedDir = () => {
        try { return Number(sessionStorage.getItem(CONFIG.lastDirKey)) < 0 ? -1 : 1; } catch (error) { return 1; }
    };

    const directionFor = (fromHref, toHref) => {
        const diff = menuOrder(toHref) - menuOrder(fromHref);
        if (diff < 0) return -1;
        if (diff > 0) return 1;
        return storedDir();
    };

    const rememberPath = () => {
        try { sessionStorage.setItem(CONFIG.lastPathKey, currentHref()); } catch (error) {}
    };
    const previousPath = () => {
        try { return sessionStorage.getItem(CONFIG.lastPathKey) || ''; } catch (error) { return ''; }
    };

    const lockOverlay = () => {
        locked = true;
        root.classList.add('smaga-transitioning');
    };
    const unlockOverlay = () => {
        locked = false;
        root.classList.remove('smaga-transitioning');
    };

    const cancelLogoAnims = () => {
        logoAnims.forEach((anim) => { try { anim.cancel(); } catch (error) {} });
        logoAnims = [];
    };
    const resetLogo = () => {
        cancelLogoAnims();
        overlay.classList.remove('has-logo', 'is-logo-out');
        logo.classList.remove('is-static');
    };
    const showLogoStatic = () => {
        cancelLogoAnims();
        overlay.classList.remove('is-logo-out');
        overlay.classList.add('has-logo');
        logo.classList.add('is-static');
    };
    const showLogoStaged = () => {
        cancelLogoAnims();
        overlay.classList.remove('is-logo-out');
        overlay.classList.add('has-logo');
        logo.classList.remove('is-static');
        const ease = 'cubic-bezier(.22,1,.36,1)';
        CONFIG.logo.layers.forEach((layer) => {
            const node = logo.querySelector(layer.sel);
            if (!node) return;
            const delay = layer.delay * CONFIG.logo.staggerMs;
            const duration = CONFIG.logo[layer.dur];
            const keyframes = layer.kind === 'clip'
                ? [{ clipPath: layer.from, opacity: 1 }, { clipPath: layer.to, opacity: 1 }]
                : [{ opacity: 0, transform: layer.from }, { opacity: 1, transform: 'translateY(0)' }];
            try {
                const anim = node.animate(keyframes, { duration, delay, easing: ease, fill: 'both' });
                logoAnims.push(anim);
            } catch (error) {}
        });
    };
    const fadeLogoOut = () => {
        overlay.classList.add('has-logo', 'is-logo-out');
        return wait(CONFIG.logo.fadeMs + 12);
    };

    const showOverlay = (background) => {
        overlay.classList.add('is-active', 'is-blocking');
        overlay.style.background = background || 'transparent';
        overlay.setAttribute('aria-hidden', 'true');
        overlay.dataset.state = 'active';
    };

    const stopRaf = () => {
        if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
        }
    };

    const hideOverlay = () => {
        stopRaf();
        if (activeState) {
            if (activeState.swapTimer) window.clearTimeout(activeState.swapTimer);
            if (activeState.navFallbackTimer) window.clearTimeout(activeState.navFallbackTimer);
        }
        activeState = null;
        overlay.classList.remove('is-active', 'is-blocking', 'has-logo', 'is-logo-out');
        overlay.style.background = 'transparent';
        overlay.dataset.state = 'idle';
        overlay.setAttribute('aria-hidden', 'true');
        resetLogo();
        if (ctx && grid) {
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
        unlockOverlay();
        root.classList.remove('smaga-pixel-prepaint');
    };

    const buildGrid = () => {
        const width = Math.max(1, Math.round(window.innerWidth));
        const height = Math.max(1, Math.round(window.innerHeight));
        // Sisi kotak persegi: clamp(40px, 5vw, 72px). Kotak terakhir boleh terpotong tepi viewport.
        let side = Math.min(CONFIG.cell.maxPx, Math.max(CONFIG.cell.minPx, width * CONFIG.cell.vwRatio));
        let cols = Math.max(1, Math.ceil(width / side));
        let rows = Math.max(1, Math.ceil(height / side));
        let guard = 0;
        while (cols * rows > CONFIG.cell.maxCells && guard < 10) {
            side *= 1.08;
            cols = Math.max(1, Math.ceil(width / side));
            rows = Math.max(1, Math.ceil(height / side));
            guard += 1;
        }
        const dpr = Math.min(CONFIG.cell.maxDpr, window.devicePixelRatio || 1);
        const pixelW = Math.max(1, Math.round(width * dpr));
        const pixelH = Math.max(1, Math.round(height * dpr));
        if (canvas.width !== pixelW || canvas.height !== pixelH) {
            canvas.width = pixelW;
            canvas.height = pixelH;
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const cells = [];
        for (let j = 0; j < rows; j++) {
            for (let i = 0; i < cols; i++) {
                cells.push({
                    cx: i * side + side / 2,
                    cy: j * side + side / 2,
                    pos: cols > 1 ? i / (cols - 1) : 0,
                    // Hash deterministik per kotak, tetap sepanjang animasi.
                    hash: frac(Math.sin(i * 12.9898 + j * 78.233) * 43758.5453),
                    jitter: frac(Math.sin(i * 39.346 + j * 11.135) * 24634.6345),
                });
            }
        }
        grid = { width, height, cols, rows, side, cells };
    };

    // Lapisan cyan: urutan murni 70% horizontal + 30% hash, tanpa jitter.
    const cyanScale = (order, t, phaseIn, phaseOut, duration, pop) => {
        const in0 = phaseIn[0] * duration;
        const in1 = phaseIn[1] * duration;
        const inStart = in0 + order * Math.max(0, (in1 - in0) - pop);
        let scale = easePop(clamp((t - inStart) / pop, 0, 1));
        if (phaseOut) {
            const out0 = phaseOut[0] * duration;
            const out1 = phaseOut[1] * duration;
            const outStart = out0 + order * Math.max(0, (out1 - out0) - pop);
            scale = Math.min(scale, 1 - easePop(clamp((t - outStart) / pop, 0, 1)));
        }
        return scale;
    };

    // Versi dengan jitter per-kotak untuk lapisan navy (variasi kecil di luar urutan utama).
    const navyScale = (cell, order, t, phaseIn, phaseOut, duration, pop) => {
        const jitter = CONFIG.navyJitterRatio * duration;
        const in0 = phaseIn[0] * duration;
        const in1 = phaseIn[1] * duration;
        const inStart = in0 + order * Math.max(0, (in1 - in0) - pop - jitter) + cell.jitter * jitter;
        let scale = easePop(clamp((t - inStart) / pop, 0, 1));
        if (phaseOut) {
            const out0 = phaseOut[0] * duration;
            const out1 = phaseOut[1] * duration;
            const outStart = out0 + order * Math.max(0, (out1 - out0) - pop - jitter) + cell.jitter * jitter;
            scale = Math.min(scale, 1 - easePop(clamp((t - outStart) / pop, 0, 1)));
        }
        return scale;
    };

    const drawAt = (t, dir, duration) => {
        if (!ctx) return;
        if (!grid) buildGrid();
        if (!grid) return;
        const ph = CONFIG.phases;
        const pop = CONFIG.popRatio * duration;
        const d = dir < 0 ? -1 : 1;
        const width = grid.side;
        ctx.clearRect(0, 0, grid.width, grid.height);

        const fill = (color, layer) => {
            ctx.fillStyle = color;
            for (let i = 0; i < grid.cells.length; i++) {
                const cell = grid.cells[i];
                // 70% posisi horizontal + 30% acak-deterministik.
                const sweep = d > 0 ? 1 - cell.pos : cell.pos;
                const order = 0.7 * sweep + 0.3 * cell.hash;
                const scale = layer === 'cyan'
                    ? cyanScale(order, t, ph.cyanIn, ph.cyanOut, duration, pop)
                    : navyScale(cell, order, t, ph.navyIn, ph.navyOut, duration, pop);
                if (scale <= 0.001) continue;
                const size = width * scale;
                const bleed = scale >= 0.999 ? 0.5 : 0;
                ctx.fillRect(cell.cx - size / 2 - bleed, cell.cy - size / 2 - bleed, size + bleed * 2, size + bleed * 2);
            }
        };
        // Cyan di bawah, navy di atas.
        fill(CONFIG.colors.cyan, 'cyan');
        fill(CONFIG.colors.navy, 'navy');
    };

    const drawCoverFrame = (dir) => {
        if (!grid) buildGrid();
        drawAt(CONFIG.phases.navyOut[0] * CONFIG.duration - 1, dir || 1, CONFIG.duration);
    };

    const focusMain = () => {
        const main = document.querySelector('main');
        if (!main) return;
        try { main.focus({ preventScroll: true }); } catch (error) { try { main.focus(); } catch (e) {} }
    };

    // Tunggu font + gambar utama (decode) siap sebelum membuka layar, dengan batas waktu agar tidak menggantung.
    const waitForAssets = () => {
        if (prefersReduced()) return Promise.resolve();
        const inView = (node) => {
            try {
                const rect = node.getBoundingClientRect();
                return rect.width > 0 && rect.height > 0 && rect.bottom > -80 && rect.top < window.innerHeight * 1.15 && rect.right > 0 && rect.left < window.innerWidth;
            } catch (error) { return false; }
        };
        const decodeImage = (img) => new Promise((resolve) => {
            let settled = false;
            const done = () => {
                if (settled) return;
                settled = true;
                resolve();
            };
            const decodeNow = () => {
                if (typeof img.decode === 'function') {
                    // decode() bisa menggantung di tab background; batas waktu di Promise.race menutupnya.
                    img.decode().then(done, done);
                } else {
                    done();
                }
            };
            if (img.complete) {
                if (img.naturalWidth > 0) decodeNow(); else done();
                return;
            }
            img.addEventListener('load', decodeNow, { once: true });
            img.addEventListener('error', done, { once: true });
        });
        const images = Array.from(document.querySelectorAll('main img, .pixel-transition__logo img'))
            .filter((img) => img.closest('.pixel-transition__logo') || inView(img))
            .map(decodeImage);
        const fonts = document.fonts && document.fonts.ready ? document.fonts.ready.catch(() => {}) : Promise.resolve();
        return Promise.race([
            Promise.all([fonts, ...images]).catch(() => {}),
            wait(CONFIG.assetTimeoutMs),
        ]);
    };

    // ---------- Tahap 2: animasi naik aset (opacity + translateY, stagger urutan baca) ----------
    const reveal = {
        collected: false,
        started: false,
        targets: [],
        observer: null,
    };
    const REVEAL_SELECTOR = '[data-rise], [data-reveal], .rel-card, .author-card, .cta, .reveal:not([data-rise-group])';

    const collectRevealTargets = () => {
        const seen = new Set();
        const list = [];
        const push = (node) => {
            if (!(node instanceof Element) || seen.has(node)) return;
            seen.add(node);
            list.push(node);
        };
        document.querySelectorAll(REVEAL_SELECTOR).forEach(push);
        document.querySelectorAll('[data-rise-group]').forEach((group) => {
            Array.prototype.forEach.call(group.children, push);
        });
        // Urutan baca = urutan dokumen.
        list.sort((a, b) => {
            if (a === b) return 0;
            return (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
        });
        return list;
    };

    const checkRevealComplete = () => {
        if (!reveal.targets.length) {
            root.classList.remove('smaga-asset-pending');
            return;
        }
        const allDone = reveal.targets.every((el) => el.classList.contains('smaga-revealed'));
        if (allDone) root.classList.remove('smaga-asset-pending');
    };

    const riseTarget = (el, delay) => {
        if (!el || el.dataset.smagaRise === '1') return;
        el.dataset.smagaRise = '1';
        let settled = false;
        const settle = () => {
            if (settled) return;
            settled = true;
            el.classList.add('smaga-revealed');
            checkRevealComplete();
        };
        if (prefersReduced() || typeof el.animate !== 'function') {
            settle();
            return;
        }
        const cfg = CONFIG.reveal;
        let anim = null;
        try {
            anim = el.animate([
                { opacity: 0, transform: 'translateY(' + cfg.distance + 'px)' },
                { opacity: 1, transform: 'translateY(0px)' },
            ], {
                duration: cfg.duration,
                delay: delay || 0,
                easing: cfg.ease,
                fill: 'both',
            });
        } catch (error) {
            settle();
            return;
        }
        const done = () => {
            settle();
            // Lepas fill-mode agar hover/transform bawaan elemen kembali bekerja setelah animasi selesai.
            try { anim.cancel(); } catch (error) {}
        };
        if (anim.finished && anim.finished.then) anim.finished.then(done, done);
        // Jaring pengaman bila finish tidak pernah terpanggil (mis. animasi dijeda browser).
        window.setTimeout(done, (delay || 0) + cfg.duration + 400);
    };

    const onRevealIntersect = (entries) => {
        const batch = [];
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const node = entry.target;
            if (!(node instanceof Element)) return;
            if (reveal.observer) reveal.observer.unobserve(node);
            if (node.classList.contains('smaga-revealed') || node.dataset.smagaRise === '1') return;
            batch.push(node);
        });
        if (!batch.length) return;
        batch.sort((a, b) => {
            if (a === b) return 0;
            return (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
        });
        batch.forEach((node, index) => {
            riseTarget(node, Math.min(index * CONFIG.reveal.stagger, CONFIG.reveal.maxStagger));
        });
    };

    const initReveal = () => {
        if (reveal.collected) return;
        reveal.collected = true;
        if (!root.classList.contains('smaga-asset-pending')) return;
        reveal.targets = collectRevealTargets();
        window.__smagaRevealActive = reveal.targets.length > 0;
        if (!reveal.targets.length) {
            root.classList.remove('smaga-asset-pending');
            return;
        }
        if (!prefersReduced() && 'IntersectionObserver' in window) {
            reveal.observer = new IntersectionObserver(onRevealIntersect, {
                threshold: CONFIG.reveal.threshold,
                rootMargin: CONFIG.reveal.rootMargin,
            });
        }
    };

    const triggerReveals = () => {
        initReveal();
        if (reveal.started) return;
        reveal.started = true;
        if (!reveal.targets.length) return;
        const vh = window.innerHeight || document.documentElement.clientHeight || 1;
        const vw = window.innerWidth || document.documentElement.clientWidth || 1;
        const firstScreen = [];
        reveal.targets.forEach((el) => {
            if (el.classList.contains('smaga-revealed') || el.dataset.smagaRise === '1') return;
            const rect = el.getBoundingClientRect();
            const hasBox = rect.width > 0 || rect.height > 0;
            const inFirstView = hasBox && rect.bottom > 0 && rect.top < vh * CONFIG.reveal.foldRatio && rect.right > 0 && rect.left < vw;
            if (inFirstView) firstScreen.push(el);
        });
        // Layar pertama: stagger berurutan sesuai urutan baca.
        firstScreen.forEach((el, index) => {
            riseTarget(el, Math.min(index * CONFIG.reveal.stagger, CONFIG.reveal.maxStagger));
        });
        // Di bawah layar pertama (dan yang sedang tersembunyi): IntersectionObserver, sekali saja.
        reveal.targets.forEach((el) => {
            if (el.classList.contains('smaga-revealed') || el.dataset.smagaRise === '1') return;
            if (reveal.observer) reveal.observer.observe(el);
            else riseTarget(el, 0);
        });
    };

    const finishReveal = (state) => {
        if (!state || !state.revealTriggered) triggerReveals();
        const complete = state && typeof state.onComplete === 'function' ? state.onComplete : null;
        hideOverlay();
        if (complete) {
            try { complete(); } catch (error) {}
        }
        focusMain();
    };

    const beginReveal = (dir, onComplete) => {
        if (!grid) buildGrid();
        const offset = CONFIG.phases.navyOut[0] * CONFIG.duration;
        const duration = CONFIG.duration - offset;
        // Frame pertama fase buka sudah menutup penuh sebelum latar transparan.
        drawAt(offset, dir, CONFIG.duration);
        overlay.style.background = 'transparent';
        activeState = {
            mode: 'reveal',
            dir,
            duration,
            offset,
            start: performance.now(),
            revealTriggered: false,
            onComplete,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        rafId = window.requestAnimationFrame(tick);
    };

    const fireSwap = (state) => {
        if (!state || state.swapped) return;
        state.swapped = true;
        if (state.swapTimer) {
            window.clearTimeout(state.swapTimer);
            state.swapTimer = 0;
        }
        if (typeof state.onSwap === 'function') {
            try { state.onSwap(); } catch (error) {}
        }
    };

    const tick = (now) => {
        const state = activeState;
        if (!state) return;
        if (document.hidden) {
            rafId = window.requestAnimationFrame(tick);
            return;
        }
        if (state.mode === 'cover') {
            const elapsed = performance.now() - state.start;
            if (elapsed >= CONFIG.phases.logoIn[0] * state.duration && !state.logoStarted) {
                state.logoStarted = true;
                showLogoStaged();
            }
            if (elapsed >= CONFIG.phases.logoOut[0] * state.duration && !state.logoOutStarted) {
                state.logoOutStarted = true;
                fadeLogoOut();
            }
            if (elapsed >= state.swapAt) fireSwap(state);
            // Setelah navigasi dimulai, tahan layar tetap tertutup penuh sampai halaman baru siap.
            drawAt(Math.min(elapsed, CONFIG.phases.navyOut[0] * state.duration - 1), state.dir, state.duration);
            if (elapsed >= state.duration) {
                stopRaf();
                if (!state.navFallbackTimer) {
                    state.navFallbackTimer = window.setTimeout(() => {
                        if (activeState === state) hideOverlay();
                    }, 6000);
                }
                return;
            }
            rafId = window.requestAnimationFrame(tick);
            return;
        }
        if (state.mode === 'reveal') {
            const elapsed = performance.now() - state.start;
            const progress = clamp(elapsed / state.duration, 0, 1);
            // Aset mulai naik saat piksel ~76% membuka, jadi gerakannya menyatu dengan piksel yang masih membuka.
            if (!state.revealTriggered && progress >= CONFIG.reveal.startAt) {
                state.revealTriggered = true;
                triggerReveals();
            }
            drawAt(state.offset + progress * state.duration, state.dir, CONFIG.duration);
            if (elapsed >= state.duration) {
                finishReveal(state);
                return;
            }
            rafId = window.requestAnimationFrame(tick);
            return;
        }
        if (state.mode === 'hold') {
            drawCoverFrame(state.dir);
            const elapsed = performance.now() - state.start;
            if (elapsed >= state.holdMs) {
                state.mode = 'fading';
                stopRaf();
                // Pastikan font + gambar utama sudah siap sebelum layar mulai terbuka.
                const assets = state.assetsReady ? Promise.resolve() : waitForAssets();
                assets.then(() => {
                    if (activeState !== state) return;
                    return fadeLogoOut().then(() => {
                        if (activeState !== state) return;
                        beginReveal(state.dir, state.onComplete);
                    });
                });
                return;
            }
            rafId = window.requestAnimationFrame(tick);
            return;
        }
        // Mode 'fading': canvas tetap di frame tertutup, logo memudar lewat CSS tanpa perlu rAF.
        rafId = 0;
    };

    const cover = (direction, onSwap) => {
        if (locked || activeState || prefersReduced()) return false;
        const dir = direction < 0 ? -1 : 1;
        resetLogo();
        lockOverlay();
        showOverlay('transparent');
        overlay.dataset.state = 'covering';
        buildGrid();
        const duration = CONFIG.duration;
        activeState = {
            mode: 'cover',
            dir,
            duration,
            start: performance.now(),
            swapAt: CONFIG.phases.swap * duration,
            logoStarted: false,
            logoOutStarted: false,
            swapped: false,
            onSwap,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        drawAt(0, dir, duration);
        // Fallback navigasi bila rAF tertahan (tab disembunyikan/background).
        activeState.swapTimer = window.setTimeout(() => fireSwap(activeState), activeState.swapAt + 30);
        rafId = window.requestAnimationFrame(tick);
        return true;
    };

    // Keluar dari loading screen awal: layar sudah navy, jadi langsung tutup penuh lalu buka dengan piksel.
    const exitLoader = (opts) => {
        opts = opts || {};
        if (prefersReduced() || locked || activeState) {
            if (!window.__smagaRevealActive) root.classList.remove('smaga-asset-pending');
            if (typeof opts.onComplete === 'function') {
                try { opts.onComplete(); } catch (error) {}
            }
            return false;
        }
        const dir = opts.dir < 0 ? -1 : 1;
        resetLogo();
        lockOverlay();
        showOverlay(CONFIG.colors.navy);
        overlay.dataset.state = 'loader-exit';
        buildGrid();
        drawCoverFrame(dir);
        if (typeof opts.onCovered === 'function') {
            try { opts.onCovered(); } catch (error) {}
        }
        const state = {
            mode: 'hold',
            dir,
            start: performance.now(),
            holdMs: CONFIG.loaderExitHoldMs,
            holdTimer: 0,
            onComplete: opts.onComplete,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        activeState = state;
        showLogoStatic();
        rafId = window.requestAnimationFrame(tick);
        return true;
    };

    const bootArrival = (arrival) => {
        const dir = arrival && arrival.dir < 0 ? -1 : 1;
        if (prefersReduced()) {
            rememberPath();
            return;
        }
        resetLogo();
        lockOverlay();
        showOverlay(CONFIG.colors.navy);
        overlay.dataset.state = 'arrival';
        buildGrid();
        drawCoverFrame(dir);
        showLogoStatic();
        // Canvas sudah menggantikan lapisan prepaint dari gate.
        root.classList.remove('smaga-pixel-prepaint');
        const state = { mode: 'hold', dir, start: 0, holdMs: 0, holdTimer: 0, onComplete: null, swapTimer: 0, navFallbackTimer: 0 };
        activeState = state;
        const ready = document.readyState === 'loading'
            ? new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }))
            : Promise.resolve();
        ready.then(() => waitForAssets()).then(() => {
            if (activeState !== state) return;
            try { window.scrollTo(0, 0); } catch (error) {}
            drawCoverFrame(dir);
            state.holdMs = (arrival && arrival.mode === 'history') ? 90 : CONFIG.arrivalHoldMs;
            state.assetsReady = true;
            state.start = performance.now();
            rafId = window.requestAnimationFrame(tick);
        });
        rememberPath();
    };

    const beginReducedFade = () => {
        root.classList.add('smaga-reduced-arrive');
        window.setTimeout(() => root.classList.remove('smaga-reduced-arrive'), CONFIG.reducedFadeMs + 40);
    };

    const handleClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || link.hasAttribute('data-no-pixel') || link.hasAttribute('data-no-loader')) return;
        const target = link.getAttribute('target');
        if (target && target.toLowerCase() !== '_self') return;
        let url;
        try { url = new URL(link.href, location.href); } catch (error) { return; }
        if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
        if (!isPublicPath(url.pathname)) return;
        const currentPath = normalizePath(location.pathname);
        const nextPath = normalizePath(url.pathname);
        if (currentPath === nextPath && url.search === location.search) {
            // Anchor (#bagian) di halaman yang sama tetap menggulir seperti biasa.
            if (url.hash && url.hash !== '#') return;
            // Menu aktif tanpa anchor: jangan biarkan browser memuat ulang halaman yang sama (memaksa loading screen lagi).
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (root.classList.contains('home-loader-pending')) return;
        if (locked || activeState) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        // Reduced motion: tanpa piksel, cukup fade pendek di halaman tujuan.
        if (prefersReduced()) {
            try {
                sessionStorage.setItem(CONFIG.handoffKey, JSON.stringify({
                    to: url.pathname + url.search,
                    from: currentHref(),
                    dir: 1,
                    reduced: true,
                    t: Date.now(),
                }));
                event.stopImmediatePropagation();
            } catch (error) {}
            return;
        }
        // Jika sessionStorage tidak tersedia, jangan cegah navigasi normal.
        try {
            const probe = '__smagaPixelProbe';
            sessionStorage.setItem(probe, '1');
            sessionStorage.removeItem(probe);
        } catch (error) { return; }
        const dir = directionFor(location.href, url.href);
        event.preventDefault();
        event.stopImmediatePropagation();
        const started = cover(dir, () => {
            try {
                sessionStorage.setItem(CONFIG.handoffKey, JSON.stringify({
                    to: url.pathname + url.search,
                    from: location.pathname + location.search,
                    dir,
                    t: Date.now(),
                }));
                sessionStorage.setItem(CONFIG.lastDirKey, String(dir));
            } catch (error) {}
            window.location.assign(url.href);
        });
        if (!started) window.location.assign(url.href);
    };
    document.addEventListener('click', handleClick, true);

    const onResize = () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            if (!overlay.classList.contains('is-active')) return;
            buildGrid();
            if (!activeState) { drawCoverFrame(1); return; }
            if (activeState.mode === 'reveal') {
                const elapsed = performance.now() - activeState.start;
                const progress = clamp(elapsed / activeState.duration, 0, 1);
                drawAt(activeState.offset + progress * activeState.duration, activeState.dir, CONFIG.duration);
            } else if (activeState.mode === 'cover') {
                const elapsed = performance.now() - activeState.start;
                drawAt(Math.min(elapsed, CONFIG.phases.navyOut[0] * CONFIG.duration - 1), activeState.dir, CONFIG.duration);
            } else {
                drawCoverFrame(activeState.dir || 1);
            }
        }, 80);
    };
    window.addEventListener('resize', onResize, { passive: true });
    window.addEventListener('orientationchange', onResize, { passive: true });

    const onVisibility = () => {
        if (document.hidden || !activeState) return;
        if (!rafId) rafId = window.requestAnimationFrame(tick);
    };
    document.addEventListener('visibilitychange', onVisibility);

    // Back/Forward dari bfcache: halaman lama dipulihkan, jalankan pembukaan piksel yang sama.
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        const prev = previousPath();
        const dir = directionFor(prev || '', location.href);
        if (prefersReduced()) {
            hideOverlay();
            rememberPath();
            beginReducedFade();
            return;
        }
        hideOverlay();
        bootArrival({ dir, mode: 'history' });
    });

    window.SmagaPixel = {
        config: CONFIG,
        cover,
        exitLoader,
        directionFor,
        menuOrder,
        isPublicPath,
        prefersReduced,
    };
    window.__smagaPixelEngine = true;

    // Kumpulkan target animasi aset setelah DOM siap (selama kelas pending dari gate masih aktif).
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReveal, { once: true });
    } else {
        initReveal();
    }

    // Halaman yang datang dari menu: gate sudah menutup layar sebelum paint pertama.
    if (window.__smagaPixelArrival) {
        bootArrival(window.__smagaPixelArrival);
    } else {
        rememberPath();
    }
})();
</script>
@endonce
