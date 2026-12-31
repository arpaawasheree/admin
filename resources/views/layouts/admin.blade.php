<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Administrator Smaga</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-administrator.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
    // FASE 0: helper API dini di <head> agar skrip halaman di <main> tidak error window.Admin undefined.
    (() => {
        const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const LOGIN_URL = @json(route('login'));
        const STATUS_MSG = { 400: 'Permintaan tidak valid.', 401: 'Sesi habis, silakan login ulang.', 403: 'Akun ini tidak punya izin.', 404: 'Data tidak ditemukan.', 419: 'Sesi habis, silakan login ulang.', 422: 'Periksa lagi isian formulir.', 429: 'Terlalu sering, tunggu sebentar lalu coba lagi.' };
        async function api(url, opt = {}) {
            const timeoutMs = opt.timeout ?? 15000;
            const ctrl = new AbortController();
            const timer = setTimeout(() => ctrl.abort(), timeoutMs);
            let res;
            try {
                res = await fetch(url, {
                    credentials: 'same-origin',
                    signal: ctrl.signal,
                    ...opt,
                    headers: Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': getCsrf() }, opt.headers || {}),
                });
            } catch (e) {
                clearTimeout(timer);
                if (e && e.name === 'AbortError') throw new Error('Waktu habis (15 detik). Pastikan php artisan serve berjalan lalu tekan Coba lagi.');
                throw new Error('Server tidak terjangkau. Pastikan php artisan serve berjalan.');
            }
            clearTimeout(timer);
            if (res.status === 401 || res.status === 419) { try { location.href = LOGIN_URL; } catch (e) {} throw new Error('auth'); }
            const ct = res.headers.get('content-type') || '';
            if (!ct.includes('application/json')) {
                if (res.redirected && res.url.includes('/login')) { try { location.href = LOGIN_URL; } catch (e) {} throw new Error('auth'); }
                throw new Error('Respons server bukan JSON (HTTP ' + res.status + '). Cek tab Network > Response.');
            }
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.ok === false) {
                let msg = (data && data.message) || STATUS_MSG[res.status] || ('Server error (HTTP ' + res.status + ').');
                if (res.status === 422 && data.errors) {
                    const first = Object.values(data.errors)[0];
                    msg = (Array.isArray(first) ? first[0] : first) || STATUS_MSG[422];
                }
                const err = new Error(msg);
                err.status = res.status;
                err.fields = (res.status === 422 && data.errors) ? data.errors : null;
                throw err;
            }
            return data;
        }
        const get = (url, opt) => api(url, opt);
        const send = (url, method, body, opt) => api(url, { ...(opt || {}), method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) });
        const sendForm = (url, method, formData, opt) => api(url, { ...(opt || {}), method, body: formData });
        const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        // Basis URL storage dari server (butuh php artisan storage:link agar /storage bisa diakses).
        const STORAGE_BASE = @json(url('storage'));
        const storageUrl = (p) => STORAGE_BASE + '/' + String(p ?? '').replace(/^\//, '');
        // Format Indonesia: "2 Okt 2026, 16.52". Terima ISO server maupun "YYYY-MM-DD HH:MM:SS".
        const fmtTanggal = (v) => {
            if (!v) return '-';
            const d = new Date(String(v).replace(' ', 'T'));
            if (isNaN(d)) return String(v);
            try { return d.toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }); }
            catch (e) { return String(v); }
        };
        const fmtTgl = (v) => {
            if (!v) return '-';
            const d = new Date(String(v).slice(0, 10) + 'T00:00:00');
            if (isNaN(d)) return String(v).slice(0, 10);
            try { return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); }
            catch (e) { return String(v).slice(0, 10); }
        };
        window.__toastQ = window.__toastQ || [];
        const showToastFallback = (m) => { window.__toastQ.push(String(m)); try { console.warn('[toast]', m); } catch (e) {} };
        // Antrean pendaftaran aksi: skrip halaman di <main> berjalan SEBELUM skrip UI bawah,
        // jadi action() di bawah hanya mengantre ke __adminActionQ; skrip bawah memutarnya.
        const ready = (fn) => {
            if (document.readyState !== 'loading' && window.__adminUiReady) fn();
            else document.addEventListener('admin:ready', fn, { once: true });
        };
        // PERBAIKAN: skrip halaman di <main> berjalan SEBELUM skrip UI di bawah. Maka:
        //  - action() hanya MENGANTRE (didaftarkan sungguhan saat skrip bawah siap),
        //  - fungsi UI berupa pembungkus yang memanggil implementasi asli saat DIPAKAI.
        const impl = (window.__adminImpl = window.__adminImpl || {});
        const actionQ = (window.__adminActionQ = window.__adminActionQ || []);
        window.Admin = Object.assign(window.Admin || {}, {
            api, get, send, sendForm, esc, storageUrl, fmtTanggal, fmtTgl, ready,
            showToast: (m) => (impl.showToast ? impl.showToast(m) : showToastFallback(m)),
            refreshBadges: (...a) => (impl.refreshBadges ? impl.refreshBadges(...a) : undefined),
            openModal: (...a) => (impl.openModal ? impl.openModal(...a) : false),
            closeModal: (...a) => (impl.closeModal ? impl.closeModal(...a) : undefined),
            confirm: (...a) => (impl.confirm ? impl.confirm(...a) : Promise.resolve(false)),
            action: (name, fn) => { actionQ.push([name, fn]); },
        });
        window.api = api;
    })();
    </script>
    <style>
        [hidden]{display:none !important}
        :root{--sky:#00A8E8;--ocean:#0077B6;--cyan:#00B8D4;--mint:#00A99D;--lime:#4fae00;
        --ink:#101418;--muted:#4b5563;--bg:#EAF6FB;--surface:rgba(255,255,255,.78);--surface-solid:#fff;
        --line:rgba(0,119,182,.14);--line-strong:rgba(0,119,182,.22);--shadow:0 18px 44px -24px rgba(0,88,140,.35);
        --sidebar:#06283D;--sidebar-ink:#D8F1FA;--radius:18px;--sb:rgba(0,119,182,.24);--sb-hover:rgba(0,119,182,.44);
        --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
        [data-theme="dark"]{--ink:#EAF6FB;--muted:#9CC3D5;--bg:#04141F;--surface:rgba(10,38,55,.72);--surface-solid:#0A2637;
        --line:rgba(125,211,252,.16);--line-strong:rgba(125,211,252,.28);--shadow:0 18px 44px -20px rgba(0,0,0,.6);--sidebar:#02101A;--sidebar-ink:#BFE6F5;--sb:rgba(125,211,252,.28);--sb-hover:rgba(125,211,252,.5)}
        *{box-sizing:border-box}
        /* Scrollbar minimalis: tipis, membulat, menyatu dengan permukaan di sekitarnya. */
        *{scrollbar-width:thin;scrollbar-color:var(--sb) transparent}
        ::-webkit-scrollbar{width:9px;height:9px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:var(--sb);border:2px solid transparent;background-clip:content-box;border-radius:999px}
        ::-webkit-scrollbar-thumb:hover{background:var(--sb-hover);background-clip:content-box}
        ::-webkit-scrollbar-corner{background:transparent}
        .side{scrollbar-color:rgba(216,241,250,.3) transparent}
        .side::-webkit-scrollbar-thumb{background:rgba(216,241,250,.3);background-clip:content-box}
        .side::-webkit-scrollbar-thumb:hover{background:rgba(216,241,250,.5);background-clip:content-box}
        body{margin:0;background:var(--bg);color:var(--ink);font-family:var(--font);font-size:13px;line-height:1.55;-webkit-font-smoothing:antialiased}
        a{color:inherit}
        :focus-visible{outline:3px solid var(--cyan);outline-offset:2px}
        .ic{width:20px;height:20px;flex:none;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ic-sm{width:16px;height:16px}
        .shell{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}
        body.side-collapsed .shell{grid-template-columns:78px minmax(0,1fr)}
        .side{background:linear-gradient(180deg,var(--sidebar),#033950);color:var(--sidebar-ink);padding:20px 14px;position:sticky;top:0;height:100vh;overflow:auto}
        [data-theme="dark"] .side{background:linear-gradient(180deg,#02101A,#04202F)}
        .side .logo{display:flex;align-items:center;gap:10px;font-weight:800;letter-spacing:.06em;padding:6px 10px 18px;color:#fff;text-decoration:none;white-space:nowrap}
        .side .logo img{width:52px;height:52px;flex:none;border-radius:50%;object-fit:cover}
        .side .logo .mark{width:38px;height:38px;flex:none;border-radius:50%;display:grid;place-items:center;color:#fff;background:linear-gradient(150deg,#55dcff,#0077B6 55%,#38B000);font-size:.8rem}
        body.side-collapsed .side .logo img{width:44px;height:44px}
        body.side-collapsed .side .logo span,body.side-collapsed .nav-sec,body.side-collapsed .side nav a .lbl,body.side-collapsed .side nav a .bdg,body.side-collapsed .user-meta{display:none}
        body.side-collapsed .side nav a{justify-content:center;padding:10px}
        body.side-collapsed .user-card{justify-content:center}
        .nav-sec{font-size:.68rem;font-weight:800;letter-spacing:.12em;opacity:.6;padding:14px 12px 6px;text-transform:uppercase;white-space:nowrap}
        .side nav{display:grid;gap:2px}
        .side nav a{display:flex;align-items:center;gap:10px;padding:8px 12px;min-height:40px;border-radius:12px;color:var(--sidebar-ink);text-decoration:none;font-weight:600;font-size:.85rem;transition:background .18s}
        .side nav a:hover{background:rgba(255,255,255,.1)}
        .side nav a.active{background:rgba(0,229,255,.16);box-shadow:inset 0 0 0 1px rgba(0,229,255,.35);color:#fff}
        .side nav a .bdg{margin-left:auto;min-width:22px;text-align:center;font-size:.7rem;font-weight:800;background:#E5484D;color:#fff;border-radius:999px;padding:1px 6px}
        .side{display:flex;flex-direction:column}
        .user-card{margin-top:auto;display:flex;align-items:center;gap:10px;padding:12px 10px 4px;border-top:1px solid rgba(255,255,255,.12)}
        .user-card .avatar{width:40px;height:40px;flex:none;border-radius:50%;display:grid;place-items:center;font-weight:800;color:#fff;background:linear-gradient(150deg,#55dcff,#0077B6)}
        .user-card .user-meta{min-width:0}
        .user-card strong{display:block;color:#fff;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .user-card small{opacity:.7;font-size:.72rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block}
        .main{min-width:0;display:flex;flex-direction:column}
        .topbar{position:sticky;top:0;z-index:50;display:flex;align-items:center;gap:10px;padding:10px 18px;background:var(--surface);border-bottom:1px solid var(--line);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
        .crumbs{display:grid;line-height:1.25;min-width:0}
        .crumbs small{font-size:.7rem;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);white-space:nowrap}
        .crumbs strong{font-size:1.15rem;letter-spacing:-.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .search{position:relative;flex:1;max-width:420px;margin-left:auto;display:flex;align-items:center}
        .search input{width:100%;min-height:40px;border-radius:999px;border:1px solid var(--line);background:var(--surface-solid);color:var(--ink);padding:0 76px 0 16px;font:inherit}
        .search .kbd{position:absolute;right:10px;display:flex;gap:4px;pointer-events:none}
        .search .kbd kbd{font-family:var(--font);font-size:.66rem;font-weight:800;color:var(--muted);border:1px solid var(--line-strong);border-radius:6px;padding:2px 6px;background:var(--surface)}
        .search ul{position:absolute;top:calc(100% + 6px);left:0;right:0;z-index:60;list-style:none;margin:0;padding:6px;border-radius:14px;background:var(--surface-solid);border:1px solid var(--line);box-shadow:var(--shadow);max-height:320px;overflow:auto}
        .search ul:empty{display:none}
        .search li a{display:block;padding:10px 12px;border-radius:10px;text-decoration:none;font-size:.88rem}
        .search li a:hover{background:rgba(0,168,232,.1)}
        .search li small{color:var(--muted)}
        .icon-btn{position:relative;width:40px;height:40px;flex:none;border-radius:50%;border:1px solid var(--line);background:var(--surface-solid);color:var(--ink);cursor:pointer;display:grid;place-items:center;transition:transform .18s,box-shadow .18s}
        .icon-btn:hover{transform:translateY(-1px);box-shadow:var(--shadow)}
        .icon-btn .bdg{position:absolute;top:2px;right:2px;min-width:20px;text-align:center;font-size:.65rem;font-weight:800;background:#E5484D;color:#fff;border-radius:999px;padding:1px 5px}
        .drop{position:absolute;top:calc(100% + 8px);right:0;z-index:60;width:min(360px,90vw);border-radius:16px;background:var(--surface-solid);border:1px solid var(--line);box-shadow:var(--shadow);padding:8px}
        .drop:empty{display:none}
        .drop a{display:block;padding:10px 12px;border-radius:10px;text-decoration:none;font-size:.86rem}
        .drop a:hover{background:rgba(0,168,232,.1)}
        .drop small{color:var(--muted)}
        .chip{display:flex;align-items:center;gap:8px;padding:4px 12px 4px 4px;border-radius:999px;border:1px solid var(--line);background:var(--surface-solid);max-width:220px}
        .chip .avatar{width:34px;height:34px;flex:none;border-radius:50%;display:grid;place-items:center;font-weight:800;font-size:.85rem;color:#fff;background:linear-gradient(150deg,#55dcff,#0077B6)}
        .chip .who{min-width:0;line-height:1.2}
        .chip .who strong{display:block;font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .chip .who small{font-size:.68rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block}
        .content{padding:20px 18px 48px;width:min(1400px,100%);margin:0 auto}
        .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
        .card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:16px;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
        .card h3{margin:0 0 4px;font-size:.74rem;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
        .card .big{margin:0;font-size:1.75rem;letter-spacing:-.03em}
        .banner{position:relative;overflow:hidden;display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:18px;border-radius:22px;margin-bottom:16px;color:#fff;background:linear-gradient(120deg,#06283D,#0077B6 60%,#00A99D);box-shadow:var(--shadow)}
        .banner::after{content:"";position:absolute;top:0;bottom:0;left:-70%;width:38%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.35),transparent);transform:skewX(-20deg);pointer-events:none}
        .banner h2{margin:0;font-size:1.3rem;letter-spacing:-.02em}
        .banner p{margin:4px 0 0;opacity:.9;font-size:.88rem}
        .banner .lvl{font-size:.7rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.4);border-radius:999px;padding:4px 12px;display:inline-block;transform:translateY(-4px)}
        .banner .date{margin-left:auto;font-size:.82rem;opacity:.9}
        .stat-card{display:flex;gap:12px;align-items:flex-start}
        .stat-card .pic{width:44px;height:44px;flex:none;border-radius:14px;display:grid;place-items:center;color:#fff;background:linear-gradient(150deg,#18a9ee,#0077B6)}
        .stat-card .pic.tosca{background:linear-gradient(150deg,#2dd4bf,#00A99D)}
        .stat-card .pic.lime{background:linear-gradient(150deg,#a3e635,#4fae00)}
        .stat-card .pic.amber{background:linear-gradient(150deg,#fbbf24,#b45309)}
        .stat-card small{color:var(--muted);font-size:.76rem}
        .panel{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);padding:16px;margin-bottom:16px;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px)}
        .panel h2{margin:0 0 12px;font-size:1.05rem}
        table.tbl{width:100%;border-collapse:collapse;font-size:.82rem}
        .tbl th,.tbl td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line);vertical-align:top}
        .tbl th{font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
        .tbl tbody tr{transition:background .18s}
        .tbl tr:hover td{background:rgba(0,168,232,.05)}
        .toolbar{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;align-items:center}
        .toolbar input,.toolbar select,.modal input,.modal select,.modal textarea{border:1px solid var(--line);border-radius:12px;background:var(--surface-solid);color:var(--ink);padding:0 12px;min-height:40px;font:inherit;font-size:.86rem}
        .toolbar input[type="checkbox"]{min-height:auto;width:18px;height:18px;min-width:18px;padding:0;accent-color:var(--ocean)}
        .checkline{display:inline-flex;align-items:center;gap:8px;font-size:.88rem;font-weight:600;min-height:44px}
        .cal-btn{min-width:44px;font-size:1.05rem;font-weight:800}
        .toolbar input{min-width:200px}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;padding:0 16px;border-radius:999px;border:1px solid transparent;font-weight:800;font-size:.82rem;cursor:pointer;text-decoration:none;font-family:var(--font);transition:transform .18s,box-shadow .18s}
        .btn:hover{transform:translateY(-1px)}
        .btn-primary{color:#fff;background:linear-gradient(180deg,#18a9ee,#0077B6)}
        .btn-glass{color:var(--ink);background:var(--surface-solid);border-color:var(--line)}
        .btn-danger{color:#fff;background:#C9372C}
        .btn-sm{min-height:36px;padding:0 14px;font-size:.78rem}
        .btn[disabled]{opacity:.6;cursor:wait}
        .tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:800;background:rgba(0,168,232,.12);color:var(--ocean)}
        [data-theme="dark"] .tag{color:#7ceaff}
        .tag.warn{background:rgba(180,83,9,.14);color:#b45309}[data-theme="dark"] .tag.warn{color:#fcd34d}
        .tag.ok{background:rgba(79,174,0,.18);color:#1F5F00}[data-theme="dark"] .tag.ok{color:#bef264}
        .modal-back{position:fixed;inset:0;z-index:100;display:grid;place-items:center;background:rgba(2,20,32,.6);padding:16px}
        /* Latar tidak boleh ikut ter-scroll saat modal terbuka. */
        html.modal-open,body.modal-open{overflow:hidden}
        .modal-back[hidden]{display:none}
        .modal{width:min(640px,100%);max-height:88vh;overflow:auto;background:var(--surface-solid);border:1px solid var(--line);border-radius:22px;padding:22px}
        .modal h2{margin:0 0 12px}
        .modal label{display:block;margin:12px 0 6px;font-size:.8rem;font-weight:800}
        .modal input,.modal select,.modal textarea{width:100%}
        .modal input[type="checkbox"]{width:18px;height:18px;min-height:auto}
        .modal textarea{min-height:120px;resize:vertical;padding:12px}
        .modal .row{display:flex;gap:10px;justify-content:flex-end;margin-top:18px}
        .form-err{margin:6px 0 0;font-size:.8rem;color:#b42318;font-weight:600}[data-theme="dark"] .form-err{color:#fca5a5}
        .toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,20px);z-index:200;background:#06283D;color:#fff;padding:.8rem 1.2rem;border-radius:999px;font-size:.85rem;opacity:0;pointer-events:none;transition:.18s}
        .toast.show{opacity:1;transform:translate(-50%,0)}
        .muted{color:var(--muted)}.grid2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        .skel{border-radius:10px;background:linear-gradient(90deg,var(--line) 25%,var(--surface-solid) 50%,var(--line) 75%);background-size:200% 100%;animation:skel 1.2s infinite;min-height:14px}
        @keyframes skel{to{background-position:-200% 0}}
        .empty{text-align:center;padding:32px 16px;color:var(--muted)}
        .empty .big{font-size:2rem}
        .pager{display:flex;gap:8px;margin-top:12px}
        .feed p{margin:0 0 12px;padding-bottom:12px;border-bottom:1px dashed var(--line)}
        .feed p:last-child{border-bottom:0;margin:0;padding:0}
        .shortcut-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
        .shortcut-grid a{display:flex;align-items:center;gap:8px;padding:12px;border-radius:14px;border:1px solid var(--line);background:var(--surface-solid);text-decoration:none;font-weight:700;font-size:.84rem;transition:transform .18s,box-shadow .18s}
        .shortcut-grid a:hover{transform:translateY(-1px);box-shadow:var(--shadow)}
        .burger{display:none}
        #sideToggle{display:grid}
        @media(max-width:1100px){.chip .who{display:none}.chip{padding:4px}}
        @media(max-width:900px){
        .shell{grid-template-columns:1fr}
        body.side-collapsed .shell{grid-template-columns:1fr}
        body.side-collapsed .side .logo span,body.side-collapsed .nav-sec,body.side-collapsed .side nav a .lbl,body.side-collapsed .user-meta{display:block}
        body.side-collapsed .side nav a .bdg{display:block}
        .side{position:fixed;inset:0 auto 0 0;width:min(280px,84vw);z-index:120;transform:translateX(-105%);transition:transform .18s}
        body.nav-open .side{transform:none}
        .burger{display:grid}
        #sideToggle{display:none}
        .grid2{grid-template-columns:1fr}
        .crumbs strong{font-size:1rem}
        .chip{display:none}
        /* Di layar sempit badge Ctrl+K memakan ruang; sembunyikan lebih awal. */
        .search .kbd{display:none}
        .search input{padding-right:10px;padding-left:10px}
        }
        @media(max-width:600px){
        .content{padding:16px 12px 48px}
        .toolbar input{min-width:0;width:100%}
        .search{max-width:none}
        .banner{padding:18px}
        }
        @media(prefers-reduced-motion:reduce){*{animation:none !important;transition-duration:.01ms !important}html{scroll-behavior:auto}}
    </style>
    @stack('styles')
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
        <symbol id="i-doc" viewBox="0 0 24 24"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 12h5M10 16h5"/></symbol>
        <symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></symbol>
        <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.5c2.8.4 5 2.6 5 5.5"/></symbol>
        <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="M9.5 12l2 2 3.5-4"/></symbol>
        <symbol id="i-img" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M4 18l5-5 3 3 3-3 5 5"/></symbol>
        <symbol id="i-layout" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/></symbol>
        <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9L17 7M7 17l-2.1 2.1"/></symbol>
        <symbol id="i-inbox" viewBox="0 0 24 24"><path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h6l1.5 2h3L15 13h6"/></symbol>
        <symbol id="i-list" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></symbol>
        <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 9a6 6 0 0112 0c0 5 2 6 2 6H4s2-1 2-6"/><path d="M10 20a2 2 0 004 0"/></symbol>
        <symbol id="i-theme" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></symbol>
        <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
        <symbol id="i-collapse" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M13 10l-2 2 2 2"/></symbol>
        <symbol id="i-out" viewBox="0 0 24 24"><path d="M14 4H6v16h8"/><path d="M10 12h11M18 8l3 4-3 4"/></symbol>
        <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6"/><path d="M16 16l5 5"/></symbol>
        <symbol id="i-star" viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.8-4.5 4.2 1.1 6-5.4-3-5.4 3 1.1-6L3.2 9.4l6.1-.8z"/></symbol>
        <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></symbol>
        <symbol id="i-badge" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="11" r="2.2"/><path d="M5.5 17c.6-2 2-3 3.5-3s2.9 1 3.5 3"/><path d="M14.5 9h5M14.5 13h5"/></symbol>
        <symbol id="i-archive" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9"/><path d="M10 13h4"/></symbol>
        <symbol id="i-music" viewBox="0 0 24 24"><path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/></symbol>
    </defs>
</svg>
<div class="shell">
    <aside class="side" aria-label="Navigasi admin">
        <a class="logo" href="{{ route('dashboard.index') }}"><img src="{{ asset('images/logo-administrator-transparan.png') }}" alt="" onerror="this.style.display='none'"><span>ADMINISTRATOR</span></a>
        <div class="nav-sec">Kelola</div>
        <nav>
            @if(auth()->user()?->hasPermission('dashboard.view'))<a href="{{ route('dashboard.index') }}" data-nav="dashboard"><svg class="ic"><use href="#i-grid"/></svg><span class="lbl">Dashboard</span></a>@endif
            @if(auth()->user()?->hasPermission('dashboard.view'))<a href="{{ route('dashboard.miscellaneous.index') }}" data-nav="miscellaneous"><svg class="ic"><use href="#i-grid"/></svg><span class="lbl">Miscellaneous</span></a>@endif
            @if(auth()->user()?->hasPermission('music.view'))<a href="{{ route('dashboard.music.index') }}" data-nav="music"><svg class="ic"><use href="#i-music"/></svg><span class="lbl">Musik</span></a>@endif
            @if(auth()->user()?->hasPermission('members.view'))<a href="{{ route('dashboard.members.index') }}" data-nav="members"><svg class="ic"><use href="#i-badge"/></svg><span class="lbl">Anggota</span></a>@endif
            @if(auth()->user()?->hasPermission('users.view'))<a href="{{ route('dashboard.users.index') }}" data-nav="users"><svg class="ic"><use href="#i-users"/></svg><span class="lbl">Akun &amp; Level</span></a>@endif
            @if(auth()->user()?->hasPermission('roles.view'))<a href="{{ route('dashboard.roles.index') }}" data-nav="roles"><svg class="ic"><use href="#i-shield"/></svg><span class="lbl">Hak Akses</span></a>@endif
        </nav>
        <div class="nav-sec">Konten</div>
        <nav>
            @if(auth()->user()?->hasPermission('works.view'))<a href="{{ route('dashboard.works.index') }}" data-nav="works"><svg class="ic"><use href="#i-star"/></svg><span class="lbl">Karya</span></a>@endif
            @if(auth()->user()?->hasPermission('articles.view'))<a href="{{ route('dashboard.articles.index') }}" data-nav="articles"><svg class="ic"><use href="#i-doc"/></svg><span class="lbl">Artikel</span></a>@endif
            @if(auth()->user()?->hasPermission('gallery.view'))<a href="{{ route('dashboard.media.index') }}" data-nav="media"><svg class="ic"><use href="#i-img"/></svg><span class="lbl">Media</span></a>@endif
            @if(auth()->user()?->hasPermission('gallery.view'))<a href="{{ route('dashboard.media-compressor') }}" data-nav="media-compressor"><svg class="ic"><use href="#i-img"/></svg><span class="lbl">Kompres Media</span></a>@endif
            @if(auth()->user()?->hasPermission('vision.manage'))<a href="{{ route('dashboard.vision.index') }}" data-nav="vision"><svg class="ic"><use href="#i-layout"/></svg><span class="lbl">Visi &amp; Misi</span></a>@endif
            @if(auth()->user()?->hasPermission('faq.manage'))<a href="{{ route('dashboard.faqs.index') }}" data-nav="faqs"><svg class="ic"><use href="#i-doc"/></svg><span class="lbl">FAQ &amp; Info</span></a>@endif
            @if(auth()->user()?->hasPermission('settings.manage') || auth()->user()?->hasPermission('recruitment.view'))<a href="{{ route('dashboard.settings.page') }}" data-nav="settings"><svg class="ic"><use href="#i-gear"/></svg><span class="lbl">Pengaturan</span> <span class="bdg" id="navBadgePengaturan" hidden></span></a>@endif
            @if(auth()->user()?->hasPermission('settings.manage'))<a href="{{ route('dashboard.website-text.index') }}" data-nav="website-text"><svg class="ic"><use href="#i-doc"/></svg><span class="lbl">Isi Teks Website</span></a>@endif
            @if(auth()->user()?->hasPermission('backup.manage'))<a href="{{ route('dashboard.backup.index') }}" data-nav="backup"><svg class="ic"><use href="#i-archive"/></svg><span class="lbl">Backup</span></a>@endif
        </nav>
        <div class="nav-sec">Masuk</div>
        <nav>
            @if(auth()->user()?->hasPermission('inbox.view'))<a href="{{ route('dashboard.inbox') }}" data-nav="inbox"><svg class="ic"><use href="#i-inbox"/></svg><span class="lbl">Aspirasi</span> <span class="bdg" id="navBadgeAspirasi" hidden></span></a>@endif
            @if(auth()->user()?->hasPermission('logs.view'))<a href="{{ route('dashboard.logs.page') }}" data-nav="logs"><svg class="ic"><use href="#i-list"/></svg><span class="lbl">Log</span></a>@endif
        </nav>
        <div class="user-card">
            <span class="avatar">{{ mb_substr(auth()->user()->username ?? auth()->user()->name ?? '?', 0, 1) }}</span>
            <span class="user-meta"><strong>{{ auth()->user()->username ?? auth()->user()->name ?? '' }}</strong><small>{{ auth()->user()->role->name ?? session('access_level', '') }}</small></span>
        </div>
    </aside>
    <div class="main">
        <header class="topbar">
            <button class="icon-btn burger" id="navBurger" aria-label="Buka menu" aria-expanded="false"><svg class="ic"><use href="#i-menu"/></svg></button>
            <button class="icon-btn" id="sideToggle" aria-label="Ciutkan sidebar" title="Ciutkan sidebar"><svg class="ic"><use href="#i-collapse"/></svg></button>
            <nav class="crumbs" aria-label="Breadcrumb"><small>Administrator / @yield('title', 'Dashboard')</small><strong>@yield('title', 'Dashboard')</strong></nav>
            <div class="search">
                <input id="globalSearch" type="search" placeholder="Cari anggota, karya..." aria-label="Pencarian global" autocomplete="off">
                <span class="kbd" aria-hidden="true"><kbd>Ctrl</kbd><kbd>K</kbd></span>
                <ul id="searchResults" hidden></ul>
            </div>
            <div style="position:relative">
                <button class="icon-btn" id="bellBtn" aria-label="Notifikasi" aria-expanded="false" aria-controls="bellDrop"><svg class="ic"><use href="#i-bell"/></svg><span class="bdg" id="bellBadge" hidden></span></button>
                <div class="drop" id="bellDrop" hidden></div>
            </div>
            <button class="icon-btn" id="themeBtn" aria-label="Ganti tema"><svg class="ic"><use href="#i-theme"/></svg></button>
            <span class="chip" title="{{ auth()->user()->username ?? '' }}"><span class="avatar">{{ mb_substr(auth()->user()->username ?? '?', 0, 1) }}</span><span class="who"><strong>{{ auth()->user()->username ?? '' }}</strong><small>{{ auth()->user()->role->name ?? '' }}</small></span></span>
            <form method="post" action="{{ route('logout') }}" style="margin:0">@csrf<button class="icon-btn" aria-label="Keluar" title="Keluar"><svg class="ic"><use href="#i-out"/></svg></button></form>
        </header>
        <main class="content">@yield('content')</main>
    </div>
</div>

<div class="modal-back" id="modalBack" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <h2 id="modalTitle"></h2>
        <div id="modalBody"></div>
    </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<script>
(() => {
    const base = window.Admin || {};
    const api = base.api || window.api;
    const get = base.get || ((url, opt) => api(url, opt));
    const send = base.send || ((url, method, body, opt) => api(url, { ...(opt || {}), method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) }));
    const sendForm = base.sendForm || ((url, method, formData, opt) => api(url, { ...(opt || {}), method, body: formData }));
    const esc = base.esc || ((s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'));

    const toastEl = document.getElementById('toast');
    const showToast = (m) => { if (!toastEl) return; toastEl.textContent = String(m); toastEl.classList.add('show'); clearTimeout(showToast.t); showToast.t = setTimeout(() => toastEl.classList.remove('show'), 3200); };
    try { (window.__toastQ || []).forEach((m) => showToast(m)); } catch (e) {}
    window.__toastQ = [];

    // Helper pasang listener yang tak pernah meledak bila elemen tak ada.
    const on = (id, ev, fn) => {
        const el = document.getElementById(id);
        if (!el) { console.error('[admin] elemen hilang: #' + id); return null; }
        el.addEventListener(ev, fn);
        return el;
    };

    const root = document.documentElement;
    try { const t = localStorage.getItem('smaga-admin-theme'); if (t) root.dataset.theme = t; } catch (e) {}
    on('themeBtn', 'click', () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('smaga-admin-theme', root.dataset.theme); } catch (e) {}
    });

    // Sidebar: laci geser di HP + dapat diciutkan di desktop.
    const burger = document.getElementById('navBurger');
    if (burger) burger.addEventListener('click', () => {
        const open = document.body.classList.toggle('nav-open');
        burger.setAttribute('aria-expanded', String(open));
    });
    else console.error('[admin] elemen hilang: #navBurger');
    try { if (localStorage.getItem('smaga-side') === 'collapsed') document.body.classList.add('side-collapsed'); } catch (e) {}
    on('sideToggle', 'click', () => {
        const c = document.body.classList.toggle('side-collapsed');
        try { localStorage.setItem('smaga-side', c ? 'collapsed' : 'open'); } catch (e) {}
    });
    document.querySelectorAll('.side nav a').forEach(a => a.addEventListener('click', () => document.body.classList.remove('nav-open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('nav-open'); });
    // Drawer mobile juga ditutup saat pengguna mengklik konten di luar sidebar.
    document.addEventListener('click', (e) => {
        if (!document.body.classList.contains('nav-open')) return;
        if (e.target.closest('.side') || e.target.closest('.burger')) return;
        document.body.classList.remove('nav-open');
    });

    const path = location.pathname.replace(/\/$/, '') || '/';
    document.querySelectorAll('.side nav a[data-nav]').forEach(a => {
        try {
            const p = new URL(a.href).pathname.replace(/\/$/, '') || '/';
            if (p === path || (p !== '/dashboard' && path.startsWith(p + '/'))) a.classList.add('active');
        } catch (e) {}
    });

    const back = document.getElementById('modalBack');
    const mTitle = document.getElementById('modalTitle');
    const mBody = document.getElementById('modalBody');
    let lastFocus = null;
    function openModal(title, html) {
        if (!back || !mTitle || !mBody) { console.error('[admin] simpul modal hilang'); return false; }
        lastFocus = document.activeElement;
        mTitle.textContent = title; mBody.innerHTML = html;
        back.hidden = false;
        document.documentElement.classList.add('modal-open');
        document.body.classList.add('modal-open');
        const f = mBody.querySelector('input,select,textarea,button');
        if (f) f.focus();
        return true;
    }
    function closeModal() {
        if (!back || !mBody) return;
        back.hidden = true; mBody.innerHTML = '';
        document.documentElement.classList.remove('modal-open');
        document.body.classList.remove('modal-open');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    // Daftarkan AWAL agar modal/toast tak pernah mati total bila wiring di bawah gagal.
    // PENTING: halaman WAJIB memakai window.Admin.X saat dipanggil, JANGAN mendestruktur
    // openModal/closeModal/showToast/confirm di awal script (referensi basi = tombol mati).
    function confirmDlg(opts) {
        const o = opts || {};
        return new Promise((resolve) => {
            openModal(o.title || 'Hapus?', `<p>${esc(o.message || 'Data yang dihapus tidak bisa dikembalikan.')}</p>
                <div class="row"><button class="btn btn-glass" id="cfNo" type="button">Batal</button><button class="btn btn-danger" id="cfYes" type="button">${esc(o.ok || 'Hapus')}</button></div>`);
            document.getElementById('cfNo').onclick = () => { closeModal(); resolve(false); };
            document.getElementById('cfYes').onclick = () => { closeModal(); resolve(true); };
        });
    }
    // Label field dari lang/id/validation.php.attributes agar pesan validasi
    // tidak menampilkan key mentah seperti "name:" atau "files.0:".
    const fieldLabels = @json(__('validation.attributes'));
    function fieldLabel(key) {
        const raw = String(key || '');
        const plain = raw.replace(/\.\d+/g, '.*');
        const labels = (fieldLabels && typeof fieldLabels === 'object') ? fieldLabels : {};
        return labels[raw] || labels[plain] || raw.replace(/[._]/g, ' ');
    }
    function showFormErrors(boxId, fields, fallbackMsg) {
        const box = document.getElementById(boxId);
        const list = fields ? Object.entries(fields).map(([k, v]) => {
            const label = fieldLabel(k);
            const msg = String(Array.isArray(v) ? v[0] : v || '');
            // Pesan bawaan sudah menyebut nama field ("Judul wajib diisi."),
            // jadi prefix label hanya dipakai bila pesan belum memuatnya.
            const prefix = msg.toLowerCase().startsWith(label.toLowerCase()) ? '' : `<strong>${esc(label)}</strong>: `;
            const text = prefix ? msg : msg.charAt(0).toUpperCase() + msg.slice(1);
            return `<li>${prefix}${esc(text)}</li>`;
        }).join('') : '';
        if (box) box.innerHTML = `<div class="form-err" role="alert"><ul style="margin:0;padding-left:18px">${list || `<li>${esc(fallbackMsg || 'Gagal menyimpan.')}</li>`}</ul></div>`;
    }
    window.Admin = Object.assign(base, { api, get, send, sendForm, esc, storageUrl: base.storageUrl, fmtTanggal: base.fmtTanggal, fmtTgl: base.fmtTgl, openModal, closeModal, showToast, refreshBadges, confirm: confirmDlg, showFormErrors });

    // Delegasi klik SATU KALI: semua tombol aksi memakai data-action + data-id.
    // Memberi status loading/disabled otomatis, toast error, dan anti-gagal-diam.
    const __actions = {};
    function registerAction(name, fn) { __actions[name] = fn; }
    window.Admin.action = registerAction;
    // PERBAIKAN: daftarkan aksi yang diantre halaman + implementasi UI asli untuk pembungkus di <head>.
    (window.__adminActionQ || []).splice(0).forEach(([n, f]) => registerAction(n, f));
    Object.assign((window.__adminImpl = window.__adminImpl || {}), { openModal, closeModal, showToast, refreshBadges, confirm: confirmDlg });
    document.addEventListener('click', async (e) => {
        const t = e.target.closest('[data-action]');
        if (!t || t.disabled) return;
        const fn = __actions[t.dataset.action];
        if (!fn) return;
        e.preventDefault();
        const orig = t.innerHTML;
        t.disabled = true;
        t.setAttribute('aria-disabled', 'true');
        t.innerHTML = '<span aria-hidden="true">…</span> Memproses';
        try {
            await fn(t.dataset.id, t, e);
        } catch (err) {
            if (String(err && err.message) !== 'auth') showToast('Gagal: ' + ((err && err.message) || err));
        } finally {
            if (t.isConnected) { t.disabled = false; t.removeAttribute('aria-disabled'); t.innerHTML = orig; }
        }
    });
    registerAction('retry', async () => location.reload());
    if (back) back.addEventListener('click', e => { if (e.target === back) closeModal(); });
    else console.error('[admin] elemen hilang: #modalBack');
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !back.hidden) closeModal();
        if (e.key === 'Tab' && !back.hidden) {
            const items = [...back.querySelectorAll('button,input,select,textarea,a[href]')].filter(el => !el.disabled);
            if (!items.length) return;
            const first = items[0], last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    const bellBtn = document.getElementById('bellBtn');
    const bellDrop = document.getElementById('bellDrop');
    function setBellOpen(open) {
        if (!bellDrop || !bellBtn) return;
        bellDrop.hidden = !open;
        bellBtn.setAttribute('aria-expanded', String(open));
    }
    const canBadgeInbox = @json(auth()->user()?->hasPermission('inbox.view') ?? false);
    const canBadgeRecruitment = @json(auth()->user()?->hasPermission('recruitment.view') ?? false);
    async function refreshBadges() {
        try {
            // Jangan memanggil endpoint badge yang tidak diizinkan agar tidak memicu 403 di konsol.
            const [a, r] = await Promise.all([
                canBadgeInbox ? get('{{ route('dashboard.inbox.aspirasi') }}?filter=unread&per_page=1').catch(() => null) : null,
                canBadgeRecruitment ? get('{{ route('dashboard.recruitment.unread') }}').catch(() => null) : null,
            ]);
            const na = a && a.data ? (a.data.total ?? 0) : 0;
            const nr = r && r.data ? (r.data.total ?? 0) : 0;
            const set = (id, n) => { const el = document.getElementById(id); if (!el) return; el.hidden = !(n > 0); el.textContent = n > 99 ? '99+' : String(n); };
            set('navBadgeAspirasi', na); set('navBadgePengaturan', nr);
            const bell = document.getElementById('bellBadge');
            const total = (Number(na) || 0) + (Number(nr) || 0);
            if (bell) { bell.hidden = !(total > 0); bell.textContent = total > 99 ? '99+' : String(total); }
            let html = '';
            if (na > 0) html += `<a href="{{ route('dashboard.inbox') }}">${na} aspirasi belum dibaca</a>`;
            if (nr > 0) html += `<a href="{{ route('dashboard.settings.page') }}">${nr} pendaftar baru</a>`;
            bellDrop.innerHTML = html || '<a href="{{ route('dashboard.index') }}">Tidak ada notifikasi baru.</a>';
        } catch (e) {}
    }
    on('bellBtn', 'click', (e) => {
        e.stopPropagation();
        const drop = document.getElementById('bellDrop');
        if (!drop) return;
        const willOpen = drop.hidden;
        if (willOpen) refreshBadges();
        setBellOpen(willOpen);
    });
    document.addEventListener('click', e => { if (!e.target.closest('#bellDrop') && !e.target.closest('#bellBtn')) setBellOpen(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { setBellOpen(false); const s = document.getElementById('searchResults'); if (s) s.hidden = true; } });

    // Pencarian cepat Ctrl+K: palette halaman + data.
    const gInput = document.getElementById('globalSearch');
    const gList = document.getElementById('searchResults');
    if (!gInput || !gList) console.error('[admin] elemen pencarian hilang');
    function pageLinks() {
        return [...document.querySelectorAll('.side nav a')].map(a => ({ judul: a.textContent.trim(), url: a.href, tipe: 'Menu' }));
    }
    let gTimer = null;
    function runSearch() {
        if (!gInput || !gList) return;
        clearTimeout(gTimer);
        gTimer = setTimeout(async () => {
            const q = gInput.value.trim();
            const ql = q.toLowerCase();
            const pages = pageLinks();
            const item = r => `<li><a href="${esc(r.url)}"><strong>${esc(r.judul)}</strong><br><small>${esc(r.tipe)}</small></a></li>`;
            if (q.length < 2) {
                gList.innerHTML = pages.map(item).join('');
                gList.hidden = pages.length === 0;
                return;
            }
            // Menu yang cocok tetap ditampilkan bersama hasil data,
            // supaya kata seperti "karya" tidak berakhir "Tidak ketemu".
            const menuMatches = pages.filter(r => r.judul.toLowerCase().includes(ql));
            try {
                const data = await get('{{ route('dashboard.search') }}?q=' + encodeURIComponent(q));
                const rows = [...menuMatches, ...(data.data || [])];
                gList.innerHTML = rows.map(item).join('') || '<li><a>Tidak ketemu.</a></li>';
                gList.hidden = false;
            } catch (e) { gList.innerHTML = ''; gList.hidden = true; }
        }, 200);
    }
    if (gInput) {
        gInput.addEventListener('input', runSearch);
        gInput.addEventListener('focus', () => { if (!gInput.value.trim()) runSearch(); });
    }
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if (gInput) gInput.focus(); }
    });
    document.addEventListener('click', e => { if (gList && !e.target.closest('.search')) { gList.hidden = true; } });

    setTimeout(() => {
        let fixed = false;
        document.querySelectorAll('tbody td, #list, #queueList, #recentList').forEach(el => {
            if (el.textContent.trim() === 'Memuat...') {
                el.innerHTML = 'Gagal memuat. <button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>';
                fixed = true;
            }
        });
        const sc = document.getElementById('statCards');
        if (sc && !sc.children.length) {
            sc.innerHTML = '<div class="card"><h3>Gagal memuat</h3><p class="muted">Statistik tidak bisa diambil. <button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button></p></div>';
            fixed = true;
        }
        if (fixed) showToast('Sebagian data gagal dimuat. Tekan Coba lagi.');
    }, 15000);

    refreshBadges();
    window.Admin = Object.assign(base, { api, get, send, sendForm, esc, storageUrl: base.storageUrl, openModal, closeModal, showToast, refreshBadges, confirm: confirmDlg, showFormErrors, action: registerAction });
    window.__adminUiReady = true;
    document.dispatchEvent(new Event('admin:ready'));
    console.info('[admin] ui ready');
})();
</script>
@stack('scripts')
@auth
    @if(auth()->user()->hasPermission('music.view'))
        @include('partials.music-player', ['area' => 'dashboard'])
    @endif
@endauth
</body>
</html>