@once
@php
    $loaderLogoSrc = asset('images/gemini-svg.svg');
    $loaderSpriteSrc = asset('images/' . rawurlencode('Sprite-0001 (1).gif'));
    $loaderContourSrc = asset('images/home-loader-contours.svg');
    $loaderPage = $loaderPage ?? ($page ?? 'home');
    $loaderAssets = [
        $loaderLogoSrc,
        $loaderSpriteSrc,
        $loaderContourSrc,
        asset('images/logo-administrator.png'),
    ];
    // Beranda: ikut muat gambar utama beranda (hero, galeri, sorotan karya) agar tidak lag saat dijelajahi.
    if ($loaderPage === 'home' && isset($smagaPublicImage) && is_callable($smagaPublicImage)) {
        $loaderAddAsset = static function ($path) use (&$loaderAssets, $smagaPublicImage) {
            $src = $smagaPublicImage($path ?? '');
            if ($src !== '') {
                $loaderAssets[] = $src;
            }
        };
        foreach (($heroPhotos ?? []) as $hp) {
            $loaderAddAsset($hp['src'] ?? '');
        }
        foreach (($gallery ?? []) as $g) {
            $loaderAddAsset($g['image'] ?? '');
        }
        foreach (($spotlight ?? []) as $sp) {
            $loaderAddAsset($sp['image'] ?? '');
        }
    }
    $loaderAssets = array_values(array_unique($loaderAssets));
@endphp
<section class="home-loader" id="homeLoader" role="dialog" aria-modal="true" aria-label="Memuat website Administrator Smaga" tabindex="-1" data-loader-page="{{ $loaderPage }}" data-assets="{{ json_encode($loaderAssets, JSON_UNESCAPED_SLASHES) }}">
    <div class="home-loader__bg" aria-hidden="true">
        {{-- Kontur peta dari aset lokal yang dihaluskan (bukan aset CDN); legenda sumber tidak diikutsertakan. --}}
        <img class="home-loader__contours" src="{{ $loaderContourSrc }}" alt="" aria-hidden="true" width="500" height="500" decoding="async">
    </div>

    @include('partials.site-logo-mark', [
        'logoClass' => 'home-loader__logo',
        'logoSource' => $loaderLogoSrc,
        'logoFetchPriority' => 'high',
    ])

    <div class="home-loader__meta" aria-hidden="true">
        <div class="home-loader__deco">
            <div class="home-loader__deco-copy">
                <span class="home-loader__deco-label">Menyiapkan tampilan</span>
                <span class="home-loader__deco-grid"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
            </div>
        </div>
        <div class="home-loader__divider"></div>
        <p class="home-loader__tagline">SMAN 3 SURAKARTA</p>
    </div>

    <div class="home-loader__progress" role="progressbar" aria-label="Kesiapan aset website" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-loader-bar>
        <span class="home-loader__bar" data-loader-fill></span>
    </div>

    <div class="home-loader__readout" aria-hidden="true">
        <div class="home-loader__gauge">
            <img class="home-loader__sprite" src="{{ $loaderSpriteSrc }}" alt="" width="256" height="256" decoding="async">
            <span class="home-loader__rule"></span>
            <p class="home-loader__percent">
                <span class="home-loader__value"><span data-loader-percent>0</span><span class="home-loader__unit">%</span></span>
            </p>
        </div>
        <p class="home-loader__caption">
            <span class="home-loader__ticks"><i></i><i></i><i></i></span>
            <span data-loader-caption>Memuat aset website</span>
        </p>
    </div>

    <p class="sr-only" data-loader-status role="status" aria-live="polite">Menyiapkan website.</p>
</section>

