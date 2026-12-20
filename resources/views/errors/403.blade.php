@extends('layouts.admin')
@section('title', 'Tidak punya izin')

@section('content')
<div class="panel" style="text-align:center;padding:48px 24px">
    <p style="font-size:3rem;margin:0" aria-hidden="true"><svg class="ic" style="width:40px;height:40px"><use href="#i-shield"/></svg></p>
    <h2 style="margin:12px 0 6px">403 · Tidak punya izin</h2>
    <p class="muted">Akun level Anda tidak diizinkan membuka halaman ini. Hubungi Developer bila perlu akses.</p>
    <p><a class="btn btn-primary" href="{{ route('dashboard.index') }}">Kembali ke Dashboard</a></p>
</div>
@endsection
