<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="{{ asset('images/logo-administrator.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/logo-administrator.png') }}">
<title>@yield('title') — Administrator Smaga</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<style>
:root{--sky:#00A8E8;--ocean:#0077B6;--cyan:#00B8D4;--ink:#101418;--muted:#4b5563;--surface:rgba(255,255,255,.72);--line:rgba(0,119,182,.14);--line-strong:rgba(0,119,182,.22);--shadow:0 18px 44px -24px rgba(0,0,0,.22);--font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif}
*{box-sizing:border-box}
/* Scrollbar minimalis: tipis, membulat, menyatu dengan latar. */
*{scrollbar-width:thin;scrollbar-color:rgba(0,119,182,.24) transparent}
::-webkit-scrollbar{width:9px;height:9px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:rgba(0,119,182,.24);border:2px solid transparent;background-clip:content-box;border-radius:999px}
::-webkit-scrollbar-thumb:hover{background:rgba(0,119,182,.44);background-clip:content-box}
::-webkit-scrollbar-corner{background:transparent}
body{margin:0;min-height:100dvh;display:flex;flex-direction:column;background-color:#fff;background-image:linear-gradient(rgba(0,0,0,.06) 1px,transparent 1px),linear-gradient(90deg,rgba(0,0,0,.06) 1px,transparent 1px);background-size:32px 32px;color:var(--ink);font-family:var(--font);font-size:.9rem;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:inherit}
:focus-visible{outline:3px solid var(--cyan);outline-offset:3px}
.glass{background:var(--surface);border:1px solid var(--line-strong);box-shadow:var(--shadow);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px)}
.stage{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px 40px}
.card{position:relative;z-index:1;width:min(640px,100%);padding:clamp(24px,4vw,42px);border-radius:34px;text-align:center;animation:in .5s ease both}
@keyframes in{from{opacity:0;transform:translateY(12px)}}
h1{margin:.6rem 0 0;font-size:clamp(1.9rem,4.8vw,3rem);line-height:1.06;letter-spacing:-.05em}
h1 em{font-style:normal;color:var(--ocean)}
p{margin:.9rem auto 0;max-width:46ch;color:var(--muted)}
.actions{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:22px}
.btn{position:relative;display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 1.15rem;border-radius:999px;border:1px solid transparent;font:800 .88rem var(--font);text-decoration:none;cursor:pointer;overflow:hidden;transition:transform .22s,box-shadow .25s}
.btn::after{content:"";position:absolute;top:0;bottom:0;left:-70%;width:38%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.8),transparent);transform:skewX(-20deg);transition:left .62s}
.btn:hover{transform:translateY(-2px)}.btn:hover::after{left:130%}
.btn-primary{color:#fff;background:linear-gradient(180deg,#18a9ee 0%,#0788cb 48%,#0077B6 100%);box-shadow:0 14px 30px -12px rgba(0,119,182,.74)}
.btn-glass{color:var(--ink);background:#fff;border-color:var(--line-strong);box-shadow:var(--shadow)}
footer{padding:16px;text-align:center;font-size:.78rem;color:var(--muted)}
@media(max-width:480px){.actions .btn{width:100%}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
@stack('styles')
@include('partials.public-nav-style')
</head>
<body>
@include('partials.public-nav')

<main class="stage">
@yield('content')
</main>

<footer>© Administrator Smaga</footer>
@include('partials.public-nav-script')
</body>
</html>
