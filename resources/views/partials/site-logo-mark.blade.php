@php
    $logoClass = $logoClass ?? '';
    $logoSource = $logoSource ?? asset('images/gemini-svg.svg');
    $logoAlt = $logoAlt ?? 'Administrator Smaga';
    $logoFetchPriority = $logoFetchPriority ?? 'auto';
@endphp
<img class="{{ $logoClass }}" src="{{ $logoSource }}" alt="{{ $logoAlt }}" width="1000" height="1000" fetchpriority="{{ $logoFetchPriority }}" decoding="async" draggable="false">
