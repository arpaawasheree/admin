@extends('layouts.admin')
@section('title', 'Pengaturan')

@section('content')
<div class="panel">
    <div class="toolbar" role="group" aria-label="Tab pengaturan">
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="umum" id="tabUmum">Umum</button>
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="pendaftaran" id="tabPendaftaran">Pendaftaran</button>
        <button class="btn btn-glass btn-sm" type="button" data-action="tab" data-id="keamanan" id="tabKeamanan">Keamanan (sesi aktif)</button>
    </div>
</div>

<div class="panel" id="panelUmum">
    <h2>Pengaturan umum</h2>
    <div id="setList"><p class="muted">Memuat...</p></div>
    <button class="btn btn-primary" type="button" data-action="save-settings" style="margin-top:14px">Simpan semua</button>
    <button class="btn btn-glass" type="button" data-action="reload-settings" style="margin-top:14px">Muat ulang (batalkan yang belum disimpan)</button>
</div>

<div class="panel" id="panelPendaftaran" hidden>
    <h2>Status pendaftaran</h2>
    <div class="card" style="display:grid;gap:10px">
        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
            <strong id="recState">Memuat...</strong>
            <span style="flex:1"></span>
            <a class="btn btn-glass btn-sm" href="{{ route('recruitment') }}" target="_blank" rel="noopener noreferrer">Lihat halaman publik</a>
        </div>
        <label class="checkline"><input type="checkbox" id="recOpen"> Buka pendaftaran</label>
        <div class="grid2">
            <div><label for="recStart">Jadwal buka otomatis (opsional)</label><input id="recStart" type="datetime-local"></div>
            <div><label for="recEnd">Jadwal tutup otomatis (opsional)</label><input id="recEnd" type="datetime-local"></div>
        </div>
        <div><button class="btn btn-primary btn-sm" type="button" data-action="save-rec">Simpan status & jadwal</button></div>
    </div>
    <p class="muted" style="font-size:.84rem">Tombol Gabung di beranda mengikuti status ini; bila ditutup pengunjung melihat pesan ditutup. Perubahan tercatat di Log.</p>
    <h2 style="margin-top:18px">Pertanyaan formulir</h2>
    <div class="toolbar"><span style="flex:1"></span><button class="btn btn-primary btn-sm" type="button" data-action="q-new">+ Pertanyaan</button></div>
    <div id="qList"><p class="muted">Memuat...</p></div>
    <h2 style="margin-top:18px">Pendaftar <span class="tag" id="appCount">0 baru</span></h2>
    <div id="appList"><p class="muted">Memuat...</p></div>
    <div id="appPager" class="pager"></div>
</div>

