# Row Actions

Row actions render as buttons in a dedicated **Actions** column at the right of the table.

## Basic usage

```php
use Anil\DataTable\Actions\RowAction;
use Illuminate\Support\Facades\Gate;

public function actions(): array
{
    return [
        RowAction::make('edit')
            ->label('Edit')
            ->icon('pencil')
            ->class('dt-btn dt-btn--sm dt-btn--outline')
            ->can('update')
            ->action('editRow'),

        RowAction::make('delete')
            ->label('Delete')
            ->icon('trash')
            ->class('dt-btn dt-btn--sm dt-btn--danger')
            ->can('delete')
            ->action('deleteRow')
            ->confirm('Are you sure you want to delete this record?'),
    ];
}

// Define the handlers on the component
public function editRow(Item $item): void
{
    Gate::authorize('update', $item);

    $this->redirect(route('items.edit', $item));
}

public function deleteRow(Item $item): void
{
    Gate::authorize('delete', $item);

    $item->delete();
}
```

## Livewire action

Calls a **public method on the DataTable component** (the argument to `->action()` is the method *name*, never a closure).
The handler receives the row's primary key, or the model itself when its first parameter is type-hinted with a model:

```php
RowAction::make('approve')
    ->can('approve')
    ->action('approveOrder'),     // calls $this->approveOrder($order)

public function approveOrder(Order $order): void
{
    Gate::authorize('approve', $order);   // the browser can call this method directly

    $order->update(['status' => 'approved']);
}
```

::: warning Handlers are public endpoints
`->visible()` only decides whether a button renders, and `->can()` / `->authorize()` are enforced when the
button is clicked. A handler is still an ordinary public Livewire method, so it must authorize on its own.
The model you receive when you type-hint it has already been re-read through `query()`, so it is always
a row this table is allowed to show. See the [security model](https://github.com/anilkumarthakur60/laravel-datatable#security-model).
:::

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
