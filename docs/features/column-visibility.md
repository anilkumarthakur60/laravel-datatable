# Column Visibility

Users can show or hide columns using the **columns toggle** dropdown in the toolbar.

## Default visibility

All columns are visible by default. Mark a column hidden at mount:

```php
TextColumn::make('internal_notes')
    ->hidden(),                 // hidden initially, user can toggle it back
```

## Prevent toggling

Some columns should never be toggled by the user:

```php
TextColumn::make('id')
    ->toggleable(false),        // never appears in the toggle dropdown
```

## API

```php
$this->hiddenColumns           // ['column_name', ...]
$this->toggleColumn('email')   // show/hide
$this->isColumnHidden('email') // bool
$this->getVisibleColumns()     // Column[], only shown columns
$this->getToggleableColumns()  // Column[]: columns that can be toggled
```

## Persistence

Column visibility is **not** persisted to the URL by default (it's session-scoped within the Livewire component lifecycle). To persist it across sessions, override `mount()` and save/restore `$hiddenColumns` via the session or a user preference:

```php
public function mount(): void
{
    $this->hiddenColumns = session('dt_hidden_'.static::class, []);
}

public function updatedHiddenColumns(): void
{
    session(['dt_hidden_'.static::class => $this->hiddenColumns]);
}
```

## Column descriptions

The info icon (ℹ️) in the column header tooltip is controlled by `->description()`:

```php
TextColumn::make('ltv')
    ->label('LTV')
    ->description('Lifetime value in USD: sum of all paid invoices'),
```
