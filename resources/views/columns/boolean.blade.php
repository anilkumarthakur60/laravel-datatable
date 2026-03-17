@php
    $state = $column->resolveState($value);
    $color = $column->resolveColor($value);
    $label = $column->resolveLabel($value);
    $icon  = $column->resolveIcon($value);
@endphp
@if($state === null && $column->getNullLabel() !== null)
    <span class="dt-text-muted">{{ $column->getNullLabel() }}</span>
@elseif($column->isUseIcon())
    <span class="dt-text--{{ $color }}">
        @include('datatable::partials.icon', ['name' => $icon, 'title' => $label])
    </span>
@else
    <span class="dt-badge dt-badge--{{ $color }}">{{ $label }}</span>
@endif
