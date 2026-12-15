# Column Visibility

Users can show or hide columns using the **columns toggle** dropdown in the toolbar.

## Default visibility

All columns are visible by default. There are two ways to take a column out of the table:

```php
TextColumn::make('internal_notes')
    ->hidden(),                 // removed from the table entirely: the user CANNOT toggle it back
```

`->hidden()` is for columns that are never shown (for example one that only feeds an export). To start a column
hidden **but let the user turn it on**, seed `$hiddenColumns` from `mount()`:

```php
public function mount(): void
{
    $this->hiddenColumns = ['internal_notes'];   // hidden at first, toggleable from the menu
}
```

Only columns that are toggleable can be listed; any other name is dropped.

## Prevent toggling

Some columns should never be toggled by the user:

```php
TextColumn::make('id')
    ->toggleable(false),        // never appears in the toggle dropdown
```

The last visible column cannot be hidden, so the header is never empty.

## API

```php
$this->hiddenColumns           // ['column_name', ...] (locked: the browser cannot write it)
$this->toggleColumn('email')   // show/hide
$this->resetColumnVisibility() // show every column again
$this->isColumnHidden('email') // bool
$this->getVisibleColumns()     // Column[], only shown columns
$this->getToggleableColumns()  // Column[]: columns that can be toggled
```

## Persistence

A user's choice is **remembered by default**, in the session, per table class, so a page reload keeps their columns.
It is **not** written to the URL and it is not shared between users or sessions.

```php
// config/datatable.php
'persist_column_visibility' => true,   // default; set false to forget on reload
```

Nothing is stored when the request has no started session (an API route, say). Two instances of the same table class
share one preference. To separate them, override `columnVisibilityKey()`:

```php
protected function columnVisibilityKey(): string
{
    return parent::columnVisibilityKey() . '.' . $this->teamId;
}
```

To store the preference somewhere else, such as a user settings table, override `persistColumnVisibility()` and seed
`$hiddenColumns` yourself in `mount()`.

## Column descriptions

The info icon (ℹ️) in the column header tooltip is controlled by `->description()`:

```php
TextColumn::make('ltv')
    ->label('LTV')
    ->description('Lifetime value in USD: sum of all paid invoices'),
```
