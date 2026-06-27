@php
    $pct = $column->getPercentage($value);
@endphp
@if($value !== null && $value !== '')
    <div class="dt-flex dt-items-center dt-gap-2" style="min-width:80px;">
        <div
            class="dt-progress"
            role="progressbar"
            aria-label="{{ $column->getLabel() }}"
            aria-valuenow="{{ $pct }}"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <div class="{{ $column->getBarClass($value) }}" style="width:{{ $pct }}%"></div>
        </div>
        @if($column->isShowLabel())
            <span class="dt-small dt-text-muted dt-nowrap">{{ number_format($pct, 0) }}{{ $column->getLabelSuffix() }}</span>
        @endif
    </div>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
