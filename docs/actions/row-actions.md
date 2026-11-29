# Row Actions

Row actions render as buttons in a dedicated **Actions** column at the right of the table.

## Basic usage

```php
use Anil\DataTable\Actions\RowAction;

public function actions(): array
{
    return [
        RowAction::make('edit')
            ->label('Edit')
            ->icon('pencil')
            ->class('btn btn-sm btn-outline-primary')
            ->action('editRow'),

        RowAction::make('delete')
            ->label('Delete')
            ->icon('trash')
            ->class('btn btn-sm btn-outline-danger')
            ->action('deleteRow')
            ->confirm('Are you sure you want to delete this record?'),
    ];
}

// Define the handlers on the component
public function editRow(int $rowId): void
{
    $this->redirect(route('items.edit', $rowId));
}

public function deleteRow(int $rowId): void
{
    Item::findOrFail($rowId)->delete();
}
```

## Livewire action

Calls a method on the DataTable component, passing the row's primary key:

```php
RowAction::make('approve')
    ->action('approveOrder'),     // calls $this->approveOrder($rowId)
```

## URL / link action

Opens a URL instead of calling a Livewire method:

```php
// Named route
RowAction::make('view')
    ->route('orders.show', routeParameter: 'order', modelKey: 'id'),

// Route with extra params
RowAction::make('view')
    ->route('orders.show', 'order')
    ->routeParameters(['warehouse' => 1]),

// Closure URL
RowAction::make('invoice')
    ->url(fn ($row) => route('orders.invoice', $row->id))
    ->newTab(),
```

## Confirm dialog

```php
RowAction::make('delete')
    ->action('deleteRow')
    ->confirm(
        message:       'This will permanently delete the record.',
        title:         'Delete Record',
        confirmButton: 'Delete',
        cancelButton:  'Keep it',
    ),
```

## Conditional visibility & disabled state

```php
RowAction::make('publish')
    ->action('publish')
    ->visible(fn ($row) => ! $row->is_published)
    ->disabled(fn ($row) => $row->is_locked),
```
