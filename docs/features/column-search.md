# Column Search

Per-column search, opened from a **funnel button in each column header**. The search applies a `LIKE` constraint to that column only.

## Enabling per-column search

Mark any column with `->columnSearchable()`:

```php
TextColumn::make('name')
    ->searchable()           // global search
    ->columnSearchable(),    // + a funnel button in the header

TextColumn::make('email')
    ->columnSearchable(),
```

Each such column gets a funnel button in its header that opens a small popover with a text field. While a search is active the funnel turns solid and a badge shows the term, with a clear button. To pick from known values instead of typing, see [Inline Column Filters](/features/inline-filters).

Only columns declared `columnSearchable()` can be searched this way; keys that arrive from the URL or the browser for any other column are ignored.

## Relationship columns

Dot-notation columns use `whereHas`:

```php
TextColumn::make('company.name')
    ->columnSearchable(),
// generates: WHERE EXISTS (SELECT ... FROM companies WHERE name LIKE ?)
```

## Clearing column search

- Individual: click the **×** in the badge next to the funnel, or **Clear** in the popover.
- All at once: click the **Column search** button (with the clear icon) in the toolbar, shown while any column search is active.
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
