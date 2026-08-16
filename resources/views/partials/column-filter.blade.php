{{--
    Per-column inline filter control.

    Data is now passed explicitly by the caller rather than inherited from the
    including view's scope, so a rename in the parent cannot silently break this
    partial and it can be rendered in isolation (finding B7).

    Params:
      $column       : Anil\DataTable\Columns\Column
      $colSearchable: bool   (column uses ->columnSearchable() text search)
      $colFilterType: ?string ('text'|'number'|'select'|'multiselect'|'checkbox'|'radio')
      $colActive    : bool   (a value is currently set)
      $dtFilterId   : string, unique per component instance AND per column

    `open` from the enclosing popover scope is used to auto-close.
--}}
@php
    $dtField = $colSearchable
        ? 'columnSearch.' . $column->getName()
        : 'columnFilters.' . $column->getInlineFilterColumn();
    $dtDebounce = config('datatable.search_debounce_ms', 300);
    $dtPlaceholder = $column->getInlineFilterPlaceholder();
    $dtLabel = __('datatable::datatable.filter_column', ['column' => $column->getLabel()]);
    $dtSelectAttributes = config('datatable.select_attributes', ['data-no-select2' => true]);
@endphp

@if($colSearchable || $colFilterType === 'text')
    {{-- Text --}}
    <input
        type="search"
        id="{{ $dtFilterId }}-input"
        x-ref="field"
        class="dt-input"
        placeholder="{{ $dtPlaceholder !== '' ? $dtPlaceholder : __('datatable::datatable.search_column', ['column' => $column->getLabel()]) }}"
        wire:model.live.debounce.{{ $dtDebounce }}ms="{{ $dtField }}"
        x-on:keydown.enter="dtClose()"
        aria-label="{{ $dtLabel }}"
    >

@elseif($colFilterType === 'number')
    {{-- Number --}}
    <input
        type="number"
        id="{{ $dtFilterId }}-input"
        x-ref="field"
        class="dt-input"
        placeholder="{{ $dtPlaceholder !== '' ? $dtPlaceholder : $column->getLabel() }}"
        wire:model.live.debounce.{{ $dtDebounce }}ms="{{ $dtField }}"
        x-on:keydown.enter="dtClose()"
        aria-label="{{ $dtLabel }}"
    >

@elseif($colFilterType === 'select')
    {{-- Single select: native control (looks like a select, supports type-ahead) --}}
    <select
        id="{{ $dtFilterId }}-input"
        x-ref="field"
        class="dt-select"
        wire:model.live="{{ $dtField }}"
        x-on:change="dtClose()"
        aria-label="{{ $dtLabel }}"
        @foreach($dtSelectAttributes as $dtAttr => $dtAttrValue)
            {{ $dtAttr }}="{{ $dtAttrValue === true ? '' : $dtAttrValue }}"
        @endforeach
    >
        <option value="">{{ $dtPlaceholder !== '' ? $dtPlaceholder : __('datatable::datatable.filter_all') }}</option>
        @foreach($column->getInlineFilterOptions() as $value => $label)
            <option value="{{ $value }}" wire:key="opt-{{ $dtFilterId }}-{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>

@elseif($colFilterType === 'radio')
    {{-- Radio group --}}
    <div class="dt-option-list" role="radiogroup" aria-label="{{ $dtLabel }}">
        <label class="dt-option" wire:key="opt-{{ $dtFilterId }}-all">
            <input type="radio" value="" wire:model.live="{{ $dtField }}">
            <span class="dt-text-muted">{{ $dtPlaceholder !== '' ? $dtPlaceholder : __('datatable::datatable.filter_all') }}</span>
        </label>
        @foreach($column->getInlineFilterOptions() as $value => $label)
            <label class="dt-option" wire:key="opt-{{ $dtFilterId }}-{{ $value }}">
                <input type="radio" value="{{ $value }}" wire:model.live="{{ $dtField }}">
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>

@elseif($colFilterType === 'checkbox')
    {{-- Single boolean checkbox --}}
    <label class="dt-switch" for="{{ $dtFilterId }}-check">
        <input type="checkbox" id="{{ $dtFilterId }}-check" wire:model.live="{{ $dtField }}">
        <span class="dt-small">{{ $column->getInlineFilterLabel() }}</span>
    </label>

@elseif($colFilterType === 'multiselect')
    {{-- Multi-select (checkbox list) --}}
    <div class="dt-option-list" role="group" aria-label="{{ $dtLabel }}">
        @foreach($column->getInlineFilterOptions() as $value => $label)
            <label class="dt-option" wire:key="opt-{{ $dtFilterId }}-{{ $value }}">
                <input type="checkbox" value="{{ $value }}" wire:model.live="{{ $dtField }}">
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
@endif
