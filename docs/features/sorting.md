# Sorting

## Enabling sort on a column

```php
TextColumn::make('name')->sortable(),
DateColumn::make('created_at')->sortable(),
```

Clicking the column header toggles the direction: `asc` → `desc` → `asc`.

## Relationship sorting

Dot notation triggers a correlated subquery sort: no explicit joins needed:

```php
TextColumn::make('department.name')
    ->label('Department')
    ->sortable(),
```

## Default sort

Override `query()` to apply a default order:

```php
public function query(): Builder
{
    return Order::query()->orderByDesc('created_at');
}
```

::: tip
The user's sort overrides the default. To enforce a secondary sort even after user sorts, use `orderBy` in `query()` and then the user's sort is applied on top.
:::

## URL persistence

Sort state is persisted to the URL via `#[Url]` attributes:

```
/orders?sort=total&dir=desc
```

## Sort icons

The sort indicator icon changes per column:

| State | Icon |
|---|---|
| Unsorted | `bi-arrow-down-up` (muted) |
| Sorted ascending | `bi-sort-up` |
| Sorted descending | `bi-sort-down` |

## Programmatic sort

```php
$this->sortBy('name');            // sort by name asc
$this->sortColumn = 'email';
$this->sortDirection = 'desc';
```
