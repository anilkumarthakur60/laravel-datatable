@php
    $src = $column->resolveSrc($value, $row) ?? $column->safeUrl($column->getDefaultImage());
    $alt = $column->resolveAlt($row);
@endphp
@if($src)
    <img
        src="{{ $src }}"
        alt="{{ $alt }}"
        width="{{ $column->getWidth() }}"
        height="{{ $column->getHeight() }}"
        class="{{ $column->getShapeClass() }}"
        loading="lazy"
        decoding="async"
    >
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
