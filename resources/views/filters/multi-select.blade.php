@php
    $dtOptions = $filter->getOptions();
    $dtSelected = array_map('strval', array_filter((array) ($value ?? []), 'is_scalar'));
@endphp
<div>
    <label class="dt-label">{{ $filter->getLabel() }}</label>
    <select
        class="dt-select"
        wire:model.live="activeFilters.{{ $filter->getName() }}"
        multiple
        size="{{ max(1, min(5, count($dtOptions))) }}"
        data-no-select2
    >
        @foreach($dtOptions as $key => $label)
            <option value="{{ $key }}" @selected(in_array((string) $key, $dtSelected, true))>{{ $label }}</option>
        @endforeach
    </select>
    <div class="dt-form-help">{{ $filter->getHint() }}</div>
</div>
