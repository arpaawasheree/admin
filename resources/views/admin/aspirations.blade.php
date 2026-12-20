<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Aspirasi Masuk | Administrator Smaga</title>
    <style>
        :root{--ocean:#0077B6;--ink:#101418;--muted:#4b5563;--line:rgba(0,0,0,.12)}
        *{box-sizing:border-box}
        a[href],button,select,summary,label[for]{cursor:pointer}
        button[disabled]{cursor:not-allowed}
        :focus-visible{outline:3px solid var(--ocean);outline-offset:2px}
        /* Scrollbar minimalis: tipis, membulat, menyatu dengan latar. */
        *{scrollbar-width:thin;scrollbar-color:rgba(0,119,182,.24) transparent}
        ::-webkit-scrollbar{width:9px;height:9px}
        ::-webkit-scrollbar-track{background:transparent}
        ::-webkit-scrollbar-thumb{background:rgba(0,119,182,.24);border:2px solid transparent;background-clip:content-box;border-radius:999px}
        ::-webkit-scrollbar-thumb:hover{background:rgba(0,119,182,.44);background-clip:content-box}
        ::-webkit-scrollbar-corner{background:transparent}
        body{margin:0;background:#f4fafd;color:var(--ink);font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;line-height:1.6}
        .wrap{width:min(860px,calc(100% - 2rem));margin:0 auto;padding:40px 0}
        h1{margin:0;font-size:1.6rem;letter-spacing:-.02em}
        p.sub{margin:6px 0 22px;color:var(--muted);font-size:.9rem}
        .card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px 18px;margin-bottom:12px;box-shadow:0 10px 26px -20px rgba(0,60,100,.35)}
        .card.read{background:#f8fbfd;border-color:rgba(0,0,0,.09);box-shadow:none}
        .card.read p{color:var(--muted)}
        .card .meta{display:flex;gap:10px;align-items:center;justify-content:space-between;margin-bottom:8px;font-size:.78rem;color:var(--muted)}
        .badge{display:inline-block;padding:.2rem .6rem;border-radius:10px;font-size:.7rem;font-weight:800}
        .badge.new{background:rgba(0,168,232,.12);color:var(--ocean)}
        .badge.done{background:rgba(0,0,0,.06);color:var(--muted)}
        .card p{margin:0;white-space:pre-wrap}
        .card button{margin-top:12px;min-height:44px;padding:0 16px;border-radius:14px;border:1px solid var(--line);background:#fff;font-weight:800;cursor:pointer}
        .card button:disabled{opacity:.55;cursor:not-allowed}
        .empty{background:#fff;border:1px dashed var(--line);border-radius:16px;padding:28px;text-align:center;color:var(--muted)}
        nav.pages{margin-top:20px;display:flex;gap:8px;justify-content:center}
        a.back{display:inline-flex;align-items:center;gap:6px;min-height:44px;margin-bottom:12px;color:var(--ocean);font-weight:700;text-decoration:none}
    </style>
</head>
<body>
<div class="wrap">
    <a class="back" href="{{ route('home') }}">← Beranda</a>
    <h1>Aspirasi masuk</h1>
    <p class="sub">Anonim: tidak ada nama, email, atau IP yang disimpan.</p>

    @forelse ($items as $item)
        <article class="card{{ $item->read_at ? ' read' : '' }}" data-id="{{ $item->id }}">
            <div class="meta">
                <span>#{{ $item->id }} · {{ $item->created_at }}</span>
                @if ($item->read_at)
                    <span class="badge done">Sudah dibaca</span>
                @else
                    <span class="badge new">Belum dibaca</span>
                @endif
            </div>
            <p>{{ $item->message }}</p>
            @if (!$item->read_at)
                <button type="button" data-read>Tandai sudah dibaca</button>
            @endif
        </article>
    @empty
        <div class="empty">Belum ada aspirasi masuk.</div>
    @endforelse

    <nav class="pages">{{ $items->links() }}</nav>
</div>

<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    document.querySelectorAll('[data-read]').forEach(btn => btn.addEventListener('click', async () => {
        const card = btn.closest('.card');
        const id = card.dataset.id;
        btn.disabled = true;
        try {
            const res = await fetch('/admin/aspirasi/' + id + '/read', {
                method: 'PATCH',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            card.classList.add('read');
            btn.remove();
        } catch (err) {
            btn.disabled = false;
            alert('Gagal menandai. Coba lagi.');
        }
    }));
})();
</script>
</body>
</html>
