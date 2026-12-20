@extends('layouts.admin')
@section('title', 'Log Aktivitas')

@section('content')
<div class="panel">
    <div class="toolbar">
        <input id="fAction" type="search" placeholder="Filter aksi (mis. article)..." aria-label="Filter aksi" style="max-width:220px">
        <input id="fFrom" type="date" aria-label="Dari tanggal">
        <input id="fTo" type="date" aria-label="Sampai tanggal">
        <a class="btn btn-glass btn-sm" id="btnExport" href="{{ route('dashboard.logs.export') }}">Ekspor CSV</a>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Log aktivitas">
        <thead><tr><th>Waktu</th><th>Aksi</th><th>Pelaku</th><th>Subjek</th><th>IP</th></tr></thead>
        <tbody id="rows"><tr><td colspan="5" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="pager" style="margin-top:12px;display:flex;gap:8px"></div>
</div>

<script>
(() => {
    // Akses UI WAJIB lewat A.* saat dipanggil — jangan didestruktur.
    const A = window.Admin;
    const { get, esc, fmtTanggal } = A;
    let page = 1;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    async function load() {
        const q = new URLSearchParams({ page, action: document.getElementById('fAction').value, from: document.getElementById('fFrom').value, to: document.getElementById('fTo').value });
        document.getElementById('btnExport').href = '{{ route('dashboard.logs.export') }}?' + q.toString();
        try {
            const d = await get('{{ route('dashboard.logs.index') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('rows').innerHTML = rows.map(r =>
                `<tr><td><small>${r.created_at ? esc(fmtTanggal(r.created_at)) : ''}</small></td><td><strong>${esc(r.action)}</strong></td><td>${esc((r.user && r.user.name) || '-')}</td><td><small>${esc((r.subject_type || '') + (r.subject_id ? '#' + r.subject_id : ''))}</small></td><td><small>${esc(r.ip || '-')}</small></td></tr>`
            ).join('') || '<tr><td colspan="5" class="muted">Belum ada log.</td></tr>';
            const p = d.data;
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>
                 <button type="button" class="btn btn-glass btn-sm" data-action="next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="5" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat log: ' + e.message);
        }
    }
    A.action('prev', async () => { page--; await load(); });
    A.action('next', async () => { page++; await load(); });
    ['fAction', 'fFrom', 'fTo'].forEach(i => document.getElementById(i).addEventListener('input', () => { page = 1; load(); }));
    load();
})();
</script>
@endsection
