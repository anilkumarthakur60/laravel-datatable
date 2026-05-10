{{--
    Filters panel.

    Params: $dtId, $filters, $activeFilters
--}}
<div class="dt-panel" id="{{ $dtId }}-filters-panel" wire:key="filters-panel">
    <div class="dt-filter-grid">
        @foreach($filters as $filter)
            {{-- The apply path and the active-filter badge both honour visible(),
                 so rendering a gated filter here would produce a control that
                 looks live and does nothing. --}}
            @continue(! $filter->isVisible())
            <div wire:key="filter-{{ $filter->getName() }}">
                @include($filter->getView(), [
                    'filter' => $filter,
                    'value'  => $activeFilters[$filter->getName()] ?? $filter->getDefault(),
                ])
            </div>
        @endforeach
        <div>
            <button type="button" class="dt-btn dt-btn--sm dt-btn--outline dt-text--danger" wire:click="resetFilters">
                @include('datatable::partials.icon', ['name' => 'x-circle'])
                {{ __('datatable::datatable.reset_filters') }}
            </button>
        </div>
    </div>
</div>
