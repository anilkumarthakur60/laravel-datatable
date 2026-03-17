{{--
    One data row.

    Params: $dtId, $row, $columns, $rowActions, $hasBulk, $hasRowActions,
            $hasExpandable, $hasInlineEdit, $totalCols
--}}
@php
    $dtKey = $row->getKey();
    /** Called three times per row before; once now (finding B3). */
    $dtIsExpanded = $hasExpandable && $this->isRowExpanded($dtKey);
    $dtExpandedId = $dtId . '-exp-' . md5((string) $dtKey);

    /**
     * "Select row 018e4c1a-9f3d-7c2e-b8a1-2f6d3c4e5b7a", read out character by
     * character, tells the user nothing about which record they are about to bulk
     * delete (finding A4). Name the row by its content instead: the component may
     * override getRowLabel(), otherwise fall back to the first visible column.
     * This calls getValue() once for a column this row renders anyway, then uses
     * the key as a final fallback.
     */
    $dtRowLabel = '';

    if (method_exists($this, 'getRowLabel')) {
        $dtRowLabel = trim((string) $this->getRowLabel($row));
    } elseif ($columns !== []) {
        $dtFirstColumn = $columns[array_key_first($columns)];
        $dtRowLabel = trim($dtFirstColumn->toValueString($dtFirstColumn->getValue($row)));
    }

    if ($dtRowLabel === '') {
        $dtRowLabel = (string) $dtKey;
    }
@endphp
<tr class="{{ $this->getRowClass($row) }}" wire:key="row-{{ $dtKey }}">

    @if($hasExpandable)
        <td class="dt-text-center">
            <button
                type="button"
                class="dt-btn dt-btn--ghost dt-btn--icon dt-btn--sm"
                wire:click="toggleRowExpansion({{ \Illuminate\Support\Js::from($dtKey) }})"
                aria-expanded="{{ $dtIsExpanded ? 'true' : 'false' }}"
                @if($dtIsExpanded) aria-controls="{{ $dtExpandedId }}" @endif
                aria-label="{{ __('datatable::datatable.expand_row', ['row' => $dtRowLabel]) }}"
            >
                @include('datatable::partials.icon', ['name' => $dtIsExpanded ? 'chevron-up' : 'chevron-down'])
            </button>
        </td>
    @endif

    @if($hasBulk)
        <td class="dt-text-center">
            <input
                type="checkbox"
                class="dt-checkbox"
                wire:model.live="selectedRows"
                value="{{ $dtKey }}"
                aria-label="{{ __('datatable::datatable.select_row', ['row' => $dtRowLabel]) }}"
            >
        </td>
    @endif

    @foreach($columns as $column)
        @include('datatable::partials.body-cell', [
            'dtId'          => $dtId,
            'row'           => $row,
            'column'        => $column,
            'hasInlineEdit' => $hasInlineEdit,
        ])
    @endforeach

    @if($hasRowActions)
        <td class="dt-text-center" data-label="{{ __('datatable::datatable.actions_header') }}">
            <div class="dt-flex dt-gap-1 dt-justify-center">
                @foreach($rowActions as $item)
                    {{--
                        Capability dispatch, not an instanceof chain over a closed
                        set of classes. The old switch had no @else, so a user's own
                        Action subclass rendered *nothing at all* (finding B4).

                        isActionable() is the gate: the same predicate
                        handleRowAction() applies before dispatching, so a rendered
                        button and the server can never disagree (D1/D20).
                        ActionGroup does not extend Action yet, hence the
                        method_exists fallback.
                    --}}
                    @if(method_exists($item, 'getActions'))
                        @include('datatable::partials.action-group', [
                            'dtId'  => $dtId,
                            'group' => $item,
                            'row'   => $row,
                        ])
                    @elseif(method_exists($item, 'isActionable') ? $item->isActionable($row) : $item->isVisible($row))
                        <span wire:key="act-{{ $dtKey }}-{{ $item->getName() }}" class="dt-inline-flex">
                            @include('datatable::partials.action-button', [
                                'action'     => $item,
                                'row'        => $row,
                                'labelClass' => 'dt-action-label dt-lg-inline',
                            ])
                        </span>
                    @endif
                @endforeach
            </div>
        </td>
    @endif
</tr>

@if($dtIsExpanded)
    @include('datatable::partials.expanded-row', ['row' => $row, 'totalCols' => $totalCols, 'dtExpandedId' => $dtExpandedId])
@endif
