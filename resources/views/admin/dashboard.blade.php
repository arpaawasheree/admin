@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<div class="banner" id="greetBanner">
    <div>
        <span class="lvl" id="greetLevel">{{ auth()->user()->role->name ?? '' }}</span>
        <h2 id="greetText">Selamat datang</h2>
        <p id="greetDate"></p>
    </div>
    <span class="date" id="greetCount"></span>
</div>

<div class="cards" id="statCards">
    <div class="card"><div class="skel" style="height:14px;width:50%"></div><div class="skel" style="height:32px;margin-top:8px"></div></div>
    <div class="card"><div class="skel" style="height:14px;width:50%"></div><div class="skel" style="height:32px;margin-top:8px"></div></div>
    <div class="card"><div class="skel" style="height:14px;width:50%"></div><div class="skel" style="height:32px;margin-top:8px"></div></div>
    <div class="card"><div class="skel" style="height:14px;width:50%"></div><div class="skel" style="height:32px;margin-top:8px"></div></div>
</div>

<div class="panel">
    <h2>Aktivitas 30 hari</h2>
    <svg id="activityChart" viewBox="0 0 600 160" style="width:100%;height:auto" role="img" aria-label="Grafik aktivitas 30 hari"></svg>
    <p class="muted" id="activityTotal" style="font-size:.82rem;margin:8px 0 0"></p>
</div>

<div class="grid2">
    <div class="panel">
        <h2>Perlu ditindak</h2>
        <div id="needsList"><x-admin.skeleton :lines="3" /></div>
    </div>
    <div class="panel">
        <h2>Aktivitas terbaru</h2>
        <div id="recentList" class="feed"><x-admin.skeleton :lines="4" /></div>
    </div>
</div>

<div class="panel">
    <h2>Pintasan cepat</h2>
    <div class="shortcut-grid" id="shortcuts"></div>
