@extends('layouts.admin')
@section('title', 'Miscellaneous')

@section('content')
<script id="misc-config" type="application/json">@json($clientConfig)</script>
<div id="misc-app" aria-live="polite"></div>
@endsection

@push('scripts')
    @vite('resources/js/miscellaneous.jsx')
@endpush
