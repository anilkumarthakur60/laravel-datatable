{{--
    Import trigger + the two "clear this state" escape hatches.

    Params: $hasImporting, $multiSort, $dtHasColumnSearch
--}}
@if($hasImporting)
    <button
        type="button"
        class="dt-btn dt-btn--sm dt-btn--outline dt-btn--icon"
        wire:click="openImportModal"
        title="{{ __('datatable::datatable.import') }}"
        aria-label="{{ __('datatable::datatable.import') }}"
    >
        @include('datatable::partials.icon', ['name' => 'upload'])
    </button>
@endif

@if($multiSort !== [])
    <button
        type="button"
        class="dt-btn dt-btn--sm dt-btn--outline"
        wire:click="clearSort"
        title="{{ __('datatable::datatable.clear_multi_sort') }}"
        aria-label="{{ __('datatable::datatable.clear_multi_sort') }}"
    >
        @include('datatable::partials.icon', ['name' => 'sort'])
        <span class="dt-badge dt-badge--warning">{{ count($multiSort) }}</span>
    </button>
@endif

@if($dtHasColumnSearch)
    <button
        type="button"
        class="dt-btn dt-btn--sm dt-btn--outline"
        wire:click="clearAllColumnSearch"
        title="{{ __('datatable::datatable.clear_column_search') }}"
    >
        @include('datatable::partials.icon', ['name' => 'x-circle'])
        <span class="dt-small">{{ __('datatable::datatable.column_search') }}</span>
    </button>
@endif
