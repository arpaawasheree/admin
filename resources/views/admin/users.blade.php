@extends('layouts.admin')
@section('title', 'Akun & Level')

@section('content')
<div class="grid2" id="levelCards" style="margin-bottom:14px"></div>

<div class="panel">
    <div class="toolbar">
        <input id="fQ" type="search" placeholder="Cari username/nama..." aria-label="Cari akun">
        <select id="fLevel" aria-label="Filter level">
            <option value="">Semua level</option>
            <option value="developer">Developer</option>
            <option value="penanggung-jawab">Penanggung Jawab</option>
            <option value="member">Member</option>
        </select>
        <select id="fDiv" aria-label="Filter divisi">
            <option value="">Semua divisi</option>
            <option>Jurnalistik</option>
            <option>Desain Grafis</option>
            <option>Programming</option>
        </select>
        <select id="fStat" aria-label="Filter status">
            <option value="">Aktif + nonaktif</option>
            <option value="active">Aktif</option>
            <option value="inactive">Nonaktif</option>
        </select>
        <button class="btn btn-primary" type="button" data-action="new">+ Akun</button>
        <a class="btn btn-glass" id="btnExport" href="{{ route('dashboard.users.export') }}">Ekspor CSV</a>
        <button class="btn btn-glass" type="button" data-action="import">Impor CSV</button>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar akun">
        <thead><tr><th>Username</th><th>Nama</th><th>Level</th><th>Divisi</th><th>Status</th><th>Login terakhir</th><th>Aksi</th></tr></thead>
        <tbody id="rows"><tr><td colspan="7" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div id="pager" style="margin-top:12px;display:flex;gap:8px"></div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, sendForm, esc, fmtTanggal } = A;
    let page = 1, roles = [];
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    const LEVEL_SLUGS = ['developer', 'penanggung-jawab', 'member'];
    async function loadLevels() {
        try {
            const d = await get('{{ route('dashboard.roles.index') }}');
            roles = d.data || [];
            const counts = {};
            for (const r of roles.filter(x => LEVEL_SLUGS.includes(x.slug))) {
                try {
                    const c = await get('{{ route('dashboard.users.index') }}?level=' + encodeURIComponent(r.slug) + '&per_page=1');
                    counts[r.slug] = c.data.total ?? 0;
                } catch (e) { counts[r.slug] = '?'; }
            }
            document.getElementById('levelCards').innerHTML = roles.filter(x => LEVEL_SLUGS.includes(x.slug)).map(r =>
                `<div class="card"><h3>Level ${esc(r.name)}</h3><p class="big">${counts[r.slug] ?? 0}</p><p class="muted">${esc(r.label || '')}</p></div>`
            ).join('');
        } catch (e) {
            if (String(e.message) !== 'auth') A.showToast('Gagal memuat kartu level: ' + e.message);
        }
    }
    async function load() {
        try {
            if (!roles.length) roles = (await get('{{ route('dashboard.roles.index') }}')).data || [];
            const q = new URLSearchParams({ page, q: document.getElementById('fQ').value, level: document.getElementById('fLevel').value, division: document.getElementById('fDiv').value, status: document.getElementById('fStat').value });
            const d = await get('{{ route('dashboard.users.index') }}?' + q.toString());
            const rows = d.data.data || [];
            document.getElementById('rows').innerHTML = rows.map(u =>
                `<tr><td><strong>${esc(u.username || '-')}</strong></td><td>${esc(u.name)}<br><small class="muted">${esc(u.email || '')}</small></td><td>${esc((u.role && u.role.name) || '-')}</td><td><small>${esc(u.division || '-')}</small></td><td><span class="tag">${u.is_active ? 'aktif' : 'nonaktif'}</span></td><td><small>${u.last_login_at ? esc(fmtTanggal(u.last_login_at)) : '-'}</small></td><td><button type="button" class="btn btn-glass btn-sm" data-action="edit" data-id="${u.id}">Ubah</button> <button type="button" class="btn btn-glass btn-sm" data-action="reset" data-id="${u.id}">Reset</button> <button type="button" class="btn btn-danger btn-sm" data-action="del" data-id="${u.id}">Hapus</button></td></tr>`
            ).join('') || '<tr><td colspan="7" class="muted">Tidak ada akun.</td></tr>';
            const p = d.data;
            document.getElementById('pager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>
                 <button type="button" class="btn btn-glass btn-sm" data-action="next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="7" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat akun: ' + e.message);
        }
    }
    async function form(id) {
        let u = { username: '', name: '', role_id: '', division: '', is_active: true };
        if (id) {
            try {
                u = (await get('{{ url('dashboard/users') }}/' + id)).data;
            } catch (e) {
                if (String(e.message) !== 'auth') A.showToast('Gagal membuka data: ' + e.message);
                return;
            }
        }
        const lvl = roles.filter(x => LEVEL_SLUGS.includes(x.slug));
        if (!A.openModal(id ? 'Ubah akun' : 'Akun baru', `
            <div id="mErr"></div>
            <label for="fUser">Username (huruf kecil, 3-30)</label><input id="fUser" value="${esc(u.username || '')}" required maxlength="30" placeholder="nama.akun">
            <label for="fName">Nama</label><input id="fName" value="${esc(u.name || '')}" required maxlength="120">
            <label for="fPass">Password ${id ? '(kosongkan bila tidak diganti)' : '(min 14 karakter)'}</label><input id="fPass" type="password" autocomplete="new-password" minlength="14" maxlength="100">
            <div class="grid2"><div><label for="fRole">Level</label><select id="fRole">${lvl.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('')}</select></div>
            <div><label for="fDiv2">Divisi (label saja)</label><select id="fDiv2"><option value="">Pilih divisi</option><option>Jurnalistik</option><option>Desain Grafis</option><option>Programming</option></select></div></div>
            <label class="checkline" style="margin-top:12px"><input type="checkbox" id="fAktif" ${u.is_active === false ? '' : 'checked'}> Akun aktif</label>
            <p class="muted" style="font-size:.8rem">Password bersifat per akun. Developer terakhir tidak boleh dinonaktifkan/diturunkan.</p>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        if (u.role_id) document.getElementById('fRole').value = u.role_id;
        if (u.division) document.getElementById('fDiv2').value = u.division;
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const body = { username: document.getElementById('fUser').value.trim(), name: document.getElementById('fName').value.trim(), role_id: +document.getElementById('fRole').value, division: document.getElementById('fDiv2').value || null, is_active: document.getElementById('fAktif').checked };
            const pw = document.getElementById('fPass').value;
            if (pw) body.password = pw;
            try {
                if (id) await send('{{ url('dashboard/users') }}/' + id, 'PUT', body);
                else await send('{{ url('dashboard/users') }}', 'POST', body);
                A.closeModal(); A.showToast('Tersimpan.'); load(); loadLevels();
            } catch (e) {
                A.showFormErrors('mErr', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    async function resetForm(id, username) {
        if (!A.openModal('Reset password: ' + username, `
            <div id="mErr3"></div>
            <p class="muted" style="font-size:.85rem">Password baru langsung permanen. Sampaikan ke pemilik akun.</p>
            <label for="rPass">Password baru (min 14 karakter)</label><input id="rPass" type="password" autocomplete="new-password" minlength="14" maxlength="100">
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Reset</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            try {
                await send('{{ url('dashboard/users') }}/' + id + '/reset-password', 'POST', { password: document.getElementById('rPass').value });
                A.closeModal(); A.showToast('Password di-reset. Sampaikan ke pemilik akun.');
                load();
            } catch (e) {
                A.showFormErrors('mErr3', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    A.action('new', async () => form(0));
    A.action('edit', async (id) => form(+id));
    A.action('del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus akun?', message: 'Akun dihapus permanen. Developer terakhir dilindungi server.' }))) return;
        await send('{{ url('dashboard/users') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        load(); loadLevels();
    });
    A.action('reset', async (id, btn) => {
        const username = btn.closest('tr')?.querySelector('strong')?.textContent || '';
        resetForm(+id, username);
    });
    A.action('prev', async () => { page--; await load(); });
    A.action('next', async () => { page++; await load(); });
    A.action('import', async () => {
        if (!A.openModal('Impor CSV akun', `
            <p class="muted" style="font-size:.85rem">Format: username,nama,level,divisi (maks 1 MB, 500 baris, UTF-8).</p>
            <label for="impFile">File CSV</label><input id="impFile" type="file" accept=".csv,text/csv">
            <div id="impPrev" style="margin-top:12px;max-height:300px;overflow:auto"></div>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-glass" id="mPrev" type="button">Pratinjau</button><button class="btn btn-primary" id="mGo" type="button" disabled>Konfirmasi impor</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        let previewRows = [];
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mPrev').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const f = document.getElementById('impFile').files[0];
            if (!f) { A.showToast('Pilih dulu file CSV.'); btn.disabled = false; return; }
            const fd = new FormData(); fd.append('file', f);
            try {
                const r = await sendForm('{{ route('dashboard.users.import.preview') }}', 'POST', fd);
                previewRows = r.data || [];
                document.getElementById('impPrev').innerHTML = previewRows.map(x =>
                    `<p style="font-size:.82rem;${x.valid ? '' : 'color:#b42318'}">${x.valid ? '✓' : '✕'} baris ${x.baris}: <strong>${esc(x.username)}</strong> - ${esc(x.masalah.join('; ') || 'siap')}</p>`).join('');
                document.getElementById('mGo').disabled = !previewRows.some(x => x.valid);
            } catch (e) { A.showToast('Gagal pratinjau: ' + e.message); }
            finally { btn.disabled = false; }
        };
        document.getElementById('mGo').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const valid = previewRows.filter(x => x.valid).map(x => ({ username: x.username, nama: x.nama, level: x.level, divisi: x.divisi }));
            try {
                const r = await send('{{ route('dashboard.users.import.confirm') }}', 'POST', { rows: valid });
                const rows = r.data || [];
                const ok = rows.filter(x => x.status === 'ok').length;
                const temps = rows.filter(x => x.sementara).map(x => `<li><strong>${esc(x.username)}</strong>: <code>${esc(x.sementara)}</code></li>`).join('');
                A.showToast('Impor selesai: ' + ok + ' ok.' + (temps ? ' Catat password sebelum menutup!' : ''));
                if (temps) document.getElementById('impPrev').innerHTML = `<p style="font-size:.85rem"><strong>Password akun baru (tampil sekali):</strong></p><ul style="font-size:.85rem">${temps}</ul>`;
                else { A.closeModal(); load(); loadLevels(); }
            } catch (e) { A.showToast('Gagal impor: ' + e.message); }
            finally { btn.disabled = false; }
        };
    });
    ['fQ', 'fLevel', 'fDiv', 'fStat'].forEach(i => document.getElementById(i).addEventListener('input', () => { page = 1; load(); }));
    load(); loadLevels();
})();
</script>
@endsection