<div class="panel" id="panelKeamanan" hidden>
    <h2>Keamanan: sesi aktif</h2>
    <p class="muted">Hanya sesi admin yang login. Sesi pengunjung publik tidak tercatat di sini.</p>
    <div id="sessList"><p class="muted">Memuat...</p></div>
    <button class="btn btn-danger" type="button" data-action="revoke" style="margin-top:14px">Cabut semua sesi lain</button>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, esc, fmtTanggal } = A;
    // Label Indonesia + bantuan per key. used=false = "Belum dipakai situs" (terlipat, tak dihapus).
    const META = {
        site_name: { label: 'Nama situs', help: 'Nama yang tampil di judul tab browser dan email.', used: false },
        recruitment_open: { label: 'Pendaftaran dibuka', help: 'Saklar utama halaman /pendaftaran (diatur di tab Pendaftaran).', used: true },
        recruitment_starts_at: { label: 'Jadwal buka otomatis', help: 'Pendaftaran terbuka sendiri pada waktu ini (diatur di tab Pendaftaran).', used: true },
        recruitment_ends_at: { label: 'Jadwal tutup otomatis', help: 'Pendaftaran tertutup sendiri pada waktu ini (diatur di tab Pendaftaran).', used: true },
        recruitment_status: { label: 'Status rekrutmen (lama)', help: 'Pengaturan lama, tidak dipakai lagi.', used: false },
        recruitment_opens: { label: 'Jadwal buka (lama)', help: 'Pengaturan lama, tidak dipakai lagi.', used: false },
        recruitment_deadline: { label: 'Tenggat (lama)', help: 'Pengaturan lama, tidak dipakai lagi.', used: false },
        recruitment_link: { label: 'Tautan formulir (lama)', help: 'Pengaturan lama, tidak dipakai lagi.', used: false },
        recruitment_steps: { label: 'Tahapan (lama)', help: 'Pengaturan lama, tidak dipakai lagi.', used: false },
        public_maintenance_enabled: { label: 'Maintenance situs publik', help: 'Saat aktif, halaman dan formulir publik menampilkan halaman 503. Login dan dashboard tetap dapat digunakan administrator yang memiliki akses Pengaturan. Matikan saklar ini untuk membuka situs kembali.', used: true },
    };
    const CAN_SETTINGS = @json(auth()->user()?->hasPermission('settings.manage'));
    const CAN_REC_VIEW = @json(auth()->user()?->hasPermission('recruitment.view'));
    const CAN_REC_MANAGE = @json(auth()->user()?->hasPermission('recruitment.manage'));
    let tab = 'umum';
    let appPage = 1;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    function paintTabs() {
        document.getElementById('panelUmum').hidden = tab !== 'umum';
        document.getElementById('panelPendaftaran').hidden = tab !== 'pendaftaran';
        document.getElementById('panelKeamanan').hidden = tab !== 'keamanan';
        for (const id of ['tabUmum', 'tabPendaftaran', 'tabKeamanan']) {
            const active = (id === 'tabUmum' && tab === 'umum') || (id === 'tabPendaftaran' && tab === 'pendaftaran') || (id === 'tabKeamanan' && tab === 'keamanan');
            document.getElementById(id).classList.toggle('btn-primary', active);
            document.getElementById(id).setAttribute('aria-pressed', String(active));
        }
        document.getElementById('tabUmum').hidden = !CAN_SETTINGS;
        document.getElementById('tabKeamanan').hidden = !CAN_SETTINGS;
        document.getElementById('tabPendaftaran').hidden = !CAN_REC_VIEW;
    }
    // ---- Tab Umum ----
    async function loadSettings() {
        try {
            const d = await get('{{ route('dashboard.settings.index') }}');
            const settings = (d.data || []).filter(s => s.key !== 'recruitment_open');
            if (!settings.some(s => s.key === 'public_maintenance_enabled')) {
                settings.unshift({ key: 'public_maintenance_enabled', value: '0' });
            }
            document.getElementById('setList').innerHTML = settings.map(s => {
                const m = META[s.key] || { label: s.key, help: 'Pengaturan tambahan.', used: false };
                if (s.key === 'public_maintenance_enabled') {
                    return `<details open style="margin-bottom:8px"><summary style="cursor:pointer;font-weight:800;font-size:.86rem">${esc(m.label)}</summary>`
                        + `<p class="muted" style="font-size:.8rem;margin:6px 0">${esc(m.help)}</p>`
                        + `<label class="checkline"><input type="checkbox" data-key="${esc(s.key)}" ${s.value === '1' ? 'checked' : ''}> Aktifkan maintenance</label></details>`;
                }
                return `<details ${m.used ? 'open' : ''} style="margin-bottom:8px"><summary style="cursor:pointer;font-weight:800;font-size:.86rem">${esc(m.label)} ${m.used ? '' : '<span class="tag">Belum dipakai situs</span>'}</summary>`
                    + `<p class="muted" style="font-size:.8rem;margin:6px 0">${esc(m.help)} (key: <code>${esc(s.key)}</code>)</p>`
                    + `<input data-key="${esc(s.key)}" value="${esc(s.value ?? '')}" style="width:100%;min-height:44px;border:1px solid var(--line);border-radius:12px;background:var(--surface-solid);color:var(--ink);padding:0 12px;font:inherit"></details>`;
            }).join('') || '<p class="muted">Belum ada pengaturan.</p>';
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('setList').innerHTML = `<p class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</p>`;
            A.showToast('Gagal memuat pengaturan: ' + e.message);
        }
    }
    // ---- Tab Pendaftaran ----
    async function loadRecStatus() {
        try {
            const st = (await get('{{ route('dashboard.recruitment.status') }}')).data || {};
            const open = !!st.open;
            document.getElementById('recState').innerHTML = open
                ? 'Pendaftaran: <span class="tag ok">DIBUKA</span>'
                : 'Pendaftaran: <span class="tag warn">DITUTUP</span>';
            document.getElementById('recOpen').checked = !!st.manual;
            document.getElementById('recStart').value = (st.starts_at || '').slice(0, 16);
            document.getElementById('recEnd').value = (st.ends_at || '').slice(0, 16);
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('recState').innerHTML = `Gagal memuat status: ${esc(e.message)} ${retryBtn}`;
        }
    }
    async function loadQuestions() {
        try {
            const d = await get('{{ route('dashboard.recruitment.questions') }}');
            document.getElementById('qList').innerHTML = (d.data || []).map((q, i) =>
                `<p><strong>#${i + 1} ${esc(q.label)}</strong> <span class="tag">${esc(q.type)}</span> ${q.required ? '<span class="tag warn">wajib</span>' : ''} ${q.is_active ? '' : '<span class="tag">nonaktif</span>'}<br>`
                + `<button type="button" class="btn btn-glass btn-sm" data-action="q-up" data-id="${q.id}" aria-label="Naik">↑</button> `
                + `<button type="button" class="btn btn-glass btn-sm" data-action="q-down" data-id="${q.id}" aria-label="Turun">↓</button> `
                + `<button type="button" class="btn btn-glass btn-sm" data-action="q-edit" data-id="${q.id}">Ubah</button> `
                + `<button type="button" class="btn btn-danger btn-sm" data-action="q-del" data-id="${q.id}">Hapus</button></p>`
            ).join('') || '<p class="muted">Belum ada pertanyaan.</p>';
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('qList').innerHTML = `<p class="muted">Gagal memuat pertanyaan: ${esc(e.message)} ${retryBtn}</p>`;
        }
    }
    async function loadApps() {
        try {
            const d = await get('{{ route('dashboard.recruitment.applications') }}?page=' + appPage);
            const rows = d.data.data || [];
            document.getElementById('appCount').textContent = rows.filter(a => !a.read_at).length + ' baru di halaman ini';
            document.getElementById('appList').innerHTML = rows.map(a => {
                const first2 = (a.answers || []).slice(0, 2).map(x => esc(x.label) + ': ' + esc(String(x.answer).slice(0, 60))).join(' · ');
                return `<p>${a.read_at ? '' : '<span class="tag warn">baru</span> '}<strong>#${a.id}</strong> <small class="muted">${a.created_at ? esc(fmtTanggal(a.created_at)) : ''}</small><br><small>${first2 || '-'}</small><br>`
                    + `<button type="button" class="btn btn-glass btn-sm" data-action="app-show" data-id="${a.id}">Detail</button> `
                    + `<button type="button" class="btn btn-danger btn-sm" data-action="app-del" data-id="${a.id}">Hapus</button></p>`;
            }).join('') || '<p class="muted">Belum ada pendaftar.</p>';
            const p = d.data;
            document.getElementById('appPager').innerHTML =
                `<button type="button" class="btn btn-glass btn-sm" data-action="app-prev" ${p.current_page <= 1 ? 'disabled' : ''}>‹ Sebelumnya</button>`
                + `<button type="button" class="btn btn-glass btn-sm" data-action="app-next" ${!p.next_page_url ? 'disabled' : ''}>Berikutnya ›</button>`;
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('appList').innerHTML = `<p class="muted">Gagal memuat pendaftar: ${esc(e.message)} ${retryBtn}</p>`;
            document.getElementById('appPager').innerHTML = '';
        }
    }
    async function qForm(id) {
        let q = { label: '', type: 'text', options: [], required: false, help_text: '', max_length: '', order: 0, is_active: true };
        if (id) {
            const all = await get('{{ route('dashboard.recruitment.questions') }}').catch(() => ({ data: [] }));
            q = (all.data || []).find(x => x.id === id) || q;
        }
        if (!A.openModal(id ? 'Ubah pertanyaan' : 'Pertanyaan baru', `
            <div id="mErr"></div>
            <p class="muted" style="font-size:.8rem">Menghapus/mengubah pertanyaan tidak merusak jawaban lama (tersimpan sebagai salinan).</p>
            <label for="qLabel">Label</label><input id="qLabel" value="${esc(q.label || '')}" required maxlength="200">
            <div class="grid2"><div><label for="qType">Tipe</label><select id="qType"><option value="text">text</option><option value="textarea">textarea</option><option value="select">select</option></select></div>
            <div><label for="qMax">Panjang maks (opsional)</label><input id="qMax" type="number" min="1" max="5000" value="${esc(q.max_length ?? '')}"></div></div>
            <label for="qOpts">Opsi select (satu per baris, 2-10)</label><textarea id="qOpts" style="min-height:80px">${esc((q.options || []).join('\n'))}</textarea>
            <label for="qHelp">Teks bantuan (opsional)</label><input id="qHelp" value="${esc(q.help_text || '')}" maxlength="200">
            <label class="checkline"><input type="checkbox" id="qReq" ${q.required ? 'checked' : ''}> Wajib diisi</label>
            <label class="checkline"><input type="checkbox" id="qAktif" ${q.is_active === false ? '' : 'checked'}> Aktif</label>
            <div class="row"><button class="btn btn-glass" id="mCancel" type="button">Batal</button><button class="btn btn-primary" id="mSave" type="button">Simpan</button></div>`)) {
            A.showToast('Form gagal dibuka. Refresh halaman lalu coba lagi.');
            return;
        }
        document.getElementById('qType').value = q.type || 'text';
        document.getElementById('mCancel').onclick = () => A.closeModal();
        document.getElementById('mSave').onclick = async (ev) => {
            const btn = ev.currentTarget;
            btn.disabled = true;
            const body = {
                label: document.getElementById('qLabel').value.trim(),
                type: document.getElementById('qType').value,
                options: document.getElementById('qOpts').value.split('\n'),
                required: document.getElementById('qReq').checked,
                help_text: document.getElementById('qHelp').value.trim() || null,
                max_length: document.getElementById('qMax').value || null,
                is_active: document.getElementById('qAktif').checked,
            };
            try {
                if (id) await send('{{ url('dashboard/recruitment/questions') }}/' + id, 'PUT', body);
                else await send('{{ url('dashboard/recruitment/questions') }}', 'POST', body);
                A.closeModal(); A.showToast('Tersimpan.'); loadQuestions();
            } catch (e) {
                A.showFormErrors('mErr', e.fields, e.message);
            } finally {
                btn.disabled = false;
            }
        };
    }
    // ---- Tab Keamanan ----
    async function loadSessions() {
        try {
            const d = await get('{{ route('dashboard.sessions') }}');
            document.getElementById('sessList').innerHTML = (d.data || []).map(s =>
                `<p style="margin:0 0 8px"><strong>${esc(s.name || s.email || ('#' + s.id))}</strong><br><small class="muted">${esc(s.ip_address || '-')} · ${esc((s.user_agent || '').slice(0, 60))}</small></p>`
            ).join('') || '<p class="muted">Tidak ada sesi.</p>';
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('sessList').innerHTML = `<p class="muted">Gagal memuat sesi: ${esc(e.message)} ${retryBtn}</p>`;
            A.showToast('Gagal memuat sesi: ' + e.message);
        }
    }
    A.action('retry', async () => {
        if (tab === 'pendaftaran' && CAN_REC_VIEW) { loadRecStatus(); loadQuestions(); loadApps(); }
        else if (tab === 'keamanan' && CAN_SETTINGS) loadSessions();
        else if (CAN_SETTINGS) loadSettings();
    });
    A.action('tab', async (id) => {
        tab = id;
        paintTabs();
        if (tab === 'umum' && CAN_SETTINGS) loadSettings();
        if (tab === 'pendaftaran' && CAN_REC_VIEW) { loadRecStatus(); loadQuestions(); loadApps(); }
        if (tab === 'keamanan' && CAN_SETTINGS) loadSessions();
    });
    A.action('save-settings', async () => {
        const settings = [...document.querySelectorAll('#setList [data-key]')].map(el => ({
            key: el.dataset.key,
            value: el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value,
        }));
        await send('{{ url('dashboard/settings') }}', 'PUT', { settings });
        A.showToast('Pengaturan tersimpan dan langsung dipakai.');
    });
    A.action('reload-settings', async () => {
        await loadSettings();
        A.showToast('Nilai dikembalikan dari server.');
    });
    A.action('revoke', async () => {
        if (!(await A.confirm({ title: 'Cabut sesi?', message: 'SEMUA sesi admin lain dicabut. Kamu tetap login.', ok: 'Cabut' }))) return;
        const d = await send('{{ route('dashboard.sessions.revoke') }}', 'DELETE');
        A.showToast('Dicabut: ' + (d.revoked ?? 0) + ' sesi.');
        loadSessions();
    });
    A.action('save-rec', async () => {
        const open = document.getElementById('recOpen').checked;
        if (!(await A.confirm({ title: open ? 'Buka pendaftaran?' : 'Tutup pendaftaran?', message: open ? 'Pengunjung bisa mengisi formulir di /pendaftaran (mengikuti jadwal bila diisi).' : 'Formulir ditutup; pengunjung melihat pesan ditutup.', ok: open ? 'Buka' : 'Tutup' }))) return;
        await send('{{ route('dashboard.recruitment.status.update') }}', 'PUT', {
            open,
            starts_at: document.getElementById('recStart').value || null,
            ends_at: document.getElementById('recEnd').value || null,
        });
        A.showToast(open ? 'Pendaftaran DIBUKA.' : 'Pendaftaran DITUTUP.');
        loadRecStatus();
        window.Admin.refreshBadges();
    });
    A.action('q-new', async () => qForm(0));
    A.action('q-edit', async (id) => qForm(+id));
    A.action('q-del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus pertanyaan?', message: 'Jawaban lama tetap tersimpan.' }))) return;
        await send('{{ url('dashboard/recruitment/questions') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        loadQuestions();
    });
    A.action('q-up', async (id) => {
        await send('{{ url('dashboard/recruitment/questions') }}/' + id + '/move', 'PATCH', { direction: 'up' });
        loadQuestions();
    });
    A.action('q-down', async (id) => {
        await send('{{ url('dashboard/recruitment/questions') }}/' + id + '/move', 'PATCH', { direction: 'down' });
        loadQuestions();
    });
    A.action('app-show', async (id) => {
        const a = (await get('{{ url('dashboard/recruitment/applications') }}/' + id)).data;
        A.openModal('Pendaftar #' + a.id,
            (a.answers || []).map(x => `<p style="margin:0 0 10px"><strong>${esc(x.label)}</strong><br>${esc(x.answer)}</p>`).join('')
            + `<p class="muted" style="font-size:.8rem">Dikirim: ${a.created_at ? esc(fmtTanggal(a.created_at)) : '-'}</p>`
            + `<div class="row"><button class="btn btn-glass" id="mCancel" type="button">Tutup</button></div>`);
        document.getElementById('mCancel').onclick = () => A.closeModal();
        loadApps();
        window.Admin.refreshBadges();
    });
    A.action('app-del', async (id) => {
        if (!(await A.confirm({ title: 'Hapus pendaftar?', message: 'Data dihapus permanen (privasi).' }))) return;
        await send('{{ url('dashboard/recruitment/applications') }}/' + id, 'DELETE');
        A.showToast('Dihapus.');
        loadApps();
        window.Admin.refreshBadges();
    });
    A.action('app-prev', async () => { appPage--; await loadApps(); });
    A.action('app-next', async () => { appPage++; await loadApps(); });
    paintTabs();
    if (CAN_SETTINGS) { tab = 'umum'; paintTabs(); loadSettings(); }
    else if (CAN_REC_VIEW) { tab = 'pendaftaran'; paintTabs(); loadRecStatus(); loadQuestions(); loadApps(); }
})();
</script>
@endsection
