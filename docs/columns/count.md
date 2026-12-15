# CountColumn

Renders the number of related records as a badge, such as "12 comments". The column adds the count to the query for
you, so there is no `withCount()` to remember.

## Basic usage

```php
use Anil\DataTable\Columns\CountColumn;

CountColumn::make('comments_count')
    ->label('Comments')
    ->sortable(),
```

The relation is taken from the column name minus a trailing `_count`, so `comments_count` counts the model's
`comments()` relation. The column calls `withCount('comments as comments_count')` on the table query itself, and
only when the model really has that relation and the alias is not already selected. An explicit `withCount()` in your
own `query()` is never duplicated.

## Options

### Relation

When the relation cannot be derived from the column name:

```php
CountColumn::make('open_tickets')
    ->relation('tickets'),    // counts $model->tickets() as open_tickets
```

### Constrain the count

`counts()` receives the relation's query builder:

```php
CountColumn::make('open_tickets')
    ->relation('tickets')
    ->counts(fn ($query) => $query->where('status', 'open')),
```

### Colors from thresholds

The color changes once the count reaches a threshold. The highest threshold that is met wins:

```php
CountColumn::make('comments_count')
    ->thresholds([
        20 => 'success',
        5  => 'info',
        1  => 'warning',
    ]),
// 20+ success | 5-19 info | 1-4 warning | 0 the default color (secondary)
```

You can also use `->color('primary')`, `->colors([...])` or `->colorUsing(fn ($count) => ...)`, as on
[BadgeColumn](/columns/badge), and `->pill()` for a rounded badge.

### Zero counts

```php
CountColumn::make('comments_count')
    ->showZero(false),        // show the empty placeholder instead of a "0" badge (default: true)
```

### Link the badge

```php
CountColumn::make('comments_count')
    ->hrefUsing(fn ($row) => route('posts.comments', $row)),
```

The returned URL is scheme-checked, so a stored `javascript:` URL can never reach the `href`.

## Sorting

`->sortable()` works because the column adds its own aggregate to the query. Sorting by a count orders by the
`withCount` alias.

## Full example

```php
CountColumn::make('orders_count')
    ->label('Orders')
    ->thresholds([50 => 'success', 10 => 'info'])
    ->pill()
    ->hrefUsing(fn ($customer) => route('customers.orders', $customer))
    ->sortable(),
```
