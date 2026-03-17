{{--
    One data cell: the column's own view, plus the inline-edit and copy
    affordances when the column opts into them.

    Params: $dtId, $row, $column, $hasInlineEdit
--}}
@php
    $dtName = $column->getName();
    $dtKey = $row->getKey();
    $dtEditable = $hasInlineEdit && $column->isEditable();
    $dtIsEditing = $dtEditable && $this->isEditing($dtKey, $dtName);
    $dtEditId = $dtId . '-edit-' . md5($dtKey . '|' . $dtName);
@endphp
<td
    wire:key="cell-{{ $dtKey }}-{{ $dtName }}"
    class="{{ $column->getCellClass() }}"
    style="{{ $column->getCellStyle() }}"
    data-label="{{ $column->getLabel() }}"
    @if($column->getTooltip()) title="{{ $column->getTooltip() }}" @endif
>
    @if($dtIsEditing)
        <div class="dt-flex dt-gap-1 dt-items-center">
            <label class="dt-sr-only" for="{{ $dtEditId }}">{{ __('datatable::datatable.edit_value', ['column' => $column->getLabel()]) }}</label>
            {{--
                wire:model.blur, not .live: the value is only read by
                saveInlineEdit(), and .live on a free-text input fires a request,
                causing a full COUNT + SELECT per keystroke (finding L7).
                x-init focus is deterministic where the `autofocus` content
                attribute on a morph-inserted element is not (finding A8).
            --}}
            <input
                type="text"
                id="{{ $dtEditId }}"
                class="dt-input"
                wire:model.blur="editingValue"
                wire:keydown.enter.prevent="saveInlineEdit"
                wire:keydown.escape.prevent="cancelInlineEdit"
                x-init="$el.focus(); $el.select()"
            >
            <button type="button" class="dt-btn dt-btn--success dt-btn--icon dt-btn--sm" wire:click="saveInlineEdit" title="{{ __('datatable::datatable.save') }}" aria-label="{{ __('datatable::datatable.save') }}">@include('datatable::partials.icon', ['name' => 'check-lg'])</button>
            <button type="button" class="dt-btn dt-btn--outline dt-btn--icon dt-btn--sm" wire:click="cancelInlineEdit" title="{{ __('datatable::datatable.cancel_button') }}" aria-label="{{ __('datatable::datatable.cancel_button') }}">@include('datatable::partials.icon', ['name' => 'x-lg'])</button>
        </div>
    @else
        @php
            $cellValue = $column->getValue($row);
            // toValueString(), not toDisplayString(): the latter substitutes the
            // column's empty placeholder, so an edit field for a null cell would
            // pre-fill with "-" and the clipboard would copy a hyphen.
            $dtValue = $column->toValueString($cellValue);
        @endphp
        @if($dtEditable)
            {{--
                A real <button>, not a div[role=button][tabindex=0]: a div has no
                implicit activation behaviour, so Enter and Space did nothing at
                all on every editable cell: a focus stop that could not be
                operated from a keyboard (finding A5). It also nested links and
                buttons (the column view, the copy control) inside a role="button",
                and clicking one of those both navigated and started an edit.

                The current value is no longer shipped to the client: it went into
                a JS string literal hand-escaped with addslashes(), which does not
                escape newlines, so any multi-line cell was an uncaught
                SyntaxError that silently killed edit *and* copy for the whole row
                (finding V1). startEditing() gets the display string through
                Column::toDisplayString(), which also stops a backed enum or an
                array cast from being a hard 500 on `(string) $value` (D17).
            --}}
            <div class="dt-editable">
                @include($column->getView(), ['column' => $column, 'row' => $row, 'value' => $cellValue])
                <button
                    type="button"
                    class="dt-edit-icon dt-btn dt-btn--ghost dt-btn--icon dt-btn--sm"
                    wire:click="startEditing({{ \Illuminate\Support\Js::from($dtKey) }}, {{ \Illuminate\Support\Js::from($dtName) }}, {{ \Illuminate\Support\Js::from($dtValue) }})"
                    aria-label="{{ __('datatable::datatable.edit_cell', ['column' => $column->getLabel()]) }}"
                >
                    @include('datatable::partials.icon', ['name' => 'pencil'])
                </button>
            </div>
        @else
            @include($column->getView(), ['column' => $column, 'row' => $row, 'value' => $cellValue])
        @endif

        @if($column->isCopyable() && $cellValue !== null && $cellValue !== '')
            <button
                type="button"
                class="dt-btn dt-btn--ghost dt-btn--icon dt-btn--sm"
                x-data="{ copied: false }"
                x-on:click.stop="navigator.clipboard?.writeText({{ \Illuminate\Support\Js::from($dtValue) }})
                    .then(() => { copied = true; setTimeout(() => copied = false, 1500); })"
                :aria-label="copied
                    ? {{ \Illuminate\Support\Js::from(__('datatable::datatable.copied')) }}
                    : {{ \Illuminate\Support\Js::from(__('datatable::datatable.copy_value', ['column' => $column->getLabel()])) }}"
                aria-label="{{ __('datatable::datatable.copy_value', ['column' => $column->getLabel()]) }}"
            >
                <span x-show="! copied">@include('datatable::partials.icon', ['name' => 'clipboard'])</span>
                <span x-show="copied" x-cloak class="dt-text--success">@include('datatable::partials.icon', ['name' => 'check'])</span>
                <span class="dt-sr-only" role="status" aria-live="polite" x-text="copied ? {{ \Illuminate\Support\Js::from(__('datatable::datatable.copied')) }} : ''"></span>
            </button>
        @endif
    @endif
</td>
