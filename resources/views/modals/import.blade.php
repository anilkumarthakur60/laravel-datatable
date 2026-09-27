{{--
    CSV import dialog.

    Params:
      $dtId: unique per component instance; scopes the label/for and
              aria-describedby pairs so two tables on one page cannot cross-wire
              their file pickers (finding P4).
--}}
@php
    /** import_max_size is configured in KB; the help text talks in MB. */
    $dtImportMaxMb = round(max(1, (int) config('datatable.import_max_size', 10240)) / 1024, 1);
@endphp
<div
    class="dt-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $dtId }}-import-title"
    wire:key="dt-import-modal"
    x-data="dtModal()"
    x-on:keydown="dtTrap($event)"
    x-on:keydown.escape.prevent.stop="$wire.closeImportModal()"
    x-on:click.self="$wire.closeImportModal()"
>
    <div class="dt-modal__dialog">
        <div class="dt-modal__header">
            <h2 class="dt-modal__title" id="{{ $dtId }}-import-title">{{ __('datatable::datatable.import_title') }}</h2>
            <button
                type="button"
                class="dt-modal__close"
                wire:click="closeImportModal"
                aria-label="{{ __('datatable::datatable.close') }}"
            >
                @include('datatable::partials.icon', ['name' => 'x-lg'])
            </button>
        </div>
        <div class="dt-modal__body">
            <div>
                <label class="dt-label" for="{{ $dtId }}-import-file">{{ __('datatable::datatable.import_label') }}</label>
                <input
                    type="file"
                    id="{{ $dtId }}-import-file"
                    class="dt-input"
                    wire:model="importFile"
                    accept=".csv,.txt"
                    aria-describedby="{{ $dtId }}-import-help @error('importFile') {{ $dtId }}-import-file-error @enderror"
                    @error('importFile') aria-invalid="true" @enderror
                    data-dt-autofocus
                >
                <div class="dt-form-help" id="{{ $dtId }}-import-help">
                    {{ __('datatable::datatable.import_help', ['size' => $dtImportMaxMb]) }}
                </div>
                {{-- The upload rules (extension, sniffed mimetype, size) rejected
                     the file silently before this: the dialog just sat there. --}}
                @error('importFile')
                    <div class="dt-alert dt-alert--danger dt-mt-2" id="{{ $dtId }}-import-file-error" role="alert">
                        @include('datatable::partials.icon', ['name' => 'exclamation-triangle'])
                        {{ $message }}
                    </div>
                @enderror
            </div>

            {{-- Outcomes are announced, not just recoloured. --}}
            @if($this->importError)
                <div class="dt-alert dt-alert--danger dt-mt-2" role="alert">
                    @include('datatable::partials.icon', ['name' => 'exclamation-triangle'])
                    {{ __('datatable::datatable.import_error') }} {{ $this->importError }}
                </div>
            @endif

            @if($this->importedCount > 0)
                <div class="dt-alert dt-alert--success dt-mt-2" role="status" aria-live="polite">
                    @include('datatable::partials.icon', ['name' => 'check-circle'])
                    {{ __('datatable::datatable.import_success', ['count' => $this->importedCount]) }}
                </div>
            @endif

            @if($this->importSkippedCount > 0)
                <div class="dt-form-help dt-mt-2" role="status" aria-live="polite">
                    {{ __('datatable::datatable.import_truncated', ['count' => $this->importSkippedCount]) }}
                </div>
            @endif

            {{-- Per-row failures. "3 rows could not be imported" is useless without
                 the line numbers; the importer caps this list itself. --}}
            @if($this->importErrors !== [])
                <div class="dt-mt-2" role="group" aria-label="{{ __('datatable::datatable.import_error') }}">
                    <ul class="dt-option-list dt-scroll-y" role="list">
                        @foreach($this->importErrors as $dtIndex => $dtFailure)
                            <li class="dt-small dt-text--danger" wire:key="import-error-{{ $dtIndex }}">
                                <span class="dt-fw-600">{{ __('datatable::datatable.import_line', ['line' => $dtFailure['line']]) }}</span>
                                {{ $dtFailure['message'] }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <div class="dt-modal__footer">
            <button type="button" class="dt-btn dt-btn--secondary" wire:click="closeImportModal">
                {{ __('datatable::datatable.import_close') }}
            </button>
            <button type="button" class="dt-btn dt-btn--primary" wire:click="processImport" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="processImport">{{ __('datatable::datatable.import_submit') }}</span>
                <span wire:loading wire:target="processImport" class="dt-inline-flex dt-items-center dt-gap-1">
                    <span class="dt-spinner dt-spinner--sm" aria-hidden="true"></span>{{ __('datatable::datatable.loading') }}
                </span>
            </button>
        </div>
    </div>
</div>
