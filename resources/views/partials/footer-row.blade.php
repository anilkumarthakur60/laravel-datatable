{{--
    <tfoot> aggregate row.

    Params: $columns, $hasBulk, $hasRowActions, $hasExpandable
--}}
<tfoot>
    <tr>
        {{-- Spacer cells are structural, not content: keep them out of the reading order (A20). --}}
        @if($hasExpandable) <td aria-hidden="true"></td> @endif
        @if($hasBulk)       <td aria-hidden="true"></td> @endif

        @foreach($columns as $column)
            <td wire:key="agg-{{ $column->getName() }}" class="{{ $column->getCellClass() }}" data-label="{{ $column->getLabel() }}">
                @if($column->hasAggregate())
                    @php $aggValue = $this->aggregates[$column->getName()] ?? null; @endphp
                    <span class="dt-small">
                        <span class="dt-sr-only">{{ $column->getLabel() }}:</span>
                        <span class="dt-text-muted">{{ $column->getAggregateLabel() ?: __('datatable::datatable.aggregate_total') }}:</span>
                        {{ $this->formatAggregateValue($column->getName(), $aggValue) }}
                    </span>
                @endif
            </td>
        @endforeach

        @if($hasRowActions) <td aria-hidden="true"></td> @endif
    </tr>
</tfoot>
