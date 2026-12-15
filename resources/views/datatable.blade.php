{{--
    DataTable: orchestrator.

    Everything below is an @include of a named partial under
    resources/views/partials (and modals/, components/). Publish with
    `--tag=datatable-views` and edit only the partial you care about; the rest keep
    resolving from the package and keep receiving upstream fixes.

    The whole template is a single root node: @assets buffers and relocates its
    contents, so the trailing <style> no longer relies on Livewire's habit of
    stripping <style> blocks before it counts root elements (finding S1).
--}}
@php
    use Illuminate\Support\Str;

    $stickyHeader = config('datatable.sticky_header', false);
    $stickyOffset = config('datatable.sticky_header_offset', '0px');
    $tableMaxHeight = config('datatable.table_max_height', '70vh');

    $tableClasses = 'dt-table';
    if (config('datatable.striped', false))  { $tableClasses .= ' dt-table--striped'; }
    if (config('datatable.hover', true))     { $tableClasses .= ' dt-table--hover'; }
    if (config('datatable.bordered', true))  { $tableClasses .= ' dt-table--bordered'; }
    if (config('datatable.compact', false))  { $tableClasses .= ' dt-table--compact'; }
    if ($stickyHeader)                       { $tableClasses .= ' dt-table--sticky'; }

    /**
     * Theme hook. The stylesheet has shipped .dt-dark / .dt-light / .dt-auto hooks
     * all along but nothing ever emitted them, so following the OS preference
     * meant publishing this whole view to add one class (finding C9).
     */
    $dtThemeClass = match ($this->theme()) {
        'auto'  => ' dt-auto',
        'dark'  => ' dt-dark',
        'light' => ' dt-light',
        default => '',
    };

    /**
     * Unique per component instance. Two tables on one page both emitted
     * id="col-name", and label[for] resolution is document-wide and always picks
     * the first match, so clicking one table's "Name" toggle hid the *other*
     * table's column (finding P4). Every id below is scoped to this.
     */
    $dtId = 'dt-' . $this->getId();

    /**
     * Capability checks rather than class_uses_recursive(static::class): inside a
     * Livewire render `static::` happens to resolve to the component, but only
     * because of a private Livewire mechanism, and it silently resolves to the
     * *engine* anywhere else (finding L15).
     */
    $hasBulk = count($bulkActions) > 0;
    $hasRowActions = count($rowActions) > 0;
    $hasExpandable = method_exists($this, 'hasExpandableContent') && $this->hasExpandableContent();
    $hasInlineEdit = method_exists($this, 'isEditing');
    $hasImporting = method_exists($this, 'openImportModal') && $this->importEnabled();
    $hasExporting = ! method_exists($this, 'exportEnabled') || $this->exportEnabled();
    $hasAggregates = $this->hasAnyAggregate() && $this->showAggregates;
    $totalCols = count($columns) + ($hasBulk ? 1 : 0) + ($hasRowActions ? 1 : 0) + ($hasExpandable ? 1 : 0);

    /** Hoisted out of the render loops: each of these used to be called 2-3× per render (finding B3). */
    $toggleableColumns = $this->getToggleableColumns();
    $dtActiveFilterCount = $this->getActiveFilterCount();
    $dtHasColumnSearch = $this->hasColumnSearch();
    $dtSelectedCount = $this->getSelectedCount();
    $dtHasSelection = $this->hasSelectedRows();

    $dtSortableCount = 0;
    foreach ($columns as $dtColumn) {
        if ($dtColumn->isSortable()) {
            $dtSortableCount++;
        }
    }
    $dtMultiSortable = $dtSortableCount > 1;

    /** Everything currently narrowing the result set, for the status region and the empty state. */
    $dtConstraintCount = $dtActiveFilterCount
        + ($search !== '' ? 1 : 0)
        + count(array_filter($columnSearch, static fn ($v) => $v !== '' && $v !== null))
        + count(array_filter($columnFilters, static fn ($v) => $v !== '' && $v !== null && $v !== []));
    $dtHasAnyFilterState = $dtConstraintCount > 0;
    $dtStatusSuffix = $dtHasAnyFilterState
        ? ': ' . __('datatable::datatable.filters_applied', ['count' => $dtConstraintCount])
        : '';

    /** Accessible name for the table. Override tableCaption() on the component to set your own. */
    $dtCaption = method_exists($this, 'tableCaption')
        ? (string) $this->tableCaption()
        : __('datatable::datatable.table_label', [
            'name' => Str::of(class_basename($this))->beforeLast('Table')->headline()->toString(),
        ]);

    /** Announced when an inline edit opens; see the F7 report for the "saved" follow-up. */
    $dtEditMessage = '';
    if ($hasInlineEdit && $this->editingColumn !== '') {
        foreach ($columns as $dtColumn) {
            if ($dtColumn->getName() === $this->editingColumn) {
                $dtEditMessage = __('datatable::datatable.edit_value', ['column' => $dtColumn->getLabel()]);
                break;
            }
        }
    }

    /**
     * Narrow target list for the search-box spinner only. The full-table overlay
     * deliberately has no wire:target, which in Livewire means "any request for
     * this component" (finding L9).
     */
    // toggleFilters is absent on purpose: opening the panel does not change the rows, so it gets no spinner.
    $dtSearchTargets = 'search,perPage,sortBy,addMultiSort,activeFilters,resetFilters,columnSearch,columnFilters,toggleColumn,gotoPage,nextPage,previousPage';
