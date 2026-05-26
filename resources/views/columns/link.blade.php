@php
    $href  = $column->resolveHref($row);
    $label = $column->resolveLabel($row);
@endphp
@if($href)
    <a
        href="{{ $href }}"
        class="{{ $column->getLinkClass() }}"
        @if($column->isNewTab()) target="_blank" rel="noopener noreferrer" @endif
    >{{ $label }}</a>
@else
    <span>{{ $label ?: $column->getEmptyValue() }}</span>
@endif
