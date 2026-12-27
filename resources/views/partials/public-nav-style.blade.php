<style>
    /* Header publik bersama: pil kaca seragam untuk beranda, artikel, karya, dan halaman error. */
    .site-header{position:-webkit-sticky;position:sticky;top:0;z-index:100;padding:8px 16px}
    .site-header .nav{width:min(1120px,100%);height:52px;margin:auto;padding:0 .45rem 0 .85rem;display:flex;align-items:center;gap:.75rem;border-radius:999px}
    .site-header .glass{position:relative;background:rgba(255,255,255,.72);border:1px solid rgba(0,119,182,.22);box-shadow:0 24px 60px -40px rgba(0,88,140,.45);
    -webkit-backdrop-filter:blur(10px) saturate(160%);backdrop-filter:blur(10px) saturate(160%)}
    .site-header .brand{display:flex;align-items:center;gap:.7rem;text-decoration:none;color:inherit;flex:none}
    .site-header .brand-fallback{display:flex;align-items:center;gap:.7rem}
    .site-header .brand-logo{display:block;width:50px;height:50px;flex:none;border-radius:50%;object-fit:cover}
    .site-header .brand-text{font-family:"Sora","Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;line-height:1.25}
    .site-header .brand-text strong{display:block;font-size:1rem;letter-spacing:.04em;color:#0077B6}
    .site-header .brand-text small{display:block;font-size:.8125rem;color:#4b5563}
    .site-header .desktop-nav{display:flex;gap:.1rem;margin:0 auto;position:relative}
    .site-header .desktop-nav a{padding:.45rem .6rem;border-radius:999px;font-size:.78rem;font-weight:700;text-decoration:none;color:#4b5563;position:relative;z-index:1;transition:color .25s;white-space:nowrap}
    .site-header .desktop-nav a:hover,.site-header .desktop-nav a.active{color:#0077B6;background:transparent}
    .site-header .nav-pill{position:absolute;top:3px;bottom:3px;left:0;width:0;z-index:0;border-radius:999px;background:rgba(0,168,232,.14);border:1px solid rgba(0,168,232,.32);
    -webkit-backdrop-filter:blur(12px) saturate(160%);backdrop-filter:blur(12px) saturate(160%);
    box-shadow:0 6px 18px -8px rgba(0,119,182,.5),inset 0 1px 0 rgba(255,255,255,.55);opacity:0;pointer-events:none;
    transition:left .38s cubic-bezier(.2,.9,.25,1.15),width .38s cubic-bezier(.2,.9,.25,1.15),opacity .25s}
    .site-header .nav-actions{display:flex;align-items:center;gap:.45rem;margin-left:auto}
    .site-header .icon-button{width:44px;height:44px;border-radius:50%;border:1px solid rgba(0,119,182,.22);background:#fff;display:grid;place-items:center;cursor:pointer;
    box-shadow:0 24px 60px -40px rgba(0,88,140,.45);font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;font-size:1rem;color:#101418}
    .site-header .menu-toggle{display:none}
    .site-header .mobile-menu{display:none}
    .site-header .mobile-menu a{color:#4b5563;text-decoration:none}
    @media(max-width:1024px){
        .site-header .desktop-nav{display:none}
        .site-header .menu-toggle{display:grid}
        .site-header .mobile-menu{width:min(1120px,calc(100% - 2rem));margin:6px auto 0;padding:8px;display:none;flex-direction:column;gap:2px;border-radius:24px;background:#fff;border:1px solid rgba(0,119,182,.22);box-shadow:0 24px 60px -40px rgba(0,88,140,.45)}
        .site-header .mobile-menu.open{display:flex}
        .site-header .mobile-menu a{padding:12px 14px;min-height:44px;display:flex;align-items:center;border-radius:14px;text-decoration:none;font-weight:700;font-size:.95rem;color:#4b5563}
        .site-header .mobile-menu a:hover{color:#0077B6;background:rgba(0,168,232,.12);box-shadow:inset 0 0 0 1px rgba(0,168,232,.28)}
    }
    @media(max-width:640px){
        .site-header{padding:6px}
        .site-header .nav{height:54px}
        .site-header .mobile-menu{width:calc(100% - 14px)}
    }
    @media(prefers-reduced-motion:reduce){
        .site-header .nav-pill,.site-header .desktop-nav a{transition:none}
    }
</style>
