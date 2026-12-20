@extends('layouts.admin')
@section('title', 'Hak Akses')

@section('content')
<style>
    .role-check{display:inline-flex;align-items:center;justify-content:center;min-width:44px;min-height:44px;cursor:pointer;border-radius:10px}
    .role-check input{width:20px;height:20px;accent-color:var(--ocean);cursor:pointer;margin:0}
    .role-check input:disabled{cursor:not-allowed}
    .role-check:focus-within{outline:3px solid var(--cyan);outline-offset:2px}
</style>
<div class="panel">
    <p class="muted">Developer memegang 21 izin penuh dan tidak dapat dikurangi. Matriks Penanggung Jawab dan Member di bawah tersimpan di DB dan berlaku nyata di server.</p>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Matriks hak akses">
        <thead><tr><th>Izin</th><th>Developer</th><th>Penanggung<br>Jawab</th><th>Member</th></tr></thead>
        <tbody id="rows"><tr><td colspan="4" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
    <div style="margin-top:12px;display:flex;gap:8px">
        <button class="btn btn-primary" type="button" data-action="save">Simpan matriks</button>
    </div>
</div>

<script>
(() => {
    // Akses UI (modal/toast/confirm) WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, send, esc } = A;
    // Kunci stabil berbasis slug agar ganti nama tampilan tidak merusak matriks.
    const COLS = [
        { slug: 'penanggung-jawab', label: 'Penanggung Jawab' },
        { slug: 'member', label: 'Member' },
    ];
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    async function load() {
        try {
            const allPerms = (await get('{{ route('dashboard.roles.permissions') }}')).data || [];
            const roles = (await get('{{ route('dashboard.roles.index') }}')).data || [];
            const bySlug = Object.fromEntries(roles.map(r => [r.slug || r.name, r]));
            const has = (slug, perm) => new Set(((bySlug[slug] && bySlug[slug].permissions) || []).map(p => p.name)).has(perm);
            document.getElementById('rows').innerHTML = allPerms.map(p =>
                `<tr><td><strong>${esc(p.name)}</strong><br><small class="muted">${esc(p.label || '')}</small></td>
                <td><label class="role-check"><input type="checkbox" checked disabled aria-label="Developer ${esc(p.name)}"></label></td>`
                + COLS.map(c =>
                    `<td><label class="role-check"><input type="checkbox" data-role="${c.slug}" value="${p.id}" ${has(c.slug, p.name) ? 'checked' : ''} aria-label="${esc(c.label)} ${esc(p.name)}"></label></td>`
                ).join('') + `</tr>`
            ).join('');
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="4" class="muted">Gagal memuat: ${esc(e.message)} ${retryBtn}</td></tr>`;
            A.showToast('Gagal memuat peran: ' + e.message);
        }
    }
    A.action('save', async () => {
        const roles = (await get('{{ route('dashboard.roles.index') }}')).data || [];
        const bySlug = Object.fromEntries(roles.map(r => [r.slug || r.name, r]));
        for (const c of COLS) {
            const target = bySlug[c.slug];
            if (!target) continue;
            const ids = [...document.querySelectorAll(`input[data-role="${c.slug}"]:checked`)].map(el => +el.value);
            await send('{{ url('dashboard/roles') }}/' + target.id, 'PUT', { label: target.label, permissions: ids });
        }
        A.showToast('Matriks tersimpan dan berlaku.');
    });
    load();
})();
</script>
@endsection
