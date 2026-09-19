{{--
    Export control.

    One format ships today, so this is a plain button rather than a dropdown
    wrapping a single item (finding A25): two fewer interactions and two fewer
    assistive-technology stops for the same result. Add the dropdown back when a
    second exporter exists.
--}}
<button
    type="button"
    class="dt-btn dt-btn--sm dt-btn--outline dt-btn--icon"
    wire:click="exportCsv"
    wire:target="exportCsv"
    wire:loading.attr="disabled"
    title="{{ __('datatable::datatable.export_csv') }}"
    aria-label="{{ __('datatable::datatable.export_csv') }}"
>
    <span wire:loading.remove wire:target="exportCsv">@include('datatable::partials.icon', ['name' => 'download'])</span>
    <span wire:loading wire:target="exportCsv" class="dt-spinner dt-spinner--sm" aria-hidden="true"></span>
</button>
