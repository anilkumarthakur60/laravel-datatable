# DateRangeFilter

Two date pickers (From / To) that apply `whereDate` constraints.

## Basic usage

```php
use Anil\DataTable\Filters\DateRangeFilter;

DateRangeFilter::make('created_at')
    ->label('Created'),
```

This renders two `<input type="date">` fields. Setting only "From" or only "To" is valid.

## Options

### Custom key names

By default the array keys are `from` and `to`:

```php
// activeFilters['created_at'] = ['from' => '2024-01-01', 'to' => '2024-12-31']
```

Override the keys if needed:

```php
DateRangeFilter::make('created_at')
    ->fromKey('start')
    ->toKey('end'),
```

### Custom query

```php
DateRangeFilter::make('created_at')
    ->queryUsing(fn ($query, $value) => $query
        ->when($value['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
        ->when($value['to']   ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
    ),
```

## Full example

```php
DateRangeFilter::make('order_date')
    ->label('Order Date')
    ->fromKey('from')
    ->toKey('to'),
```
