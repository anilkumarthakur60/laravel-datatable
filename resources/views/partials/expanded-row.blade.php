{{--
    Expanded detail row.

    Params: $row, $totalCols, $dtExpandedId

    NOTE (finding V3): getExpandedContent() is declared `: string` in
    HasExpandableRows and documented as "return an HTML string or a rendered
    view", so consumers already return markup and the raw echo below has to stay
    for backward compatibility (D0). A View/Htmlable is accepted too, so the safe
    path exists as soon as the concern's return type is widened: see the F7
    report's cross-file requests. Until then, the contract is: whatever
    getExpandedContent() returns is trusted markup, and a consumer interpolating a
    user-writable attribute into it is writing stored XSS.
--}}
<tr class="dt-expanded-row" id="{{ $dtExpandedId }}" wire:key="expanded-{{ $row->getKey() }}">
    <td colspan="{{ max(1, $totalCols) }}">
        @php $dtExpanded = $this->getExpandedContent($row); @endphp
        {!! $dtExpanded instanceof \Illuminate\Contracts\View\View ? $dtExpanded->render() : $dtExpanded !!}
    </td>
</tr>
