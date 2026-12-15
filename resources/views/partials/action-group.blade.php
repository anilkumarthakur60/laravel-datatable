{{--
    An ActionGroup, rendered as a menu-button dropdown.

    Params: $dtId, $group, $row
--}}
@php
    $dtGroupVisible = method_exists($group, 'isActionable')
        ? $group->isActionable($row)
        : $group->isVisible($row);

    $dtItems = $dtGroupVisible
        ? array_values(array_filter(
            $group->getActions(),
            static fn ($action) => method_exists($action, 'isActionable')
                ? $action->isActionable($row)
                : $action->isVisible($row),
        ))
        : [];
@endphp
@if($dtItems !== [])
    @php $dtMenuId = $dtId . '-grp-' . md5($row->getKey() . '|' . $group->getName()); @endphp
    <div
        class="dt-dropdown"
        wire:key="act-{{ $row->getKey() }}-{{ $group->getName() }}"
        x-data="dtDropdown('end')"
        x-on:keydown.escape.prevent.stop="dtClose()"
        x-on:keydown="dtKeydown($event)"
        x-on:resize.window="open && dtPlace()"
        x-on:scroll.window.capture.passive="open && dtPlace()"
    >
        <button
            type="button"
            class="{{ $group->getClass() }}"
            x-ref="dtTrigger"
            x-on:click="dtToggle()"
            aria-haspopup="true"
            :aria-expanded="open ? 'true' : 'false'"
            aria-expanded="false"
            aria-controls="{{ $dtMenuId }}"
        >
            @if($group->getIcon())@include('datatable::partials.icon', ['name' => $group->getIcon()])@endif
            {{ $group->getLabel() }}
            @include('datatable::partials.icon', ['name' => 'chevron-down'])
        </button>
        <div
            id="{{ $dtMenuId }}"
            x-ref="dtMenu"
            x-show="open"
            x-cloak
            x-transition.opacity
            x-on:click.outside="dtClose(false)"
            role="group"
            aria-label="{{ $group->getLabel() }}"
            class="dt-dropdown__menu dt-dropdown__menu--end"
        >
            @foreach($dtItems as $action)
                <span wire:key="act-{{ $row->getKey() }}-{{ $group->getName() }}-{{ $action->getName() }}" x-on:click="dtClose(false)">
                    @include('datatable::partials.action-button', [
                        'action' => $action,
                        'row'    => $row,
                        'class'  => 'dt-dropdown__item',
                    ])
                </span>
            @endforeach
        </div>
    </div>
@endif
