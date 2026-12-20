@extends('layouts.admin')
@section('title', 'Anggota')

@section('content')
<div class="panel">
    <div class="toolbar">
        <input id="fQ" type="search" placeholder="Cari nama/jabatan..." aria-label="Cari anggota">
        <select id="fDiv" aria-label="Filter divisi">
            <option value="">Semua divisi</option>
            <option>Jurnalistik</option>
            <option>Desain Grafis</option>
            <option>Programming</option>
        </select>
        <select id="fStat" aria-label="Filter status">
            <option value="">Tampil + sembunyi</option>
            <option value="active">Tampil</option>
            <option value="hidden">Sembunyi</option>
        </select>
        <button class="btn btn-primary" type="button" data-action="new">+ Anggota</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar anggota">
        <thead><tr><th>Foto</th><th>Nama</th><th>Divisi</th><th>Jabatan</th><th>Angkatan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="rows"><tr><td colspan="7" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="pager" class="pager"></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, sendForm, esc, storageUrl } = A;
    let page = 1;
    const photoUrl = (m) => {
        if (!m.image) return '';
        if (/^(https?:|images\/)/.test(m.image)) return '/' + String(m.image).replace(/^\//, '');
        return storageUrl(m.image);
    };
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    async function load() {
        try {
            const q = new URLSearchParams({ page, q: document.getElementById('fQ').value, division: document.getElementById('fDiv').value, status: document.getElementById('fStat').value });
            const d = await get('{{ route('dashboard.members.index') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('rows').innerHTML = rows.map(m => {
                const img = photoUrl(m);
                return `<tr><td>${img ? `<img src="${esc(img)}" alt="${esc(m.image_alt || '')}" width="48" height="48" style="object-fit:cover;object-position:${Number(m.focal_x ?? 50)}% ${Number(m.focal_y ?? 50)}%;border-radius:50%" loading="lazy" onerror="this.style.display='none'">` : '<span class="muted">-</span>'}</td>`
                    + `<td><strong>${esc(m.name)}</strong>${m.ig ? `<br><small class="muted">@${esc(m.ig)}</small>` : ''}</td>`
                    + `<td><small>${esc(m.division || '-')}</small></td><td><small>${esc(m.role || '-')}</small></td>`
                    + `<td><small>${esc(m.batch || '-')}</small></td>`
                    + `<td><span class="tag ${m.visible ? 'ok' : ''}">${m.visible ? 'tampil' : 'sembunyi'}</span></td>`
                    + `<td><button type="button" class="btn btn-glass btn-sm" data-action="edit" data-id="${m.id}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${m.id}">Hapus</button></td></tr>`;
            }).join('') || '<tr><td colspan="7" class="muted">Tidak ada anggota.</td></tr>';
            const p = d.data;
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>`
                + `<button type="button" class="btn btn-glass btn-sm" data-action="next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="7" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat anggota: ' + e.message);
        }
    }
    async function form(id) {
        let m = { name: '', division: '', role: 'Anggota', ig: '', batch: '', order: 0, visible: true };
        if (id) {
            try {
                m = (await get('{{ url('dashboard/members') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        if (!A.openModal(id ? 'Ubah anggota' : 'Anggota baru', `
            <div id="mErr"></div>
            <label for="fName">Nama</label><input id="fName" value="${esc(m.name || '')}" required maxlength="120">
            <div class="grid2"><div><label for="fDiv2">Divisi</label><select id="fDiv2"><option>Jurnalistik</option><option>Desain Grafis</option><option>Programming</option></select></div>
            <div><label for="fRole">Jabatan</label><input id="fRole" value="${esc(m.role || 'Anggota')}" maxlength="60"></div></div>
            <div class="grid2"><div><label for="fIg">Instagram (tanpa @)</label><input id="fIg" value="${esc(m.ig || '')}" maxlength="60"></div>
            <div><label for="fBatch">Angkatan</label><input id="fBatch" value="${esc(m.batch || '')}" maxlength="10" placeholder="17"></div></div>
            <div class="grid2"><div><label for="fOrder">Urutan tampil</label><input id="fOrder" type="number" min="0" max="10000" value="${esc(m.order ?? 0)}"></div>
            <div><label for="fVis">Status</label><select id="fVis"><option value="1">Tampil publik</option><option value="0">Sembunyi</option></select></div></div>
            <label for="fPhoto">Foto (jpg/png/webp, maks 2 MB, portrait 3:4 ideal 960×1280)</label><input id="fPhoto" type="file" accept=".jpg,.jpeg,.png,.webp">
            <div id="memberImagePreview">${m.image ? `<img src="${esc(photoUrl(m))}" alt="Pratinjau foto anggota" width="128" height="160" style="width:128px;height:160px;object-fit:cover;object-position:${Number(m.focal_x ?? 50)}% ${Number(m.focal_y ?? 50)}%;border-radius:12px">` : ''}</div>
            <label for="fImageAlt">Deskripsi foto (alt)</label><input id="fImageAlt" value="${esc(m.image_alt || '')}" maxlength="255">
            <div class="grid2"><div><label for="fFocalX">Fokus horizontal: <output id="fFocalXValue">${Number(m.focal_x ?? 50)}%</output></label><input id="fFocalX" type="range" min="0" max="100" value="${Number(m.focal_x ?? 50)}"></div>
            <div><label for="fFocalY">Fokus vertikal: <output id="fFocalYValue">${Number(m.focal_y ?? 50)}%</output></label><input id="fFocalY" type="range" min="0" max="100" value="${Number(m.focal_y ?? 50)}"></div></div>
            <label for="fBio">Deskripsi singkat (opsional, maks 500)</label><textarea id="fBio" maxlength="500" style="min-height:70px">${esc(m.bio || '')}</textarea>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka: komponen modal tidak lengkap. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('fDiv2').value = m.division || 'Jurnalistik';
        document.getElementById('fVis').value = m.visible === false ? '0' : '1';
        const updateFocalPreview = () => {
            const x = document.getElementById('fFocalX').value;
            const y = document.getElementById('fFocalY').value;
            document.getElementById('fFocalXValue').value = `${x}%`;
            document.getElementById('fFocalYValue').value = `${y}%`;
            const preview = document.querySelector('#memberImagePreview img');
            if (preview) preview.style.objectPosition = `${x}% ${y}%`;
        };
        document.getElementById('fFocalX').addEventListener('input', updateFocalPreview);
        document.getElementById('fFocalY').addEventListener('input', updateFocalPreview);
        document.getElementById('fPhoto').addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (!file) return;
            const url = URL.createObjectURL(file);
            document.getElementById('memberImagePreview').innerHTML = `<img src="${url}" alt="Pratinjau foto anggota" width="128" height="160" style="width:128px;height:160px;object-fit:cover;border-radius:12px">`;
        });
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const fd = new FormData();
            fd.append('name', document.getElementById('fName').value.trim());
            fd.append('division', document.getElementById('fDiv2').value);
            fd.append('role', document.getElementById('fRole').value.trim() || 'Anggota');
            fd.append('ig', document.getElementById('fIg').value.trim());
            fd.append('batch', document.getElementById('fBatch').value.trim());
            fd.append('order', document.getElementById('fOrder').value || 0);
            fd.append('visible', document.getElementById('fVis').value);
            fd.append('bio', document.getElementById('fBio').value.trim());
            fd.append('image_alt', document.getElementById('fImageAlt').value.trim());
            fd.append('focal_x', document.getElementById('fFocalX').value);
            fd.append('focal_y', document.getElementById('fFocalY').value);
            const ph = document.getElementById('fPhoto').files[0];
            if (ph) fd.append('photo', ph);
            try {
                if (id) { fd.append('_method', 'PUT'); await sendForm('{{ url('dashboard/members') }}/' + id, 'POST', fd); }
                else await sendForm('{{ url('dashboard/members') }}', 'POST', fd);
                A.closeModal(); A.showToast('Tersimpan.'); load();
            } catch (e) {
                A.showFormErrors('mErr', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    A.action('new', async () => form(0));
    A.action('edit', async (id) => form(+id));
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus anggota?', message: 'Profil publik anggota ini dihapus permanen. Akun login tidak terpengaruh.' }))) return;
        const fd = new FormData();
        fd.append('_method', 'DELETE');
        await sendForm('{{ url('dashboard/members') }}/' + id, 'POST', fd);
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
