{{--
    One column header: sort control, description hint, and the inline
    search/filter popover.

    Params: $dtId, $column, $columnSearch, $columnFilters, $multiSort,
            $dtMultiSortable
--}}
@php
    $dtName = $column->getName();
    $colSearchable = $column->isColumnSearchable();
    $colHasFilter = $column->hasInlineFilter();
    $colHasControl = $colSearchable || $colHasFilter;
    $colFilterType = $column->getInlineFilterType();
    $colCurrent = $colSearchable
        ? ($columnSearch[$dtName] ?? '')
        : ($colHasFilter ? ($columnFilters[$column->getInlineFilterColumn()] ?? null) : null);
    $colActive = $colSearchable
        ? ($colCurrent !== '' && $colCurrent !== null)
        : ($colHasFilter && $column->inlineFilterHasValue($colCurrent));
    $colSelected = ! $colActive
        ? ''
        : ($colSearchable ? $colCurrent : $column->getInlineFilterDisplay($colCurrent));

    /**
     * Sort state as ARIA understands it. Without this the only expression of
     * "which column is this table sorted by" is an aria-hidden icon glyph, i.e.
     * nothing at all for a screen reader (finding A1).
     */
    $dtAriaSort = 'none';

    if ($column->isSortable()) {
        if ($multiSort !== []) {
            foreach ($multiSort as $dtEntry) {
                if ($dtEntry['column'] === $dtName) {
                    $dtAriaSort = $dtEntry['direction'] === 'asc' ? 'ascending' : 'descending';
                    break;
                }
            }
        } elseif ($this->sortColumn === $dtName) {
            $dtAriaSort = $this->sortDirection === 'asc' ? 'ascending' : 'descending';
        }
    }

    $dtSortIdx = $column->isSortable() ? $this->getMultiSortIndex($dtName) : null;
    $dtFilterPanelId = $dtId . '-cf-' . md5(($colSearchable ? 's:' : 'f:') . ($colSearchable ? $dtName : (string) $column->getInlineFilterColumn()));
@endphp
<th
    wire:key="th-{{ $dtName }}"
    class="{{ $column->getHeaderClass() }}"
    style="{{ $column->getCellStyle() }}"
    scope="col"
    @if($column->isSortable()) aria-sort="{{ $dtAriaSort }}" @endif
