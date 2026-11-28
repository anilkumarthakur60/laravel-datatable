# ViewColumn

Renders the cell using a completely custom Blade view. Use this when no built-in column type covers your use case.

## Basic usage

```php
use Anil\DataTable\Columns\ViewColumn;

ViewColumn::make('actions_custom')
    ->label('Custom')
    ->view('create-partials.datatable.custom-cell'),
```

## Variables available in the view

Your Blade partial receives these variables automatically:

| Variable | Type | Description |
|---|---|---|
| `$row` | `Model` | The current Eloquent row |
| `$column` | `ViewColumn` | The column instance |
| `$value` | `mixed` | The raw value (`data_get($row, $column->getName())`) |

## Example view

```blade
{{-- resources/views/partials/datatable/custom-cell.blade.php --}}
<div class="d-flex align-items-center gap-2">
    <span class="badge bg-{{ $row->priority_color }}">{{ $row->priority }}</span>
    @if($row->is_overdue)
        <i class="bi bi-exclamation-triangle-fill text-danger" title="Overdue"></i>
    @endif
</div>
```

## Full example

```php
ViewColumn::make('combined_status')
    ->label('Status')
    ->view('livewire.datatables.create-partials.order-status')
    ->cellClass('p-2'),
```

::: tip When to use ViewColumn
Use ViewColumn when you need to render multiple pieces of row data in a single cell, or when you need complex HTML that doesn't fit any other column type. For simple cases, `TextColumn::make(...)->formatUsing(...)` is usually cleaner.
:::
