@php
    $count = $column->resolveCount($value);
    $color = $column->resolveColor($count);
    $pill  = $column->getPillClass();
    $href  = $column->resolveHref($row);
@endphp
@if(! $column->isShowZero() && $count === 0)
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@elseif($href)
    <a href="{{ $href }}" class="dt-badge dt-badge--{{ $color }} {{ $pill }}" aria-label="{{ $column->getLabel() }}: {{ $count }}">{{ $count }}</a>
@else
    <span class="dt-badge dt-badge--{{ $color }} {{ $pill }}">{{ $count }}</span>
@endif
