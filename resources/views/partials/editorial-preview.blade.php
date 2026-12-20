<style>
    /* ==========================================================================
       Tahap 2 preview — arah "Digital Editorial Smaga".
       Cakupan: token, navbar (partial terpisah), hero beranda, halaman Karya,
       komponen tombol/card/chip/form/toast. Halaman lain memakai token yang sama
       tanpa dirombak.
       ========================================================================== */
    :root{
        --ed-primary:#0077B6;--ed-primary-strong:#005e93;--ed-accent:#00A8E8;--ed-cyan:#00B8D4;
        --ed-ink:#0b1b26;--ed-muted:#3f5468;--ed-paper:#f7fafc;--ed-card:#ffffff;
        --ed-line:rgba(7,59,96,.13);--ed-line-strong:rgba(7,59,96,.22);
        --ed-ok:#0f7b5f;--ed-err:#b42318;--ed-warn:#8a5a00;--ed-disabled:#64748b;
        --ed-radius-sm:12px;--ed-radius-md:18px;--ed-radius-lg:26px;
        --ed-shadow:0 22px 50px -34px rgba(0,59,104,.42);
        --ed-font-body:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
        --ed-font-display:"Fraunces",Georgia,"Times New Roman",serif;
        --ed-font-label:"Sora","Plus Jakarta Sans",system-ui,sans-serif;

        /* Selaraskan token lama agar komponen bersama memakai palet yang sama. */
        --ocean:#0077B6;--sky:#00A8E8;--cyan:#00A8E8;--ink:#0b1b26;--muted:#3f5468;
        --surface:rgba(255,255,255,.86);--surface-strong:#ffffff;
        --line:rgba(7,59,96,.12);--line-strong:rgba(7,59,96,.18);
        --shadow:0 18px 44px -30px rgba(0,59,104,.38);
        --font:var(--ed-font-body);
    }
    body{
        background-color:#f7fafc;
        background-image:linear-gradient(rgba(0,119,182,.045) 1px,transparent 1px),linear-gradient(90deg,rgba(0,119,182,.045) 1px,transparent 1px);
        background-size:40px 40px;color:var(--ed-ink);
    }
    :focus-visible{outline:3px solid var(--ed-primary);outline-offset:3px}
    ::selection{background:rgba(0,168,232,.22);color:var(--ed-ink)}

    /* ---------- Komponen: tombol ---------- */
    .btn{
        position:relative;display:inline-flex;align-items:center;justify-content:center;gap:.5rem;min-height:46px;padding:0 1.3rem;
        border-radius:999px;border:1.5px solid transparent;font-family:var(--ed-font-body);font-size:.9rem;font-weight:800;letter-spacing:.005em;
        line-height:1.2;text-decoration:none;cursor:pointer;overflow:visible;
        transition:background-color .18s ease,color .18s ease,border-color .18s ease,transform .18s ease,box-shadow .18s ease;
    }
    .btn::after{display:none}
    .btn:hover{transform:translateY(-1px)}
    .btn:active{transform:translateY(0) scale(.99)}
    .btn-primary{background:var(--ed-primary);color:#fff;box-shadow:0 12px 24px -16px rgba(0,119,182,.9),inset 0 1px 0 rgba(255,255,255,.16)}
    .btn-primary:hover{background:var(--ed-primary-strong)}
    .btn-glass,.btn-outline{background:#fff;color:var(--ed-ink);border-color:var(--ed-line-strong);box-shadow:0 10px 24px -22px rgba(0,59,104,.45)}
    .btn-glass:hover,.btn-outline:hover{border-color:var(--ed-primary);color:var(--ed-primary-strong);background:#f7fbfd}
    .btn-closed{background:#e8eef3;color:#3f5468;border-color:#d3dee7;box-shadow:none}
    .btn-closed:hover{transform:none;background:#e8eef3}
    .btn-small{min-height:44px;padding:0 1.05rem;font-size:.84rem}
    .btn[disabled],.btn[aria-disabled="true"]{opacity:.55;cursor:not-allowed;transform:none!important;box-shadow:none}
    .btn:focus-visible{outline:3px solid var(--ed-primary);outline-offset:2px}
    .icon-button{
        width:44px;height:44px;border-radius:12px;border:1px solid var(--ed-line);background:#fff;color:var(--ed-ink);
        box-shadow:0 10px 24px -22px rgba(0,59,104,.45);transition:background-color .18s ease,border-color .18s ease;
    }
    .icon-button:hover{background:#f1f8fc;border-color:rgba(0,119,182,.38)}
    .back-top{border-radius:14px;border:1px solid var(--ed-line);background:#fff;box-shadow:var(--ed-shadow);color:var(--ed-ink)}

    /* ---------- Komponen: card & chip ---------- */
    .glass{border-radius:var(--ed-radius-md);border:1px solid var(--ed-line);background:rgba(255,255,255,.86);box-shadow:var(--ed-shadow);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
    .filter-bar{width:max-content;max-width:100%;padding:5px;border-radius:14px;background:#fff;border:1px solid var(--ed-line);box-shadow:0 10px 24px -22px rgba(0,59,104,.45)}
    .filter-bar::before{display:none}
    .filter-btn{min-height:44px;padding:0 14px;border:0;border-radius:10px;font-family:var(--ed-font-body);font-size:.8125rem;font-weight:700;color:#33495c;transition:background-color .16s ease,color .16s ease}
    .filter-btn:hover{background:#f1f8fc;color:var(--ed-primary-strong)}
    .filter-btn.active{background:var(--ed-primary);color:#fff;box-shadow:0 8px 18px -12px rgba(0,119,182,.85)}
    .filter-btn.active::after{display:none}
    .stack-chips{gap:6px;margin-top:10px}
    .stack-chips span{padding:5px 10px;border-radius:999px;background:#f1f8fc;border:1px solid var(--ed-line);font-family:var(--ed-font-label);font-size:.6875rem;font-weight:600;letter-spacing:.03em;color:#2b4a61}

    /* ---------- Komponen: form & status ---------- */
    input,select,textarea{font-family:var(--ed-font-body)}
    .aspiration textarea{min-height:170px;border:1.5px solid var(--ed-line-strong);border-radius:14px;background:#fff;padding:14px 16px;font-size:.95rem;line-height:1.65;color:var(--ed-ink);transition:border-color .18s ease,box-shadow .18s ease}
    .aspiration textarea::placeholder{color:#5b6f82;opacity:1}
    .aspiration textarea:focus{outline:none;border-color:var(--ed-accent);box-shadow:0 0 0 3px rgba(0,168,232,.2)}
    .batch-select select{min-height:44px;border-radius:12px;border:1px solid var(--ed-line-strong);background:#fff;padding:0 14px;color:var(--ed-ink)}
    .form-status{margin:10px 0;min-height:1.4em;font-size:.875rem;font-weight:700;color:var(--ed-muted)}
    .form-status[data-state="success"],.form-status.is-success{color:var(--ed-ok)}
    .form-status[data-state="error"],.form-status.is-error{color:var(--ed-err)}
    .form-status[data-state="warning"],.form-status.is-warning{color:var(--ed-warn)}

    /* ---------- Komponen: toast ---------- */
    .toast{
        position:fixed;left:50%;bottom:24px;z-index:120;transform:translate(-50%,18px);max-width:min(440px,calc(100vw - 32px));
        padding:.85rem 1.15rem;border-radius:12px;background:#0b1b26;color:#fff;border:1px solid rgba(255,255,255,.14);
        box-shadow:0 20px 44px -18px rgba(4,20,32,.65);font-size:.875rem;font-weight:600;line-height:1.45;text-align:center;
        opacity:0;pointer-events:none;transition:opacity .18s ease,transform .18s ease;
    }
    .toast.show{transform:translate(-50%,0);opacity:1}

    /* ---------- Hero beranda ---------- */
    .hero{padding:clamp(28px,5vw,64px) 0 clamp(36px,6vw,72px);min-height:0;align-items:center;position:relative;isolation:isolate}
    .hero::before{
        content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;
        background:radial-gradient(58% 66% at 88% 10%,rgba(0,168,232,.16),transparent 64%),linear-gradient(180deg,rgba(255,255,255,.72),rgba(247,250,252,0) 72%);
    }
    .hero-grid{gap:clamp(28px,4.5vw,64px);align-items:center}
    .hero-copy{max-width:660px}
    .hero .eyebrow{
        display:inline-flex;align-items:center;gap:.6rem;padding:.42rem .85rem .42rem .65rem;border-radius:999px;
        background:#fff;border:1px solid var(--ed-line);box-shadow:0 8px 20px -16px rgba(0,59,104,.45);
        font-family:var(--ed-font-label);font-size:.7rem;font-weight:700;letter-spacing:.11em;color:#06466f;line-height:1.35;
    }
    .hero .eyebrow-dot{flex:none;width:8px;height:8px;border-radius:50%;background:var(--ed-accent);box-shadow:0 0 0 4px rgba(0,168,232,.16)}
    .hero h1{
        margin:22px 0 0;font-family:var(--ed-font-display);font-weight:600;font-size:clamp(2.4rem,1.35rem + 3.9vw,4.55rem);
        line-height:.99;letter-spacing:-.022em;color:var(--ed-ink);text-wrap:balance;
    }
    .hero h1 span{color:var(--ed-primary)}
    .hero-sub{margin:22px 0 0;max-width:560px;font-size:clamp(1rem,.95rem + .25vw,1.1rem);line-height:1.7;color:var(--ed-muted)}
    .hero-actions{margin-top:30px;gap:.7rem}
    .hero-actions .btn{min-height:48px;padding:0 1.35rem;font-size:.92rem}
    .hero-media{width:100%;max-width:470px;justify-self:end}
    .hero-frame{position:relative;background:#fff;padding:10px 10px 0;border-radius:24px;border:1px solid var(--ed-line);box-shadow:0 34px 70px -38px rgba(0,59,104,.55)}
    .hero-frame::before{content:"";position:absolute;inset:auto -16px -14px 22px;height:58%;border-radius:24px;background:linear-gradient(120deg,rgba(0,168,232,.18),rgba(0,119,182,.04));z-index:-1}
    .hero-slides{position:relative;aspect-ratio:3/2;border-radius:16px;overflow:hidden;background:linear-gradient(145deg,#083b5c,#005e93);touch-action:pan-y}
    .hero-slide{transition:opacity .35s ease}
    .hero-slide::after{height:46%;background:linear-gradient(180deg,transparent,rgba(4,24,38,.82))}
    .hero-slide img{width:100%;height:100%;object-fit:cover}
    .hero-ph{background:radial-gradient(80% 80% at 20% 15%,rgba(0,168,232,.4),transparent 60%)}
    .hero-ph b{font-family:var(--ed-font-display);font-weight:600;font-size:1.4rem;letter-spacing:-.01em}
    .hero-cap{left:14px;bottom:14px;right:74px}
    .hero-badge{
        display:inline-block;max-width:100%;padding:.42rem .8rem;border-radius:999px;background:rgba(6,26,40,.72);
        border:1px solid rgba(255,255,255,.3);font-family:var(--ed-font-body);font-size:.78rem;font-weight:700;letter-spacing:.01em;
        -webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);
    }
    .hero-nav{width:44px;height:44px;background:rgba(6,26,40,.58);border:1px solid rgba(255,255,255,.35);font-size:20px;transition:background-color .18s ease}
    .hero-nav:hover{background:rgba(6,26,40,.82)}
    .hero-prev{left:12px}.hero-next{right:12px}
    .hero-dots{right:8px;bottom:8px;gap:0;align-items:center}
    .hero-dots button{
        width:26px;height:26px;border:8px solid transparent;border-radius:999px;padding:0;cursor:pointer;
        background-color:rgba(255,255,255,.62);background-clip:content-box;transition:width .18s ease,background-color .18s ease;
    }
    .hero-dots button:hover{background-color:#fff}
    .hero-dots button.active{width:34px;background-color:#fff}
    .hero-dots button.hero-pause{
        width:36px;height:36px;margin-left:4px;border:1px solid rgba(255,255,255,.45);border-radius:50%;
        background:rgba(6,26,40,.58);color:#fff;background-clip:border-box;font:800 .8rem var(--ed-font-body);
    }
    .hero-frame-foot{
        display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 8px 12px;
        font-family:var(--ed-font-label);font-size:.625rem;font-weight:600;letter-spacing:.13em;text-transform:uppercase;color:#4e6478;
    }
    .hero-frame-foot span:last-child{color:var(--ed-primary)}

    /* ---------- Halaman Karya ---------- */
    .portfolio-hero{padding:26px 0 18px}
    .portfolio-hero-shell{
        position:relative;overflow:hidden;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:28px;align-items:end;
        padding:clamp(28px,4vw,46px) clamp(22px,4vw,48px);border-radius:28px;background:#fff;border:1px solid var(--ed-line);box-shadow:var(--ed-shadow);
    }
    .portfolio-hero-shell::before{content:"";position:absolute;left:0;right:0;top:0;height:5px;background:linear-gradient(90deg,var(--ed-primary),var(--ed-accent) 55%,#7ee8fa);z-index:2}
    .portfolio-hero-shell::after{content:"";position:absolute;width:380px;height:380px;right:-130px;top:-190px;border-radius:50%;background:radial-gradient(circle,rgba(0,168,232,.18),transparent 68%);pointer-events:none}
    .portfolio-gridlines{opacity:.6;background-image:linear-gradient(rgba(0,119,182,.06) 1px,transparent 1px),linear-gradient(90deg,rgba(0,119,182,.06) 1px,transparent 1px);background-size:32px 32px}
    .portfolio-hero-copy h1{
        margin:.5rem 0 0;font-family:var(--ed-font-display);font-weight:600;font-size:clamp(2.5rem,1.4rem + 4.4vw,4.7rem);
        line-height:.98;letter-spacing:-.022em;color:var(--ed-ink);text-wrap:balance;
    }
    .portfolio-hero-copy h1 em{font-style:italic;color:var(--ed-primary)}
    .portfolio-hero-copy p{margin:16px 0 0;max-width:640px;font-size:.98rem;line-height:1.7;color:var(--ed-muted)}
    .portfolio-hero-data{gap:10px}
    .portfolio-hero-data div{min-width:94px;padding:14px 16px;border-radius:16px;background:#f7fbfd;border:1px solid var(--ed-line);box-shadow:none}
    .portfolio-hero-data strong{display:block;font-family:var(--ed-font-display);font-size:1.7rem;font-weight:600;line-height:1;color:var(--ed-ink)}
    .portfolio-hero-data span{display:block;margin-top:6px;font-family:var(--ed-font-label);font-size:.625rem;font-weight:700;letter-spacing:.14em;color:#4e6478}

    .portfolio-section{padding-top:8px}
    .portfolio-toolbar{display:flex;justify-content:space-between;align-items:end;gap:24px;margin-bottom:14px}
    .portfolio-toolbar .tiny-label{font-family:var(--ed-font-label);font-size:.7rem;font-weight:700;letter-spacing:.14em;color:#4e6478}
    .portfolio-toolbar h2{margin:8px 0 0;font-family:var(--ed-font-display);font-weight:600;font-size:clamp(1.8rem,1.2rem + 1.7vw,2.35rem);line-height:1.05;letter-spacing:-.02em;color:var(--ed-ink);text-wrap:balance}
    .portfolio-toolbar h2 em{font-style:italic;color:var(--ed-primary)}
    .portfolio-controls{display:flex;flex-direction:column;align-items:stretch;gap:8px;width:min(100%,720px);position:static}
    .portfolio-search-wrap{
        display:flex;align-items:center;gap:10px;flex:none;width:100%;height:50px;min-width:0;padding:0 14px;border-radius:14px;
        background:#fff;border:1px solid var(--ed-line);box-shadow:0 10px 24px -22px rgba(0,59,104,.45);
        -webkit-backdrop-filter:none;backdrop-filter:none;transition:border-color .18s ease,box-shadow .18s ease;
    }
    .portfolio-search-wrap:focus-within{border-color:var(--ed-accent);box-shadow:0 0 0 3px rgba(0,168,232,.18)}
    .portfolio-search-wrap svg{width:18px;height:18px;flex:none;stroke:var(--ed-primary);stroke-width:2;fill:none}
    .portfolio-search-wrap input{width:100%;min-height:44px;border:0;background:transparent;font:600 .9rem/1.2 var(--ed-font-body);color:var(--ed-ink);padding:0;outline:none}
    .portfolio-search-wrap input::placeholder{color:#5b6f82;opacity:1}
    .portfolio-filter{
        display:flex;flex-wrap:nowrap;align-self:flex-end;gap:4px;max-width:100%;padding:4px;border-radius:14px;overflow-x:auto;
        background:#fff;border:1px solid var(--ed-line);box-shadow:0 10px 24px -22px rgba(0,59,104,.45);
        -webkit-backdrop-filter:none;backdrop-filter:none;scrollbar-width:none;
    }
    .portfolio-filter::-webkit-scrollbar{display:none}
    .portfolio-filter-btn{
        flex:none;display:inline-flex;align-items:center;gap:7px;min-height:44px;padding:0 13px;border:0;border-radius:10px;
        background:transparent;color:#33495c;font-family:var(--ed-font-body);font-size:.8125rem;font-weight:700;white-space:nowrap;cursor:pointer;
        transition:background-color .16s ease,color .16s ease;
    }
    .portfolio-filter-btn span{padding:2px 6px;border-radius:999px;background:rgba(7,59,96,.07);font-family:var(--ed-font-label);font-size:.6875rem;font-weight:600;opacity:1;color:inherit}
    .portfolio-filter-btn:hover{background:#f1f8fc;color:var(--ed-primary-strong)}
    .portfolio-filter-btn.active{background:var(--ed-primary);color:#fff;box-shadow:0 8px 18px -12px rgba(0,119,182,.85)}
    .portfolio-filter-btn.active::after{display:none}
    .portfolio-filter-btn.active span{background:rgba(255,255,255,.22)}
    .portfolio-results{margin:4px 0 16px;font-family:var(--ed-font-label);font-size:.72rem;font-weight:600;letter-spacing:.1em;color:#4e6478}

    /* Karya unggulan */
    .portfolio-featured{
        border-radius:24px;overflow:hidden;min-height:0;margin-bottom:22px;background:#fff;border:1px solid var(--ed-line);
        box-shadow:0 28px 60px -42px rgba(0,59,104,.48);transition:box-shadow .2s ease;
    }
    .portfolio-featured:hover{box-shadow:0 34px 70px -42px rgba(0,59,104,.58)}
    .portfolio-featured:focus-visible{outline:3px solid var(--ed-primary);outline-offset:3px}
    .featured-visual{min-height:0;aspect-ratio:16/9}
    .featured-copy{padding:clamp(24px,3vw,40px);background:#fff;justify-content:center}
    .featured-index{font-family:var(--ed-font-label);font-size:.7rem;font-weight:600;letter-spacing:.14em;color:#4e6478}
    .featured-copy h3{margin:12px 0 0;font-family:var(--ed-font-display);font-weight:600;font-size:clamp(1.9rem,1.3rem + 2vw,3rem);line-height:1.03;letter-spacing:-.02em;color:var(--ed-ink);text-wrap:balance}
    .featured-copy p{margin:12px 0 0;max-width:420px;font-size:.95rem;line-height:1.7;color:var(--ed-muted)}
    .featured-tags{gap:6px;margin-top:18px}
    .featured-tags span{padding:6px 10px;border-radius:999px;background:#f1f8fc;border:1px solid var(--ed-line);font-family:var(--ed-font-label);font-size:.7rem;font-weight:600;letter-spacing:.04em;color:#2b4a61}
    .featured-cta{display:inline-flex;align-items:center;gap:8px;margin-top:22px;font-size:.86rem;font-weight:800;color:var(--ed-primary)}
    .featured-cta i{font-style:normal;transition:transform .18s ease}
    .portfolio-featured:hover .featured-cta i{transform:translateX(3px)}
    .featured-label{left:18px;bottom:16px;right:72px;flex-wrap:wrap}
    .featured-label span{padding:5px 10px;border-radius:999px;background:rgba(6,26,40,.72);border:1px solid rgba(255,255,255,.28);font-family:var(--ed-font-label);font-size:.7rem;font-weight:600;letter-spacing:.06em;-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px)}
    .featured-label small{font-family:var(--ed-font-label);font-size:.625rem;font-weight:600;letter-spacing:.1em;opacity:.92}

    /* Kartu karya & artikel */
    .portfolio-supporting{gap:22px}
    .portfolio-project{
        border-radius:20px;overflow:hidden;background:#fff;border:1px solid var(--ed-line);box-shadow:0 18px 44px -36px rgba(0,59,104,.45);
        transition:transform .2s ease,box-shadow .2s ease;
    }
    .portfolio-project:hover{transform:translateY(-3px);box-shadow:0 26px 54px -36px rgba(0,59,104,.55)}
    .project-visual{aspect-ratio:16/10;background:#e9f4fa}
    .project-visual.portrait{aspect-ratio:3/4}
    .article-project-visual{aspect-ratio:16/10}
    .project-copy,.portfolio-article .project-copy{padding:18px 18px 20px}
    .work-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-family:var(--ed-font-label);font-size:.6875rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#4e6478}
    .work-meta span:first-child{color:var(--ed-primary)}
    .work-meta i{font-style:normal;opacity:.5}
    .project-copy h3,.portfolio-article .article-copy h3{margin:8px 0 0;font-size:1.06rem;font-weight:800;line-height:1.35;letter-spacing:-.01em;color:var(--ed-ink)}
    .project-copy p,.portfolio-article .article-copy p{margin:6px 0 0;font-size:.9rem;line-height:1.65;color:var(--ed-muted);min-height:0}
    .work-initial{font-family:var(--ed-font-display);font-weight:600;font-size:4rem;color:rgba(255,255,255,.94)}
    .div-badge{left:12px;bottom:12px;padding:5px 10px;border-radius:999px;font-family:var(--ed-font-label);font-size:.6875rem;font-weight:700;letter-spacing:.05em;color:#fff;-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px)}
    .div-badge-jurnalistik{background:#0077B6}
    .div-badge-desain{background:#04786F}
    .div-badge-programming{background:#2E7D00}
    .div-badge-artikel{background:#0068A3}
    .article-meta{display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-family:var(--ed-font-label);font-size:.6875rem;font-weight:600;letter-spacing:.06em;color:#4e6478}
    .article-meta i{font-style:normal;opacity:.5}
    .article-read-more{display:inline-flex;align-items:center;gap:6px;margin-top:12px;font-size:.84rem;font-weight:800;color:var(--ed-primary);text-decoration:none}
    .article-read-more:hover{color:var(--ed-primary-strong);text-decoration:underline;text-underline-offset:3px}
    .article-date-chip{left:12px;top:12px;padding:5px 10px;background:rgba(6,26,40,.78);border:1px solid rgba(255,255,255,.28);font-family:var(--ed-font-body);font-size:.7rem;font-weight:700;letter-spacing:.02em;-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px)}
    .soon-note{font-size:.8125rem;font-weight:600;color:#4e6478}

    /* Empty state & catatan */
    .portfolio-empty{padding:40px 24px;border-radius:22px;background:#fff;border:1px dashed var(--ed-line-strong);box-shadow:none;margin-top:18px}
    .empty-orb{width:52px;height:52px;margin:0 auto 14px;background:#e9f5fb;color:var(--ed-primary);box-shadow:none}
    .empty-orb svg{display:block;width:22px;height:22px}
    .portfolio-empty h3{margin:0;font-family:var(--ed-font-display);font-weight:600;font-size:1.3rem;letter-spacing:-.01em;color:var(--ed-ink)}
    .portfolio-empty p{margin:6px auto 0;max-width:420px;font-size:.9rem;line-height:1.6;color:var(--ed-muted)}
    .portfolio-empty-reset{min-height:44px;margin-top:16px;padding:0 18px;border-radius:12px;border:1px solid var(--ed-primary);background:var(--ed-primary);color:#fff;font:800 .84rem var(--ed-font-body);cursor:pointer;transition:background-color .18s ease}
    .portfolio-empty-reset:hover{background:var(--ed-primary-strong)}
    .portfolio-note{margin-top:20px;padding:14px 16px;border-radius:16px;background:#fff;border:1px solid var(--ed-line);box-shadow:0 12px 28px -26px rgba(0,59,104,.4)}
    .portfolio-note p{font-size:.85rem;line-height:1.6;color:var(--ed-muted)}
    .note-orb{background:#e9f5fb;color:var(--ed-primary)}

    /* ---------- Responsif preview ---------- */
    @media(max-width:900px){
        .hero-grid{grid-template-columns:1fr;text-align:left;gap:28px}
        .hero-copy{max-width:680px;margin-inline:0;order:1}
        .hero-sub{margin-inline:0}
        .hero-actions{justify-content:flex-start}
        .hero-media{max-width:600px;margin:0;justify-self:start;order:2}
    }
    @media(max-width:1024px){
        .portfolio-hero-shell{grid-template-columns:1fr;align-items:start;gap:20px}
        .portfolio-hero-data{justify-self:start}
        .portfolio-featured{grid-template-columns:1fr}
        .featured-visual{aspect-ratio:16/9;min-height:0}
        .portfolio-supporting{grid-template-columns:repeat(2,minmax(0,1fr))}
        .portfolio-toolbar{flex-direction:column;align-items:stretch;gap:16px}
        .portfolio-controls{width:100%}
        .portfolio-filter{align-self:flex-start}
    }
    @media(max-width:640px){
        .hero{padding:22px 0 32px}
        .hero .eyebrow{font-size:.625rem;letter-spacing:.08em;padding:.4rem .7rem .4rem .55rem}
        .hero h1{font-size:clamp(2.05rem,.95rem + 6.2vw,2.7rem);margin-top:18px}
        .hero-sub{margin-top:16px;font-size:.96rem;line-height:1.65}
        .hero-actions{margin-top:22px;gap:.6rem}
        .hero-actions .btn{width:100%;min-height:48px}
        .hero-media{max-width:100%}
        .hero-frame{padding:8px 8px 0;border-radius:20px}
        .hero-slides{aspect-ratio:16/10;border-radius:13px}
        .hero-frame-foot{padding:10px 6px 11px;font-size:.6rem;letter-spacing:.08em}
        .hero-dots button{width:30px;height:30px}
        .hero-dots button.active{width:40px}
        .hero-dots button.hero-pause{width:40px;height:40px}

        .portfolio-hero{padding:12px 0 8px}
        .portfolio-hero-shell{padding:26px 20px 20px;border-radius:22px;gap:18px}
        .portfolio-hero-copy h1{font-size:clamp(2.3rem,1.35rem + 5.6vw,2.9rem)}
        .portfolio-hero-copy p{font-size:.92rem;margin-top:12px}
        .portfolio-hero-data{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));width:100%;gap:8px}
        .portfolio-hero-data div{min-width:0;padding:12px 10px}
        .portfolio-hero-data strong{font-size:1.5rem}
        .portfolio-section{padding-top:16px}
        .portfolio-toolbar{gap:14px}
        .portfolio-toolbar h2{font-size:1.8rem}
        .portfolio-controls{gap:8px}
        .portfolio-filter{flex-wrap:nowrap;align-self:stretch;width:100%;justify-content:flex-start;overflow-x:auto;border-radius:14px;scroll-snap-type:x proximity}
        .portfolio-filter-btn{flex:0 0 auto;scroll-snap-align:start}
        .portfolio-results{justify-content:flex-start;margin:10px 0 14px}
        .portfolio-featured{border-radius:20px;margin-bottom:16px}
        .portfolio-featured.featured-ttk{min-height:0}
        .featured-visual{aspect-ratio:16/10}
        .featured-copy,.portfolio-featured.featured-ttk .featured-copy{padding:20px 18px 22px;justify-content:flex-start}
        .featured-copy h3,.portfolio-featured.featured-ttk .featured-copy h3{margin:0;font-family:var(--ed-font-display);font-weight:600;font-size:1.7rem;line-height:1.05;letter-spacing:-.02em}
        .featured-index{display:block}
        .featured-tags{display:flex;margin-top:14px}
        .featured-cta{margin-top:16px;min-height:44px}
        .portfolio-supporting{grid-template-columns:minmax(0,1fr);gap:16px}
        .project-copy,.portfolio-article .project-copy{padding:16px 16px 18px}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy{padding:14px 16px 16px;justify-content:flex-start}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy h3{font-size:1.06rem}
        .portfolio-supporting .portfolio-project:not(.portfolio-article) .project-copy p{margin-top:6px}
        .portfolio-empty{padding:30px 18px}
    }
    @media(prefers-reduced-motion:reduce){
        .btn,.icon-button,.portfolio-project,.portfolio-featured,.portfolio-featured .featured-cta i,.toast,.hero-slide,.hero-nav,.filter-btn,
        .portfolio-filter-btn,.article-read-more,.portfolio-empty-reset,.portfolio-search-wrap,.aspiration textarea{transition:none}
        .btn:hover,.portfolio-project:hover{transform:none}
    }
</style>
