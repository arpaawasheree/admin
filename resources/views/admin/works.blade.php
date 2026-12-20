@extends('layouts.admin')
@section('title', 'Karya')

@section('content')
<div class="panel">
    <div class="toolbar">
        <input id="fQ" type="search" placeholder="Cari judul..." aria-label="Cari karya">
        <select id="fDiv" aria-label="Filter divisi">
            <option value="">Semua divisi</option>
            <option value="jurnalistik">Jurnalistik</option>
            <option value="desain">Desain Grafis</option>
            <option value="programming">Programming</option>
        </select>
        <select id="fStat" aria-label="Filter status">
            <option value="">Tampil + sembunyi</option>
            <option value="active">Tampil</option>
            <option value="hidden">Sembunyi</option>
        </select>
        <button class="btn btn-primary" type="button" data-action="new">+ Karya</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar karya">
        <thead><tr><th>Gambar</th><th>Judul</th><th>Divisi</th><th>Tahun</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="rows"><tr><td colspan="6" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="pager" class="pager"></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, sendForm, esc, storageUrl } = A;
    let page = 1;
    const divName = { jurnalistik: 'Jurnalistik', desain: 'Desain Grafis', programming: 'Programming' };
    const imgUrl = (w) => {
        if (!w.image) return '';
        if (/^(https?:|images\/)/.test(w.image)) return '/' + String(w.image).replace(/^\//, '');
        return storageUrl(w.image);
    };
    async function load() {
        try {
            const q = new URLSearchParams({ page, q: document.getElementById('fQ').value, division: document.getElementById('fDiv').value, status: document.getElementById('fStat').value });
            const d = await get('{{ route('dashboard.works.index') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('rows').innerHTML = rows.map(w => {
                const img = imgUrl(w);
                return `<tr><td>${img ? `<img src="${esc(img)}" alt="${esc(w.image_alt || '')}" width="64" height="44" style="object-fit:cover;object-position:${Number(w.focal_x ?? 50)}% ${Number(w.focal_y ?? 50)}%;transform:scale(${Number(w.focal_zoom ?? 1)});transform-origin:${Number(w.focal_x ?? 50)}% ${Number(w.focal_y ?? 50)}%;border-radius:8px" loading="lazy">` : '<span class="muted">-</span>'}</td>`
                    + `<td><strong>${esc(w.title)}</strong><br><small class="muted">${esc(w.category || '')} · ${esc(w.label || '')}</small>${w.division === 'programming' ? `<br><small class="muted">Tag Segera hadir: <strong>${w.show_soon ? 'aktif' : 'nonaktif'}</strong></small>` : ''}</td>`
                    + `<td><small>${esc(divName[w.division] || w.division || '-')}</small></td>`
                    + `<td><small>${esc(w.year || '-')}</small></td>`
                    + `<td><span class="tag ${w.visible ? 'ok' : ''}">${w.visible ? 'tampil' : 'sembunyi'}</span></td>`
                    + `<td><button type="button" class="btn btn-glass btn-sm" data-action="edit" data-id="${w.id}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${w.id}">Hapus</button></td></tr>`;
            }).join('') || '<tr><td colspan="6" class="muted">Tidak ada karya.</td></tr>';
            const p = d.data;
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>`
                + `<button type="button" class="btn btn-glass btn-sm" data-action="next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="6" class="muted">Gagal memuat: ${esc(e.message)} <button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button></td></tr>`;
            A.showToast('Gagal memuat karya: ' + e.message);
        }
    }
    async function form(id) {
        let w = { title: '', division: 'jurnalistik', category: 'article', label: 'ARTICLE', desc: '', link: '#', demo: '#', repo: '#', year: '', order: 0, visible: true, show_soon: true };
        if (id) {
            try {
                w = (await get('{{ url('dashboard/works') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        if (!A.openModal(id ? 'Ubah karya' : 'Karya baru', `
            <div id="mErr"></div>
            <label for="fTitle">Judul</label><input id="fTitle" value="${esc(w.title || '')}" required maxlength="200">
            <div class="grid2"><div><label for="fDiv2">Divisi</label><select id="fDiv2"><option value="jurnalistik">Jurnalistik</option><option value="desain">Desain Grafis</option><option value="programming">Programming</option></select></div>
            <div><label for="fYear">Tahun</label><input id="fYear" value="${esc(w.year || '')}" maxlength="10" placeholder="2026"></div></div>
            <div class="grid2"><div><label for="fCat">Kategori</label><input id="fCat" value="${esc(w.category || '')}" maxlength="30"></div>
            <div><label for="fLabel">Label</label><input id="fLabel" value="${esc(w.label || '')}" maxlength="30"></div></div>
            <label for="fDesc">Deskripsi</label><textarea id="fDesc">${esc(w.desc || '')}</textarea>
            <label for="fLink">Tautan karya (# bila belum ada)</label><input id="fLink" value="${esc(w.link || '#')}" maxlength="255">
            <div class="grid2"><div><label for="fDemo">Demo (programming)</label><input id="fDemo" value="${esc(w.demo || '#')}" maxlength="255"></div>
            <div><label for="fRepo">Repo (programming)</label><input id="fRepo" value="${esc(w.repo || '#')}" maxlength="255"></div></div>
            <label class="checkline" for="fShowSoon" style="display:inline-flex;margin:12px 0 0"><input id="fShowSoon" type="checkbox" checked> Tampilkan tag "Segera hadir" (programming tanpa Demo/Repo)</label>
            <div class="grid2"><div><label for="fOrder">Urutan tampil</label><input id="fOrder" type="number" min="0" max="10000" value="${esc(w.order ?? 0)}"></div>
            <div><label for="fVis">Status</label><select id="fVis"><option value="1">Tampil publik</option><option value="0">Sembunyi</option></select></div></div>
            <label for="fImg">Gambar (jpg/png/webp, maks 2 MB, semua divisi landscape 16:10 ideal 1600×1000, objek penting di tengah)</label><input id="fImg" type="file" accept=".jpg,.jpeg,.png,.webp">
            <div id="workImagePreview">${w.image ? `<img src="${esc(imgUrl(w))}" alt="Pratinjau gambar karya" width="800" height="500" style="width:100%;max-height:180px;object-fit:cover;object-position:${Number(w.focal_x ?? 50)}% ${Number(w.focal_y ?? 50)}%;transform:scale(${Number(w.focal_zoom ?? 1)});transform-origin:${Number(w.focal_x ?? 50)}% ${Number(w.focal_y ?? 50)}%;border-radius:12px">` : ''}</div>
            <label for="fImageAlt">Deskripsi gambar (alt)</label><input id="fImageAlt" value="${esc(w.image_alt || '')}" maxlength="255">
            <div class="grid2"><div><label for="fFocalX">Fokus horizontal: <output id="fFocalXValue">${Number(w.focal_x ?? 50)}%</output></label><input id="fFocalX" type="range" min="0" max="100" value="${Number(w.focal_x ?? 50)}"></div>
            <div><label for="fFocalY">Fokus vertikal: <output id="fFocalYValue">${Number(w.focal_y ?? 50)}%</output></label><input id="fFocalY" type="range" min="0" max="100" value="${Number(w.focal_y ?? 50)}"></div></div>
            <div><label for="fFocalZoom">Zoom / perbesar gambar: <output id="fFocalZoomValue">${Math.round(Number(w.focal_zoom ?? 1) * 100)}%</output></label><input id="fFocalZoom" type="range" min="100" max="250" step="5" value="${Math.round(Number(w.focal_zoom ?? 1) * 100)}"></div>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('fDiv2').value = w.division || 'jurnalistik';
        document.getElementById('fVis').value = w.visible === false ? '0' : '1';
        document.getElementById('fShowSoon').checked = w.show_soon === undefined || w.show_soon === null ? true : !(w.show_soon === false || Number(w.show_soon) === 0);
        const updateFocalPreview = () => {
            const x = document.getElementById('fFocalX').value;
            const y = document.getElementById('fFocalY').value;
            const z = Number(document.getElementById('fFocalZoom').value) / 100;
            document.getElementById('fFocalXValue').value = `${x}%`;
            document.getElementById('fFocalYValue').value = `${y}%`;
            document.getElementById('fFocalZoomValue').value = `${Math.round(z * 100)}%`;
            const preview = document.querySelector('#workImagePreview img');
            if (preview) {
                preview.style.objectPosition = `${x}% ${y}%`;
                preview.style.transformOrigin = `${x}% ${y}%`;
                preview.style.transform = `scale(${z})`;
            }
        };
        document.getElementById('fFocalX').addEventListener('input', updateFocalPreview);
        document.getElementById('fFocalY').addEventListener('input', updateFocalPreview);
        document.getElementById('fFocalZoom').addEventListener('input', updateFocalPreview);
        document.getElementById('fImg').addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            document.getElementById('workImagePreview').innerHTML = `<img src="${url}" alt="Pratinjau gambar karya" width="800" height="500" style="width:100%;max-height:180px;object-fit:cover;border-radius:12px">`;
            updateFocalPreview();
        });
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const fd = new FormData();
            fd.append('title', document.getElementById('fTitle').value.trim());
            fd.append('division', document.getElementById('fDiv2').value);
            fd.append('category', document.getElementById('fCat').value.trim());
            fd.append('label', document.getElementById('fLabel').value.trim());
            fd.append('desc', document.getElementById('fDesc').value.trim());
            fd.append('link', document.getElementById('fLink').value.trim() || '#');
            fd.append('demo', document.getElementById('fDemo').value.trim() || '#');
            fd.append('repo', document.getElementById('fRepo').value.trim() || '#');
            fd.append('year', document.getElementById('fYear').value.trim());
            fd.append('order', document.getElementById('fOrder').value || 0);
            fd.append('visible', document.getElementById('fVis').value);
            fd.append('show_soon', document.getElementById('fShowSoon').checked ? '1' : '0');
            fd.append('image_alt', document.getElementById('fImageAlt').value.trim());
            fd.append('focal_x', document.getElementById('fFocalX').value);
            fd.append('focal_y', document.getElementById('fFocalY').value);
            fd.append('focal_zoom', Number(document.getElementById('fFocalZoom').value) / 100);
            const im = document.getElementById('fImg').files[0];
            if (im) fd.append('image_file', im);
            try {
                if (id) { fd.append('_method', 'PUT'); await sendForm('{{ url('dashboard/works') }}/' + id, 'POST', fd); }
                else await sendForm('{{ url('dashboard/works') }}', 'POST', fd);
                A.closeModal(); A.showToast('Tersimpan.'); load();
            } catch (e) { A.showFormErrors('mErr', e.fields, e.message); }
            finally { btn.disabled = false; }
        };
    }
    A.action('new', async () => form(0));
    A.action('edit', async (id) => form(+id));
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus karya?', message: 'Karya dihapus dari daftar publik.' }))) return;
        await send('{{ url('dashboard/works') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        load();
    });
    A.action('prev', async () => { page--; await load(); });
    A.action('next', async () => { page++; await load(); });
    ['fQ', 'fDiv', 'fStat'].forEach(i => document.getElementById(i).addEventListener('input', () => { page = 1; load(); }));
    load();
})();
</script>
@endsection