@php
    $label     = $column->resolveLabel($value);
    $color     = $column->resolveColor($value);
    $pillClass = $column->getPillClass();
@endphp
@if($label !== '')
    <span class="dt-badge dt-badge--{{ $color }} {{ $pillClass }}">{{ $label }}</span>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
