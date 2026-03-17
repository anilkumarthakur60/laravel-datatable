@php
    $date    = $column->resolveDate($value);
    $display = $date !== null ? $column->formatDate($date) : '';
    $full    = $date !== null && $column->isDiffForHumans() ? $column->formatAbsolute($date) : '';
@endphp
@if($date !== null)
    <span @if($full) title="{{ $full }}" @endif>
        {{ $display }}
    </span>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
