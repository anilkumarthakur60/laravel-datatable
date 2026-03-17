{{--
    Pagination.

    Params (via $paginator->links(...)):
      $dtCaption: the table's name, so two paginators on one page are told apart.
--}}
@php $dtNavLabel = trim(($dtCaption ?? '') . ' ' . __('datatable::datatable.pagination_label')); @endphp
@if ($paginator->hasPages())
    <nav aria-label="{{ $dtNavLabel }}">
        {{-- list-style: none removes list semantics in Safari; role="list" restores them. --}}
        <ul class="dt-pagination" role="list">

            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <li wire:key="page-prev">
                    <span class="dt-page dt-page--disabled" aria-hidden="true">@include('datatable::partials.icon', ['name' => 'chevron-left'])</span>
                </li>
            @else
                <li wire:key="page-prev">
                    {{-- `rel` is only valid on <a>/<area>/<link>; on a button it is ignored and fails validation. --}}
                    <button type="button" class="dt-page" wire:click="previousPage" aria-label="{{ __('datatable::datatable.previous_page') }}">
                        @include('datatable::partials.icon', ['name' => 'chevron-left'])
                    </button>
                </li>
            @endif

            {{-- Page numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li wire:key="gap-{{ $loop->index }}">
                        <span class="dt-page dt-page--gap" aria-hidden="true">{{ $element }}</span>
                    </li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li wire:key="page-{{ $page }}">
                                {{-- aria-current belongs on the element that represents the page. --}}
                                <span class="dt-page dt-page--active" aria-current="page">{{ $page }}</span>
                            </li>
                        @else
                            <li wire:key="page-{{ $page }}">
                                <button
                                    type="button"
                                    class="dt-page"
                                    wire:click="gotoPage({{ $page }})"
                                    aria-label="{{ __('datatable::datatable.go_to_page', ['page' => $page]) }}"
                                >
                                    {{ $page }}
                                </button>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <li wire:key="page-next">
                    <button type="button" class="dt-page" wire:click="nextPage" aria-label="{{ __('datatable::datatable.next_page') }}">
                        @include('datatable::partials.icon', ['name' => 'chevron-right'])
                    </button>
                </li>
            @else
                <li wire:key="page-next">
                    <span class="dt-page dt-page--disabled" aria-hidden="true">@include('datatable::partials.icon', ['name' => 'chevron-right'])</span>
                </li>
            @endif

        </ul>
    </nav>
@endif
