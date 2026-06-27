@php
    $stars = $column->resolveStars($value);
@endphp
@if(! $column->hasScore($value))
    <span class="dt-text-muted dt-small">{{ $column->getEmptyLabel() }}</span>
@else
    <span
        class="dt-inline-flex dt-items-center dt-gap-1"
        role="img"
        aria-label="{{ $column->getAccessibleLabel($value) }}"
    >
        @foreach($stars as $index => $icon)
            <span wire:key="dt-star-{{ $column->getKey() }}-{{ $index }}" aria-hidden="true">
                @include('datatable::partials.icon', [
                    'name'  => $icon,
                    'class' => trim('dt-text--' . ($icon === 'star' ? $column->getEmptyColor() : $column->getFilledColor()) . ' ' . $column->getSize()),
                ])
            </span>
        @endforeach
        @if($column->isShowValue())
            <span class="dt-text-muted dt-small">{{ $column->formatScore($value) }}</span>
        @endif
    </span>
@endif
