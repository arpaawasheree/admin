@php
    $musicArea = $area ?? 'public';
    $musicVisible = $musicArea === 'public'
        || (auth()->check() && auth()->user()->hasPermission('music.view'));
    $musicConfig = $musicVisible
        ? app(\App\Support\MusicPlayerHost::class)->configFor(request(), $musicArea)
        : null;
@endphp
@if($musicVisible)
    <div id="smaga-music-player-root"></div>
    <script id="smaga-music-player-config" type="application/json">@json($musicConfig)</script>
    @vite('addons/music-player/src/host.jsx')
@endif