<style>
    /* Palet biru/cyan sesuai identitas situs; kontur peta dari aset lokal yang sudah dihaluskan. */
    html.home-loader-pending,html.home-loader-pending body{overflow:hidden}
    .home-loader{--loader-accent:#00a8e8;--loader-bar-x:clamp(10px,1.05vw,16px);--loader-line:rgba(158,216,255,.2);
        --loader-ink-soft:#7BA4C7;--loader-ink-faint:rgba(158,216,255,.36);
        --loader-logo-w:clamp(260px,22vw,340px);--loader-logo-top:38%;--loader-logo-drop:clamp(61.4px,5.2vw,80.2px);
        --loader-spot-x:50%;--loader-spot-y:38%;
        position:fixed;inset:0;z-index:3000;display:none;overflow:hidden;background:#04101c;color:#fff;
        font-family:var(--font);opacity:1;visibility:visible;-webkit-font-smoothing:antialiased}
    .home-loader-pending .home-loader{display:block}
    .home-loader[hidden]{display:none}
    .home-loader:focus{outline:none}
    .home-loader__bg{position:absolute;inset:0;background:radial-gradient(ellipse 95% 85% at 54% 44%,#0d2d4d 0%,#081d33 48%,#040e1a 100%)}
    .home-loader__bg::before{content:"";position:absolute;inset:0;
        background-image:linear-gradient(rgba(126,200,255,.045) 1px,transparent 1px),linear-gradient(90deg,rgba(126,200,255,.045) 1px,transparent 1px);
        background-size:clamp(84px,11.5vw,176px) clamp(84px,11.5vw,176px);background-position:center}
    /* Vignette gelap di antara kontur dan logo: kontur meredup di tengah, tetap terlihat di tepi. */
    .home-loader__bg::after{content:"";position:absolute;inset:0;pointer-events:none;
        background:radial-gradient(ellipse 46% 56% at var(--loader-spot-x) var(--loader-spot-y),rgba(3,13,26,.9) 0%,rgba(3,13,26,.72) 42%,rgba(3,13,26,0) 100%)}
    .home-loader__contours{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:cover;object-position:58% 52%;
        opacity:.24;-webkit-mask-image:radial-gradient(ellipse 84% 80% at 56% 50%,#000 36%,rgba(0,0,0,.55) 72%,transparent 100%);
        mask-image:radial-gradient(ellipse 84% 80% at 56% 50%,#000 36%,rgba(0,0,0,.55) 72%,transparent 100%);
        user-select:none;-webkit-user-drag:none;pointer-events:none}

    /* Logo SVG transparan: teks putih, garis #cfeeff, ikon terminal mengikuti aksen progress, bar CMYK tetap. */
    .home-loader__logo{position:absolute;z-index:2;left:50%;top:var(--loader-logo-top);width:var(--loader-logo-w);height:auto;
        transform:translate(-50%,-50%);filter:drop-shadow(0 14px 30px rgba(0,6,16,.4));
        user-select:none;-webkit-user-drag:none;pointer-events:none}

    /* Sub-judul dan status menempel pada tepi bawah terlihat logo (0.236 x lebar logo) + jarak 16-22px. */
    .home-loader__meta{position:absolute;z-index:2;left:50%;top:calc(var(--loader-logo-top) + var(--loader-logo-drop) + clamp(16px,1.5vw,22px));
        display:flex;flex-direction:column;align-items:center;text-align:center;transform:translateX(-50%);pointer-events:none}
    .home-loader__deco{order:2;display:flex;align-items:center;justify-content:center;gap:14px;margin-top:clamp(10px,1vw,14px)}
    .home-loader__deco-copy{display:flex;flex-direction:column;align-items:center;gap:6px}
    .home-loader__deco-label{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;font-weight:500;line-height:1.3;
        letter-spacing:.16em;text-transform:uppercase;color:#cfeeff;white-space:nowrap}
    .home-loader__deco-grid{display:grid;grid-template-columns:repeat(6,4px);grid-auto-rows:4px;gap:3px}
    .home-loader__deco-grid i{display:block;width:4px;height:4px;background:var(--loader-ink-faint)}
    .home-loader__deco-grid i:nth-child(-n+2){background:var(--loader-accent)}
    .home-loader__divider{display:none}
    .home-loader__tagline{order:1;margin:0;font-size:12px;font-weight:500;line-height:1.3;
        letter-spacing:3px;text-transform:uppercase;color:#8fd8f5;white-space:nowrap;text-shadow:0 1px 10px rgba(2,10,20,.5)}

    .home-loader__progress{position:absolute;z-index:3;left:0;top:0;bottom:0;width:var(--loader-bar-x);background:rgba(0,168,232,.14)}
    .home-loader__bar{position:absolute;left:0;bottom:0;display:block;width:100%;height:var(--p,0%);background:var(--loader-accent);
        box-shadow:0 0 18px rgba(0,168,232,.55);transition:height .22s linear}
    .home-loader__bar::after{content:"";position:absolute;left:0;right:0;top:-1px;height:2px;background:#9fe4ff;box-shadow:0 0 12px rgba(0,168,232,.9)}

    /* Readout menempel pada ujung isi progress bar: di desktop naik mengikuti bar vertikal, di portrait bergeser horizontal. */
    .home-loader__readout{position:absolute;z-index:3;pointer-events:none;display:flex;flex-direction:column;align-items:flex-start;
        --readout-caption-h:calc(clamp(.58rem,.66vw,.7rem) * 1.35);
        /* Tinggi readout dikurangi tinggi potong garis: garis sejajar dengan tepi isi bar. */
        --readout-offset:calc(.73em + clamp(8px,.75vw,12px) + var(--readout-caption-h));
        left:calc(var(--loader-bar-x) + clamp(16px,1.3vw,24px));
        bottom:clamp(24px,calc(var(--pr,0) * 100vh - var(--readout-offset)),calc(100vh - 24px - var(--readout-offset) - 2.15em));
        font-size:clamp(2.9rem,4.4vw,4.5rem);transition:bottom .22s linear}
    /* Gauge: angka persen dengan garis aksen yang memotong sedikit bagian atasnya dan sprite duduk di atas garis. */
    .home-loader__gauge{position:relative;display:flex;flex-direction:column;align-items:center;width:max-content;font-size:1em;--gauge-cut:.13em}
    .home-loader__rule{position:absolute;z-index:3;left:-.34em;right:-.34em;top:var(--gauge-cut);height:clamp(3px,.24vw,4px);
        border-radius:999px;background:var(--loader-accent);box-shadow:0 0 14px rgba(0,168,232,.6)}
    .home-loader__sprite{position:absolute;z-index:4;left:50%;bottom:calc(100% - var(--gauge-cut) + 1px);transform:translateX(-50%);
        width:2.15em;height:auto;image-rendering:-moz-crisp-edges;image-rendering:pixelated;user-select:none;-webkit-user-drag:none}
    .home-loader__percent{margin:0;position:relative;z-index:2;display:flex;flex-direction:column;align-items:flex-start;color:var(--loader-accent);
        font-family:"Sora","Plus Jakarta Sans",system-ui,sans-serif;font-size:1em;font-weight:600;
        line-height:.86;letter-spacing:-.045em;font-variant-numeric:tabular-nums;transform:translateY(.12em)}
    .home-loader__value{display:flex;align-items:baseline;gap:.02em}
    .home-loader__unit{font-size:.72em;font-weight:400;letter-spacing:-.02em}
    .home-loader__caption{margin:clamp(8px,.75vw,12px) 0 0;display:flex;align-items:center;gap:8px;
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:clamp(.58rem,.66vw,.7rem);line-height:1.35;
        letter-spacing:.12em;text-transform:uppercase;color:var(--loader-ink-soft);white-space:nowrap}
    .home-loader__ticks{display:inline-flex;gap:3px}
    .home-loader__ticks i{display:block;width:4px;height:4px;background:rgba(158,216,255,.46)}

    @media (orientation:portrait){
        .home-loader{--loader-logo-top:34%;--loader-logo-drop:clamp(47.2px,16.992vw,132.2px);--loader-spot-y:34%}
        .home-loader__bg::after{background:radial-gradient(ellipse 64% 30% at 50% 34%,rgba(3,13,26,.9) 0%,rgba(3,13,26,.68) 45%,rgba(3,13,26,0) 100%)}
        .home-loader__contours{object-position:52% 50%;opacity:.22}
        .home-loader__logo{width:clamp(200px,72vw,560px)}
        .home-loader__deco{gap:10px}
        .home-loader__deco-label{letter-spacing:.14em}
        .home-loader__deco-grid{grid-template-columns:repeat(6,3px);grid-auto-rows:3px;gap:2px}
        .home-loader__deco-grid i{width:3px;height:3px}
        .home-loader__tagline{white-space:normal}
        .home-loader__progress{top:auto;left:0;bottom:clamp(118px,16vh,158px);width:82.4vw;height:clamp(10px,3.4vw,14px)}
        .home-loader__bar{left:0;top:0;bottom:auto;width:var(--p,0%);height:100%;box-shadow:none;transition:width .22s linear}
        .home-loader__bar::after{left:auto;right:-1px;top:0;bottom:0;width:2px;height:auto}
        .home-loader__readout{left:clamp(16px,calc(var(--pr,0) * 82.4vw + 14px),calc(100vw - 168px));bottom:calc(clamp(118px,16vh,158px) - 34px);font-size:clamp(2.7rem,12.5vw,3.5rem);transition:none}
        .home-loader__gauge{--gauge-cut:.09em}
        .home-loader__percent{line-height:.9}
        /* Jarak caption melewati bar horizontal; tinggi minimum 2 baris mencegah gauge naik-turun saat caption berubah. */
        .home-loader__caption{margin-top:calc(clamp(10px,3.4vw,14px) + 12px);min-height:2.8em;gap:6px;font-size:9px;letter-spacing:.1em;max-width:132px;white-space:normal;line-height:1.4;align-items:flex-start}
        .home-loader__ticks{margin-top:2px;flex:none}
        .home-loader__ticks i{width:3px;height:3px}
    }
    @media (orientation:landscape) and (max-height:520px){
        .home-loader{--loader-logo-w:clamp(110px,17vw,170px);--loader-logo-top:34%;
            --loader-logo-drop:clamp(26px,4.012vw,40.1px);--loader-spot-y:34%}
        .home-loader__readout{font-size:clamp(2.2rem,4.4vw,3rem)}
    }
    @media (prefers-reduced-motion:reduce){
        .home-loader{display:none !important}
    }
</style>

<script>
(() => {
    const loader = document.getElementById('homeLoader');
    if (!loader || window.__smagaSiteLoader) return;
    window.__smagaSiteLoader = true;

    const root = document.documentElement;
    const bar = loader.querySelector('[data-loader-bar]');
    const percent = loader.querySelector('[data-loader-percent]');
    const caption = loader.querySelector('[data-loader-caption]');
    const status = loader.querySelector('[data-loader-status]');
    const reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    // Satu kali di awal masuk: minimal 4 detik + tahan 250 ms di 100%, lalu keluar lewat transisi piksel.
    const INITIAL_TIMING = { minVisible: 4000, hold: 250, leaveMs: 1500, assetTimeout: 6500, fetchTimeout: 3500 };
    const SITE_LABEL = {
        title: 'website',
        caption: 'Memuat aset website',
        aria: 'Memuat website Administrator Smaga',
        readyStatus: 'Website siap.',
        progressPrefix: 'Menyiapkan website, ',
    };

    // Saat masuk pertama, aset seluruh menu publik ikut dimuat; halaman artikel ditemukan dari sitemap.
    const SITE_PAGES = ['/', '/visi-misi', '/anggota', '/faq', '/karya', '/pendaftaran'];
    const MAX_SITE_PAGES = 16;
    const MAX_ARTICLE_PAGES = 8;
    const MAX_PARALLEL_PAGES = 4;
    const SITEMAP_TIMEOUT = 4000;

    const initialAssets = (() => {
        try { return JSON.parse(loader.dataset.assets || '[]'); } catch (error) { return []; }
    })();
    const loaderOwnAssets = new Set();
    loader.querySelectorAll('.home-loader__logo, .home-loader__sprite, .home-loader__contours').forEach((node) => {
        if (node.src) loaderOwnAssets.add(node.src);
    });

    let activeSession = null;

    const isPublicPath = (pathname) => {
        const clean = pathname.replace(/\/+$/, '') || '/';
        if (clean === '/') return true;
        if (clean === '/artikel' || /^\/artikel\/[^/]+$/.test(clean)) return true;
        return /^\/(?:visi-misi|anggota|faq|karya|pendaftaran)$/.test(clean);
    };

    // Kunci konten di belakang loader agar fokus keyboard dan pembaca layar tidak bocor.
    const lockBackground = (session) => {
        if (session.finished) return;
        Array.from(document.body.children).forEach((node) => {
            if (node === loader || node.inert) return;
            // Pemutar musik tetap bisa diakses selama loading/transisi.
            if (node.id === 'smaga-music-player-root') return;
            if (/^(SCRIPT|STYLE|LINK|TEMPLATE|NOSCRIPT)$/.test(node.tagName)) return;
            node.inert = true;
            session.inerted.push(node);
        });
    };
    const unlockBackground = (session) => {
        session.inerted.forEach((node) => { node.inert = false; });
        session.inerted.length = 0;
    };

    const readyCount = (session) => session.items.reduce((count, item) => count + (item.state === 'ok' ? 1 : 0), 0);
    const allFailed = (session) => session.items.length > 0 && session.items.every((item) => item.state === 'fail');
    const allResolved = (session) => session.items.every((item) => item.state !== 'pending');
    const realPercent = (session) => {
        if (!session.items.length) return 100;
        if (allFailed(session)) return 0;
        const effectiveTotal = Math.max(1, session.items.length - session.failedCount);
        return (readyCount(session) / effectiveTotal) * 100;
    };

    const settleItem = (session, item, state) => {
        if (!item || item.state !== 'pending') return;
        item.state = state;
        if (state === 'fail') session.failedCount += 1;
    };

    const probe = (session, item) => {
        if (!item || item.state !== 'pending') return;
        if (item.font) {
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => settleItem(session, item, 'ok')).catch(() => settleItem(session, item, 'fail'));
            } else {
                settleItem(session, item, 'ok');
            }
            return;
        }
        if (item.kind === 'fetch') {
            fetch(item.src, { credentials: 'same-origin' })
                .then((response) => {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.text();
                })
                .then(() => settleItem(session, item, 'ok'))
                .catch(() => settleItem(session, item, 'fail'));
            return;
        }
        const img = new Image();
        let settled = false;
        const done = (state) => {
            if (settled) return;
            settled = true;
            settleItem(session, item, state);
        };
        // onload sudah menandakan gambar siap dipakai; decode() tidak ditunggu karena bisa menggantung di tab background.
        img.onload = () => done('ok');
        img.onerror = () => done('fail');
        img.src = item.src;
        if (img.complete) {
            if (img.naturalWidth > 0) done('ok');
            else done('fail');
        }
    };

    const updateProgress = (session, value) => {
        if (value === session.lastShown) return;
        session.lastShown = value;
        loader.style.setProperty('--p', value + '%');
        loader.style.setProperty('--pr', (value / 100).toFixed(4));
        if (percent) percent.textContent = String(value);
        if (bar) {
            bar.setAttribute('aria-valuenow', String(value));
            bar.setAttribute('aria-valuetext', value + ' persen');
        }
        if (status) {
            status.textContent = value >= 100
                ? session.label.readyStatus
                : session.label.progressPrefix + value + ' persen.';
        }
    };

    const finishSession = (session) => {
        if (session.finished) return;
        session.finished = true;
        window.clearInterval(session.timerId);
        window.clearTimeout(session.holdTimer);
        window.clearTimeout(session.leaveTimer);
        window.clearTimeout(session.timeoutTimer);
        if (activeSession === session) activeSession = null;
        root.classList.remove('home-loader-pending', 'home-loader-lock');
        loader.hidden = true;
        unlockBackground(session);
    };

    const startLeave = (session) => {
        if (session.finished) return;
        if (reduceMotion) {
            finishSession(session);
            return;
        }
        // Keluar dari loading screen lewat transisi piksel: tutup penuh dulu, baru buka.
        const pixel = window.SmagaPixel;
        if (!pixel || typeof pixel.exitLoader !== 'function') {
            finishSession(session);
            return;
        }
        let covered = false;
        const cover = () => {
            if (covered) return;
            covered = true;
            finishSession(session);
        };
        session.leaveTimer = window.setTimeout(cover, session.timing.leaveMs);
        const started = pixel.exitLoader({ dir: 1, onCovered: cover });
        if (!started) cover();
    };

    const scheduleLeave = (session) => {
        if (session.leaveScheduled) return;
        session.leaveScheduled = true;
        session.holdTimer = window.setTimeout(() => startLeave(session), session.timing.hold);
    };

    const render = (session, now) => {
        if (session.finished) return;
        const elapsed = now - session.start;
        // Angka mengikuti kesiapan aset nyata, tetapi tidak lebih cepat dari ritme minimum dan tidak mundur
        // saat aset halaman lain baru ditemukan.
        const pace = Math.min(1, elapsed / session.timing.minVisible) * 100;
        const real = Math.floor(Math.min(realPercent(session), pace));
        const value = Math.max(session.lastShown, Math.max(0, Math.min(100, real)));
        updateProgress(session, value);
        if (caption) {
            caption.textContent = allFailed(session)
                ? 'Aset tidak tersedia'
                : (session.failedCount > 0 ? 'Sebagian aset tidak tersedia' : (value >= 100 ? 'Aset siap' : session.label.caption));
        }
        if (!session.leaveScheduled && elapsed >= session.timing.minVisible && allResolved(session) && (value >= 100 || readyCount(session) === 0)) {
            scheduleLeave(session);
        }
    };

    // Fail-safe: aset lambat atau gagal tidak boleh menahan halaman; yang belum selesai dianggap gagal.
    const armAssetTimeout = (session) => {
        window.clearTimeout(session.timeoutTimer);
        session.timeoutTimer = window.setTimeout(() => {
            session.items.forEach((item) => {
                if (item.kind !== 'html') settleItem(session, item, 'fail');
            });
        }, session.timing.assetTimeout);
    };

    const startSession = (opts) => {
        if (activeSession) return activeSession;
        const timing = opts.timing;
        const items = (opts.assets || []).map((src) => ({ src, kind: 'image', state: 'pending' }));
        items.push({ src: '', state: 'pending', font: true });

        const session = {
            timing,
            label: opts.label,
            items,
            seen: new Set(items.map((item) => item.src).filter(Boolean)),
            start: performance.now(),
            finished: false,
            leaveScheduled: false,
            failedCount: 0,
            lastShown: -1,
            timerId: 0,
            holdTimer: 0,
            leaveTimer: 0,
            timeoutTimer: 0,
            inerted: [],
        };
        activeSession = session;

        loader.hidden = false;
        loader.removeAttribute('aria-hidden');
        root.classList.add('home-loader-pending', 'home-loader-lock');
        loader.style.setProperty('--p', '0%');
        loader.style.setProperty('--pr', '0');
        if (percent) percent.textContent = '0';
        if (caption) caption.textContent = session.label.caption;
        if (status) status.textContent = 'Menyiapkan ' + session.label.title + '.';
        loader.setAttribute('aria-label', session.label.aria);
        if (bar) {
            bar.setAttribute('aria-label', 'Kesiapan aset ' + session.label.title);
            bar.setAttribute('aria-valuenow', '0');
            bar.setAttribute('aria-valuetext', '0 persen');
        }
        try { loader.focus({ preventScroll: true }); } catch (error) { try { loader.focus(); } catch (e) {} }

        lockBackground(session);
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => lockBackground(session), { once: true });
        }

        items.forEach((item) => {
            if (item.state === 'pending' && item.kind !== 'html') probe(session, item);
        });

        armAssetTimeout(session);
        render(session, session.start);
        // Timer (bukan rAF) agar progres tetap jalan meski tab sempat tidak aktif/tertutup sebentar.
        session.timerId = window.setInterval(() => render(session, performance.now()), 50);
        return session;
    };

    const collectAssets = (html, baseHref) => {
        let base;
        try { base = new URL(baseHref, location.href); } catch (error) { base = new URL(location.href); }
        const found = new Map();
        const add = (raw, kind) => {
            if (raw == null) return;
            const value = String(raw).trim();
            if (!value || /^(?:data|blob|javascript):/i.test(value)) return;
            let url;
            try { url = new URL(value, base.href); } catch (error) { return; }
            if (url.origin !== base.origin || !/^https?:$/.test(url.protocol)) return;
            url.hash = '';
            if (loaderOwnAssets.has(url.href)) return;
            const key = kind + ':' + url.href;
            if (!found.has(key)) found.set(key, { src: url.href, kind });
        };
        let doc = null;
        try { doc = new DOMParser().parseFromString(html, 'text/html'); } catch (error) { doc = null; }
        if (doc) {
            doc.querySelectorAll('img[src]').forEach((el) => add(el.getAttribute('src'), 'image'));
            doc.querySelectorAll('img[data-src]').forEach((el) => add(el.getAttribute('data-src'), 'image'));
            doc.querySelectorAll('img[srcset], source[srcset]').forEach((el) => {
                (el.getAttribute('srcset') || '').split(',').forEach((part) => {
                    const candidate = part.trim().split(/\s+/)[0];
                    if (candidate) add(candidate, 'image');
                });
            });
            doc.querySelectorAll('[data-img]').forEach((el) => add(el.getAttribute('data-img'), 'image'));
            doc.querySelectorAll('[data-member-img]').forEach((el) => add(el.getAttribute('data-member-img'), 'image'));
            doc.querySelectorAll('video[poster]').forEach((el) => add(el.getAttribute('poster'), 'image'));
            doc.querySelectorAll('link[rel="stylesheet"][href]').forEach((el) => add(el.getAttribute('href'), 'fetch'));
            doc.querySelectorAll('script[src]').forEach((el) => add(el.getAttribute('src'), 'fetch'));
        }
        // URL gambar di dalam data JSON/skrip inline (mis. daftar coverflow beranda).
        const plain = String(html || '').replace(/\\\//g, '/');
        const imageRe = /https?:\/\/[^\s"'<>()]+?\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?[^\s"'<>()]*)?/gi;
        let match;
        while ((match = imageRe.exec(plain)) !== null) add(match[0], 'image');
        return Array.from(found.values());
    };

    const findArticlePages = (html, baseHref) => {
        let base;
        try { base = new URL(baseHref, location.href); } catch (error) { base = new URL(location.href); }
        const links = [];
        const plain = String(html || '').replace(/\\\//g, '/');
        const re = /href=["']([^"'#]+)["']/gi;
        let match;
        while ((match = re.exec(plain)) !== null) {
            try {
                const url = new URL(match[1], base.href);
                if (url.origin !== base.origin) continue;
                if (/^\/artikel\/[^/]+$/.test(url.pathname.replace(/\/+$/, ''))) links.push(url.href);
            } catch (error) {}
        }
        return links;
    };

    const addAssetItems = (session, assets) => {
        let added = false;
        (assets || []).forEach((asset) => {
            if (!asset || !asset.src || session.seen.has(asset.src)) return;
            session.seen.add(asset.src);
            const item = { src: asset.src, kind: asset.kind === 'fetch' ? 'fetch' : 'image', state: 'pending' };
            session.items.push(item);
            probe(session, item);
            added = true;
        });
        if (added) armAssetTimeout(session);
    };

    // Loading awal mencakup seluruh isi website: HTML semua menu publik + halaman artikel diambil,
    // asetnya diekstrak lalu dimuat nyata sebelum situs ditampilkan.
    const startSitePreload = (session) => {
        const queue = [];
        const queued = new Set();
        let articleCount = 0;
        let activeFetches = 0;

        const enqueue = (raw, baseHref) => {
            if (queued.size >= MAX_SITE_PAGES) return;
            let url;
            try { url = new URL(raw, baseHref || location.href); } catch (error) { return; }
            if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
            if (!isPublicPath(url.pathname)) return;
            url.hash = '';
            if (queued.has(url.href)) return;
            const isArticle = /^\/artikel\/[^/]+$/.test(url.pathname.replace(/\/+$/, ''));
            if (isArticle) {
                if (articleCount >= MAX_ARTICLE_PAGES) return;
                articleCount += 1;
            }
            queued.add(url.href);
            queue.push(url.href);
        };

        const fetchPage = (href) => {
            const htmlItem = { kind: 'html', state: 'pending' };
            session.items.push(htmlItem);
            const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const abortTimer = window.setTimeout(() => {
                try { if (controller) controller.abort(); } catch (error) {}
            }, INITIAL_TIMING.fetchTimeout);
            fetch(href, {
                credentials: 'same-origin',
                headers: { 'Accept': 'text/html,application/xhtml+xml' },
                signal: controller ? controller.signal : undefined,
            }).then((response) => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const type = response.headers.get('content-type') || '';
                if (type && !type.includes('text/html')) throw new Error('Bukan halaman HTML');
                return response.text().then((html) => ({ html, finalUrl: response.url || href }));
            }).then(({ html, finalUrl }) => {
                window.clearTimeout(abortTimer);
                if (session.finished) return;
                settleItem(session, htmlItem, 'ok');
                addAssetItems(session, collectAssets(html, finalUrl));
                findArticlePages(html, finalUrl).forEach((link) => enqueue(link, finalUrl));
            }).catch(() => {
                window.clearTimeout(abortTimer);
                settleItem(session, htmlItem, 'fail');
            }).finally(() => {
                activeFetches -= 1;
                pump();
            });
        };

        const pump = () => {
            if (session.finished) return;
            while (activeFetches < MAX_PARALLEL_PAGES && queue.length) {
                activeFetches += 1;
                fetchPage(queue.shift());
            }
        };

        // Menu utama langsung diantrekan; sitemap menambahkan halaman artikel terbit.
        SITE_PAGES.forEach((path) => enqueue(path));
        pump();

        const sitemapItem = { kind: 'html', state: 'pending' };
        session.items.push(sitemapItem);
        const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const abortTimer = window.setTimeout(() => {
            try { if (controller) controller.abort(); } catch (error) {}
        }, SITEMAP_TIMEOUT);
        fetch('/sitemap.xml', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/xml,text/xml' },
            signal: controller ? controller.signal : undefined,
        }).then((response) => {
            if (!response.ok) throw new Error('HTTP ' + response.status);
            return response.text();
        }).then((xml) => {
            window.clearTimeout(abortTimer);
            if (session.finished) return;
            settleItem(session, sitemapItem, 'ok');
            const locs = String(xml || '').match(/<loc>([^<]+)<\/loc>/gi) || [];
            locs.forEach((entry) => {
                const value = entry.replace(/^<loc>/i, '').replace(/<\/loc>$/i, '').trim().replace(/&amp;/g, '&');
                enqueue(value, location.href);
            });
            pump();
        }).catch(() => {
            window.clearTimeout(abortTimer);
            // Sitemap hanya untuk menemukan halaman artikel (halaman juga ditemukan dari tautan menu);
            // kegagalannya bukan aset hilang, jadi jangan dihitung gagal.
            settleItem(session, sitemapItem, 'ok');
            pump();
        });
    };

    if (root.classList.contains('home-loader-pending')) {
        const session = startSession({
            timing: INITIAL_TIMING,
            label: SITE_LABEL,
            assets: initialAssets,
        });
        startSitePreload(session);
    }

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        const session = activeSession;
        if (session) {
            session.finished = true;
            window.clearInterval(session.timerId);
            window.clearTimeout(session.holdTimer);
            window.clearTimeout(session.leaveTimer);
            window.clearTimeout(session.timeoutTimer);
            activeSession = null;
            unlockBackground(session);
        }
        root.classList.remove('home-loader-pending', 'home-loader-lock');
        loader.hidden = true;
    });
})();
</script>
@endonce
