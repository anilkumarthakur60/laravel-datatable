@php
    $displayValue = $column->getFormatted($value);
    $url = $column->resolveUrl($row);
@endphp
<span class="{{ $column->isWrap() ? '' : 'dt-nowrap' }}">
    @if($column->getPrefix())<span class="dt-text-muted dt-small">{{ $column->getPrefix() }}</span>@endif
    @if($url && $displayValue)<a
        href="{{ $url }}"
        class="{{ $column->getLinkClass() }}"
        @if($column->isNewTab()) target="_blank" rel="noopener noreferrer" @endif
    >{{ $displayValue }}</a>@else{{ $displayValue ?: $column->getEmptyValue() }}@endif
    @if($column->getSuffix() && $displayValue)<span class="dt-text-muted dt-small">{{ $column->getSuffix() }}</span>@endif
</span>
