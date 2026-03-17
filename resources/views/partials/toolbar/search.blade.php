{{--
    Global search field.

    Params: $dtId, $search, $dtSearchTargets
--}}
<div class="dt-input-group">
    <span class="dt-input-group__addon" aria-hidden="true">
        <span wire:loading.remove wire:target="{{ $dtSearchTargets }}">@include('datatable::partials.icon', ['name' => 'search'])</span>
        <span wire:loading wire:target="{{ $dtSearchTargets }}" class="dt-spinner dt-spinner--sm"></span>
    </span>
    <input
        type="search"
        id="{{ $dtId }}-search"
        wire:model.live.debounce.{{ config('datatable.search_debounce_ms', 300) }}ms="search"
        placeholder="{{ __('datatable::datatable.search_placeholder') }}"
        class="dt-input"
        autocomplete="off"
        aria-label="{{ __('datatable::datatable.search_placeholder') }}"
    >
    @if($search !== '')
        <button
            type="button"
            class="dt-btn dt-btn--outline dt-btn--icon"
            wire:click="$set('search', '')"
            aria-label="{{ __('datatable::datatable.clear_search_input') }}"
        >
            @include('datatable::partials.icon', ['name' => 'x'])
        </button>
    @endif
</div>
