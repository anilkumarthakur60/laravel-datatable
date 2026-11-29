# Global Search

A single search input in the toolbar that queries all `->searchable()` columns simultaneously using `OR LIKE '%term%'`.

## Enabling search on columns

```php
TextColumn::make('name')->searchable(),
TextColumn::make('email')->searchable(),
```

The search wraps all searchable columns in a single `WHERE (col1 LIKE ? OR col2 LIKE ?)` clause.

## Relationship columns

Dot-notation columns use `orWhereHas`:

```php
TextColumn::make('department.name')
    ->searchable(),
// generates: WHERE EXISTS (SELECT ... FROM departments WHERE name LIKE ?)
```

## Debounce

The search input debounces at `config('datatable.search_debounce_ms', 300)` milliseconds.

## Disabling global search

```php
// config/datatable.php
'global_search_enabled' => false,
```

Or hide it for a specific table by overriding `render()` and passing a custom view.

## Clear button

When a search term is active, a **× button** appears next to the input to clear it.

## URL persistence

```
/users?q=john
```

## API

```php
$this->search             // current search term (string)
$this->updatedSearch()    // Livewire lifecycle hook: resets page
```

::: tip Combining with filters
Global search and filters work together. A row must satisfy both the global search term AND all active filters to appear.
:::
