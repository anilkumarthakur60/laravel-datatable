{{-- The view name is rendered with @include, so it must never come from user input. --}}
@if($column->hasCustomView())
    @include($column->getCustomView(), ['column' => $column, 'row' => $row, 'value' => $value])
@endif
