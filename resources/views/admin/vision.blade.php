@extends('layouts.admin')
@section('title', 'Visi & Misi')

@section('content')
<div class="panel">
    <div class="toolbar">
        <strong style="font-size:1.05rem">Daftar Visi</strong>
        <span style="flex:1"></span>
        <button class="btn btn-primary btn-sm" type="button" data-action="new-visi">+ Visi</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar visi">
        <thead><tr><th>Urutan</th><th>Judul</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="visiRows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<div class="panel">
    <div class="toolbar">
        <strong style="font-size:1.05rem">Daftar Misi</strong>
        <span style="flex:1"></span>
        <button class="btn btn-primary btn-sm" type="button" data-action="new-misi">+ Misi</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar misi">
        <thead><tr><th>Urutan</th><th>Judul</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody id="misiRows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<div class="panel">
    <strong style="font-size:1.05rem">Pesan Ketua Umum</strong>
    <p class="muted" style="font-size:.84rem;margin:6px 0 12px">Pastikan kutipan sudah disetujui yang bersangkutan.</p>
    <div id="mErrChair"></div>
    <label for="cQuote">Kutipan (maks 400)</label><textarea id="cQuote" maxlength="400"></textarea>
    <p class="muted" style="font-size:.78rem;margin:4px 0 0"><span id="cQuoteCount">0</span>/400</p>
    <div class="grid2">
        <div><label for="cName">Nama (maks 80)</label><input id="cName" maxlength="80"></div>
        <div><label for="cTitle">Jabatan + periode (maks 120)</label><input id="cTitle" maxlength="120"></div>
    </div>
    <label class="checkline" style="margin-top:12px"><input type="checkbox" id="cVisible"> Tampilkan di situs</label>
    <div style="margin-top:12px"><button class="btn btn-primary" type="button" data-action="save-chair">Simpan pesan ketua</button></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil — jangan didestruktur.
    const A = window.Admin;
    const { get, send, esc } = A;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    function rowsHtml(rows, type) {
        return rows.map((v, i) =>
            `<tr><td><small>#${esc(v.order ?? i)}</small><br><button type="button" class="btn btn-glass btn-sm" data-action="up" data-id="${v.id}" aria-label="Naik">↑</button> <button type="button" class="btn btn-glass btn-sm" data-action="down" data-id="${v.id}" aria-label="Turun">↓</button></td>`
            + `<td><strong>${esc(v.headline)}</strong><br><small class="muted">${esc((v.body || '').slice(0, 100))}</small></td>`
            + `<td><span class="tag ${v.visible ? 'ok' : ''}">${v.visible ? 'tampil' : 'sembunyi'}</span></td>`
            + `<td><button type="button" class="btn btn-glass btn-sm" data-action="edit" data-id="${v.id}" data-type="${type}">Ubah</button> <button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${v.id}">Hapus</button></td></tr>`
        ).join('') || `<tr><td colspan="4" class="muted">Belum ada ${type}.</td></tr>`;
    }
    async function load() {
        try {
            const d = await get('{{ route('dashboard.vision.index') }}?per_page=100');
            const rows = d.data.data || d.data || [];
            document.getElementById('visiRows').innerHTML = rowsHtml(rows.filter(v => v.type === 'visi'), 'visi');
            document.getElementById('misiRows').innerHTML = rowsHtml(rows.filter(v => v.type === 'misi'), 'misi');
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('visiRows').innerHTML = `<tr><td colspan="4" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat visi & misi: ' + e.message);
        }
        try {
            const c = (await get('{{ route('dashboard.vision.chair') }}')).data || {};
            document.getElementById('cQuote').value = c.quote || '';
            document.getElementById('cName').value = c.name || '';
            document.getElementById('cTitle').value = c.title || '';
            document.getElementById('cVisible').checked = c.visible !== false;
            countQuote();
        } catch (e) {
            if (String(e.message) !== 'auth') A.showToast('Gagal memuat pesan ketua: ' + e.message);
        }
    }
    function countQuote() {
        document.getElementById('cQuoteCount').textContent = document.getElementById('cQuote').value.length;
    }
    document.getElementById('cQuote').addEventListener('input', countQuote);
    function countModal(prefix, headMax, bodyMax) {
        const h = document.getElementById(prefix + 'Head'), b = document.getElementById(prefix + 'Body');
        const hc = document.getElementById(prefix + 'HeadCount'), bc = document.getElementById(prefix + 'BodyCount');
        const upd = () => { hc.textContent = h.value.length; bc.textContent = b.value.length; };
        h.addEventListener('input', upd); b.addEventListener('input', upd);
        upd();
    }
    async function form(type, id) {
        let v = { type, headline: '', body: '', order: 0, visible: true };
        if (id) {
            try {
                v = (await get('{{ url('dashboard/vision') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        if (!A.openModal(id ? 'Ubah ' + type : type.charAt(0).toUpperCase() + type.slice(1) + ' baru', `
            <div id="mErr"></div>
            <label for="fHead">Judul (maks 100)</label><input id="fHead" value="${esc(v.headline || '')}" required maxlength="100">
            <p class="muted" style="font-size:.78rem;margin:4px 0 0"><span id="fHeadCount">0</span>/100</p>
            <label for="fBody">Isi (maks 240, muat 1-3 baris di kartu)</label><textarea id="fBody" maxlength="240">${esc(v.body || '')}</textarea>
            <p class="muted" style="font-size:.78rem;margin:4px 0 0"><span id="fBodyCount">0</span>/240</p>
            <div class="grid2"><div><label for="fOrder">Urutan</label><input id="fOrder" type="number" min="0" value="${esc(v.order ?? 0)}"></div>
            <div><label for="fVis">Status</label><select id="fVis"><option value="1">Tampil</option><option value="0">Sembunyi</option></select></div></div>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('fVis').value = v.visible === false ? '0' : '1';
        countModal('f', 100, 240);
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const body = { type: v.type || type, headline: document.getElementById('fHead').value.trim(), body: document.getElementById('fBody').value.trim(), order: +document.getElementById('fOrder').value || 0, visible: document.getElementById('fVis').value === '1' };
            try {
                if (id) await send('{{ url('dashboard/vision') }}/' + id, 'PUT', body);
                else await send('{{ url('dashboard/vision') }}', 'POST', body);
                A.closeModal(); A.showToast('Tersimpan.'); load();
            } catch (e) {
                A.showFormErrors('mErr', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    A.action('new-visi', async () => form('visi', 0));
    A.action('new-misi', async () => form('misi', 0));
    A.action('edit', async (id, btn) => form(btn.dataset.type || 'misi', +id));
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus item?', message: 'Kartu hilang dari situs publik.' }))) return;
        await send('{{ url('dashboard/vision') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        load();
    });
    A.action('up', async (id) => {
        await send('{{ url('dashboard/vision') }}/' + id + '/move', 'PATCH', { direction: 'up' });
        load();
    });
    A.action('down', async (id) => {
        await send('{{ url('dashboard/vision') }}/' + id + '/move', 'PATCH', { direction: 'down' });
        load();
    });
    A.action('save-chair', async (id, btn) => {
        btn.disabled = true;
        try {
            await send('{{ route('dashboard.vision.chair.update') }}', 'PUT', {
                quote: document.getElementById('cQuote').value.trim(),
                name: document.getElementById('cName').value.trim(),
                title: document.getElementById('cTitle').value.trim(),
                visible: document.getElementById('cVisible').checked,
            });
            A.showToast('Pesan ketua tersimpan.');
        } catch (e) {
            A.showFormErrors('mErrChair', e.fields, e.message);
        } finally {
            btn.disabled = false;
        }
    });
    load();
})();
</script>
@endsection
