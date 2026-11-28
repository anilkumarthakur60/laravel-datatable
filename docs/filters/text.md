# TextFilter

A free-text input that applies a `LIKE '%value%'` query on the specified column.

## Basic usage

```php
use Anil\DataTable\Filters\TextFilter;

TextFilter::make('name')
    ->label('Name'),
```

## Options

### Case sensitivity

By default the filter is case-insensitive (depends on DB collation). No additional config needed.

### Custom query

Override the default `LIKE` with any custom logic:

```php
TextFilter::make('search_anything')
    ->label('Search')
    ->queryUsing(fn ($query, $value) =>
        $query->where(fn ($q) => $q
            ->where('title', 'LIKE', "%{$value}%")
            ->orWhere('body',  'LIKE', "%{$value}%")
        )
    ),
```

### Debounce

The view debounces input at 400 ms by default. No PHP configuration needed.

## Full example

```php
TextFilter::make('email')
    ->label('Email Address')
    ->placeholder('user@example.com'),
```

::: tip vs. global search
`TextFilter` targets a specific column in the filter panel. Global search targets all `->searchable()` columns simultaneously from the toolbar input.
:::
