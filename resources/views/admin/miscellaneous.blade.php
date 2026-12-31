@extends('layouts.admin')
@section('title', 'Miscellaneous')

@section('content')
<script id="misc-config" type="application/json">@json($clientConfig)</script>
<div id="misc-app"></div>
@endsection

@push('styles')
    @vite('resources/js/miscellaneous.jsx')
@endpush
