@php($dtValue = is_scalar($value ?? null) ? (string) $value : '')
<div>
    <label class="dt-label">{{ $filter->getLabel() }}</label>
    <select class="dt-select" wire:model.live="activeFilters.{{ $filter->getName() }}" data-no-select2>
        <option value="">{{ $filter->getPlaceholder() }}</option>
        @foreach($filter->getOptions() as $key => $label)
            <option value="{{ $key }}" @selected((string) $key === $dtValue)>{{ $label }}</option>
        @endforeach
    </select>
</div>
