# Column Search

Per-column inline search inputs rendered in a second header row inside `<thead>`. Each input applies a `LIKE` constraint only on its own column.

## Enabling per-column search

Mark any column with `->columnSearchable()`:

```php
TextColumn::make('name')
    ->searchable()           // global search
    ->columnSearchable(),    // + per-column input in thead

TextColumn::make('email')
    ->columnSearchable(),
```

When at least one column is `columnSearchable`, a second `<tr>` appears in the `<thead>` with inputs below each matching header.

## Relationship columns

Dot-notation columns use `whereHas`:

```php
TextColumn::make('company.name')
    ->columnSearchable(),
// generates: WHERE EXISTS (SELECT ... FROM companies WHERE name LIKE ?)
```

## Clearing column search

- Individual: click the **×** button next to the column input.
- All at once: click the **Col. Search** button in the toolbar (visible when any column search is active).
- Programmatically:

```php
$this->clearColumnSearch('name');   // clear one column
$this->clearAllColumnSearch();      // clear all
```

## Combined with global search

Both operate independently. A row must satisfy:
- global search (`OR LIKE` across all searchable columns) **AND**
- all active column searches (`LIKE` on their specific column) **AND**
- all active filters

## API

```php
$this->columnSearch                // ['name' => 'john', 'email' => '@example']
$this->hasColumnSearch()           // bool: any non-empty value
$this->clearColumnSearch('email')
$this->clearAllColumnSearch()
```
