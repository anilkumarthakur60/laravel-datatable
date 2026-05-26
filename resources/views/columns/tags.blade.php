@php
    $tags      = $column->parseTags($value);
    $remaining = $column->countRemaining($value);
    $pillClass = $column->getPillClass();
@endphp
@if(count($tags))
    <div class="dt-tags">
        @foreach($tags as $tag)
            <span class="dt-badge dt-badge--{{ $column->resolveColor($tag) }} {{ $pillClass }}">
                {{ $column->resolveLabel($tag) }}
            </span>
        @endforeach
        @if($column->isShowRemaining() && $remaining > 0)
            <span class="dt-badge dt-badge--soft {{ $pillClass }}">+{{ $remaining }}</span>
        @endif
    </div>
@else
    <span class="dt-text-muted">{{ $column->getEmptyValue() }}</span>
@endif
