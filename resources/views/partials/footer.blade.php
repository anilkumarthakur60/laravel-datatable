{{--
    Per-page selector, the visible result summary, and pagination.

    Params: $dtId, $rows, $perPageOptions, $dtCaption
--}}
<div class="dt-footer dt-flex dt-flex-wrap dt-items-center dt-justify-between dt-gap-2">
    <div class="dt-flex dt-items-center dt-gap-2 dt-flex-wrap">
        <label class="dt-sr-only" for="{{ $dtId }}-per-page">{{ __('datatable::datatable.rows_per_page') }}</label>
        <select
            id="{{ $dtId }}-per-page"
            wire:model.live="perPage"
            class="dt-select dt-w-auto"
            @foreach(config('datatable.select_attributes', ['data-no-select2' => true]) as $dtAttr => $dtAttrValue)
                {{ $dtAttr }}="{{ $dtAttrValue === true ? '' : $dtAttrValue }}"
            @endforeach
        >
            @foreach($perPageOptions as $option)
                <option value="{{ $option }}">{{ $option }} {{ __('datatable::datatable.per_page_suffix') }}</option>
            @endforeach
        </select>
        <span class="dt-small dt-text-muted">
            {{ __('datatable::datatable.showing', [
                'from'  => $rows->firstItem() ?? 0,
                'to'    => $rows->lastItem() ?? 0,
                'total' => $rows->total(),
            ]) }}
        </span>
    </div>
    <div>
        {{ $rows->links('datatable::components.pagination', ['dtCaption' => $dtCaption]) }}
    </div>
</div>
