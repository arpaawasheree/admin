@props(['title' => 'Belum ada data', 'desc' => '', 'icon' => ''])
<div class="empty">
    <div class="big" aria-hidden="true">{{ $icon }}</div>
    <p style="margin:8px 0 4px;font-weight:800;color:var(--ink)">{{ $title }}</p>
    @if($desc)<p style="margin:0;font-size:.85rem">{{ $desc }}</p>@endif
</div>
