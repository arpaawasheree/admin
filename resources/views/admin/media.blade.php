@extends('layouts.admin')
@section('title', 'Media')

@section('content')
<div class="panel">
    <div class="toolbar" role="group" aria-label="Jenis media">
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="hero" id="tabHero">Foto Hero</button>
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="gallery" id="tabGallery">Galeri</button>
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="spotlight" id="tabSpot">Sorotan</button>
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="files" id="tabFiles">Pustaka File</button>
    </div>
</div>

<div class="panel" id="panelSite">
    <div class="toolbar">
        <input id="sQ" type="search" placeholder="Cari judul..." aria-label="Cari gambar situs">
        <span style="flex:1"></span>
        <button class="btn btn-primary" type="button" data-action="site-new" data-write>+ Gambar</button>
    </div>
    <p class="muted" id="siteHint" style="font-size:.82rem;margin:0 0 12px"></p>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar gambar situs">
        <thead><tr><th>Gambar</th><th>Info</th><th>Urutan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="siteRows"><tr><td colspan="5" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="sitePager" class="pager"></div>
</div>

<div class="panel" id="panelFiles" hidden>
    <div class="toolbar">
        <input id="fAlb" type="number" placeholder="ID album (opsional)" aria-label="Filter album" style="max-width:180px">
        <input id="fKat" type="search" placeholder="Kategori..." aria-label="Filter kategori" style="max-width:200px">
        <button class="btn btn-primary" type="button" data-action="upload" data-write>Unggah</button>
        <span class="muted" id="usage"></span>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar media">
        <thead><tr><th>Pratinjau</th><th>Nama</th><th>Ukuran</th><th>Aksi</th></tr></thead>
        <tbody id="rows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="pager" style="margin-top:12px;display:flex;gap:8px"></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, sendForm, esc, storageUrl } = A;
    const CAN_WRITE = @json(auth()->user()?->hasPermission('gallery.manage'));
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    let kind = 'hero';
    let sitePage = 1, page = 1;
    const HINTS = {
        hero: 'Foto Hero tampil 4:3 di slider beranda (ideal landscape 1600×1200, jpg/png/webp maks 2 MB). Isi keterangan + lencana.',
        gallery: 'Galeri tampil 16:10 (ideal landscape 1280×800, jpg/png/webp maks 2 MB). Kategori menentukan warna: Jurnalistik, Desain Grafis, Programming, Kolaborasi.',
        spotlight: 'Sorotan tampil 16:10 di beranda (ideal landscape 1280×800, jpg/png/webp maks 2 MB).',
    };
    const imgSrc = (p) => {
        if (!p) return '';
        if (/^(https?:|images\/)/.test(p)) return '/' + String(p).replace(/^\//, '');
        return storageUrl(p);
    };
    function paintTabs() {
        document.getElementById('panelSite').hidden = kind === 'files';
        document.getElementById('panelFiles').hidden = kind !== 'files';
        for (const [btn, k] of [['tabHero', 'hero'], ['tabGallery', 'gallery'], ['tabSpot', 'spotlight'], ['tabFiles', 'files']]) {
            const active = kind === k;
            document.getElementById(btn).classList.toggle('btn-primary', active);
            document.getElementById(btn).setAttribute('aria-pressed', String(active));
        }
        document.getElementById('siteHint').textContent = HINTS[kind] || '';
    }
    async function loadSite() {
        paintTabs();
        if (kind === 'files') { load(); return; }
        try {
            const q = new URLSearchParams({ kind, page: sitePage, q: document.getElementById('sQ').value });
            const d = await get('{{ route('dashboard.site-media.index') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('siteRows').innerHTML = rows.map(m => {
                const src = imgSrc(m.image);
                const info = kind === 'hero'
                    ? `<strong>${esc(m.description || '(tanpa keterangan)')}</strong><br><small class="muted">${esc(m.label || '')}</small>`
                    : `<strong>${esc(m.title || '(tanpa judul)')}</strong><br><small class="muted">${esc(m.category || '')} · ${esc(m.label || '')}</small>`;
                return `<tr><td>${src ? `<img src="${esc(src)}" alt="${esc(m.image_alt || 'Pratinjau gambar')}" width="72" height="48" style="object-fit:cover;object-position:${Number(m.focal_x ?? 50)}% ${Number(m.focal_y ?? 50)}%;border-radius:8px" loading="lazy" onerror="this.style.display='none'">` : '<span class="muted">-</span>'}</td>`
                    + `<td>${info}</td><td><small>#${esc(m.order ?? 0)}</small>${CAN_WRITE ? `<br><button type="button" class="btn btn-glass btn-sm" data-action="site-up" data-id="${m.id}" aria-label="Naik">↑</button> <button type="button" class="btn btn-glass btn-sm" data-action="site-down" data-id="${m.id}" aria-label="Turun">↓</button>` : ''}</td>`
                    + `<td><span class="tag ${m.visible ? 'ok' : ''}">${m.visible ? 'tampil' : 'sembunyi'}</span></td>`
                    + `<td>${CAN_WRITE ? `<button type="button" class="btn btn-glass btn-sm" data-action="site-edit" data-id="${m.id}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="site-del" data-id="${m.id}">Hapus</button>` : '<span class="muted">-</span>'}</td></tr>`;
            }).join('') || '<tr><td colspan="5" class="muted">Belum ada gambar.</td></tr>';
            const p = d.data;
            document.getElementById('sitePager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="site-prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>`
                + `<button type="button" class="btn btn-glass btn-sm" data-action="site-next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('siteRows').innerHTML = `<tr><td colspan="5" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat gambar: ' + e.message);
        }
    }
    async function siteForm(id) {
        let m = { kind, title: '', description: '', category: '', label: '', order: 0, visible: true };
        if (id) {
            try {
                m = (await get('{{ url('dashboard/site-media') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        const isHero = (m.kind || kind) === 'hero';
        const isGallery = (m.kind || kind) === 'gallery';
        if (!A.openModal(id ? 'Ubah gambar' : 'Gambar baru (' + kind + ')', `
            <div id="mErrSite"></div>
            <div id="sitePrev">${m.image && imgSrc(m.image) ? `<img src="${esc(imgSrc(m.image))}" alt="${esc(m.image_alt || 'Pratinjau gambar')}" width="800" height="600" style="width:100%;max-height:220px;object-fit:cover;object-position:${Number(m.focal_x ?? 50)}% ${Number(m.focal_y ?? 50)}%;border-radius:12px" onerror="this.style.display='none'">` : ''}</div>
            ${isHero ? `<label for="sDesc">Keterangan/caption</label><input id="sDesc" value="${esc(m.description || '')}" maxlength="200"><label for="sLabel">Lencana/badge</label><input id="sLabel" value="${esc(m.label || '')}" maxlength="100">` : ''}
            ${isGallery ? `<label for="sTitle">Judul</label><input id="sTitle" value="${esc(m.title || '')}" maxlength="200"><div class="grid2"><div><label for="sCat">Kategori</label><select id="sCat"><option>Jurnalistik</option><option>Desain Grafis</option><option>Programming</option><option>Kolaborasi</option></select></div><div><label for="sLabel2">Label (kolom tanggal lama)</label><input id="sLabel2" value="${esc(m.label || '')}" maxlength="100" placeholder="mis. Tech Lab"></div></div><label for="sDesc2">Deskripsi</label><textarea id="sDesc2" maxlength="1000">${esc(m.description || '')}</textarea>` : ''}
            ${(!isHero && !isGallery) ? `<label for="sTitle3">Judul</label><input id="sTitle3" value="${esc(m.title || '')}" maxlength="200"><label for="sLabel3">Label/meta</label><input id="sLabel3" value="${esc(m.label || '')}" maxlength="100">` : ''}
            <label for="sImageAlt">Deskripsi gambar (alt)</label><input id="sImageAlt" value="${esc(m.image_alt || '')}" maxlength="255" placeholder="Jelaskan isi gambar untuk pembaca layar">
            <div class="grid2"><div><label for="sFocalX">Fokus horizontal: <output id="sFocalXValue">${Number(m.focal_x ?? 50)}%</output></label><input id="sFocalX" type="range" min="0" max="100" value="${Number(m.focal_x ?? 50)}"></div>
            <div><label for="sFocalY">Fokus vertikal: <output id="sFocalYValue">${Number(m.focal_y ?? 50)}%</output></label><input id="sFocalY" type="range" min="0" max="100" value="${Number(m.focal_y ?? 50)}"></div></div>
            <div class="grid2"><div><label for="sOrder">Urutan</label><input id="sOrder" type="number" min="0" value="${esc(m.order ?? 0)}"></div>
            <div><label for="sVis">Status</label><select id="sVis"><option value="1">Tampil</option><option value="0">Sembunyi</option></select></div></div>
            <label for="sImg">Gambar (jpg/png/webp, maks 2 MB)${id ? ' (kosongkan bila tidak diganti)' : ''}</label><input id="sImg" type="file" accept=".jpg,.jpeg,.png,.webp">
            <p class="muted" style="font-size:.78rem">${esc(HINTS[m.kind || kind] || '')}</p>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('sVis').value = m.visible === false ? '0' : '1';
        const cat = document.getElementById('sCat');
        if (cat && m.category) cat.value = m.category;
        const updateFocalPreview = () => {
            const x = document.getElementById('sFocalX').value;
            const y = document.getElementById('sFocalY').value;
            document.getElementById('sFocalXValue').value = `${x}%`;
            document.getElementById('sFocalYValue').value = `${y}%`;
            const preview = document.querySelector('#sitePrev img');
            if (preview) preview.style.objectPosition = `${x}% ${y}%`;
        };
        document.getElementById('sFocalX').addEventListener('input', updateFocalPreview);
        document.getElementById('sFocalY').addEventListener('input', updateFocalPreview);
        document.getElementById('sImg').addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return;
            const preview = document.getElementById('sitePrev');
            const url = URL.createObjectURL(file);
            preview.innerHTML = `<img src="${url}" alt="Pratinjau gambar" width="800" height="600" style="width:100%;max-height:220px;object-fit:cover;border-radius:12px">`;
        });
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const gv = (sid) => { const el = document.getElementById(sid); return el ? el.value.trim() : ''; };
            const fd = new FormData();
            fd.append('kind', m.kind || kind);
            fd.append('title', gv('sTitle') || gv('sTitle3'));
            fd.append('description', gv('sDesc') || gv('sDesc2'));
            fd.append('category', cat ? cat.value : '');
            fd.append('label', gv('sLabel') || gv('sLabel2') || gv('sLabel3'));
            fd.append('image_alt', gv('sImageAlt'));
            fd.append('focal_x', document.getElementById('sFocalX').value);
            fd.append('focal_y', document.getElementById('sFocalY').value);
            fd.append('order', document.getElementById('sOrder').value || 0);
            fd.append('visible', document.getElementById('sVis').value);
            const im = document.getElementById('sImg').files[0];
            if (im) fd.append('image_file', im);
            try {
                if (id) { fd.append('_method', 'PUT'); await sendForm('{{ url('dashboard/site-media') }}/' + id, 'POST', fd); }
                else await sendForm('{{ url('dashboard/site-media') }}', 'POST', fd);
                A.closeModal(); A.showToast('Tersimpan.'); loadSite();
            } catch (e) {
                A.showFormErrors('mErrSite', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    A.action('tab', async (id) => { kind = id; sitePage = 1; page = 1; await loadSite(); });
    A.action('site-new', async () => siteForm(0));
    A.action('site-edit', async (id) => siteForm(+id));
    A.action('site-del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus gambar?', message: 'File storage ikut dihapus; file public/images/ tidak pernah disentuh.' }))) return;
        await send('{{ url('dashboard/site-media') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        loadSite();
    });
    A.action('site-up', async (id) => {
        await send('{{ url('dashboard/site-media') }}/' + id + '/move', 'PATCH', { direction: 'up' });
        loadSite();
    });
    A.action('site-down', async (id) => {
        await send('{{ url('dashboard/site-media') }}/' + id + '/move', 'PATCH', { direction: 'down' });
        loadSite();
    });
    A.action('site-prev', async () => { sitePage--; await loadSite(); });
    A.action('site-next', async () => { sitePage++; await loadSite(); });
    document.getElementById('sQ').addEventListener('input', () => { sitePage = 1; loadSite(); });
    // ---- Pustaka File (fitur Media lama, utuh) ----
    const fmt = (b) => b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.round(b / 1024) + ' KB';
    async function load() {
        try {
            const q = new URLSearchParams({ page, album_id: document.getElementById('fAlb').value, kategori: document.getElementById('fKat').value });
            const d = await get('{{ route('dashboard.media.index') }}?' + q.toString());
            document.getElementById('usage').textContent = 'Terpakai: ' + fmt(d.storage_bytes || 0);
            const rows = d.data.data || [];
            document.getElementById('rows').innerHTML = rows.map(m =>
                `<tr><td><img src="${esc(storageUrl(m.path))}" alt="Pratinjau ${esc(m.filename || 'media')}" width="64" height="48" style="object-fit:cover;border-radius:8px" loading="lazy" onerror="this.style.display='none'"></td><td><strong>${esc(m.filename)}</strong><br><small class="muted">${esc(m.mime || '')}</small></td><td>${fmt(m.size || 0)}</td><td>${CAN_WRITE ? `<button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${m.id}">Hapus</button>` : '<span class="muted">-</span>'}</td></tr>`
            ).join('') || '<tr><td colspan="4" class="muted">Belum ada media.</td></tr>';
            const p = d.data;
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>
                 <button type="button" class="btn btn-glass btn-sm" data-action="next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="4" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat media: ' + e.message);
        }
    }
    A.action('upload', async () => {
        if (!A.openModal('Unggah media', `
            <div id="mErr"></div>
            <label for="fFiles">Pilih file (maks 10, jpg/png/webp @5MB)</label><input id="fFiles" type="file" multiple accept=".jpg,.jpeg,.png,.webp">
            <label for="fAlbum">ID album (opsional)</label><input id="fAlbum" type="number" min="1">
            <label for="fKategori">Kategori (opsional)</label><input id="fKategori" maxlength="50" placeholder="dokumentasi">
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Unggah</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const files = document.getElementById('fFiles').files;
            if (!files.length) { A.showToast('Pilih dulu filenya.'); btn.disabled = false; return; }
            const fd = new FormData();
            [...files].slice(0, 10).forEach(f => fd.append('files[]', f));
            fd.append('album_id', document.getElementById('fAlbum').value);
            fd.append('kategori', document.getElementById('fKategori').value);
            try { await sendForm('{{ url('dashboard/media') }}', 'POST', fd); A.closeModal(); A.showToast('Unggahan tersimpan.'); load(); }
            catch (e) { A.showFormErrors('mErr', e.fields, e.message); }
            finally { btn.disabled = false; }
        };
    });
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus file?', message: 'File dihapus permanen dari storage dan daftar.' }))) return;
        const fd = new FormData();
        fd.append('_method', 'DELETE');
        await sendForm('{{ url('dashboard/media') }}/' + id, 'POST', fd);
        A.showToast('File dihapus.');
        load();
    });
    A.action('prev', async () => { page--; await load(); });
    A.action('next', async () => { page++; await load(); });
    ['fAlb', 'fKat'].forEach(i => document.getElementById(i).addEventListener('input', () => { page = 1; load(); }));
    if (!CAN_WRITE) document.querySelectorAll('[data-write]').forEach(b => { b.hidden = true; });
    loadSite();
})();
</script>
@endsection
