@php
    use Illuminate\Support\Js;

    $checked  = $column->resolveState($value);
    $label    = $column->resolveLabel($value);
    $method   = $column->getMethod();
    $key      = $column->resolveRowKey($row);
    $id       = $column->inputId($key);
    $disabled = $column->isDisabled($row);
@endphp
<label class="dt-switch dt-justify-center" for="{{ $id }}" title="{{ $label }}">
    <input
        type="checkbox"
        id="{{ $id }}"
        aria-label="{{ $column->getLabel() }}: {{ $label }}"
        @unless($disabled) wire:click="{{ $method }}({{ Js::from($key) }})" @endunless
        wire:loading.attr="disabled"
        @checked($checked)
        @disabled($disabled)
    >
</label>
