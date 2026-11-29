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
2. They type a new value and press **Enter** (or click the ✓ button) to save, or **Escape** (or ✗) to cancel.
3. `saveInlineEdit()` finds the row by its primary key, verifies the column is in `$fillable`, and calls `$model->update([$column => $value])`.
4. The table re-renders showing the updated value.

## Validation

Override `validateInlineEdit()` to add rules before saving:

```php
protected function validateInlineEdit(string $column, string $value): void
{
    match ($column) {
        'email'    => validator(['email' => $value], ['email' => 'required|email|unique:users,email'])->validate(),
        'quantity' => validator(['quantity' => $value], ['quantity' => 'required|integer|min:0'])->validate(),
        default    => null,
    };
}
```

Validation errors automatically surface in the cell without saving.

## Authorization

Override `authorizeInlineEdit()` to gate edits:

```php
protected function authorizeInlineEdit(string $column, mixed $rowId): void
{
    $this->authorize('update', Product::findOrFail($rowId));
}
```

Throws `AuthorizationException` if the user lacks permission.

## Post-save hook

```php
protected function afterInlineEdit(mixed $row, string $column, string $value): void
{
    activity()->on($row)->log("Updated {$column} to {$value}");
}
```

## Column restrictions

Only columns listed in the model's `$fillable` array can be edited. Attempting to edit a non-fillable column throws a `DataTableException`:

```
Column [price] is not fillable on [App\Models\Product].
```

## Styling

Editable cells get a subtle underline on hover. Inject custom CSS via `additionalStyles()` or override the `datatable::columns.text` partial.

```php
// resources/views/vendor/datatable/columns/text.blade.php
```
