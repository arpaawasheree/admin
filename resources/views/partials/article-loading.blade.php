@once
{{-- Skeleton halaman artikel: tampil saat navigasi ke /artikel/{slug}. --}}
<div class="article-skel" id="articleSkeleton" hidden>
    <p class="article-skel-status" id="articleSkeletonStatus" role="status" aria-live="polite">
        <span class="article-skel-dot" aria-hidden="true"></span>
        <span data-skel-text>Memuat tulisan...</span>
    </p>

    <div class="article-skel-frame" aria-hidden="true">
        <span class="askel-bar askel-crumb"></span>
        <div class="askel-chips">
            <span class="askel-bar askel-chip"></span>
            <span class="askel-bar askel-chip askel-chip-lg"></span>
            <span class="askel-bar askel-chip askel-chip-md"></span>
        </div>
        <span class="askel-bar askel-title"></span>
        <span class="askel-bar askel-title askel-title-short"></span>
        <span class="askel-bar askel-lede"></span>
        <div class="askel-meta">
            <span class="askel-circle"></span>
            <span class="askel-bar" style="width:132px"></span>
            <span class="askel-bar" style="width:76px"></span>
            <span class="askel-bar" style="width:96px"></span>
        </div>
        <div class="askel-hero"></div>
        <div class="askel-body">
            <div class="askel-lines">
                <span class="askel-bar" style="width:100%"></span>
                <span class="askel-bar" style="width:96%"></span>
                <span class="askel-bar" style="width:100%"></span>
                <span class="askel-bar" style="width:88%"></span>
                <span class="askel-bar" style="width:100%"></span>
                <span class="askel-bar" style="width:94%"></span>
                <span class="askel-bar" style="width:62%"></span>
            </div>
            <div class="askel-toc">
                <span class="askel-bar" style="width:58%"></span>
                <span class="askel-bar" style="width:82%"></span>
                <span class="askel-bar" style="width:70%"></span>
                <span class="askel-bar" style="width:86%"></span>
                <span class="askel-bar" style="width:64%"></span>
                <span class="askel-bar" style="width:78%"></span>
            </div>
        </div>
    </div>
</div>

<style>
    .article-skel{position:fixed;inset:0;z-index:180;overflow-y:auto;padding:clamp(12px,2.4vw,26px) 1rem 2rem;
    background:rgba(247,251,254,.52);-webkit-backdrop-filter:blur(9px);backdrop-filter:blur(9px);
    font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;overscroll-behavior:contain}
    .article-skel[hidden]{display:none}
    .article-skel-status{display:flex;align-items:center;gap:8px;width:fit-content;margin:0 auto 12px;padding:6px 14px;
    border-radius:999px;background:rgba(255,255,255,.92);border:1px solid rgba(0,119,182,.18);color:#006b9f;
    font-size:.76rem;font-weight:800;letter-spacing:.03em;line-height:1.5;box-shadow:0 12px 30px -20px rgba(0,88,140,.55)}
    .article-skel-dot{width:8px;height:8px;border-radius:50%;background:#00A8E8;flex:none;animation:askelPulse 1s ease-in-out infinite}
    .article-skel-frame{max-width:1080px;margin:0 auto;padding:clamp(18px,3vw,42px);border-radius:clamp(22px,2.8vw,34px);
    background:linear-gradient(155deg,rgba(255,255,255,.8),rgba(255,255,255,.52));
    border:1px solid rgba(255,255,255,.92);
    box-shadow:0 0 0 1px rgba(0,119,182,.12),0 36px 80px -52px rgba(0,88,140,.55),inset 0 1px 0 rgba(255,255,255,.92);
    -webkit-backdrop-filter:blur(18px) saturate(150%);backdrop-filter:blur(18px) saturate(150%);
    animation:askelIn .22s ease-out}
    .askel-bar,.askel-circle,.askel-hero{position:relative;display:block;overflow:hidden;background:rgba(0,119,182,.11)}
    .askel-bar{height:12px;border-radius:999px}
    .askel-bar::after,.askel-circle::after,.askel-hero::after{content:"";position:absolute;inset:0;transform:translateX(-100%);
    background:linear-gradient(90deg,transparent,rgba(255,255,255,.78),transparent);animation:askelSweep 1.3s ease-in-out infinite}
    .askel-crumb{width:190px;height:10px;margin-bottom:18px}
    .askel-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
    .askel-chip{width:74px;height:26px}
    .askel-chip-lg{width:128px}
    .askel-chip-md{width:96px}
    .askel-title{height:clamp(30px,4.6vw,52px);width:82%;border-radius:14px;margin-bottom:12px}
    .askel-title-short{width:46%;margin-bottom:0}
    .askel-lede{height:16px;width:60%;margin-top:16px}
    .askel-meta{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:22px}
    .askel-circle{width:38px;height:38px;border-radius:50%;flex:none}
    .askel-hero{width:100%;aspect-ratio:16/9;border-radius:22px;margin-top:24px}
    .askel-body{display:grid;grid-template-columns:minmax(0,1fr) 236px;gap:44px;align-items:start;margin-top:34px}
    .askel-lines{display:grid;gap:14px;max-width:68ch}
    .askel-toc{display:grid;gap:12px;padding:16px;border-radius:20px;background:rgba(255,255,255,.55);border:1px solid rgba(0,119,182,.12)}
    .askel-toc .askel-bar{height:10px}
    @keyframes askelSweep{100%{transform:translateX(100%)}}
    @keyframes askelIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
    @keyframes askelPulse{0%,100%{opacity:.35}50%{opacity:1}}
    @media(max-width:900px){
        .askel-body{grid-template-columns:1fr;gap:22px}
        .askel-toc{order:-1;grid-template-columns:1fr 1fr;gap:10px}
    }
    @media(max-width:640px){
        .article-skel{padding:10px 8px 1.5rem}
        .article-skel-frame{padding:16px 14px;border-radius:22px}
        .askel-hero{border-radius:16px;margin-top:18px}
        .askel-title-short{width:58%}
        .askel-lede{width:80%}
    }
    @media(prefers-reduced-motion:reduce){
        .article-skel-frame,.article-skel-dot{animation:none}
        .askel-bar::after,.askel-circle::after,.askel-hero::after{display:none}
    }
</style>

<script>
(() => {
    const overlay = document.getElementById('articleSkeleton');
    if (!overlay || window.__smagaArticleLoader) return;
    window.__smagaArticleLoader = true;

    const statusText = overlay.querySelector('[data-skel-text]');
    let fallbackTimer = null;

    const hide = () => {
        if (fallbackTimer) {
            window.clearTimeout(fallbackTimer);
            fallbackTimer = null;
        }
        overlay.hidden = true;
    };

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download')) return;

        const target = link.getAttribute('target');
        if (target && target !== '_self') return;

        let url;
        try {
            url = new URL(link.href, location.href);
        } catch (error) {
            return;
        }
        if (url.origin !== location.origin || !/^\/artikel\/[^/]+\/?$/.test(url.pathname)) return;
        if (url.pathname === location.pathname && url.search === location.search) return;

        overlay.hidden = false;
        overlay.scrollTop = 0;
        if (statusText) statusText.textContent = 'Memuat tulisan...';

        if (fallbackTimer) window.clearTimeout(fallbackTimer);
        fallbackTimer = window.setTimeout(hide, 15000);
    });

    window.addEventListener('pageshow', hide);
})();
</script>
@endonce
