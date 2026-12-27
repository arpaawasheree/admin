@extends('errors.smaga-layout')

@section('title', 'Sedang dalam pemeliharaan')

@push('styles')
<style>
h1{margin-top:.9rem}
.gear{width:72px;height:72px;margin:0 auto 14px;border-radius:50%;display:grid;place-items:center;background:rgba(0,168,232,.12)}
.gear svg{width:40px;height:40px;fill:none;stroke:var(--ocean);stroke-width:2.2;animation:spin 14s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
.status{display:inline-flex;align-items:center;gap:.5rem;padding:.3rem .85rem;border-radius:999px;background:rgba(0,168,232,.12);color:var(--ocean);font-size:.78rem;font-weight:800}
.status i{width:8px;height:8px;border-radius:50%;background:var(--sky);animation:pulse 1.8s ease-in-out infinite}
@keyframes pulse{50%{opacity:.35;transform:scale(.7)}}
.help{margin-top:22px;padding-top:18px;border-top:1px solid var(--line-strong);font-size:.82rem;color:var(--muted)}
.help .actions{margin-top:12px}
.help .btn{gap:8px}
.help .btn svg{width:17px;height:17px;flex:none;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
</style>
@endpush

@section('content')
  <section class="card glass">
    <div class="gear" aria-hidden="true">
      <svg viewBox="0 0 40 40"><circle cx="20" cy="20" r="14" stroke-width="5" stroke-dasharray="5.5 5.5" opacity=".55"/><circle cx="20" cy="20" r="10"/><circle cx="20" cy="20" r="3.5"/></svg>
    </div>
    <span class="status" role="status"><i aria-hidden="true"></i>Maintenance Website</span>
    <h1>Sedang dalam proses pemeliharaan, mohon <em>bersabar.</em></h1>
    <p>Administrator Smaga sedang dalam proses pembaharuan atau pemeliharaan. Website akan kita usahakan buka lagi. Terimakasih</p>
    <span class="status" role="status"><i aria-hidden="true"></i>Sedang pemeliharaan</span>
    <h1>Sedang dalam proses pemeliharaan, mohon <em>bersabar.</em></h1>
    <p>Administrator Smaga sedang diperbarui atau dirawat. Kami berusaha membukanya kembali secepatnya. Terima kasih sudah menunggu.</p>
    <div class="actions">
      <button class="btn btn-primary" type="button" onclick="location.reload()">Muat ulang</button>
    </div>
    <div class="help">
      Perlu bantuan segera? Hubungi kami:
      <div class="actions">
        <a class="btn btn-glass" href="https://www.instagram.com/adminsmaga/" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg>
          Instagram
        </a>
        <a class="btn btn-glass" href="https://wa.me/6285869021765" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.7A8.5 8.5 0 1 1 20.5 11.5Z"/><path d="M8.4 7.7c.2-.5.4-.5.7-.5h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c-.2.2-.2.4 0 .6.4.7 1 1.3 1.7 1.7.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.3.3.5 0 .3-.2 1.1-.7 1.5-.5.5-1.2.7-1.9.5-.7-.2-1.7-.6-2.8-1.6-1.4-1.2-2.3-2.7-2.5-3.4-.2-.7 0-1.5.5-2Z"/></svg>
          WhatsApp
        </a>
      </div>
    </div>
  </section>
@endsection
