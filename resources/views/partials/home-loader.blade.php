@once
@php
    $loaderLogoSrc = asset('images/gemini-svg.svg');
    $loaderSpriteSrc = asset('images/' . rawurlencode('Sprite-0001 (1).gif'));
    $loaderContourSrc = asset('images/home-loader-contours.svg');
    $loaderAssets = [
        $loaderLogoSrc,
        $loaderSpriteSrc,
        $loaderContourSrc,
        asset('images/logo-administrator.png'),
    ];
    $loaderHeroSrc = $smagaPublicImage($heroPhotos[0]['src'] ?? '');
    if ($loaderHeroSrc !== '') {
        $loaderAssets[] = $loaderHeroSrc;
    }
    $loaderAssets = array_values(array_unique($loaderAssets));
@endphp
<section class="home-loader" id="homeLoader" role="dialog" aria-modal="true" aria-label="Memuat beranda Administrator Smaga" tabindex="-1" data-assets="{{ json_encode($loaderAssets, JSON_UNESCAPED_SLASHES) }}">
    <div class="home-loader__bg" aria-hidden="true">
        {{-- Kontur peta dari aset lokal yang dihaluskan (bukan aset CDN); legenda sumber tidak diikutsertakan. --}}
        <img class="home-loader__contours" src="{{ $loaderContourSrc }}" alt="" aria-hidden="true" width="500" height="500" decoding="async">
    </div>

    <img class="home-loader__logo" src="{{ $loaderLogoSrc }}" alt="Administrator Smaga" width="1000" height="1000" fetchpriority="high" decoding="async">

    <div class="home-loader__meta" aria-hidden="true">
        <div class="home-loader__deco">
            <div class="home-loader__deco-copy">
                <span class="home-loader__deco-label">Menyiapkan tampilan</span>
                <span class="home-loader__deco-grid"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span>
            </div>
        </div>
        <div class="home-loader__divider"></div>
        <p class="home-loader__tagline">Administrator Smaga / SMAN 3 Surakarta</p>
    </div>

    <div class="home-loader__progress" role="progressbar" aria-label="Kesiapan aset beranda" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-loader-bar>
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
            <span data-loader-caption>Memuat aset beranda</span>
        </p>
    </div>

    <p class="sr-only" data-loader-status role="status" aria-live="polite">Menyiapkan beranda.</p>
</section>

