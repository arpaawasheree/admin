@extends('layouts.admin')
@section('title', 'FAQ & Info')

@section('content')
<div class="panel">
    <div class="toolbar">
        <input id="fQ" type="search" placeholder="Cari pertanyaan..." aria-label="Cari FAQ">
        <button class="btn btn-primary" type="button" data-action="new-faq">+ Pertanyaan</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar FAQ">
        <thead><tr><th>Urutan</th><th>Pertanyaan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="faqRows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<div class="panel">
    <div class="toolbar">
        <strong style="font-size:1.05rem">Banner pengumuman</strong>
        <span style="flex:1"></span>
        <button class="btn btn-primary btn-sm" type="button" data-action="new-ann">+ Pengumuman</button>
    </div>
    <p class="muted" style="font-size:.84rem;margin:0 0 12px">Tampil di situs publik bila aktif dan kini berada dalam tanggal mulai-berakhir.</p>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar pengumuman">
        <thead><tr><th>Judul</th><th>Periode</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="annRows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, esc, fmtTanggal } = A;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    // ---- FAQ ----
    async function loadFaq() {
        try {
            const d = await get('{{ route('dashboard.faqs.index') }}?q=' + encodeURIComponent(document.getElementById('fQ').value));
            const rows = d.data.data || d.data || [];
            document.getElementById('faqRows').innerHTML = rows.map((f, i) =>
                `<tr><td><small>#${esc(f.order ?? i)}</small><br><button type="button" class="btn btn-glass btn-sm" data-action="up" data-id="${f.id}" aria-label="Naik">↑</button> <button type="button" class="btn btn-glass btn-sm" data-action="down" data-id="${f.id}" aria-label="Turun">↓</button></td>`
                + `<td><strong>${esc(f.q)}</strong><br><small class="muted">${esc((f.a || '').slice(0, 120))}</small></td>`
                + `<td><span class="tag ${f.visible ? 'ok' : ''}">${f.visible ? 'tampil' : 'sembunyi'}</span></td>`
                + `<td><button type="button" class="btn btn-glass btn-sm" data-action="edit-faq" data-id="${f.id}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="del-faq" data-id="${f.id}">Hapus</button></td></tr>`
            ).join('') || '<tr><td colspan="4" class="muted">Tidak ada FAQ.</td></tr>';
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('faqRows').innerHTML = `<tr><td colspan="4" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat FAQ: ' + e.message);
        }
    }
    async function faqForm(id) {
        let f = { q: '', a: '', order: 0, visible: true };
        if (id) {
            try {
                f = (await get('{{ url('dashboard/faqs') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        if (!A.openModal(id ? 'Ubah pertanyaan' : 'Pertanyaan baru', `
            <div id="mErr"></div>
            <label for="fPert">Pertanyaan</label><input id="fPert" value="${esc(f.q || '')}" required maxlength="500">
            <label for="fJawab">Jawaban</label><textarea id="fJawab">${esc(f.a || '')}</textarea>
            <div class="grid2"><div><label for="fOrder">Urutan</label><input id="fOrder" type="number" min="0" value="${esc(f.order ?? 0)}"></div>
            <div><label for="fVis">Status</label><select id="fVis"><option value="1">Tampil</option><option value="0">Sembunyi</option></select></div></div>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('fVis').value = f.visible === false ? '0' : '1';
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const body = { q: document.getElementById('fPert').value.trim(), a: document.getElementById('fJawab').value.trim(), order: +document.getElementById('fOrder').value || 0, visible: document.getElementById('fVis').value === '1' };
            try {
                if (id) await send('{{ url('dashboard/faqs') }}/' + id, 'PUT', body);
                else await send('{{ url('dashboard/faqs') }}', 'POST', body);
                A.closeModal(); A.showToast('Tersimpan.'); loadFaq();
            } catch (e) {
                A.showFormErrors('mErr', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    // ---- Pengumuman ----
    async function loadAnn() {
        try {
            const d = await get('{{ route('dashboard.announcements.index') }}');
            const rows = d.data.data || d.data || [];
            document.getElementById('annRows').innerHTML = rows.map(a =>
                `<tr><td><strong>${esc(a.title)}</strong>${a.message ? `<br><small class="muted">${esc(a.message.slice(0, 100))}</small>` : ''}</td>`
                + `<td><small>${a.starts_at ? esc(fmtTanggal(a.starts_at)) : '-'} sampai ${a.ends_at ? esc(fmtTanggal(a.ends_at)) : '-'}</small></td>`
                + `<td><span class="tag ${a.is_active ? 'ok' : ''}">${a.is_active ? 'aktif' : 'nonaktif'}</span></td>`
                + `<td><button type="button" class="btn btn-glass btn-sm" data-action="edit-ann" data-id="${a.id}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="del-ann" data-id="${a.id}">Hapus</button></td></tr>`
            ).join('') || '<tr><td colspan="4" class="muted">Tidak ada pengumuman.</td></tr>';
        } catch (e) {
            if (String(e.message) === 'auth' || /403|izin/i.test(e.message)) {
                document.getElementById('annRows').innerHTML = '<tr><td colspan="4" class="muted">Butuh izin announcements.manage.</td></tr>';
                return;
            }
            document.getElementById('annRows').innerHTML = `<tr><td colspan="4" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat pengumuman: ' + e.message);
        }
    }
    async function annForm(id) {
        let a = { title: '', message: '', link: '', starts_at: '', ends_at: '', is_active: true, order: 0 };
        if (id) {
            try {
                a = (await get('{{ url('dashboard/announcements') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        if (!A.openModal(id ? 'Ubah pengumuman' : 'Pengumuman baru', `
            <div id="mErr2"></div>
            <label for="aTitle">Judul</label><input id="aTitle" value="${esc(a.title || '')}" required maxlength="200">
            <label for="aMsg">Isi singkat</label><textarea id="aMsg">${esc(a.message || '')}</textarea>
            <label for="aLink">Tautan (opsional)</label><input id="aLink" value="${esc(a.link || '')}" maxlength="255" placeholder="#">
            <div class="grid2"><div><label for="aStart">Mulai</label><input id="aStart" type="datetime-local" value="${esc((a.starts_at || '').slice(0, 16))}"></div>
            <div><label for="aEnd">Berakhir</label><input id="aEnd" type="datetime-local" value="${esc((a.ends_at || '').slice(0, 16))}"></div></div>
            <div><label for="aAktif">Status</label><select id="aAktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('aAktif').value = a.is_active === false ? '0' : '1';
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const body = { title: document.getElementById('aTitle').value.trim(), message: document.getElementById('aMsg').value.trim() || null, link: document.getElementById('aLink').value.trim() || null, starts_at: document.getElementById('aStart').value || null, ends_at: document.getElementById('aEnd').value || null, is_active: document.getElementById('aAktif').value === '1' };
            try {
                if (id) await send('{{ url('dashboard/announcements') }}/' + id, 'PUT', body);
                else await send('{{ url('dashboard/announcements') }}', 'POST', body);
                A.closeModal(); A.showToast('Tersimpan.'); loadAnn();
            } catch (e) {
                A.showFormErrors('mErr2', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    A.action('new-faq', async () => faqForm(0));
    A.action('edit-faq', async (id) => faqForm(+id));
    A.action('del-faq', async (id) => {
        if (!(await A.confirm({ title: 'Hapus pertanyaan?', message: 'FAQ dihapus dari situs publik.' }))) return;
        await send('{{ url('dashboard/faqs') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        loadFaq();
    });
    A.action('up', async (id) => {
        await send('{{ url('dashboard/faqs') }}/' + id + '/move', 'PATCH', { direction: 'up' });
        loadFaq();
    });
    A.action('down', async (id) => {
        await send('{{ url('dashboard/faqs') }}/' + id + '/move', 'PATCH', { direction: 'down' });
        loadFaq();
    });
    A.action('new-ann', async () => annForm(0));
    A.action('edit-ann', async (id) => annForm(+id));
    A.action('del-ann', async (id) => {
        if (!(await A.confirm({ title: 'Hapus pengumuman?', message: 'Banner hilang dari situs publik.' }))) return;
        await send('{{ url('dashboard/announcements') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        loadAnn();
    });
    document.getElementById('fQ').addEventListener('input', loadFaq);
    loadFaq(); loadAnn();
})();
</script>
@endsection
