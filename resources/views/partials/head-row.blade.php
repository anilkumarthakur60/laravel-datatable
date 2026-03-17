{{--
    The header row.

    Params: $dtId, $columns, $columnSearch, $columnFilters, $multiSort,
            $hasBulk, $hasRowActions, $hasExpandable, $selectAll,
            $dtMultiSortable, $dtHasSelection
--}}
<tr>
    @if($hasExpandable)
        {{-- A <th> whose only content is an icon button announces nothing at all
             in table-navigation mode, so the column gets a real name (A13). --}}
        <th class="dt-text-center dt-col-w-expand" scope="col">
            <span class="dt-sr-only">{{ __('datatable::datatable.expand_column') }}</span>
            <button
                type="button"
                class="dt-btn dt-btn--ghost dt-btn--icon dt-btn--sm"
                wire:click="collapseAllRows"
                title="{{ __('datatable::datatable.collapse_all') }}"
                aria-label="{{ __('datatable::datatable.collapse_all') }}"
            >
                @include('datatable::partials.icon', ['name' => 'chevron-bar-contract'])
            </button>
        </th>
    @endif

    @if($hasBulk)
        <th class="dt-text-center dt-col-w-select" scope="col">
            {{-- "3 of 10 selected" has to read as mixed, not unchecked (A21). --}}
            <input
                type="checkbox"
                class="dt-checkbox"
                wire:model.live="selectAll"
                x-effect="$el.indeterminate = {{ $dtHasSelection && ! $selectAll ? 'true' : 'false' }}"
                :aria-checked="$el.indeterminate ? 'mixed' : ($el.checked ? 'true' : 'false')"
                aria-label="{{ __('datatable::datatable.select_all_page') }}"
            >
        </th>
    @endif

    @foreach($columns as $column)
        @include('datatable::partials.head-cell', [
            'dtId'            => $dtId,
            'column'          => $column,
            'columnSearch'    => $columnSearch,
            'columnFilters'   => $columnFilters,
            'multiSort'       => $multiSort,
            'dtMultiSortable' => $dtMultiSortable,
        ])
    @endforeach

    @if($hasRowActions)
        <th class="dt-text-center dt-col-w-min" scope="col">{{ __('datatable::datatable.actions_header') }}</th>
    @endif
</tr>
