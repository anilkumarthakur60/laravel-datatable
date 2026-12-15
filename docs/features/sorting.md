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
The user's sort **replaces** the query's ordering: the package calls `reorder()` before applying it, so an `orderBy()` in `query()` is only the default until the user sorts. Rows with equal values are then ordered by the model's primary key, so paging stays stable. To keep a secondary sort, give the user a [multi-sort](/features/multi-sort) or sort on a combined expression.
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
| Unsorted | `sort` (muted) |
| Sorted ascending | `sort-up` |
| Sorted descending | `sort-down` |

## Programmatic sort

```php
$this->sortBy('name');            // sort by name asc
$this->sortColumn = 'email';
$this->sortDirection = 'desc';
```
