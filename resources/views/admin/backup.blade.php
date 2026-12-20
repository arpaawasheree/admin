@extends('layouts.admin')
@section('title', 'Backup')

@section('content')
<div class="panel">
    <p class="muted" style="font-size:.86rem;margin:0 0 12px">Ekspor baca-saja. Kolom sensitif (<code>password</code>, <code>password_hash</code>, <code>remember_token</code>) selalu dikecualikan. Tabel sesi teknis tidak ikut diekspor. Tidak ada data yang diubah atau dihapus.</p>
    <div class="toolbar">
        <a class="btn btn-primary" id="btnZip" href="{{ route('dashboard.backup.all') }}">Unduh ZIP semua tabel</a>
    </div>
    <div style="overflow:auto">
    <table class="tbl" aria-label="Daftar tabel backup">
        <thead><tr><th>Tabel</th><th>Baris</th><th>Ekspor</th></tr></thead>
        <tbody id="rows"><tr><td colspan="3" class="muted">Memuat...</td></tr></tbody>
    </table>
    </div>
</div>

<script>
(() => {
    // Akses UI WAJIB lewat A.* saat dipanggil — jangan didestruktur.
    const A = window.Admin;
    const { get, esc } = A;
    async function load() {
        try {
            const d = await get('{{ route('dashboard.backup.index') }}');
            document.getElementById('rows').innerHTML = (d.data || []).map(t =>
                `<tr><td><strong>${esc(t.table)}</strong></td><td>${esc(t.rows)}</td>`
                + `<td><a class="btn btn-glass btn-sm" href="{{ url('dashboard/backup') }}/${esc(t.table)}.csv">CSV</a> `
                + `<a class="btn btn-glass btn-sm" href="{{ url('dashboard/backup') }}/${esc(t.table)}.json">JSON</a></td></tr>`
            ).join('') || '<tr><td colspan="3" class="muted">Tidak ada tabel.</td></tr>';
        } catch (e) {
            if (String(e.message) === 'auth') return;
            document.getElementById('rows').innerHTML = `<tr><td colspan="3" class="muted">Gagal memuat: ${esc(e.message)} <button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button></td></tr>`;
            A.showToast('Gagal memuat backup: ' + e.message);
        }
    }
    load();
})();
</script>
@endsection
