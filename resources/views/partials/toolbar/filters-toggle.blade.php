{{--
    Filters-panel toggle, with a count bubble for the active filters.

    Params: $dtId, $showFilters, $dtActiveFilterCount
--}}
<button
    type="button"
    class="dt-btn dt-btn--sm dt-btn--icon dt-btn--badged {{ $showFilters ? 'dt-btn--active' : 'dt-btn--outline' }}"
    {{-- Opening the panel changes no rows, so it must not flash the table overlay. The
         wrapper is marked "quiet" for the length of this one request (CSS hides the
         overlay under that mark); the server still owns showFilters. --}}
    x-on:click="const w = $el.closest('.dt-wrapper'); w.dataset.dtQuiet = '1'; $wire.toggleFilters().finally(() => delete w.dataset.dtQuiet)"
    aria-expanded="{{ $showFilters ? 'true' : 'false' }}"
    @if($showFilters) aria-controls="{{ $dtId }}-filters-panel" @endif
    title="{{ __('datatable::datatable.filter_toggle') }}"
    aria-label="{{ __('datatable::datatable.filter_toggle') }}"
>
    @include('datatable::partials.icon', ['name' => 'funnel'])
    @if($dtActiveFilterCount > 0)
        <span class="dt-btn__count">{{ $dtActiveFilterCount }}</span>
        <span class="dt-sr-only">{{ __('datatable::datatable.filters_applied', ['count' => $dtActiveFilterCount]) }}</span>
    @endif
</button>
