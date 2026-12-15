{{--
    Column-visibility dropdown.

    Params: $dtId, $toggleableColumns
--}}
<div
    class="dt-dropdown"
    x-data="dtDropdown('end')"
    x-on:keydown.escape.prevent.stop="dtClose()"
    x-on:keydown="dtKeydown($event)"
    x-on:resize.window="open && dtPlace()"
    x-on:scroll.window.capture.passive="open && dtPlace()"
>
    <button
        type="button"
        class="dt-btn dt-btn--sm dt-btn--outline dt-btn--icon"
        x-ref="dtTrigger"
        x-on:click="dtToggle()"
        aria-haspopup="true"
        :aria-expanded="open ? 'true' : 'false'"
        aria-expanded="false"
        aria-controls="{{ $dtId }}-colvis"
        title="{{ __('datatable::datatable.columns_toggle') }}"
        aria-label="{{ __('datatable::datatable.columns_toggle') }}"
    >
        @include('datatable::partials.icon', ['name' => 'columns'])
    </button>
    <div
        id="{{ $dtId }}-colvis"
        x-ref="dtMenu"
        x-show="open"
        x-cloak
        x-transition.opacity
        x-on:click.outside="dtClose(false)"
        role="group"
        aria-label="{{ __('datatable::datatable.toggle_columns_title') }}"
        class="dt-dropdown__menu dt-dropdown__menu--end"
    >
        <div class="dt-dropdown__title">{{ __('datatable::datatable.toggle_columns_title') }}</div>
        @foreach($toggleableColumns as $col)
            @php $dtColId = $dtId . '-col-' . md5($col->getName()); @endphp
            <label class="dt-dropdown__check dt-check" for="{{ $dtColId }}" wire:key="colvis-{{ $col->getName() }}">
                <input
                    type="checkbox"
                    id="{{ $dtColId }}"
                    wire:click="toggleColumn({{ \Illuminate\Support\Js::from($col->getName()) }})"
                    @checked(! $this->isColumnHidden($col->getName()))
                >
                <span class="dt-small">{{ $col->getLabel() }}</span>
            </label>
        @endforeach
    </div>
</div>
