@php
    $css   = $column->resolveCssColor($value);
    $shape = $column->isCircular() ? 'dt-swatch--circle' : 'dt-swatch--square';
@endphp
@if($css !== null)
    <div class="dt-flex dt-items-center dt-gap-2">
        <span
            class="dt-swatch {{ $shape }}"
            role="img"
            aria-label="{{ $column->getLabel() }}: {{ strtoupper($css) }}"
            style="width:{{ $column->getSize() }}px;height:{{ $column->getSize() }}px;background:{{ $css }};"
            title="{{ $css }}"
        ></span>
        @if($column->isShowHex())
            <span class="dt-mono dt-small dt-text-muted">{{ strtoupper($css) }}</span>
        @endif
    </div>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
