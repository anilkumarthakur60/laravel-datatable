{{--
    Bulk-action bar, shown while rows are selected.

    A whole toolbar of destructive buttons appearing silently is a status change
    nobody is told about, so the selection count is a live region (finding A22).

    Confirmable bulk actions call executeBulkAction() like any other: the
    component stages the pending action and opens the dialog server-side. The
    template used to assemble a four-argument openConfirmModal() call with
    addslashes(), which broke on a newline in the confirm copy and left the
    action name unescaped in the non-confirming branch (finding V5).

    Params: $bulkActions, $dtSelectedCount
--}}
<div class="dt-bulkbar" wire:key="bulk-bar">
    <div class="dt-flex dt-items-center dt-gap-2 dt-flex-wrap" role="group" aria-label="{{ __('datatable::datatable.bulk_actions_label') }}">
        <span class="dt-small dt-fw-600 dt-text--primary" role="status" aria-live="polite" aria-atomic="true">
            {{ __('datatable::datatable.rows_selected', ['count' => $dtSelectedCount]) }}
        </span>
        @foreach($bulkActions as $action)
            @continue(! $action->isActionable())
            <button
                type="button"
                class="{{ $action->getClass() }}"
                wire:key="bulk-{{ $action->getName() }}"
                wire:click="executeBulkAction({{ \Illuminate\Support\Js::from($action->getName()) }})"
                wire:target="executeBulkAction"
                wire:loading.attr="disabled"
            >
                @if($action->getIcon())
                    @include('datatable::partials.icon', ['name' => $action->getIcon()])
                @endif
                {{ $action->getLabel() }}
            </button>
        @endforeach
        <button type="button" class="dt-btn dt-btn--link dt-text--danger dt-ms-auto" wire:click="deselectAll">
            @include('datatable::partials.icon', ['name' => 'x'])
            {{ __('datatable::datatable.deselect_all') }}
        </button>
    </div>
</div>
