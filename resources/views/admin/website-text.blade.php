@extends('layouts.admin')
@section('title', 'Isi Teks Website')

@section('content')
<div class="panel">
    <h2>Copy blok website</h2>
    <p class="muted">Edit teks berlabel di bawah tanpa mengubah pengaturan teknis atau data artikel.</p>
    <div class="tag ok">Setiap isian terhubung ke copy block publik yang sudah tersedia; kolom kosong memakai teks cadangan situs.</div>
</div>
<div class="panel">
    <div id="copyBlocks" style="display:grid;gap:16px"><p class="muted">Memuat...</p></div>
    <button class="btn btn-primary" type="button" data-action="save-copy" style="margin-top:16px">Simpan teks</button>
</div>

<script>
(() => {
    const A = window.Admin;
    const { get, send, esc } = A;
    const retryBtn = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
    async function load() {
        try {
            const response = await get('{{ route('dashboard.website-text.index') }}');
            document.getElementById('copyBlocks').innerHTML = response.data.map((block, index) => {
                const id = `copy-${index}`;
                return `<div class="card" style="padding:14px"><label for="${id}" style="display:block;font-weight:800;margin-bottom:6px"><strong>${esc(block.label)}</strong></label>`
                    + `<p class="muted" style="margin:4px 0 8px">${esc(block.help)} <code>${esc(block.key)}</code></p>`
                    + `<textarea id="${id}" data-key="${esc(block.key)}" maxlength="5000">${esc(block.value || '')}</textarea></div>`;
            }).join('') || '<p class="muted">Tidak ada blok copy.</p>';
        } catch (error) {
            document.getElementById('copyBlocks').innerHTML = `<p class="muted">Gagal memuat: ${esc(error.message)} ${retryBtn}</p>`;
        }
    }
    A.action('retry', () => load());
    A.action('save-copy', async (id, button) => {
        const blocks = [...document.querySelectorAll('#copyBlocks textarea[data-key]')].map((input) => ({
            key: input.dataset.key,
            value: input.value,
        }));
        button.disabled = true;
        try {
            await send('{{ route('dashboard.website-text.update') }}', 'PUT', { blocks });
            A.showToast('Teks disimpan.');
        } catch (error) {
            A.showToast('Gagal menyimpan teks: ' + (error.message || 'coba lagi.'));
        } finally {
            button.disabled = false;
        }
    });
    load();
})();
</script>
@endsection
