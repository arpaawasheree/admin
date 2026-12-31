<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Artikel Administrator Smaga')">
    <meta name="robots" content="index, follow">
    <meta name="google-site-verification" content="lfLgYemc6xP7Nu9jZGOnXhdPFzsVAUs0ADgcqV_u_GU" />
    <title>@yield('title', 'Artikel') — Administrator Smaga</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-administrator.png') }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="article">
    <meta property="og:site_name" content="Administrator Smaga">
    <meta property="og:title" content="@yield('title', 'Artikel')">
    <meta property="og:description" content="@yield('description', 'Artikel Administrator Smaga')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/logo-administrator.png'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Artikel')">
    <meta name="twitter:description" content="@yield('description', 'Artikel Administrator Smaga')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/logo-administrator.png'))">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{--sky:#00A8E8;--ocean:#0077B6;--cyan:#00B8D4;--ink:#101418;--muted:#4b5563;--bg:#f7fbfe;
        --line:rgba(0,119,182,.14);--line-strong:rgba(0,119,182,.22);--surface:#fff;
        --shadow:0 24px 60px -40px rgba(0,88,140,.45);--wrap:min(1080px,calc(100% - 2rem));
        --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth;scroll-padding-top:96px}
        /* Scrollbar minimalis: tipis, membulat, menyatu dengan latar. */
        *{scrollbar-width:thin;scrollbar-color:rgba(0,119,182,.24) transparent}
        ::-webkit-scrollbar{width:9px;height:9px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:rgba(0,119,182,.24);border:2px solid transparent;background-clip:content-box;border-radius:999px}
        ::-webkit-scrollbar-thumb:hover{background:rgba(0,119,182,.44);background-clip:content-box}
        ::-webkit-scrollbar-corner{background:transparent}
        body{margin:0;color:var(--ink);font-family:var(--font);font-size:1rem;line-height:1.7;background-color:var(--bg);
        background-image:linear-gradient(rgba(0,119,182,.05) 1px,transparent 1px),linear-gradient(90deg,rgba(0,119,182,.05) 1px,transparent 1px);
        background-size:32px 32px;-webkit-font-smoothing:antialiased;overflow-x:clip}
        a{color:#006b9f}
        a:focus-visible,button:focus-visible,summary:focus-visible{outline:3px solid var(--cyan);outline-offset:3px}
        img{max-width:100%}
        .wrap{width:var(--wrap);margin-inline:auto}
        .skip{position:absolute;left:-9999px;top:0;z-index:200;background:#fff;color:var(--ocean);padding:10px 16px;border-radius:0 0 12px 0;font-weight:800;text-decoration:none}
        .skip:focus{left:0}
        .progress{position:fixed;top:0;left:0;right:0;height:3px;z-index:120;pointer-events:none}
        .progress i{display:block;height:100%;width:0;background:linear-gradient(90deg,#00A8E8,#0077B6);transition:width .12s linear}

        /* Tombol */
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:0 16px;border-radius:999px;
        border:1px solid transparent;font:800 .8rem var(--font);text-decoration:none;cursor:pointer;transition:transform .18s,box-shadow .18s}
        .btn:hover{transform:translateY(-1px)}
        .btn-primary{color:#fff;background:linear-gradient(180deg,#18a9ee,#0077B6);box-shadow:0 12px 24px -14px rgba(0,119,182,.7)}
        .btn-glass{color:var(--ink);background:#fff;border-color:var(--line-strong)}
        .btn-sm{min-height:36px;padding:0 14px;font-size:.76rem}

        /* ===== Frame artikel: panel kaca di atas latar grid ===== */
        .article-frame{position:relative;margin:22px 0 0;padding:clamp(18px,3vw,42px);border-radius:clamp(22px,2.8vw,34px);
        background:linear-gradient(155deg,rgba(255,255,255,.8),rgba(255,255,255,.52));
        border:1px solid rgba(255,255,255,.92);
        box-shadow:0 0 0 1px rgba(0,119,182,.12),0 36px 80px -52px rgba(0,88,140,.55),inset 0 1px 0 rgba(255,255,255,.92);
        -webkit-backdrop-filter:blur(18px) saturate(150%);backdrop-filter:blur(18px) saturate(150%)}
        .article-frame::before{content:"";position:absolute;top:0;left:clamp(20px,3vw,42px);width:56px;height:4px;
        border-radius:0 0 4px 4px;background:linear-gradient(90deg,var(--sky),var(--ocean))}
        .article-frame .article-hero{padding-top:0}
        .article-frame .article-shell{margin:clamp(26px,3vw,38px) 0 0;max-width:100%}
        .article-frame .article-shell.no-toc{max-width:760px}

        /* ===== Hero artikel: editorial, tanpa kotak ganda ===== */
        .article-hero{padding:30px 0 0}
        .crumbs{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:.76rem;font-weight:700;color:var(--muted);margin-bottom:18px}
        .crumbs a{color:var(--muted);text-decoration:none}
        .crumbs a:hover{color:var(--ocean)}
        .crumbs i{font-style:normal;opacity:.45}
        .article-head{max-width:900px}
        .chips{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px}
        .chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:rgba(0,168,232,.12);
        color:var(--ocean);font-size:.68rem;font-weight:900;letter-spacing:.07em;text-transform:uppercase}
        .chip.soft{background:rgba(0,119,182,.07);color:var(--muted);letter-spacing:.04em;text-transform:none;font-weight:800;font-size:.72rem}
        .article-head h1{font-size:clamp(2rem,4.6vw,3.35rem);line-height:1.06;letter-spacing:-.032em;margin:0 0 14px;text-wrap:balance}
        .lede{font-size:clamp(1.02rem,1.7vw,1.16rem);color:#3c5563;margin:0;max-width:64ch}
        .meta-bar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:22px;padding:10px 16px 10px 12px;width:fit-content;max-width:100%;
        border-radius:999px;background:rgba(255,255,255,.8);border:1px solid var(--line);box-shadow:var(--shadow);
        -webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
        .author{display:flex;align-items:center;gap:10px;min-width:0}
        .author img{width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid #fff;box-shadow:0 4px 12px -6px rgba(0,88,140,.5)}
        .author strong{display:block;font-size:.82rem;line-height:1.3}
        .author small{display:block;font-size:.7rem;color:var(--muted)}
        .author .avatar,.author-card .avatar{display:grid;place-items:center;border-radius:50%;flex:none;
        background:linear-gradient(150deg,#18a9ee,#0077B6);color:#fff;font-weight:800;letter-spacing:.02em}
        .author .avatar{width:38px;height:38px;font-size:.9rem;border:2px solid #fff;box-shadow:0 4px 12px -6px rgba(0,88,140,.5)}
        .meta-divider{width:1px;height:26px;background:var(--line-strong);flex:none}
        .meta-facts{display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:.74rem;font-weight:700;color:var(--muted)}
        .meta-facts span{white-space:nowrap}
        .share{display:flex;align-items:center;gap:8px;margin-left:auto;flex-wrap:wrap}
        .share a,.share button{width:38px;height:38px;display:grid;place-items:center;border-radius:50%;border:1px solid var(--line);
        background:#fff;color:var(--ocean);cursor:pointer;text-decoration:none;transition:.18s}
        .share a:hover,.share button:hover{background:rgba(0,168,232,.1);transform:translateY(-1px)}
        .share svg{width:17px;height:17px;fill:currentColor}
        .hero-figure{margin:24px 0 0;border-radius:24px;overflow:hidden;border:1px solid var(--line);box-shadow:var(--shadow);background:linear-gradient(140deg,#e8f7ff,#cfeefb);position:relative}
        .hero-figure img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;transition:opacity .3s ease}
        .hero-figure.is-loading img{opacity:0}
        .hero-figure.is-loading::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.6),transparent);
        transform:translateX(-100%);animation:heroFigureSweep 1.3s ease-in-out infinite}
        @keyframes heroFigureSweep{100%{transform:translateX(100%)}}
        .hero-figure figcaption{position:relative;padding:10px 16px;font-size:.74rem;color:var(--muted);background:#fff;border-top:1px solid var(--line)}

        /* ===== Isi artikel + daftar isi ===== */
        .article-shell{display:grid;grid-template-columns:minmax(0,1fr) 236px;gap:44px;align-items:start;
        max-width:1000px;margin:40px auto 0}
        .article-shell.no-toc{grid-template-columns:minmax(0,1fr);max-width:720px}
        .article-main{min-width:0}
        .article-body{font-size:1.06rem;line-height:1.85;color:#1c2a33;overflow-wrap:anywhere;max-width:68ch}
        .article-body p{margin:0 0 1.25em}
        .article-body>p:first-of-type::first-letter{float:left;font-size:3.3rem;line-height:.82;font-weight:800;padding:6px 10px 0 0;color:var(--ocean)}
        .article-body h2,.article-body h3{line-height:1.25;letter-spacing:-.02em;scroll-margin-top:96px;position:relative}
        .article-body h2{font-size:1.5rem;margin:2.1em 0 .6em;padding-left:14px;border-left:4px solid var(--sky)}
        .article-body h3{font-size:1.18rem;margin:1.7em 0 .5em}
        .article-body a{color:var(--ocean);text-decoration:underline;text-underline-offset:3px}
        .article-body blockquote{margin:1.6em 0;padding:16px 20px;border-left:4px solid var(--sky);background:rgba(0,168,232,.07);
        border-radius:0 16px 16px 0;color:#2c4a5a;font-style:italic}
        .article-body blockquote p:last-child{margin-bottom:0}
        .article-body ul,.article-body ol{padding-left:1.35em;margin:0 0 1.2em}
        .article-body li{margin:.35em 0}
        .article-body figure{margin:1.6em 0}
        .article-body img{border-radius:16px;height:auto;cursor:zoom-in}
        .article-body figcaption{font-size:.78rem;color:var(--muted);text-align:center;margin-top:8px}
        .article-body table{width:100%;border-collapse:collapse;font-size:.9rem;margin:1.4em 0;display:block;overflow-x:auto}
        .article-body td,.article-body th{border:1px solid #d6e7f0;padding:10px 12px;text-align:left}
        .article-body th{background:rgba(0,168,232,.08)}
        .article-body pre{position:relative;background:#06283d;color:#eaf6fb;padding:16px;border-radius:14px;overflow:auto;font-size:.85rem}
        .article-body code{background:rgba(0,119,182,.1);padding:2px 6px;border-radius:6px;font-size:.88em}
        .article-body pre code{background:none;padding:0}
        .article-body hr{border:0;border-top:1px dashed var(--line-strong);margin:2em 0}
        /* Jangkar subjudul: muncul saat hover/fokus. */
        .heading-anchor{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;margin-left:8px;
        border-radius:8px;font-size:.9rem;font-weight:800;color:var(--muted);text-decoration:none;opacity:0;transition:opacity .18s,background .18s}
        .article-body h2:hover .heading-anchor,.article-body h3:hover .heading-anchor,
        .heading-anchor:focus-visible{opacity:1}
        .heading-anchor:hover{background:rgba(0,168,232,.12);color:var(--ocean)}
        .code-copy{position:absolute;top:8px;right:8px;border:1px solid rgba(255,255,255,.28);background:rgba(255,255,255,.12);
        color:#eaf6fb;border-radius:8px;padding:4px 9px;font:800 .68rem var(--font);cursor:pointer;opacity:0;transition:opacity .18s}
        .article-body pre:hover .code-copy,.code-copy:focus-visible{opacity:1}

        /* Daftar isi: rel desktop, akordeon di mobile. */
        .toc{position:sticky;top:90px;background:#fff;border:1px solid var(--line);border-radius:20px;padding:16px;box-shadow:var(--shadow)}
        .toc>summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:8px;
        font-size:.68rem;letter-spacing:.13em;text-transform:uppercase;color:var(--muted);font-weight:800}
        .toc>summary::-webkit-details-marker{display:none}
        .toc>summary::after{content:"›";font-size:1rem;transform:rotate(90deg);transition:transform .2s}
        .toc[open]>summary::after{transform:rotate(-90deg)}
        .toc ol{list-style:none;margin:10px 0 0;padding:0;display:grid;gap:2px;border-left:2px solid rgba(0,119,182,.12)}
        .toc a{display:block;padding:7px 10px;margin-left:-2px;border-left:2px solid transparent;text-decoration:none;font-size:.79rem;
        font-weight:600;color:var(--muted);line-height:1.35;transition:color .16s,border-color .16s,background .16s}
        .toc a:hover{color:var(--ocean);background:rgba(0,168,232,.06)}
        .toc .lvl-3 a{padding-left:20px;font-size:.75rem}
        .toc a.active{color:var(--ocean);font-weight:800;border-left-color:var(--sky);background:rgba(0,168,232,.08)}

        /* Bawah artikel */
        .article-end{margin-top:34px;display:grid;gap:18px;max-width:68ch}
        .author-card{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid var(--line);border-radius:22px;padding:18px;box-shadow:var(--shadow);flex-wrap:wrap}
        .author-card img{width:56px;height:56px;border-radius:50%;object-fit:cover;flex:none}
        .author-card .avatar{width:56px;height:56px;font-size:1.2rem}
        .author-card h3{margin:0;font-size:1rem}
        .author-card p{margin:4px 0 0;font-size:.82rem;color:var(--muted);max-width:52ch}
        .author-card .btn{margin-left:auto}
        .tags{display:flex;gap:8px;flex-wrap:wrap}
        .article-share-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
        .article-share-row>span{font-size:.68rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
        .article-share-row .share{margin-left:0}
        .tag{padding:6px 12px;border-radius:999px;background:rgba(0,119,182,.08);color:var(--ocean);font-size:.72rem;font-weight:800;text-decoration:none}
        .tag:hover{background:rgba(0,119,182,.14)}
        .pn{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .pn a{display:block;padding:16px 18px;border-radius:18px;border:1px solid var(--line);background:#fff;text-decoration:none;color:inherit;transition:.18s}
        .pn a:hover{border-color:var(--line-strong);transform:translateY(-2px);box-shadow:var(--shadow)}
        .pn small{display:block;font-size:.66rem;letter-spacing:.11em;text-transform:uppercase;color:var(--muted);font-weight:800;margin-bottom:6px}
        .pn strong{font-size:.9rem;line-height:1.35;display:block}
        .pn .next{text-align:right}
        .pn .is-empty{visibility:hidden}
        .pn a:only-child{grid-column:1/-1}

        .section-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin:44px 0 18px}
        .section-head h2{margin:0;font-size:1.3rem;letter-spacing:-.02em}
        .section-head a{font-size:.8rem;font-weight:800;color:var(--ocean);text-decoration:none}
        .related{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
        .rel-card{display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;
        text-decoration:none;color:inherit;box-shadow:var(--shadow);transition:.2s}
        .rel-card:hover{transform:translateY(-3px)}
        .rel-card img{width:100%;aspect-ratio:16/10;object-fit:cover;display:block;background:#e8f7ff}
        .rel-body{padding:14px}
        .rel-body small{font-size:.66rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
        .rel-body h3{margin:6px 0 0;font-size:.92rem;line-height:1.35}
        .rel-body p{margin:6px 0 0;font-size:.78rem;color:var(--muted);line-height:1.5}

        .cta{margin-top:44px;display:grid;grid-template-columns:1.35fr .65fr;gap:20px;align-items:center;
        padding:clamp(20px,4vw,32px);border-radius:26px;background:linear-gradient(135deg,#06283d,#0077B6);color:#eaf6fb;
        box-shadow:0 30px 60px -40px rgba(0,88,140,.8)}
        .cta h2{margin:0;font-size:clamp(1.2rem,2.4vw,1.6rem);letter-spacing:-.02em}
        .cta p{margin:6px 0 0;font-size:.85rem;color:rgba(234,246,251,.8)}
        .cta .actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end}
        .cta .btn-primary{background:#fff;color:var(--ocean);box-shadow:none}
        .cta .btn-glass{background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.32);color:#fff}

        /* Lightbox gambar isi artikel */
        .lightbox{position:fixed;inset:0;z-index:150;display:none;place-items:center;padding:20px;
        background:rgba(2,20,32,.86);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px)}
        .lightbox.open{display:grid}
        .lightbox img{max-width:min(1100px,100%);max-height:86vh;width:auto;height:auto;border-radius:14px;box-shadow:0 30px 70px -30px rgba(0,0,0,.8)}
        .lightbox-close{position:absolute;top:14px;right:14px;width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,.32);
        background:rgba(255,255,255,.12);color:#fff;font-size:1.1rem;cursor:pointer;display:grid;place-items:center}
        .lightbox-close:hover{background:rgba(255,255,255,.22)}
        .lightbox figcaption{position:absolute;left:0;right:0;bottom:14px;text-align:center;color:rgba(234,246,251,.85);font-size:.8rem;padding:0 20px}

        /* Footer */
        .site-foot{margin-top:56px;background:#06283d;color:#cfe8f3;padding:38px 0 22px}
        .foot-grid{display:grid;grid-template-columns:1.5fr .7fr .7fr;gap:24px}
        .foot-brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:#fff}
        .foot-brand img{width:40px;height:40px;border-radius:50%;object-fit:cover}
        .foot-brand strong{display:block;font-size:.9rem;letter-spacing:.05em}
        .foot-brand small{display:block;font-size:.66rem;color:rgba(207,232,243,.7)}
        .site-foot p{font-size:.8rem;color:rgba(207,232,243,.75);margin:12px 0 0;max-width:40ch}
        .foot-links{display:grid;gap:8px;align-content:start}
        .foot-links span{font-size:.66rem;letter-spacing:.12em;text-transform:uppercase;color:rgba(207,232,243,.55);font-weight:800;margin-bottom:2px}
        .foot-links a{color:rgba(207,232,243,.85);text-decoration:none;font-size:.82rem}
        .foot-links a:hover{color:#fff}
        .foot-bottom{margin-top:26px;padding-top:16px;border-top:1px solid rgba(255,255,255,.12);display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:.74rem;color:rgba(207,232,243,.6)}

        .to-top{position:fixed;right:18px;bottom:18px;z-index:90;width:44px;height:44px;border-radius:50%;border:1px solid var(--line);
        background:#fff;color:var(--ocean);display:grid;place-items:center;cursor:pointer;box-shadow:var(--shadow);
        opacity:0;visibility:hidden;transform:translateY(8px);transition:.2s;font-size:1.1rem;font-weight:800}
        .to-top.show{opacity:1;visibility:visible;transform:none}
        .toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,16px);z-index:200;background:#06283d;color:#fff;
        padding:.75rem 1.15rem;border-radius:999px;font-size:.82rem;opacity:0;pointer-events:none;transition:.2s}
        .toast.show{opacity:1;transform:translate(-50%,0)}

        /* Halaman indeks artikel (cadangan) */
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:20px;margin-top:28px}
        .card{background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;box-shadow:var(--shadow)}
        .card img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover}
        .card-content{padding:20px}.card h2{font-size:1.15rem;line-height:1.35;margin:0 0 8px}.card h2 a{text-decoration:none}
        .date{font-size:.82rem;color:#536b78}.excerpt{margin:12px 0 0}.muted{color:var(--muted)}
        .pager{display:flex;justify-content:space-between;gap:12px;margin-top:28px}

        @media(max-width:900px){
            .article-frame{margin-top:16px}
            .article-shell{grid-template-columns:1fr;gap:20px;margin-top:26px}
            /* Daftar isi jadi akordeon di atas isi artikel. */
            .toc{position:static;order:-1;padding:12px 16px}
            .toc ol{margin-top:10px}
            .related{grid-template-columns:1fr 1fr}
            .foot-grid{grid-template-columns:1fr 1fr}
            .cta{grid-template-columns:1fr}
            .cta .actions{justify-content:flex-start}
        }
        @media(max-width:640px){
            .article-frame{padding:16px 14px;border-radius:22px;margin-top:12px}
            .article-frame::before{left:18px;width:44px}
            .hero-figure{border-radius:16px}
            .article-hero{padding-top:20px}
            .meta-bar{width:100%;border-radius:22px;padding:12px 14px}
            .share{margin-left:0}
            .meta-divider{display:none}
            .author-card .btn{margin-left:0}
            .pn{grid-template-columns:1fr}
            .pn .next{text-align:left}
            .related{grid-template-columns:1fr}
            .foot-grid{grid-template-columns:1fr}
            .article-body{font-size:1rem}
            .article-body>p:first-of-type::first-letter{font-size:2.8rem}
            .heading-anchor{opacity:1}
        }
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*{transition:none!important}.hero-figure.is-loading::after{animation:none}}
        @media print{.site-header,.site-foot,.toc,.share,.cta,.related,.to-top,.progress,.article-end,.lightbox{display:none!important}body{background:#fff}.hero-figure{box-shadow:none;border:0}.article-frame{padding:0;border:0;box-shadow:none;background:none;-webkit-backdrop-filter:none;backdrop-filter:none}.article-frame::before{display:none}}
    </style>
    @include('partials.public-nav-style')
</head>
<body>
<a class="skip" href="#konten">Lompat ke konten</a>
<div class="progress" aria-hidden="true"><i id="readProgress"></i></div>

@include('partials.public-nav')

<main id="konten">
    <div class="wrap">
        @yield('content')
    </div>
</main>

<footer class="site-foot">
    <div class="wrap">
        <div class="foot-grid">
            <div>
                <a class="foot-brand" href="{{ route('home') }}">
                    <img src="{{ asset('images/logo-administrator.png') }}" alt="">
                    <span>
                        <strong>ADMINISTRATOR</strong>
                        <small>SMAGA · CREATIVE TECH CLUB</small>
                    </span>
                </a>
                <p>Wadah karya jurnalistik, desain grafis, dan programming siswa SMA Negeri 3 Surakarta. Dari ide, proses, sampai karya.</p>
            </div>
            <div class="foot-links">
                <span>Jelajahi</span>
                <a href="{{ route('home') }}">Beranda</a>
                <a href="{{ route('works') }}">Karya</a>
                <a href="{{ route('works', ['filter' => 'artikel']) }}">Artikel</a>
                <a href="{{ route('members') }}">Anggota</a>
            </div>
            <div class="foot-links">
                <span>Informasi</span>
                <a href="{{ route('faq') }}">FAQ &amp; Aspirasi</a>
                <a href="{{ route('vision') }}">Visi &amp; Misi</a>
                <a href="{{ route('recruitment') }}">Pendaftaran</a>
            </div>
        </div>
        <div class="foot-bottom">
            <span>&copy; {{ date('Y') }} Administrator Smaga. Semua hak dilindungi.</span>
            <span>Dibuat oleh siswa, untuk siswa.</span>
        </div>
    </div>
</footer>

<button class="to-top" id="toTop" type="button" aria-label="Kembali ke atas">↑</button>
<div class="toast" id="articleToast" role="status" aria-live="polite"></div>
<script src="https://cdn.jsdelivr.net/npm/animejs@3.2.2/lib/anime.min.js"></script>
@stack('scripts')
@include('partials.public-nav-script')
<script>
(() => {
    // Daftar isi: buka di desktop, akordeon tertutup di mobile.
    const toc = document.getElementById('articleToc');
    if (toc) {
        const mq = window.matchMedia('(max-width: 900px)');
        const syncToc = () => { toc.open = !mq.matches; };
        syncToc();
        if (mq.addEventListener) mq.addEventListener('change', syncToc);
        else if (mq.addListener) mq.addListener(syncToc);
    }

    // Animasi masuk bertahap (anime.js) — dilewati bila pengguna meminta reduced motion.
    const reduce = (() => { try { return window.matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return false; } })();
    if (window.anime && !reduce) {
        const heroTargets = document.querySelectorAll('[data-reveal]');
        try {
            window.anime({
                targets: '[data-reveal]',
                opacity: [0, 1],
                translateY: [14, 0],
                duration: 520,
                delay: window.anime.stagger(70),
                easing: 'easeOutQuad'
            });
            window.setTimeout(() => heroTargets.forEach((node) => { node.style.opacity = ''; node.style.transform = ''; }), 1600);
        } catch (e) {}

        // Kartu terkait / penulis / CTA muncul saat masuk viewport.
        const revealNodes = document.querySelectorAll('.rel-card, .author-card, .cta');
        if (revealNodes.length && 'IntersectionObserver' in window) {
            revealNodes.forEach((node) => { node.style.opacity = '0'; node.style.transform = 'translateY(14px)'; });
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    observer.unobserve(entry.target);
                    try {
                        window.anime({ targets: entry.target, opacity: [0, 1], translateY: [14, 0], duration: 460, easing: 'easeOutQuad' });
                    } catch (e) { entry.target.style.opacity = ''; entry.target.style.transform = ''; }
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
            revealNodes.forEach((node) => observer.observe(node));
        }
    }
})();
</script>
@include('partials.article-loading')
@include('partials.music-player', ['area' => 'public'])
@vite('resources/js/typing-challenge.js')
</body>
</html>
