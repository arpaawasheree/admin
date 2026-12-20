@extends('errors.smaga-layout')

@section('title', 'Halaman tidak ditemukan')

@push('styles')
<style>
.numeral{font-size:clamp(6.5rem,27vw,14rem);font-weight:800;line-height:.8;letter-spacing:-.04em;color:transparent;-webkit-text-stroke:2px rgba(0,119,182,.4);margin-bottom:-.32em;user-select:none}
.kicker{display:inline-flex;font-size:.76rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--ocean)}
.chips{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:22px;padding-top:18px;border-top:1px solid var(--line-strong)}
.chips a{display:inline-flex;align-items:center;min-height:44px;padding:0 1rem;border-radius:14px;border:1px solid var(--line-strong);background:#fff;font-size:.8rem;font-weight:700;text-decoration:none}
.chips a:hover{border-color:var(--ocean);color:var(--ocean);background:#f2fbff}
</style>
@endpush

@section('content')
  <div class="numeral" aria-hidden="true">404</div>
  <section class="card glass">
    <span class="kicker">Halaman tidak ditemukan</span>
    <h1>Ups, halaman ini <em>tersesat.</em></h1>
    <p>Alamat yang kamu buka tidak ada atau sudah dipindahkan. Kembali ke beranda, atau pilih halaman lain di bawah ini.</p>
    <div class="actions">
      <a class="btn btn-primary" href="{{ route('home') }}">Kembali ke Beranda</a>
      <a class="btn btn-glass" href="{{ route('works') }}">Lihat Karya</a>
    </div>
    <nav class="chips" aria-label="Halaman lain">
      <a href="{{ route('vision') }}">Visi &amp; Misi</a>
      <a href="{{ route('members') }}">Anggota</a>
      <a href="{{ route('faq') }}">FAQ &amp; Aspirasi</a>
    </nav>
  </section>
@endsection
