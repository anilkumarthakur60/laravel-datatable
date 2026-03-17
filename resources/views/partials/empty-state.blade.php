{{--
    Empty-table state.

    Params: $totalCols, $dtHasAnyFilterState
--}}
<tr>
    <td colspan="{{ max(1, $totalCols) }}">
        <div class="dt-empty">
            @include('datatable::partials.icon', ['name' => 'inbox', 'class' => 'dt-icon--xl'])
            <p class="dt-fw-600 dt-mb-0 dt-mt-2">{{ config('datatable.empty_message') ?: __('datatable::datatable.empty_message') }}</p>
            @if($dtHasAnyFilterState)
                <p class="dt-small dt-text-muted">{{ __('datatable::datatable.empty_with_filters') }}</p>
                {{--
                    The old expression forgot columnFilters, so a user who filtered
                    themselves into an empty table could not get out of it without a
                    page reload (finding L12). Livewire pools $wire calls made in the
                    same tick, so this is one request, not four.
                --}}
                <button
                    type="button"
                    class="dt-btn dt-btn--sm dt-btn--outline"
                    wire:click="$set('search', ''); resetFilters(); clearAllColumnSearch(); $set('columnFilters', {})"
                >
                    @include('datatable::partials.icon', ['name' => 'x-circle'])
                    {{ __('datatable::datatable.clear_search') }}
                </button>
            @endif
        </div>
    </td>
</tr>
