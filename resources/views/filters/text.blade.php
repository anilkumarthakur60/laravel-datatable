@php($dtValue = is_scalar($value ?? null) ? (string) $value : '')
<div>
    <label class="dt-label">{{ $filter->getLabel() }}</label>
    <input
        type="text"
        class="dt-input"
        placeholder="{{ $filter->getPlaceholder() }}"
        value="{{ $dtValue }}"
        wire:model.live.debounce.400ms="activeFilters.{{ $filter->getName() }}"
    >
</div>
