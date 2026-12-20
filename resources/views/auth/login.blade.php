<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk — Administrator Smaga</title>
    <style>
        :root{--ocean:#0077B6;--ink:#101418;--muted:#4b5563;--line:rgba(0,0,0,.12)}
        *{box-sizing:border-box}
        /* Scrollbar minimalis: tipis dan menyatu dengan latar gelap halaman masuk. */
        *{scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.32) transparent}
        ::-webkit-scrollbar{width:9px;height:9px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:rgba(255,255,255,.32);border:2px solid transparent;background-clip:content-box;border-radius:999px}
        ::-webkit-scrollbar-thumb:hover{background:rgba(255,255,255,.52);background-clip:content-box}
        ::-webkit-scrollbar-corner{background:transparent}
        body{
            margin:0;min-height:100vh;display:grid;place-items:center;background-color:#f4fafd;color:var(--ink);
            font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
            /* GANTI FOTO: taruh file di public/images/login-bg.jpg (landscape, kecil <500KB).
               Nama lain? Ubah URL di bawah ini. Tanpa file pun tetap tampil (fallback warna + overlay). */
            background-image:linear-gradient(rgba(4,20,31,.55),rgba(4,20,31,.55)),url("{{ asset('images/login-bg.jpg') }}");
            background-size:cover;background-position:center;background-attachment:fixed;
        }
        .card{width:min(400px,calc(100% - 2rem));background:#fff;border:1px solid var(--line);border-radius:22px;padding:28px;box-shadow:0 24px 60px -30px rgba(0,60,100,.4);text-align:center}
        /* LOGO: simpan file gabungan (perisai + globe) di public/images/logo-login.png.
           Putih pada gambar otomatis menyatu dengan kartu via multiply. Ubah height bila perlu. */
        .logo{height:88px;width:auto;max-width:100%;object-fit:contain;margin:0 auto 12px;display:block;mix-blend-mode:multiply}
        h1{margin:0 0 4px;font-size:1.4rem;letter-spacing:-.02em;text-align:center}
        .sub{margin:0 0 18px;color:var(--muted);font-size:.88rem;text-align:center}
        form{text-align:left}
        label{display:block;margin:12px 0 6px;font-size:.8rem;font-weight:800}
        input[type="text"],input[type="password"]{width:100%;min-height:48px;border:1px solid var(--line);border-radius:14px;padding:0 14px;font:inherit}
        .pw-wrap{position:relative}
        .pw-wrap input{padding-right:52px}
        .pw-eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:40px;height:40px;border:0;border-radius:50%;background:transparent;color:var(--muted);cursor:pointer;display:grid;place-items:center}
        .pw-eye:hover{color:var(--ocean)}
        .pw-eye:focus-visible{outline:3px solid var(--ocean);outline-offset:1px}
        .pw-eye svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .pw-eye svg[hidden]{display:none !important}
        .row{display:flex;align-items:center;gap:8px;margin:14px 0;font-size:.85rem;color:var(--muted)}
        .row input{width:18px;height:18px;accent-color:var(--ocean)}
        .btn{width:100%;min-height:48px;border:0;border-radius:999px;background:linear-gradient(180deg,#18a9ee,#0077B6);color:#fff;font-weight:800;font-size:.9rem;cursor:pointer}
        .error{margin:0 0 12px;padding:10px 14px;border-radius:12px;background:#fdecec;color:#b42318;font-size:.85rem;font-weight:600;text-align:left}
    </style>
</head>
<body>
<main class="card">
    <img class="logo" src="{{ asset('images/logo-login.png') }}" alt="Logo SMA Negeri III Surakarta dan Administrator Smaga" onerror="this.style.display='none'">
    <h1>Masuk Dashboard</h1>
    <p class="sub">Selamat datang Administrator Smaga! Silahkan masukkan username dan password yang sudah dibuat</p>
    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="post" action="{{ route('login.attempt') }}">
        @csrf
        <label for="username">Username</label>
        <input id="username" type="text" name="username" required autocomplete="username" maxlength="30" value="{{ old('username') }}" placeholder="mis. budi.santoso">
        <label for="password">Password</label>
        <div class="pw-wrap">
            <input id="password" type="password" name="password" required autocomplete="current-password">
            <button class="pw-eye" type="button" id="pwEye" aria-label="Tampilkan password" aria-pressed="false">
                <svg id="eyeOpen" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.8"/></svg>
                <svg id="eyeShut" viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M4 4l16 16"/><path d="M10.6 5.1A9.8 9.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.9 3.9M6.6 6.6A16.4 16.4 0 0 0 2 12s3.5 7 10 7c1.2 0 2.4-.2 3.4-.6"/><path d="M9.9 9.9a2.8 2.8 0 0 0 4 4"/></svg>
            </button>
        </div>
        <label class="row" for="remember"><input id="remember" type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="btn" type="submit">Masuk</button>
    </form>
</main>
<script>
(() => {
    const input = document.getElementById('password');
    const btn = document.getElementById('pwEye');
    const eyeOpen = document.getElementById('eyeOpen');
    const eyeShut = document.getElementById('eyeShut');
    const setShown = (shown) => {
        input.type = shown ? 'text' : 'password';
        btn.setAttribute('aria-label', shown ? 'Sembunyikan password' : 'Tampilkan password');
        btn.setAttribute('aria-pressed', String(shown));
        // Ikon mencerminkan keadaan: terbuka = password terlihat, disilang = tersembunyi (bulatan).
        eyeOpen.hidden = !shown;
        eyeOpen.style.display = !shown ? 'none' : '';
        eyeShut.hidden = shown;
        eyeShut.style.display = shown ? 'none' : '';
    };
    // Kunci keadaan awal: hanya ikon mata terbuka yang tampil.
    setShown(false);
    btn.addEventListener('click', () => {
        // Jaga fokus + posisi karet: simpan dulu, kembalikan setelah ganti tipe.
        const s = input.selectionStart, e = input.selectionEnd;
        setShown(input.type !== 'text');
        input.focus({ preventScroll: true });
        try { input.setSelectionRange(s, e); } catch (err) {}
    });
    // Selalu kembali tersembunyi saat form dikirim.
    input.closest('form').addEventListener('submit', () => setShown(false));
})();
</script>
</body>
</html>