>
    <div class="dt-th-content">
        @if($column->isSortable())
            {{--
                One handler branching on the Shift key, rather than a wire:click
                plus a separate x-on:click.shift that was gated on
                `count($multiSort) > 0`: a condition only that same handler could
                ever make true, which made multi-sort, its badge, its index and its
                "clear" button all unreachable dead code (finding L6).

                A button's native keyboard activation dispatches a click carrying
                the modifier state, so Shift+Enter / Shift+Space append to the sort
                exactly like Shift+click, and multi-sort stops being mouse-only
                (finding A23). wire:click is itself compiled to x-on:click by
                Livewire, so this is no less robust than what it replaces.
            --}}
            <button
                type="button"
                class="dt-sort-btn"
                x-on:click="$event.shiftKey
                    ? $wire.addMultiSort({{ \Illuminate\Support\Js::from($dtName) }})
                    : $wire.sortBy({{ \Illuminate\Support\Js::from($dtName) }})"
                aria-label="{{ __('datatable::datatable.sort_by', ['column' => $column->getLabel()]) }}"
                @if($dtMultiSortable) aria-describedby="{{ $dtId }}-sort-hint" @endif
                @if($column->getDescription()) title="{{ $column->getLabel() }}: {{ $column->getDescription() }}" @endif
            >
                <span>{{ $column->getLabel() }}</span>
                @include('datatable::partials.icon', ['name' => $this->getSortIcon($dtName), 'class' => 'dt-text-muted'])
                @if($dtSortIdx !== null)
                    <span class="dt-sort-index">{{ $dtSortIdx }}</span>
                @endif
            </button>
        @else
            <span class="dt-fw-600" @if($column->getDescription()) title="{{ $column->getDescription() }}" @endif>{{ $column->getLabel() }}</span>
        @endif

        @if($column->getDescription())
            @include('datatable::partials.icon', ['name' => 'info-circle', 'class' => 'dt-text-muted', 'title' => $column->getDescription()])
        @endif

        @if($colHasControl)
            <div
                class="dt-inline-flex dt-items-center dt-gap-1"
                :class="{ 'dt-popover-host--open': open }"
                x-data="dtPopover()"
                x-on:keydown.escape.prevent.stop="dtClose()"
                x-on:resize.window="open && dtPlace()"
                x-on:scroll.window.passive="open && dtPlace()"
            >
                <button
                    type="button"
                    x-ref="btn"
                    x-on:click="dtToggle()"
                    class="dt-filter-btn {{ $colActive ? 'dt-filter-btn--active' : '' }}"
                    aria-haspopup="dialog"
                    :aria-expanded="open ? 'true' : 'false'"
                    aria-expanded="false"
                    aria-controls="{{ $dtFilterPanelId }}"
                    aria-label="{{ __('datatable::datatable.filter_column', ['column' => $column->getLabel()]) }}"
                >
                    @include('datatable::partials.icon', ['name' => $colActive ? 'funnel-fill' : 'funnel'])
                </button>

                @if($colActive)
                    <span class="dt-badge dt-badge--soft dt-badge--pill">
                        <span class="dt-truncate" title="{{ $colSelected }}">{{ $colSelected }}</span>
                        <button
                            type="button"
                            class="dt-filter-btn"
                            wire:click="{{ $colSearchable
                                ? 'clearColumnSearch(' . \Illuminate\Support\Js::from($dtName) . ')'
                                : 'clearColumnFilter(' . \Illuminate\Support\Js::from($column->getInlineFilterColumn()) . ')' }}"
                            aria-label="{{ __('datatable::datatable.clear_column_filter', ['column' => $column->getLabel()]) }}"
                        >@include('datatable::partials.icon', ['name' => 'x-circle-fill'])</button>
                    </span>
                @endif

                <div
                    id="{{ $dtFilterPanelId }}"
                    x-show="open"
                    x-cloak
                    x-transition:enter="dt-pop-transition"
                    x-transition:enter-start="dt-pop-start"
                    x-transition:enter-end="dt-pop-end"
                    x-transition:leave="dt-pop-transition"
                    x-transition:leave-start="dt-pop-end"
                    x-transition:leave-end="dt-pop-start"
                    x-on:click.outside="dtClose(false)"
                    class="dt-popover"
                    role="dialog"
                    aria-label="{{ __('datatable::datatable.filter_column', ['column' => $column->getLabel()]) }}"
                    :style="{ top: top + 'px', left: left + 'px' }"
                >
                    <div class="dt-popover__header">
                        <span class="dt-popover__heading">
                            <span class="dt-popover__icon">
                                @include('datatable::partials.icon', ['name' => $colSearchable ? 'search' : $column->getInlineFilterIcon()])
                            </span>
                            <span class="dt-popover__titles">
                                <span class="dt-popover__title">{{ $column->getLabel() }}</span>
                                <span class="dt-popover__subtitle">{{ $colSearchable ? __('datatable::datatable.filter_type_contains') : $column->getInlineFilterTypeLabel() }}</span>
                            </span>
                        </span>
                        <button type="button" class="dt-modal__close" x-on:click="dtClose()" aria-label="{{ __('datatable::datatable.close') }}">
                            @include('datatable::partials.icon', ['name' => 'x'])
                        </button>
                    </div>

                    <div class="dt-popover__body">
                        @include('datatable::partials.column-filter', [
                            'column'        => $column,
                            'colSearchable' => $colSearchable,
                            'colFilterType' => $colFilterType,
                            'colActive'     => $colActive,
                            'dtFilterId'    => $dtFilterPanelId,
                        ])
                    </div>

                    @if($colActive)
                        <div class="dt-popover__footer">
                            <button
                                type="button"
                                class="dt-btn dt-btn--link dt-text--danger dt-small"
                                wire:click="{{ $colSearchable
                                    ? 'clearColumnSearch(' . \Illuminate\Support\Js::from($dtName) . ')'
                                    : 'clearColumnFilter(' . \Illuminate\Support\Js::from($column->getInlineFilterColumn()) . ')' }}"
                                x-on:click="dtClose()"
                            >
                                @include('datatable::partials.icon', ['name' => 'x-circle'])
                                {{ __('datatable::datatable.clear_search') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</th>
