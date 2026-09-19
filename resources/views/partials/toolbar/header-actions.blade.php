{{--
    Header actions (Create, Import…, anything table-level).

    Params: $headerActions
--}}
@if($headerActions !== [])
    <div class="dt-flex dt-gap-2 dt-flex-wrap">
        @foreach($headerActions as $action)
            {{-- isActionable() is the same gate handleHeaderAction() applies, so a
                 rendered button and the dispatcher can never disagree (D1/D20).
                 Note it fails closed: ->can('x') with the default $passRow = true
                 has no row to pass, so a header action must use ->can('x', false). --}}
            @continue(! $action->isActionable())
            <span wire:key="hdr-{{ $action->getName() }}" class="dt-inline-flex">
                @include('datatable::partials.action-button', ['action' => $action, 'row' => null])
            </span>
        @endforeach
    </div>
@endif
