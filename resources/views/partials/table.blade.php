{{--
    The table itself, plus the loading overlay.

    Params: $dtId, $rows, $columns, $rowActions, $tableClasses, $columnSearch,
            $columnFilters, $multiSort, $selectAll, $hasBulk, $hasRowActions,
            $hasExpandable, $hasInlineEdit, $hasAggregates, $totalCols,
            $dtCaption, $dtMultiSortable, $dtHasSelection, $dtHasAnyFilterState
--}}
<div class="dt-relative">

    {{--
        wire:loading with no wire:target already means "any request for this
        component", which is exactly what a full-table overlay wants. The old
        explicit target list left column filters, pagination and row selection
        with no feedback at all on a slow query, so the user clicked again and
        doubled the load (finding L9). aria-hidden because the overlay is
        decoration: the announcement comes from aria-busy plus the status region,
        which is a real content change (finding A14).
    --}}
    <div
        wire:loading.class.remove="dt-hidden"
        wire:loading.delay.short
        class="dt-loading-overlay dt-hidden"
        aria-hidden="true"
    >
        <span class="dt-spinner dt-spinner--lg"></span>
        <span class="dt-small dt-text-muted">{{ __('datatable::datatable.loading') }}</span>
    </div>

    @if($dtMultiSortable)
        {{-- Referenced by every sort button's aria-describedby; outside the table
             because a <table> may hold at most one <caption>. --}}
        <div class="dt-sr-only" id="{{ $dtId }}-sort-hint">{{ __('datatable::datatable.multi_sort_hint') }}</div>
    @endif

    <div class="dt-table-responsive" wire:loading.attr="aria-busy">
        <table class="{{ $tableClasses }}">
            {{--
                A <caption> names the table: it is announced on entry and appears
                in the screen reader's table list, so two tables on one page are
                finally distinguishable instead of both being "Data table"
                (finding A12). Visually hidden by default so no existing layout
                shifts: drop `dt-sr-only` in your own CSS to show it.
            --}}
            <caption class="dt-caption dt-sr-only">{{ $dtCaption }}</caption>

            <thead>
                @include('datatable::partials.head-row', [
                    'dtId'            => $dtId,
                    'columns'         => $columns,
                    'columnSearch'    => $columnSearch,
                    'columnFilters'   => $columnFilters,
                    'multiSort'       => $multiSort,
                    'hasBulk'         => $hasBulk,
                    'hasRowActions'   => $hasRowActions,
                    'hasExpandable'   => $hasExpandable,
                    'selectAll'       => $selectAll,
                    'dtMultiSortable' => $dtMultiSortable,
                    'dtHasSelection'  => $dtHasSelection,
                ])
            </thead>

            <tbody>
                @forelse($rows as $row)
                    @include('datatable::partials.body-row', [
                        'dtId'          => $dtId,
                        'row'           => $row,
                        'columns'       => $columns,
                        'rowActions'    => $rowActions,
                        'hasBulk'       => $hasBulk,
                        'hasRowActions' => $hasRowActions,
                        'hasExpandable' => $hasExpandable,
                        'hasInlineEdit' => $hasInlineEdit,
                        'totalCols'     => $totalCols,
                    ])
                @empty
                    @include('datatable::partials.empty-state', [
                        'totalCols'           => $totalCols,
                        'dtHasAnyFilterState' => $dtHasAnyFilterState,
                    ])
                @endforelse
            </tbody>

            @if($hasAggregates && $rows->count() > 0)
                @include('datatable::partials.footer-row', [
                    'columns'       => $columns,
                    'hasBulk'       => $hasBulk,
                    'hasRowActions' => $hasRowActions,
                    'hasExpandable' => $hasExpandable,
                ])
            @endif
        </table>
    </div>
</div>
