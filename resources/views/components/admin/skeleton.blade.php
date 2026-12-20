@props(['lines' => 3])
<div aria-hidden="true">
    @for($i = 0; $i < $lines; $i++)
        <div class="skel" style="margin:8px 0;height:14px;{{ $i === $lines - 1 ? 'width:60%;' : '' }}"></div>
    @endfor
</div>
