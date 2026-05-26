@php
    $src      = $column->resolveSrc($value, $row);
    $initials = $column->resolveInitials($row);
    $alt      = $column->resolveAlt($row) ?: $initials;
    $bg       = $column->getFallbackColor();
    $fg       = $column->getFallbackTextColor();
    $sz       = $column->getSize();
    $fallbackStyle = 'width:' . $sz . 'px;height:' . $sz . 'px;background:#' . $bg . ';color:#' . $fg . ';font-size:' . $column->getFallbackFontSize() . 'px;';
@endphp
<div class="dt-flex dt-items-center">
    @if($src)
        {{-- x-on:error rather than an inline onerror= handler, which any CSP without 'unsafe-inline' blocks. --}}
        <div x-data="{ broken: false }" class="dt-flex dt-items-center">
            <img
                src="{{ $src }}"
                alt="{{ $alt }}"
                width="{{ $sz }}"
                height="{{ $sz }}"
                class="dt-avatar dt-img"
                loading="lazy"
                decoding="async"
                x-show="! broken"
                x-on:error="broken = true"
            >
            <span
                class="dt-avatar"
                x-show="broken"
                x-cloak
                style="{{ $fallbackStyle }}"
            >{{ $initials }}</span>
        </div>
    @else
        <span
            class="dt-avatar"
            style="{{ $fallbackStyle }}"
        >{{ $initials }}</span>
    @endif
</div>