</div>
<?php include resource_path('views/flappybird.blade.php'); ?>
<script>
(async () => {
    // Akses UI WAJIB lewat A.* saat dipanggil; jangan didestruktur.
    const A = window.Admin;
    const { get, esc, fmtTanggal } = A;
    const hour = new Date().getHours();
    const sapaan = hour < 11 ? 'Selamat pagi' : hour < 15 ? 'Selamat siang' : hour < 19 ? 'Selamat sore' : 'Selamat malam';
    const username = @json(auth()->user()->username ?? auth()->user()->name ?? '');
    document.getElementById('greetText').textContent = `${sapaan}, ${username}`;
    document.getElementById('greetDate').textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const can = (sel) => !!document.querySelector(`.side nav a[href*="${sel}"]`);

    function fail(msg) {
        const retry = `<button type="button" class="btn btn-glass btn-sm" data-action="retry">Coba lagi</button>`;
        document.getElementById('statCards').innerHTML = `<div class="card"><h3>Gagal memuat</h3><p class="muted">${esc(msg)} ${retry}</p></div>`;
        ['needsList', 'recentList'].forEach(id => {
            document.getElementById(id).innerHTML = `<p class="muted">${esc(msg)} ${retry}</p>`;
        });
    }
    const inboxUrl = @json(route('dashboard.inbox'));
    const membersUrl = @json(route('dashboard.members.index'));
    const worksUrl = @json(route('dashboard.works.index'));
    const usersUrl = @json(route('dashboard.users.index'));
    const mediaUrl = @json(route('dashboard.media.index'));
    try {
        const d = await get(@json(route('dashboard.index')));
        const s = d.stats || {};
        const cards = [];
        cards.push({ t: 'Anggota', v: s.anggota ?? 0, cls: '', icon: 'i-users', desc: 'profil aktif' });
        cards.push({ t: 'Karya', v: s.karya ?? 0, cls: 'tosca', icon: 'i-works', desc: 'tayang publik' });
        cards.push({ t: 'Galeri', v: s.galeri ?? 0, cls: 'lime', icon: 'i-img', desc: 'item tampil' });
        cards.push({ t: 'Aspirasi belum dibaca', v: s.aspirasi_belum_dibaca ?? 0, cls: 'amber', icon: 'i-inbox', desc: 'perlu dibaca' });
        document.getElementById('statCards').innerHTML = cards.slice(0, 4).map(c =>
            `<div class="card stat-card"><span class="pic ${c.cls}"><svg class="ic"><use href="#${c.icon}"/></svg></span><span><h3>${esc(c.t)}</h3><p class="big">${c.v ?? 0}</p><small>${esc(c.desc)}</small></span></div>`).join('');
        document.getElementById('greetCount').textContent = `${s.aspirasi_belum_dibaca ?? 0} aspirasi belum dibaca`;

        const pts = d.activity30 || [];
        const total = pts.reduce((a, p) => a + (Number(p.total) || 0), 0);
        const max = Math.max(1, ...pts.map(p => p.total));
        const W = 600, H = 160, bw = pts.length ? W / pts.length : W;
        document.getElementById('activityChart').innerHTML = pts.map((p, i) => {
            const h = Math.max(3, (p.total / max) * 130);
            return `<rect x="${(i * bw + 2).toFixed(1)}" y="${(H - 10 - h).toFixed(1)}" width="${Math.max(2, bw - 4).toFixed(1)}" height="${h.toFixed(1)}" rx="3" fill="#00A8E8"><title>${esc(p.day)}: ${esc(p.total)}</title></rect>`;
        }).join('') || '<text x="10" y="30" fill="currentColor">Belum ada aktivitas.</text>';
        document.getElementById('activityTotal').textContent = total ? `${total} aktivitas dalam 30 hari terakhir.` : 'Belum ada aktivitas 30 hari terakhir.';

        const n = d.needs || {};
        const needs = [];
        if (can('inbox')) {
            needs.push([`${n.aspirasi ?? 0} aspirasi belum dibaca`, inboxUrl, (n.aspirasi ?? 0) > 0 ? '' : 'ok']);
        }
        if (can('settings')) {
            needs.push([`${n.pendaftar ?? 0} pendaftar baru`, @json(route('dashboard.settings.page')), (n.pendaftar ?? 0) > 0 ? 'warn' : 'ok']);
        }
        document.getElementById('needsList').innerHTML = needs.map(([t, u, c]) =>
            `<p><span class="tag ${c}">${esc(t)}</span> <a href="${esc(u)}">Buka</a></p>`).join('') || '<p class="muted">Tidak ada yang perlu ditindak.</p>';

        document.getElementById('recentList').innerHTML = (d.recent || []).map(r =>
            `<p><strong>${esc(r.action)}</strong> <small class="muted">oleh ${esc((r.user && r.user.name) || '-')}</small><br><small class="muted">${r.created_at ? esc(fmtTanggal(r.created_at)) : ''}</small></p>`
        ).join('') || '<p class="muted">Belum ada aktivitas.</p>';

        const shortcuts = [];
        if (can('members')) shortcuts.push([membersUrl, 'i-badge', 'Kelola anggota']);
        if (can('works')) shortcuts.push([worksUrl, 'i-works', 'Kelola karya']);
        if (can('inbox')) shortcuts.push([inboxUrl, 'i-inbox', 'Buka inbox']);
        if (can('users')) shortcuts.push([usersUrl, 'i-users', 'Kelola akun']);
        if (can('media')) shortcuts.push([mediaUrl, 'i-img', 'Unggah media']);
        document.getElementById('shortcuts').innerHTML = shortcuts.map(([u, ic, t]) =>
            `<a href="${esc(u)}"><svg class="ic ic-sm"><use href="#${ic}"/></svg>${esc(t)}</a>`).join('') || '<p class="muted">Tidak ada pintasan untuk level ini.</p>';
    } catch (e) {
        if (String(e.message) === 'auth') return;
        fail(e.message);
        A.showToast('Gagal memuat dashboard: ' + e.message);
    }
})();
</script>
@endsection
