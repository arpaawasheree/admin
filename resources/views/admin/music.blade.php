@extends('layouts.admin')
@section('title', 'Musik')

@section('content')
<script id="music-admin-config" type="application/json">@json($clientConfig)</script>
<div id="music-admin-app"></div>
@endsection

@push('scripts')
    @vite('resources/js/music-admin.jsx')
@endpush
