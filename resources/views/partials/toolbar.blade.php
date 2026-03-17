{{--
    Toolbar shell. Each control is its own partial so a host app can publish and
    replace exactly the one it cares about.

    Params: $dtId, $headerActions, $filters, $toggleableColumns, $hasImporting,
            $hasExporting, $multiSort, $search, $showFilters,
            $dtActiveFilterCount, $dtHasColumnSearch, $dtSearchTargets
--}}
<div class="dt-toolbar" role="group" aria-label="{{ __('datatable::datatable.toolbar_label') }}">
    <div class="dt-flex dt-flex-wrap dt-items-center dt-gap-2">

        @include('datatable::partials.toolbar.header-actions', ['headerActions' => $headerActions])

        <div class="dt-ms-auto dt-flex dt-items-center dt-gap-2 dt-flex-wrap">

            @if(config('datatable.global_search_enabled', true))
                @include('datatable::partials.toolbar.search', [
                    'dtId'             => $dtId,
                    'search'           => $search,
                    'dtSearchTargets'  => $dtSearchTargets,
                ])
            @endif

            @if(count($filters))
                @include('datatable::partials.toolbar.filters-toggle', [
                    'dtId'                => $dtId,
                    'showFilters'         => $showFilters,
                    'dtActiveFilterCount' => $dtActiveFilterCount,
                ])
            @endif

            @if(count($toggleableColumns) > 0)
                @include('datatable::partials.toolbar.column-visibility', [
                    'dtId'              => $dtId,
                    'toggleableColumns' => $toggleableColumns,
                ])
            @endif

            @if($hasExporting)
                @include('datatable::partials.toolbar.export')
            @endif

            @include('datatable::partials.toolbar.utility-buttons', [
                'hasImporting'      => $hasImporting,
                'multiSort'         => $multiSort,
                'dtHasColumnSearch' => $dtHasColumnSearch,
            ])

        </div>
    </div>
</div>
