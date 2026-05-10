@php
    $dtRange = is_array($value ?? null) ? $value : [];
    $dtFrom = is_scalar($dtRange[$filter->getFromKey()] ?? null) ? (string) $dtRange[$filter->getFromKey()] : '';
    $dtTo = is_scalar($dtRange[$filter->getToKey()] ?? null) ? (string) $dtRange[$filter->getToKey()] : '';
@endphp
<div>
    <label class="dt-label">{{ $filter->getLabel() }}</label>
    <div class="dt-flex dt-gap-1 dt-items-center">
        <input
            type="date"
            class="dt-input"
            value="{{ $dtFrom }}"
            wire:model.live="activeFilters.{{ $filter->getName() }}.{{ $filter->getFromKey() }}"
            title="{{ $filter->getFromLabel() }}"
        >
        <span class="dt-text-muted dt-small">–</span>
        <input
            type="date"
            class="dt-input"
            value="{{ $dtTo }}"
            wire:model.live="activeFilters.{{ $filter->getName() }}.{{ $filter->getToKey() }}"
            title="{{ $filter->getToLabel() }}"
        >
    </div>
</div>
