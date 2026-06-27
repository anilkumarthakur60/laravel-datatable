@if($value !== null && $value !== '')
    <span class="dt-nowrap">{{ $column->getFormatted($value) }}</span>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
