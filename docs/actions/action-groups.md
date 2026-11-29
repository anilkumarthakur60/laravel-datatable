# Action Groups

`ActionGroup` renders multiple row actions inside a **Bootstrap dropdown** in the Actions column. Use it to keep the column compact when you have 3+ actions per row.

## Basic usage

```php
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\RowAction;

public function actions(): array
{
    return [
        RowAction::make('view')
            ->label('View')
            ->icon('eye')
            ->class('btn btn-sm btn-outline-secondary')
            ->route('orders.show'),

        ActionGroup::make('more')
            ->label('Actions')
            ->icon('three-dots-vertical')
            ->actions([
                RowAction::make('edit')
                    ->label('Edit')
                    ->icon('pencil')
                    ->action('editRow'),

                RowAction::make('duplicate')
                    ->label('Duplicate')
                    ->icon('copy')
                    ->action('duplicateRow'),

                RowAction::make('delete')
                    ->label('Delete')
                    ->icon('trash')
                    ->action('deleteRow')
                    ->confirm('Delete this record?'),
            ]),
    ];
}
```

## Options

### Dropdown button class

```php
ActionGroup::make('options')
    ->class('btn btn-sm btn-outline-secondary dropdown-toggle'),
```

### Conditional visibility

Hide the entire group for certain rows:

```php
ActionGroup::make('admin_actions')
    ->visible(fn ($row) => auth()->user()->isAdmin())
    ->actions([...]),
```

## Mixing flat actions and groups

You can mix `RowAction` and `ActionGroup` in the same `actions()` return:

```php
public function actions(): array
{
    return [
        RowAction::make('view')          // always visible flat button
            ->icon('eye')
            ->route('orders.show'),

        ActionGroup::make('manage')      // dropdown for less-used actions
            ->label('')
            ->icon('three-dots')
            ->actions([
                RowAction::make('edit')->action('editRow'),
                RowAction::make('clone')->action('cloneRow'),
                RowAction::make('archive')->action('archiveRow'),
            ]),
    ];
}
```