@endphp

<div
    class="dt-wrapper{{ $dtThemeClass }}"
    @if($stickyHeader) style="--dt-sticky-top: {{ $stickyOffset }}; --dt-table-height: {{ $tableMaxHeight }};" @endif
    x-data
>

    @if($this->showConfirmModal)
        @include('datatable::modals.confirm', ['dtId' => $dtId])
    @endif

    @if($hasImporting && $this->showImportModal)
        @include('datatable::modals.import', ['dtId' => $dtId])
    @endif

    <div class="dt-card">

        @include('datatable::partials.status-region', [
            'rows'           => $rows,
            'dtStatusSuffix' => $dtStatusSuffix,
            'dtEditMessage'  => $dtEditMessage,
        ])

        @include('datatable::partials.toolbar', [
            'dtId'                => $dtId,
            'headerActions'       => $headerActions,
            'filters'             => $filters,
            'toggleableColumns'   => $toggleableColumns,
            'hasImporting'        => $hasImporting,
            'hasExporting'        => $hasExporting,
            'multiSort'           => $multiSort,
            'search'              => $search,
            'showFilters'         => $showFilters,
            'dtActiveFilterCount' => $dtActiveFilterCount,
            'dtHasColumnSearch'   => $dtHasColumnSearch,
            'dtSearchTargets'     => $dtSearchTargets,
        ])

        @if($showFilters && count($filters))
            @include('datatable::partials.filters-panel', [
                'dtId'          => $dtId,
                'filters'       => $filters,
                'activeFilters' => $activeFilters,
            ])
        @endif

        @if($dtHasSelection && count($bulkActions))
            @include('datatable::partials.bulk-bar', [
                'bulkActions'     => $bulkActions,
                'dtSelectedCount' => $dtSelectedCount,
            ])
        @endif

        @include('datatable::partials.table', [
            'dtId'                => $dtId,
            'rows'                => $rows,
            'columns'             => $columns,
            'rowActions'          => $rowActions,
            'tableClasses'        => $tableClasses,
            'columnSearch'        => $columnSearch,
            'columnFilters'       => $columnFilters,
            'multiSort'           => $multiSort,
            'selectAll'           => $selectAll,
            'hasBulk'             => $hasBulk,
            'hasRowActions'       => $hasRowActions,
            'hasExpandable'       => $hasExpandable,
            'hasInlineEdit'       => $hasInlineEdit,
            'hasAggregates'       => $hasAggregates,
            'totalCols'           => $totalCols,
            'dtCaption'           => $dtCaption,
            'dtMultiSortable'     => $dtMultiSortable,
            'dtHasSelection'      => $dtHasSelection,
            'dtHasAnyFilterState' => $dtHasAnyFilterState,
        ])

        @if($rows->total() > 0)
            @include('datatable::partials.footer', [
                'dtId'           => $dtId,
                'rows'           => $rows,
                'perPageOptions' => $perPageOptions,
                'dtCaption'      => $dtCaption,
            ])
        @endif

    </div>{{-- end .dt-card --}}

    @include('datatable::partials.scripts')

    {{--
        @assets, not @once. @once state lives on the View factory and is flushed
        between requests, so a Livewire update re-serialised the whole ~39 KB
        stylesheet into every AJAX response, where Livewire's morph parses it and
        throws it away, because createElement() keeps only firstElementChild
        (finding S1). @assets records the key in the component snapshot, so the CSS
        is sent once per page and never again, and lands in <head> instead of
        mid-body.
    --}}
    @if(config('datatable.styles', 'inline') === 'inline')
        @assets
            @dataTableStyles
        @endassets
    @endif

</div>{{-- end .dt-wrapper --}}
