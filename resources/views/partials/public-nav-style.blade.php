<style>
    /* Header publik bersama — "Digital Editorial Smaga" (Tahap 2 preview). */
    .site-header{
        --nav-ink:#0b1b26;--nav-muted:#3f5468;--nav-primary:#0077B6;--nav-primary-strong:#005e93;--nav-accent:#00A8E8;
        --nav-line:rgba(7,59,96,.14);--nav-surface:rgba(255,255,255,.88);
        position:-webkit-sticky;position:sticky;top:0;z-index:100;padding:10px 16px 8px;
    }
    .site-header .nav{
        position:relative;width:min(1120px,100%);min-height:58px;margin:auto;padding:0 8px 0 10px;display:flex;align-items:center;gap:.5rem;
        border-radius:18px;background:var(--nav-surface);border:1px solid var(--nav-line);
        box-shadow:0 14px 34px -22px rgba(0,59,104,.42),inset 0 1px 0 rgba(255,255,255,.75);
        -webkit-backdrop-filter:blur(14px) saturate(150%);backdrop-filter:blur(14px) saturate(150%);
    }
    .site-header .glass{position:relative;background:var(--nav-surface);border:1px solid var(--nav-line)}
    .site-header .brand{display:flex;align-items:center;gap:.65rem;min-height:44px;text-decoration:none;color:inherit;flex:none;border-radius:12px}
    .site-header .brand-fallback{display:flex;align-items:center;gap:.65rem}
    .site-header .brand-logo{display:block;width:42px;height:42px;flex:none;border-radius:50%;object-fit:cover;border:1px solid rgba(0,119,182,.16);background:#fff}
    .site-header .brand-text{font-family:"Sora","Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;line-height:1.2;display:block}
    .site-header .brand-text strong{display:block;font-size:.95rem;font-weight:800;letter-spacing:.05em;color:var(--nav-primary)}
    .site-header .brand-text small{display:block;margin-top:2px;font-size:.6875rem;font-weight:600;letter-spacing:.02em;color:var(--nav-muted)}
    .site-header .desktop-nav{display:flex;align-items:center;gap:.1rem;margin:0 auto;position:relative}
    .site-header .desktop-nav a{
        position:relative;z-index:1;display:inline-flex;align-items:center;min-height:44px;padding:0 .72rem;border-radius:999px;
        font-size:.84rem;font-weight:700;text-decoration:none;color:var(--nav-muted);white-space:nowrap;transition:color .18s ease;
    }
    .site-header .desktop-nav a:hover,.site-header .desktop-nav a:focus-visible,.site-header .desktop-nav a.active{color:#043a5e}
    .site-header .nav-pill{
        position:absolute;top:7px;bottom:7px;left:0;width:0;z-index:0;border-radius:999px;pointer-events:none;opacity:0;
        background:#e6f4fb;border:1px solid rgba(0,119,182,.22);box-shadow:inset 0 1px 0 rgba(255,255,255,.7);
        transition:left .22s cubic-bezier(.2,.8,.2,1),width .22s cubic-bezier(.2,.8,.2,1),opacity .18s ease;
    }
    .site-header .nav-actions{display:flex;align-items:center;gap:.4rem;margin-left:auto}
    .site-header .nav-cta{
        display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-height:44px;padding:0 1rem;border-radius:12px;
        background:var(--nav-primary);color:#fff;font-size:.84rem;font-weight:800;letter-spacing:.01em;text-decoration:none;white-space:nowrap;
        box-shadow:0 10px 22px -14px rgba(0,119,182,.9),inset 0 1px 0 rgba(255,255,255,.18);
        transition:background .18s ease,transform .18s ease;
    }
    .site-header .nav-cta:hover{background:var(--nav-primary-strong);transform:translateY(-1px)}
    .site-header .nav-cta:active{transform:translateY(0)}
    .site-header .nav-cta-arrow{font-size:1rem;line-height:1;transition:transform .18s ease}
    .site-header .nav-cta:hover .nav-cta-arrow{transform:translateX(2px)}
    .site-header .icon-button{
        width:44px;height:44px;flex:none;border-radius:12px;border:1px solid var(--nav-line);background:#fff;color:var(--nav-ink);
        display:grid;place-items:center;cursor:pointer;box-shadow:none;padding:0;font-family:"Plus Jakarta Sans",system-ui,sans-serif;
    }
    .site-header .menu-toggle{display:none}
    .site-header .menu-bars{display:grid;gap:4px;width:18px}
    .site-header .menu-bars i{display:block;height:2px;border-radius:99px;background:currentColor;transition:transform .2s ease,opacity .2s ease}
    .site-header .menu-toggle[aria-expanded="true"] .menu-bars i:nth-child(1){transform:translateY(6px) rotate(45deg)}
    .site-header .menu-toggle[aria-expanded="true"] .menu-bars i:nth-child(2){opacity:0}
    .site-header .menu-toggle[aria-expanded="true"] .menu-bars i:nth-child(3){transform:translateY(-6px) rotate(-45deg)}
    .site-header .mobile-menu{
        display:none;position:absolute;left:50%;top:calc(100% - 4px);transform:translateX(-50%);
        width:min(1120px,calc(100vw - 24px));max-height:calc(100dvh - 88px);overflow:auto;
        padding:10px;border-radius:20px;background:#fff;border:1px solid var(--nav-line);
        box-shadow:0 34px 70px -30px rgba(0,40,70,.5);flex-direction:column;gap:4px;
    }
    .site-header .mobile-menu.open{display:flex;animation:smagaNavDrawer .2s ease-out}
    .site-header .mobile-menu-head{display:flex;align-items:center;justify-content:space-between;padding:4px 6px 6px 12px}
    .site-header .mobile-menu-head span{font-size:.6875rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#52697d}
    .site-header .mobile-close{
        width:44px;height:44px;border-radius:12px;border:1px solid var(--nav-line);background:#f6fafc;color:var(--nav-ink);
        font:700 1.35rem/1 "Plus Jakarta Sans",system-ui,sans-serif;cursor:pointer;
    }
    .site-header .mobile-menu-links{display:flex;flex-direction:column;gap:2px}
    .site-header .mobile-menu a{text-decoration:none}
    .site-header .mobile-menu-links a{
        display:flex;align-items:center;min-height:48px;padding:0 14px;border-radius:12px;
        font-size:.95rem;font-weight:700;color:#173247;transition:background .16s ease,color .16s ease;
    }
    .site-header .mobile-menu-links a:hover,.site-header .mobile-menu-links a:focus-visible{background:#f1f8fc;color:var(--nav-primary-strong)}
    .site-header .mobile-menu-links a.active{background:#e6f4fb;color:#043a5e;box-shadow:inset 3px 0 0 var(--nav-primary)}
    .site-header .mobile-cta{
        display:flex;align-items:center;justify-content:center;gap:.45rem;min-height:48px;margin-top:6px;padding:0 1rem;border-radius:14px;
        background:var(--nav-primary);color:#fff!important;font-size:.92rem;font-weight:800;
        box-shadow:0 12px 24px -14px rgba(0,119,182,.9);
    }
    .site-header .mobile-cta:hover{background:var(--nav-primary-strong)}
    .site-header a:focus-visible,.site-header button:focus-visible{outline:3px solid var(--nav-primary);outline-offset:2px}
    @keyframes smagaNavDrawer{from{opacity:0;transform:translate(-50%,-6px)}to{opacity:1;transform:translate(-50%,0)}}
    @media(max-width:1080px){
        .site-header .desktop-nav{display:none}
        .site-header .menu-toggle{display:grid}
        .site-header .nav-cta{display:none}
    }
    @media(max-width:640px){
        .site-header{padding:8px 12px 6px}
        .site-header .nav{min-height:56px;padding:0 6px 0 8px;border-radius:16px}
        .site-header .brand-logo{width:38px;height:38px}
        .site-header .brand-text strong{font-size:.86rem}
        .site-header .brand-text small{font-size:.625rem;letter-spacing:0}
        .site-header .mobile-menu{width:calc(100vw - 24px);top:calc(100% - 2px)}
    }
    @media(prefers-reduced-motion:reduce){
        .site-header .nav-pill,.site-header .desktop-nav a,.site-header .nav-cta,.site-header .nav-cta-arrow,.site-header .menu-bars i{transition:none}
        .site-header .mobile-menu.open{animation:none}
        .site-header .nav-cta:hover{transform:none}
    }
</style>
