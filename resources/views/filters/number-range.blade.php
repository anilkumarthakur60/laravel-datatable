@php
    $dtRange = is_array($value ?? null) ? $value : [];
    $dtMin = is_scalar($dtRange[$filter->getMinKey()] ?? null) ? (string) $dtRange[$filter->getMinKey()] : '';
    $dtMax = is_scalar($dtRange[$filter->getMaxKey()] ?? null) ? (string) $dtRange[$filter->getMaxKey()] : '';
@endphp
<div>
    <label class="dt-label">{{ $filter->getLabel() }}</label>
    <div class="dt-flex dt-gap-1 dt-items-center">
        <input
            type="number"
            class="dt-input"
            placeholder="{{ __('datatable::datatable.min') }}"
            value="{{ $dtMin }}"
            wire:model.live.debounce.400ms="activeFilters.{{ $filter->getName() }}.{{ $filter->getMinKey() }}"
        >
        <span class="dt-text-muted dt-small">–</span>
        <input
            type="number"
            class="dt-input"
            placeholder="{{ __('datatable::datatable.max') }}"
            value="{{ $dtMax }}"
            wire:model.live.debounce.400ms="activeFilters.{{ $filter->getName() }}.{{ $filter->getMaxKey() }}"
        >
    </div>
</div>
