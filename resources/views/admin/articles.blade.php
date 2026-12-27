@extends('layouts.admin')
@section('title', 'Artikel')

@section('content')
<div class="panel">
    <div class="toolbar" style="flex-wrap:wrap">
        <input id="articleQuery" type="search" placeholder="Cari judul atau slug artikel..." aria-label="Cari artikel">
        <select id="articleStatus" aria-label="Filter status">
            <option value="">Semua status</option>
            <option value="draft">Draf</option>
            <option value="published">Terbit</option>
        </select>
        <span style="flex:1"></span>
        @if(auth()->user()?->hasPermission('articles.manage'))
            <a class="btn btn-primary" href="{{ route('dashboard.articles.create') }}">+ Artikel Baru</a>
        @endif
    </div>
    <p class="muted">Kelola artikel, author, dan status publikasi. <a href="{{ route('articles.public.index') }}" target="_blank" rel="noopener noreferrer">Lihat halaman artikel publik</a></p>
    <div style="overflow:auto">
        <table class="tbl" aria-label="Daftar artikel">
            <thead><tr><th>Gambar</th><th>Judul</th><th>Kategori</th><th>Author</th><th>Status</th><th>Terbit</th><th>Aksi</th></tr></thead>
            <tbody id="articleRows"><tr><td colspan="7" class="muted">Memuat...</td></tr></tbody>
        </table>
    </div>
    <div id="articlePager" class="pager"></div>
</div>
<script>
(() => {
    const A = window.Admin;
    const { get, send, esc, storageUrl } = A;
    const CAN_WRITE = @json(auth()->user()?->hasPermission('articles.manage'));
    let page = 1;
    let debounce;
    const imageUrl = (path) => !path ? '' : (/^https?:\/\//.test(path) ? path : (String(path).startsWith('images/') ? '/' + path : storageUrl(path)));
    async function load() {
        try {
            const query = new URLSearchParams({
                page,
                q: document.getElementById('articleQuery').value,
                status: document.getElementById('articleStatus').value,
            });
            const response = await get('{{ route('dashboard.articles.index') }}?' + query.toString());
            const rows = response.data.data || [];
            document.getElementById('articleRows').innerHTML = rows.map((article) => {
                const src = imageUrl(article.featured_image);
                const author = article.user?.name || 'Author tidak tersedia';
                return `<tr><td>${src ? `<img src="${esc(src)}" alt="${esc(article.image_alt || '')}" width="72" height="48" style="object-fit:cover;object-position:${Number(article.focal_x ?? 50)}% ${Number(article.focal_y ?? 50)}%;border-radius:8px" loading="lazy">` : '<span class="muted">—</span>'}</td>`
                    + `<td><strong>${esc(article.title)}</strong><br><small class="muted">${esc(article.slug)}</small></td>`
                    + `<td>${esc(article.category || 'artikel')}</td><td>${esc(author)}</td>`
                    + `<td><span class="tag ${article.status === 'published' ? 'ok' : ''}">${article.status === 'published' ? 'terbit' : 'draf'}</span></td>`
                    + `<td><small>${article.published_at ? esc(new Date(String(article.published_at).replace(' ', 'T')).toLocaleDateString('id-ID')) : '—'}</small></td>`
                    + `<td>${CAN_WRITE ? `<a class="btn btn-glass btn-sm" href="{{ url('dashboard/articles') }}/${article.id}/edit">Ubah</a> <button class="btn btn-danger btn-sm" type="button" data-delete="${article.id}">Hapus</button>` : '<span class="muted">—</span>'}</td></tr>`;
            }).join('') || '<tr><td colspan="7" class="muted">Belum ada artikel.</td></tr>';
            const pagination = response.data;
            document.getElementById('articlePager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-page="${Math.max(1, pagination.current_page - 1)}" ${pagination.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>`
                + `<span class="muted">Halaman ${pagination.current_page} dari ${pagination.last_page}</span>`
                + `<button type="button" class="btn btn-glass btn-sm" data-page="${pagination.current_page + 1}" ${!pagination.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (error) {
            if (String(error.message) === 'auth') return;
            document.getElementById('articleRows').innerHTML = `<tr><td colspan="7" class="muted">${esc(error.message)} <button class="btn btn-glass btn-sm" type="button" data-action="retry">Coba lagi</button></td></tr>`;
        }
    }
    document.getElementById('articleRows').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-delete]');
        if (!button) return;
        if (!(await A.confirm({ title: 'Hapus artikel?', message: 'Artikel akan masuk ke arsip terhapus dan hilang dari indeks publik.' }))) return;
        try {
            await send('{{ url('dashboard/articles') }}/' + button.dataset.delete, 'DELETE');
            A.showToast('Artikel dipindahkan ke arsip terhapus.');
            load();
        } catch (error) { A.showToast(error.message); }
    });
    document.getElementById('articlePager').addEventListener('click', (event) => {
        const button = event.target.closest('[data-page]');
        if (!button || button.disabled) return;
        page = Number(button.dataset.page);
        load();
    });
    document.getElementById('articleQuery').addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => { page = 1; load(); }, 250);
    });
    document.getElementById('articleStatus').addEventListener('change', () => { page = 1; load(); });
    load();
})();
</script>
@endsection
