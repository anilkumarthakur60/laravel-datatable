@php
    $icon  = $column->resolveIcon($value);
    $color = $column->resolveColor($value);
    $label = $column->resolveTitle($value);
@endphp
@if($value !== null && $value !== '')
    <span
        class="dt-text--{{ $color }}"
        @if($column->isShowTooltip()) title="{{ $label }}" @endif
    >
        @include('datatable::partials.icon', ['name' => $icon, 'class' => $column->getSize(), 'title' => $label])
    </span>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
