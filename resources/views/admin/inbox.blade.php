@extends('layouts.admin')
@section('title', 'Inbox')

@section('content')
<div class="panel">
    <div class="toolbar" role="group" aria-label="Filter inbox">
        <select id="fRead" aria-label="Filter dibaca">
            <option value="">Semua</option>
            <option value="unread">Belum dibaca</option>
            <option value="read">Sudah dibaca</option>
        </select>
        <span style="flex:1"></span>
        <a class="btn btn-glass btn-sm" id="btnExport" href="{{ route('dashboard.inbox.aspirasi-export') }}">Ekspor CSV</a>
    </div>
    <div id="list"><p class="muted">Memuat...</p></div>
    <div id="pager" style="margin-top:12px;display:flex;gap:8px"></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil — jangan didestruktur.
    const A = window.Admin;
    const { get, send, esc, fmtTanggal } = A;
    let page = 1;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    async function load() {
        try {
            const q = new URLSearchParams({ page, filter: document.getElementById('fRead').value });
            const d = await get('{{ route('dashboard.inbox.aspirasi') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('list').innerHTML = rows.map(a =>
                `<div class="card" style="margin-bottom:10px;${a.read_at ? 'opacity:.65' : ''}"><p style="margin:0 0 6px"><small class="muted">#${a.id} · ${a.created_at ? esc(fmtTanggal(a.created_at)) : ''}</small> ${a.read_at ? '<span class="tag">dibaca</span>' : '<span class="tag">baru</span>'}</p><p style="margin:0">${esc(a.message)}</p><p style="margin:8px 0 0">${a.read_at ? '' : `<button type="button" class="btn btn-glass btn-sm" data-action="read" data-id="${a.id}">Tandai dibaca</button> `}<button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${a.id}">Hapus</button></p></div>`
            ).join('') || '<p class="muted">Tidak ada aspirasi.</p>';
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${d.data.current_page > 1 ? '' : 'disabled'}>‹ Sebelumnya</button>
                 <button type="button" class="btn btn-glass btn-sm" data-action="next" ${d.data.next_page_url ? '' : 'disabled'}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('list').innerHTML = `<p class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</p>`;
            A.showToast('Gagal memuat inbox: ' + e.message);
        }
    }
    A.action('prev', async () => { page--; await load(); });
    A.action('next', async () => { page++; await load(); });
    A.action('read', async (id) => {
        await send('{{ url('dashboard/inbox/aspirasi') }}/' + id, 'PATCH');
        A.showToast('Ditandai dibaca.');
        load();
        window.Admin.refreshBadges();
    });
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus aspirasi?', message: 'Pesan dihapus permanen.' }))) return;
        await send('{{ url('dashboard/inbox/aspirasi') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        load();
        window.Admin.refreshBadges();
    });
    document.getElementById('fRead').addEventListener('input', () => { page = 1; load(); });
    load();
})();
</script>
@endsection
