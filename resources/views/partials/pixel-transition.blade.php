@once
@php
    $pixelLogoSrc = asset('images/gemini-svg.svg');
    $pixelContourSrc = asset('images/home-loader-contours.svg');
@endphp
<style>
    html.smaga-pixel-prepaint,html.smaga-pixel-prepaint body,
    html.smaga-transitioning,html.smaga-transitioning body{overflow:hidden}

    .pixel-transition{position:fixed;inset:0;z-index:2147483000;display:none;overflow:hidden;background:transparent;pointer-events:none;contain:strict}
    .pixel-transition.is-active{display:block}
    .pixel-transition.is-blocking{pointer-events:auto}
    .pixel-transition__canvas{position:absolute;z-index:1;inset:0;display:block;width:100%;height:100%}
    .pixel-transition__contours{display:none}

    .pixel-transition__logo{position:absolute;z-index:3;left:50%;top:50%;width:clamp(190px,min(36vw,56vh),320px);aspect-ratio:1;
        transform:translate(-50%,-50%);opacity:0;pointer-events:none}
    .pixel-transition.is-logo-rising.has-logo .pixel-transition__logo{
        animation:smagaPixelLogoRise var(--smaga-rise-duration) var(--smaga-rise-ease) var(--smaga-logo-rise-delay) both
    }
    .pixel-transition.is-opening.has-logo .pixel-transition__logo{
        animation:smagaPixelLogoFade var(--smaga-open-duration) cubic-bezier(.65,0,.35,1) both
    }
    @keyframes smagaPixelLogoRise{
        from{opacity:0;transform:translate(-50%,calc(-50% + var(--smaga-rise-distance)))}
        to{opacity:1;transform:translate(-50%,-50%)}
    }
    @keyframes smagaPixelLogoFade{
        from{opacity:1;transform:translate(-50%,-50%)}
        to{opacity:0;transform:translate(-50%,calc(-50% - var(--smaga-rise-distance)))}
    }
    .pixel-transition__logo-image{position:absolute;inset:0;display:block;width:100%;height:auto;
        pointer-events:none;user-select:none;-webkit-user-drag:none}
    .pt-logo__tagline{position:absolute;left:50%;top:76%;margin:0;transform:translate(-50%,10px);opacity:0;
        font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;font-size:12px;font-weight:500;line-height:1.3;
        letter-spacing:3px;text-transform:uppercase;color:#8fd8f5;white-space:nowrap;text-shadow:0 1px 10px rgba(2,10,20,.5)}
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
    <img class="pixel-transition__contours" src="{{ $pixelContourSrc }}" alt="" aria-hidden="true" width="500" height="500" decoding="async">
    <div class="pixel-transition__logo" aria-hidden="true">
        @include('partials.site-logo-mark', [
            'logoClass' => 'pixel-transition__logo-image',
            'logoSource' => $pixelLogoSrc,
            'logoAlt' => '',
            'logoFetchPriority' => 'high',
        ])
        <span class="pt-logo__tagline">SMAN 3 SURAKARTA</span>
    </div>
</div>

<script>
(() => {
    if (window.__smagaPixelEngine) return;
    const overlay = document.getElementById('smagaPixelTransition');
    if (!overlay) return;

    const CONFIG = {
        timing: {
            closeMs: 1000,
            logoRiseDelayMs: 0,
            logoHoldMinMs: 350,
            logoHoldMaxMs: 1500,
            openMs: 1000,
            assetTimeoutMs: 1500,
            navigationFallbackMs: 15000,
            reducedFadeMs: 170,
        },
        cell: {
            minCssPx: 56,
            maxCssPx: 96,
            vwRatio: 0.06,
            frontNoise: 0.15,
            navyDelayMs: 75,
            popMs: 180,
        },
        colors: {
            cyan: '#00b4e6',
            navy: '#06182c',
        },
        reveal: {
            startAt: 0.70,
            durationMs: 1000,
            distance: 32,
            staggerMs: 80,
            maxStaggerMs: 700,
            ease: 'cubic-bezier(.22,1,.36,1)',
            foldRatio: 0.96,
            threshold: 0.02,
            rootMargin: '0px 0px -6% 0px',
        },
        handoffKey: 'smagaPixelHandoff',
        handoffMaxAgeMs: 15000,
        lastPathKey: 'smagaPixelLastPath',
        lastDirKey: 'smagaPixelLastDir',
    };

    const root = document.documentElement;
    const canvas = overlay.querySelector('.pixel-transition__canvas');
    const contours = overlay.querySelector('.pixel-transition__contours');
    const logo = overlay.querySelector('.pixel-transition__logo');
    const ctx = canvas.getContext('2d');
    const contourCanvas = document.createElement('canvas');
    const contourCtx = contourCanvas.getContext('2d');
    const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));
    const reducedQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    const prefersReduced = () => !!(reducedQuery && reducedQuery.matches);

    let grid = null;
    let activeState = null;
    let rafId = 0;
    let locked = false;
    let resizeTimer = 0;

    root.style.setProperty('--smaga-rise-distance', CONFIG.reveal.distance + 'px');
    root.style.setProperty('--smaga-rise-duration', CONFIG.reveal.durationMs + 'ms');
    root.style.setProperty('--smaga-rise-ease', CONFIG.reveal.ease);
    root.style.setProperty('--smaga-logo-rise-delay', CONFIG.timing.logoRiseDelayMs + 'ms');
    root.style.setProperty('--smaga-open-duration', CONFIG.timing.openMs + 'ms');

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
    const easeSweep = makeCubicBezier(0.65, 0, 0.35, 1);
    const easeOutCubic = (progress) => 1 - Math.pow(1 - progress, 3);
    const easeInCubic = (progress) => progress * progress * progress;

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

    const resetLogo = () => {
        overlay.classList.remove('has-logo', 'is-logo-rising');
        logo.classList.remove('is-static');
    };
    const showLogoStatic = () => {
        overlay.classList.add('has-logo');
        logo.classList.add('is-static');
    };
    const startLogoRise = (state) => {
        state.logoRiseStartedAt = performance.now();
        overlay.classList.add('is-logo-rising');
    };
    const adoptHandoffLogo = () => {
        const handoffLogo = window.__smagaHandoffLogo;
        if (!(handoffLogo instanceof HTMLImageElement)) return;
        const currentLogo = logo.querySelector('.pixel-transition__logo-image');
        if (currentLogo) currentLogo.remove();
        handoffLogo.removeAttribute('id');
        handoffLogo.className = 'pixel-transition__logo-image';
        logo.prepend(handoffLogo);
        window.__smagaHandoffLogo = null;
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
        overlay.classList.remove('is-active', 'is-blocking', 'has-logo', 'is-opening');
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
        if (!ctx) return;
        const width = Math.max(1, window.innerWidth);
        const height = Math.max(1, window.innerHeight);
        const dpr = Math.max(1, window.devicePixelRatio || 1);
        const pixelW = Math.max(1, Math.ceil(width * dpr));
        const pixelH = Math.max(1, Math.ceil(height * dpr));
        const side = Math.max(1, Math.round(clamp(width * CONFIG.cell.vwRatio, CONFIG.cell.minCssPx, CONFIG.cell.maxCssPx) * dpr));
        const cols = Math.max(1, Math.ceil(pixelW / side));
        const rows = Math.max(1, Math.ceil(pixelH / side));
        if (canvas.width !== pixelW || canvas.height !== pixelH) {
            canvas.width = pixelW;
            canvas.height = pixelH;
        }
        if (contourCtx && (contourCanvas.width !== pixelW || contourCanvas.height !== pixelH)) {
            contourCanvas.width = pixelW;
            contourCanvas.height = pixelH;
        }
        canvas.style.width = width + 'px';
        canvas.style.height = height + 'px';
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.imageSmoothingEnabled = false;
        prepareContourTexture(pixelW, pixelH);
        const cells = [];
        for (let j = 0; j < rows; j++) {
            for (let i = 0; i < cols; i++) {
                cells.push({
                    cx: i * side + side / 2,
                    cy: j * side + side / 2,
                    pos: cols > 1 ? i / (cols - 1) : 0,
                    hash: frac(Math.sin(i * 12.9898 + j * 78.233) * 43758.5453),
                });
            }
        }
        grid = { width, height, cols, rows, side, cells };
    };

    const prepareContourTexture = (width, height) => {
        if (!contourCtx || !contours.complete || !contours.naturalWidth) return;
        contourCtx.setTransform(1, 0, 0, 1, 0, 0);
        contourCtx.clearRect(0, 0, contourCanvas.width, contourCanvas.height);
        contourCtx.imageSmoothingEnabled = true;
        const imageScale = Math.max(width / contours.naturalWidth, height / contours.naturalHeight);
        const imageWidth = contours.naturalWidth * imageScale;
        const imageHeight = contours.naturalHeight * imageScale;
        const portrait = window.matchMedia('(orientation: portrait)').matches;
        const objectPositionX = portrait ? 0.52 : 0.58;
        const objectPositionY = portrait ? 0.50 : 0.52;
        const imageLeft = (width - imageWidth) * objectPositionX;
        const imageTop = (height - imageHeight) * objectPositionY;
        contourCtx.drawImage(contours, imageLeft, imageTop, imageWidth, imageHeight);
        contourCtx.globalCompositeOperation = 'destination-in';
        contourCtx.save();
        contourCtx.translate(width * 0.56, height * 0.5);
        contourCtx.scale(width * 0.84, height * 0.8);
        const mask = contourCtx.createRadialGradient(0, 0, 0, 0, 0, 1);
        mask.addColorStop(0, 'rgba(0,0,0,1)');
        mask.addColorStop(0.36, 'rgba(0,0,0,1)');
        mask.addColorStop(0.72, 'rgba(0,0,0,.55)');
        mask.addColorStop(1, 'rgba(0,0,0,0)');
        contourCtx.fillStyle = mask;
        contourCtx.fillRect(-2, -2, 4, 4);
        contourCtx.restore();
        contourCtx.globalCompositeOperation = 'source-over';
    };

    contours.addEventListener('load', () => {
        if (!grid) return;
        prepareContourTexture(contourCanvas.width, contourCanvas.height);
    }, { once: true });

    const cellScales = (order, front, duration, phase) => {
        const pop = CONFIG.cell.popMs / duration;
        const navyDelay = CONFIG.cell.navyDelayMs / duration;
        if (phase === 'cover') {
            const cyanStart = order * Math.max(0, 1 - 1.85 * pop - navyDelay);
            const navyStart = cyanStart + (1 - Math.pow(0.15, 1 / 3)) * pop + navyDelay;
            return {
                cyan: easeOutCubic(clamp((front - cyanStart) / pop, 0, 1)),
                navy: easeOutCubic(clamp((front - navyStart) / pop, 0, 1)),
            };
        }
        const navyStart = order * Math.max(0, 1 - pop - navyDelay);
        const cyanStart = navyStart + navyDelay;
        return {
            navy: 1 - easeInCubic(clamp((front - navyStart) / pop, 0, 1)),
            cyan: 1 - easeInCubic(clamp((front - cyanStart) / pop, 0, 1)),
        };
    };

    const drawAt = (elapsed, dir, duration, phase) => {
        if (!ctx) return;
        if (!grid) buildGrid();
        if (!grid) return;
        const d = dir < 0 ? -1 : 1;
        const progress = clamp(elapsed / duration, 0, 1);
        const front = easeSweep(progress);
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const fill = (color, layer, clippedRects) => {
            ctx.fillStyle = color;
            for (let i = 0; i < grid.cells.length; i++) {
                const cell = grid.cells[i];
                const sweep = d > 0 ? 1 - cell.pos : cell.pos;
                const order = (1 - CONFIG.cell.frontNoise) * sweep + CONFIG.cell.frontNoise * cell.hash;
                const scale = cellScales(order, front, duration, phase)[layer];
                if (scale <= 0) continue;
                const size = Math.ceil(grid.side * scale);
                const left = Math.floor(cell.cx - size / 2) - 1;
                const top = Math.floor(cell.cy - size / 2) - 1;
                const rectWidth = size + 2;
                ctx.fillRect(left, top, rectWidth, rectWidth);
                if (clippedRects) clippedRects.push({ left, top, size: rectWidth });
            }
        };
        fill(CONFIG.colors.cyan, 'cyan');
        const navyRects = [];
        fill(CONFIG.colors.navy, 'navy', navyRects);
        if (contourCtx && contours.complete && contours.naturalWidth && navyRects.length) {
            ctx.save();
            ctx.beginPath();
            navyRects.forEach((rect) => ctx.rect(rect.left, rect.top, rect.size, rect.size));
            ctx.clip();
            ctx.globalAlpha = window.matchMedia('(orientation: portrait)').matches ? 0.22 : 0.24;
            ctx.drawImage(contourCanvas, 0, 0);
            ctx.restore();
        }
    };

    const drawCoverFrame = (dir) => {
        if (!grid) buildGrid();
        drawAt(CONFIG.timing.closeMs, dir || 1, CONFIG.timing.closeMs, 'cover');
    };

    const focusMain = () => {
        const main = document.querySelector('main');
        if (!main) return;
        try { main.focus({ preventScroll: true }); } catch (error) { try { main.focus(); } catch (e) {} }
    };

    // Tunggu font + gambar utama (decode) siap sebelum membuka layar, dengan batas waktu agar tidak menggantung.
    const waitForAssets = (timeoutMs) => {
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
            wait(Math.max(0, timeoutMs)),
        ]);
    };

    const startLogoHold = (state) => {
        const now = performance.now();
        if (!state.start) state.start = now;
        state.assetsReady = false;
        const remaining = Math.max(0, state.start + CONFIG.timing.logoHoldMaxMs - now);
        waitForAssets(Math.min(CONFIG.timing.assetTimeoutMs, remaining)).then(() => {
            if (activeState !== state) return;
            state.assetsReady = true;
            if (!rafId) rafId = window.requestAnimationFrame(tick);
        });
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
                duration: cfg.durationMs,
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
        window.setTimeout(done, (delay || 0) + cfg.durationMs + 400);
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
            riseTarget(node, Math.min(index * CONFIG.reveal.staggerMs, CONFIG.reveal.maxStaggerMs));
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
            riseTarget(el, Math.min(index * CONFIG.reveal.staggerMs, CONFIG.reveal.maxStaggerMs));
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
        const duration = CONFIG.timing.openMs;
        drawAt(0, dir, duration, 'open');
        overlay.style.background = 'transparent';
        overlay.classList.add('is-opening');
        activeState = {
            mode: 'reveal',
            dir,
            duration,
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
            drawAt(Math.min(elapsed, state.duration), state.dir, state.duration, 'cover');
            if (elapsed >= state.duration) {
                fireSwap(state);
                stopRaf();
                if (!state.navFallbackTimer) {
                    state.navFallbackTimer = window.setTimeout(() => {
                        if (activeState === state) hideOverlay();
                    }, CONFIG.timing.navigationFallbackMs);
                }
                return;
            }
            rafId = window.requestAnimationFrame(tick);
            return;
        }
        if (state.mode === 'reveal') {
            const elapsed = performance.now() - state.start;
            const progress = clamp(elapsed / state.duration, 0, 1);
            if (!state.revealTriggered && progress >= CONFIG.reveal.startAt) {
                state.revealTriggered = true;
                triggerReveals();
            }
            drawAt(elapsed, state.dir, state.duration, 'open');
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
            const logoRiseComplete = state.logoRiseStartedAt
                && performance.now() >= state.logoRiseStartedAt + CONFIG.timing.logoRiseDelayMs + CONFIG.reveal.durationMs;
            if ((elapsed >= CONFIG.timing.logoHoldMinMs && state.assetsReady && logoRiseComplete)
                || elapsed >= CONFIG.timing.logoHoldMaxMs) {
                rafId = 0;
                beginReveal(state.dir, state.onComplete);
                return;
            }
            rafId = window.requestAnimationFrame(tick);
            return;
        }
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
        const duration = CONFIG.timing.closeMs;
        activeState = {
            mode: 'cover',
            dir,
            duration,
            start: performance.now(),
            swapped: false,
            onSwap,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        drawAt(0, dir, duration, 'cover');
        const state = activeState;
        state.swapTimer = window.setTimeout(() => {
            if (activeState !== state) return;
            drawAt(state.duration, state.dir, state.duration, 'cover');
            fireSwap(state);
            stopRaf();
            state.navFallbackTimer = window.setTimeout(() => {
                if (activeState === state) hideOverlay();
            }, CONFIG.timing.navigationFallbackMs);
        }, duration + 30);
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
        const state = {
            mode: 'hold',
            dir,
            start: performance.now(),
            onComplete: opts.onComplete,
            assetsReady: false,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        activeState = state;
        if (typeof opts.onCovered === 'function') {
            try { opts.onCovered(); } catch (error) {}
        }
        showLogoStatic();
        startLogoRise(state);
        startLogoHold(state);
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
        adoptHandoffLogo();
        root.classList.remove('smaga-pixel-prepaint');
        const state = {
            mode: 'hold',
            dir,
            assetsReady: false,
            onComplete: null,
            swapTimer: 0,
            navFallbackTimer: 0,
        };
        activeState = state;
        const ready = document.readyState === 'loading'
            ? new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }))
            : Promise.resolve();
        ready.then(() => {
            if (activeState !== state) return;
            try { window.scrollTo(0, 0); } catch (error) {}
            drawCoverFrame(dir);
            showLogoStatic();
            startLogoRise(state);
            startLogoHold(state);
            rafId = window.requestAnimationFrame(tick);
        });
        rememberPath();
    };

    const beginReducedFade = () => {
        root.classList.add('smaga-reduced-arrive');
        window.setTimeout(() => root.classList.remove('smaga-reduced-arrive'), CONFIG.timing.reducedFadeMs + 40);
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
                drawAt(elapsed, activeState.dir, activeState.duration, 'open');
            } else if (activeState.mode === 'cover') {
                const elapsed = performance.now() - activeState.start;
                drawAt(Math.min(elapsed, activeState.duration), activeState.dir, activeState.duration, 'cover');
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
