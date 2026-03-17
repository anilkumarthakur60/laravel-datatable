{{--
    The table's live region: the highest-value accessibility fix in the package.

    Before this existed, searching, filtering, sorting and paginating replaced the
    whole table body and announced nothing (finding A14). The loading overlay's
    role="status" could never help: a live region announces *content changes*, and
    that text is static, only an ancestor's `display` flips.

    This region's text changes on every update ("240 results" → "12 results"), so
    it actually fires. Keep it early in the reading order and visually hidden: the
    sighted equivalent is the footer summary.

    Params: $rows, $dtStatusSuffix, $dtEditMessage
--}}
<div class="dt-sr-only" role="status" aria-live="polite" aria-atomic="true" wire:key="dt-status">
    @if($rows->total() === 0)
        {{ config('datatable.empty_message') ?: __('datatable::datatable.empty_message') }}
    @else
        {{ __('datatable::datatable.showing', [
            'from'  => $rows->firstItem() ?? 0,
            'to'    => $rows->lastItem() ?? 0,
            'total' => $rows->total(),
        ]) }}{{ $dtStatusSuffix }}
    @endif
</div>

{{-- Separate region so inline-edit feedback never overwrites the result count. --}}
<div class="dt-sr-only" role="status" aria-live="polite" aria-atomic="true" wire:key="dt-edit-status">{{ $dtEditMessage }}</div>