<style>
    /* Palet biru/cyan sesuai identitas situs; kontur peta dari aset lokal yang sudah dihaluskan. */
    html.home-loader-pending,html.home-loader-pending body{overflow:hidden}
    .home-loader{--loader-accent:#00a8e8;--loader-bar-x:clamp(10px,1.05vw,16px);--loader-line:rgba(158,216,255,.2);
        --loader-ink-soft:#7BA4C7;--loader-ink-faint:rgba(158,216,255,.36);
        position:fixed;inset:0;z-index:3000;display:none;overflow:hidden;background:#04101c;color:#fff;
        font-family:var(--font);opacity:1;visibility:visible;-webkit-font-smoothing:antialiased}
    .home-loader-pending .home-loader{display:block}
    .home-loader[hidden]{display:none}
    .home-loader:focus{outline:none}
    .home-loader__bg{position:absolute;inset:0;background:radial-gradient(ellipse 95% 85% at 54% 44%,#0d2d4d 0%,#081d33 48%,#040e1a 100%)}
    .home-loader__bg::before{content:"";position:absolute;inset:0;
        background-image:linear-gradient(rgba(126,200,255,.045) 1px,transparent 1px),linear-gradient(90deg,rgba(126,200,255,.045) 1px,transparent 1px);
        background-size:clamp(84px,11.5vw,176px) clamp(84px,11.5vw,176px);background-position:center}
    .home-loader__contours{position:absolute;inset:0;display:block;width:100%;height:100%;object-fit:cover;object-position:58% 52%;
        opacity:.52;-webkit-mask-image:radial-gradient(ellipse 84% 80% at 56% 50%,#000 36%,rgba(0,0,0,.55) 72%,transparent 100%);
        mask-image:radial-gradient(ellipse 84% 80% at 56% 50%,#000 36%,rgba(0,0,0,.55) 72%,transparent 100%);
        user-select:none;-webkit-user-drag:none;pointer-events:none}

    /* Logo SVG berlatar transparan: tulisan sudah #D1D1D1, aksen biru dan bar warna tetap seperti aslinya. */
    .home-loader__logo{position:absolute;z-index:2;left:64.45%;top:38%;width:clamp(180px,19vw,440px);height:auto;
        transform:translateY(-50%);filter:drop-shadow(0 14px 30px rgba(0,6,16,.4));
        user-select:none;-webkit-user-drag:none;pointer-events:none}

    .home-loader__meta{position:absolute;z-index:2;left:64.45%;top:57%;pointer-events:none}
    .home-loader__deco{display:flex;align-items:center;gap:14px}
    .home-loader__deco-copy{display:flex;flex-direction:column;gap:7px}
    .home-loader__deco-label{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:clamp(.56rem,.68vw,.7rem);
        letter-spacing:.16em;text-transform:uppercase;color:var(--loader-ink-soft);white-space:nowrap}
    .home-loader__deco-grid{display:grid;grid-template-columns:repeat(6,4px);grid-auto-rows:4px;gap:3px}
    .home-loader__deco-grid i{display:block;width:4px;height:4px;background:var(--loader-ink-faint)}
    .home-loader__deco-grid i:nth-child(-n+2){background:var(--loader-accent)}
    .home-loader__divider{height:1px;width:min(72vw,860px);margin:18px 0 14px -16vw;
        background:linear-gradient(90deg,rgba(158,216,255,0) 0,rgba(158,216,255,.24) 50%,rgba(158,216,255,0) 100%)}
    .home-loader__tagline{margin:0;font-size:clamp(.82rem,1.02vw,1.08rem);font-weight:500;line-height:1.25;
        letter-spacing:.02em;text-transform:uppercase;color:#F2F6FA;white-space:nowrap}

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
        line-height:.86;letter-spacing:-.045em;font-variant-numeric:tabular-nums}
    .home-loader__value{display:flex;align-items:baseline;gap:.02em}
    .home-loader__unit{font-size:.72em;font-weight:400;letter-spacing:-.02em}
    .home-loader__caption{margin:clamp(8px,.75vw,12px) 0 0;display:flex;align-items:center;gap:8px;
        font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:clamp(.58rem,.66vw,.7rem);line-height:1.35;
        letter-spacing:.12em;text-transform:uppercase;color:var(--loader-ink-soft);white-space:nowrap}
    .home-loader__ticks{display:inline-flex;gap:3px}
    .home-loader__ticks i{display:block;width:4px;height:4px;background:rgba(158,216,255,.46)}

    /* Keluar: sapuan biru dari kiri lalu container memudar, seperti referensi. */
    .home-loader.is-leaving{opacity:0;transition:opacity .7s ease 1.15s;pointer-events:none}
    .home-loader.is-leaving::after{content:"";position:absolute;inset:0;z-index:9;background:var(--loader-accent);
        transform-origin:left center;transform:scaleX(0);animation:home-loader-sweep .6s cubic-bezier(1,0,.7,1) .45s forwards}
    @keyframes home-loader-sweep{from{transform:scaleX(0)}to{transform:scaleX(1)}}

    @media (orientation:portrait){
        .home-loader__contours{object-position:52% 50%;opacity:.44}
        .home-loader__logo{left:50%;top:34%;width:clamp(200px,72vw,560px);transform:translate(-50%,-50%)}
        .home-loader__meta{left:clamp(16px,4.5vw,26px);top:auto;bottom:clamp(20px,3.2vh,32px);width:calc(100vw - 32px)}
        .home-loader__deco{gap:10px}
        .home-loader__deco-label{font-size:9px;letter-spacing:.14em}
        .home-loader__deco-grid{grid-template-columns:repeat(6,3px);grid-auto-rows:3px;gap:2px}
        .home-loader__deco-grid i{width:3px;height:3px}
        .home-loader__divider{display:none}
        .home-loader__tagline{margin-top:10px;font-size:11px;letter-spacing:.04em;white-space:normal}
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
        .home-loader__logo{top:34%;width:clamp(110px,17vw,170px)}
        .home-loader__meta{top:50%}
        .home-loader__deco-label{font-size:9px}
        .home-loader__divider{margin:10px 0 8px -16vw}
        .home-loader__tagline{font-size:.72rem}
        .home-loader__readout{font-size:clamp(2.2rem,4.4vw,3rem)}
    }
    /* Desktop: logo, gif, dan teks di bawahnya dipusatkan; tampilan ponsel tidak berubah. */
    @media (orientation:landscape) and (min-width:900px){
        .home-loader__logo{left:50%;transform:translate(-50%,-50%)}
        .home-loader__meta{left:50%;display:flex;flex-direction:column;align-items:center;text-align:center;transform:translateX(-50%)}
        .home-loader__deco-copy{align-items:center}
        .home-loader__divider{width:min(54vw,620px);margin:18px 0 14px}
        .home-loader__tagline{text-align:center}
    }
    @media (prefers-reduced-motion:reduce){
        .home-loader{display:none !important}
        .home-loader.is-leaving::after{animation:none}
    }
</style>

<script>
(() => {
    const loader = document.getElementById('homeLoader');
    if (!loader) return;
    const root = document.documentElement;
    if (!root.classList.contains('home-loader-pending')) return;

    const bar = loader.querySelector('[data-loader-bar]');
    const percent = loader.querySelector('[data-loader-percent]');
    const caption = loader.querySelector('[data-loader-caption]');
    const status = loader.querySelector('[data-loader-status]');
    const assets = (() => {
        try { return JSON.parse(loader.dataset.assets || '[]'); } catch (error) { return []; }
    })();

    // Tampil minimal 4 detik + tahan 250 ms di 100%, lalu sapuan keluar ~1,85 detik.
    const MIN_VISIBLE = 4000;
    const HOLD_AT_FULL = 250;
    const ASSET_TIMEOUT = 5000;
    const LEAVE_MS = 1900;

    const start = performance.now();
    const items = assets.map((src) => ({ src, state: 'pending' }));
    items.push({ src: '', state: 'pending', font: true });

    let failedCount = 0;
    let lastShown = -1;
    let rafId = 0;
    let leaveScheduled = false;
    let finished = false;
    let holdTimer = 0;
    let leaveTimer = 0;
    let timeoutTimer = 0;

    // Kunci konten di belakang loader agar fokus keyboard dan pembaca layar tidak bocor.
    // Dipanggil ulang setelah DOM selesai diparse karena nav/main ada setelah skrip ini.
    const inerted = [];
    const lockBackground = () => {
        if (finished) return;
        Array.from(document.body.children).forEach((node) => {
            if (node === loader || node.inert) return;
            if (/^(SCRIPT|STYLE|LINK|TEMPLATE|NOSCRIPT)$/.test(node.tagName)) return;
            node.inert = true;
            inerted.push(node);
        });
    };
    const unlockBackground = () => {
        inerted.forEach((node) => { node.inert = false; });
        inerted.length = 0;
    };

    const readyCount = () => items.reduce((count, item) => count + (item.state === 'ok' ? 1 : 0), 0);
    const allFailed = () => items.every((item) => item.state === 'fail');
    const realPercent = () => {
        if (allFailed()) return 0;
        const effectiveTotal = Math.max(1, items.length - failedCount);
        return (readyCount() / effectiveTotal) * 100;
    };
    const allResolved = () => items.every((item) => item.state !== 'pending');

    const finishNow = () => {
        if (finished) return;
        finished = true;
        window.cancelAnimationFrame(rafId);
        window.clearTimeout(holdTimer);
        window.clearTimeout(leaveTimer);
        window.clearTimeout(timeoutTimer);
        root.classList.remove('home-loader-pending', 'home-loader-lock');
        loader.classList.remove('is-leaving');
        loader.hidden = true;
        unlockBackground();
    };

    const startLeave = () => {
        if (finished) return;
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce) {
            finishNow();
            return;
        }
        loader.classList.add('is-leaving');
        leaveTimer = window.setTimeout(finishNow, LEAVE_MS);
    };

    const scheduleLeave = () => {
        if (leaveScheduled) return;
        leaveScheduled = true;
        holdTimer = window.setTimeout(startLeave, HOLD_AT_FULL);
    };

    const render = (now) => {
        if (finished) return;
        const elapsed = now - start;
        // Angka mengikuti kesiapan aset nyata, tetapi tidak lebih cepat dari ritme minimum.
        const pace = Math.min(1, elapsed / MIN_VISIBLE) * 100;
        const value = Math.max(0, Math.min(100, Math.floor(Math.min(realPercent(), pace))));
        if (value !== lastShown) {
            lastShown = value;
            loader.style.setProperty('--p', value + '%');
            loader.style.setProperty('--pr', (value / 100).toFixed(4));
            if (percent) percent.textContent = String(value);
            if (bar) {
                bar.setAttribute('aria-valuenow', String(value));
                bar.setAttribute('aria-valuetext', value + ' persen');
            }
            if (status) {
                status.textContent = value >= 100
                    ? 'Beranda siap.'
                    : 'Menyiapkan beranda, ' + value + ' persen.';
            }
        }
        if (caption) {
            caption.textContent = allFailed()
                ? 'Aset tidak tersedia'
                : (failedCount > 0 ? 'Sebagian aset tidak tersedia' : (value >= 100 ? 'Aset siap' : 'Memuat aset beranda'));
        }
        if (!leaveScheduled && elapsed >= MIN_VISIBLE && allResolved() && (value >= 100 || readyCount() === 0)) {
            scheduleLeave();
        }
        if (!finished) rafId = requestAnimationFrame(render);
    };

    const probe = (item) => new Promise((resolve) => {
        if (item.font) {
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => resolve('ok')).catch(() => resolve('fail'));
            } else {
                resolve('ok');
            }
            return;
        }
        const img = new Image();
        let settled = false;
        const done = (state) => {
            if (settled) return;
            settled = true;
            resolve(state);
        };
        img.onload = () => {
            if (img.decode) img.decode().then(() => done('ok')).catch(() => done('ok'));
            else done('ok');
        };
        img.onerror = () => done('fail');
        img.src = item.src;
        if (img.complete) {
            if (img.naturalWidth > 0) done('ok');
            else done('fail');
        }
    });

    const settleItem = (item, state) => {
        if (item.state !== 'pending') return;
        item.state = state;
        if (state === 'fail') failedCount += 1;
    };

    lockBackground();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', lockBackground, { once: true });
    }
    root.classList.add('home-loader-lock');
    try { loader.focus({ preventScroll: true }); } catch (error) { try { loader.focus(); } catch (e) {} }

    items.forEach((item) => { probe(item).then((state) => settleItem(item, state)); });

    // Fail-safe: aset lambat atau gagal tidak boleh menahan beranda; yang belum selesai dianggap gagal.
    timeoutTimer = window.setTimeout(() => {
        items.forEach((item) => settleItem(item, 'fail'));
    }, ASSET_TIMEOUT);

    render(start);
    rafId = requestAnimationFrame(render);

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) finishNow();
    });
})();
</script>
@endonce
