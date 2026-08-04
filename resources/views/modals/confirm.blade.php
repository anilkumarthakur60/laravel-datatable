{{--
    Confirmation dialog for actions declared with ->confirm().

    Server-rendered behind @if($this->showConfirmModal) rather than an Alpine
    x-show + @entangle: showConfirmModal is #[Locked] (a client-writable confirm
    gate is a gate you do not have), so the two-way entangle had nothing to write
    back and cost a round trip per open/close (finding L11). Rendering only while
    open also means the focus trap's init/destroy lifecycle lines up exactly with
    open/close.

    Both buttons go through the server: the accept button calls confirmAction(),
    which re-resolves and re-authorises the staged action rather than replaying it
    from state; everything else calls cancelAction(), which clears the pending
    slot so nothing stays armed for the next dialog.

    Params:
      $dtId: unique per component instance; scopes the ids these labels point at.
--}}
<div
    class="dt-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $dtId }}-confirm-title"
    aria-describedby="{{ $dtId }}-confirm-desc"
    wire:key="dt-confirm-modal"
    x-data="dtModal()"
    x-on:keydown="dtTrap($event)"
    x-on:keydown.escape.prevent.stop="$wire.cancelAction()"
    x-on:click.self="$wire.cancelAction()"
>
    <div class="dt-modal__dialog">
        <div class="dt-modal__header">
            <h2 class="dt-modal__title" id="{{ $dtId }}-confirm-title">{{ $this->confirmModalTitle }}</h2>
            <button
                type="button"
                class="dt-modal__close"
                wire:click="cancelAction"
                aria-label="{{ __('datatable::datatable.close') }}"
            >
                @include('datatable::partials.icon', ['name' => 'x-lg'])
            </button>
        </div>
        <div class="dt-modal__body">
            <p class="dt-mb-0" id="{{ $dtId }}-confirm-desc">{{ $this->confirmModalMessage }}</p>
        </div>
        <div class="dt-modal__footer">
            {{-- Initial focus lands on the safe choice, never on the destructive one. --}}
            <button type="button" class="dt-btn dt-btn--secondary" wire:click="cancelAction" data-dt-autofocus>
                {{ $this->confirmModalCancel ?: __('datatable::datatable.cancel_button') }}
            </button>
            <button type="button" class="dt-btn dt-btn--danger" wire:click="confirmAction" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="confirmAction">{{ $this->confirmModalButton ?: __('datatable::datatable.confirm_button') }}</span>
                <span wire:loading wire:target="confirmAction" class="dt-inline-flex dt-items-center dt-gap-1">
                    <span class="dt-spinner dt-spinner--sm" aria-hidden="true"></span>{{ __('datatable::datatable.loading') }}
                </span>
            </button>
        </div>
    </div>
</div>
