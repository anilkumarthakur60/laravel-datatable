# Inline Editing

Click any editable cell to update the value without opening a modal or leaving the page.

## Setup

Add `HasInlineEditing` is included by default in `DataTableComponent`. Mark columns as editable:

```php
public function columns(): array
{
    return [
        TextColumn::make('name')
            ->editable(),

        TextColumn::make('email')
            ->editable(),

        NumberColumn::make('quantity')
            ->editable(),

        TextColumn::make('status'),   // not editable
    ];
}
```

Then define which Eloquent model to write to:

```php
public function model(): string
{
    return Product::class;
}
```

## How it works

1. The user clicks an editable cell: Livewire shows a text `<input>` pre-filled with the current value.
2. They type a new value and press **Enter** to save or **Escape** to cancel.
3. `saveInlineEdit()` then:
   - checks the column is still a declared `->editable()` column of this table,
   - **re-reads the row through `query()`**, so an edit can never reach a record the table would not display,
   - calls your `authorizeInlineEdit()` hook,
   - checks the column is `$fillable` on the model (a second layer, kept on purpose),
   - saves with `$model->update([$column => $value])`. An empty string becomes `null` for numeric and date casts.
4. The table re-renders, the query cache is invalidated and the browser event `datatable:inline-edit-saved`
   is dispatched with `rowId`, `column` and `value`.

## Authorization

`authorizeInlineEdit()` is **a no-op by default**, so you must implement it for any table with an editable column.
It receives the **scoped model** (already re-read through `query()`) and the column name, and signals denial by throwing:

```php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

protected function authorizeInlineEdit(Model $row, string $column): void
{
    Gate::authorize('update', $row);

    // Or decide per column:
    // abort_unless($column !== 'price' || auth()->user()->can('editPrices'), 403);
}
```

Because the row is passed in, there is no need to load it again, and loading it yourself with
`Product::findOrFail($id)` would skip the table's tenancy scope. A thrown `AuthorizationException` becomes a 403 and nothing is written.

## Validation

There is no validation hook for inline edits, and the cell does not display validation messages. Put the rules where
every write path shares them, so inline edits, forms and imports all obey them:

- a model **observer** or `saving` event that throws or normalises,
- casts and mutators on the model,
- database constraints (`NOT NULL`, `CHECK`, unique indexes).

`authorizeInlineEdit()` is for **authorization only**. As a stopgap you can reject a value from it, because nothing is
saved when it throws, but treat that as a workaround: the user sees no message explaining why the edit was refused.

```php
// workaround, not the intended use of the hook
protected function authorizeInlineEdit(Model $row, string $column): void
{
    Gate::authorize('update', $row);

    if ($column === 'quantity' && (! is_numeric($this->editingValue) || $this->editingValue < 0)) {
        abort(422, 'Quantity must be a non-negative number.');
    }
}
```

## Reacting to a save

Listen for the browser event, or for the Livewire event in another component:

```blade
<div x-on:datatable:inline-edit-saved.window="console.log($event.detail)"></div>
```

## Column restrictions

- Only columns you mark `->editable()` can be edited. Hiding a column does not change that, and a column that was never
  declared editable cannot be written even if the browser asks for it.
- The column must also be `$fillable` on the model. Otherwise a `DataTableException` is thrown:

```
Column [price] is not fillable on [App\Models\Product].
```

Mark a column `editable()` only if writing it from the browser is genuinely acceptable.

## Styling

Editable cells carry the `dt-editable` class and a pencil icon (`dt-edit-icon`). Restyle them in your own CSS, or
publish the views with `--tag=datatable-views` and edit `resources/views/vendor/datatable/partials/body-cell.blade.php`.
