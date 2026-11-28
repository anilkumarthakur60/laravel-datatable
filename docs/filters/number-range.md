# NumberRangeFilter

Two numeric inputs (Min / Max) that apply `where(column, >=, min)` and `where(column, <=, max)`.

## Basic usage

```php
use Anil\DataTable\Filters\NumberRangeFilter;

NumberRangeFilter::make('price')
    ->label('Price'),
```

## Options

### Custom key names

```php
NumberRangeFilter::make('salary')
    ->minKey('min_salary')
    ->maxKey('max_salary'),
```

### Custom query

```php
NumberRangeFilter::make('age')
    ->queryUsing(fn ($query, $value) => $query
        ->when(isset($value['min']) && $value['min'] !== '', fn ($q) => $q->where('age', '>=', $value['min']))
        ->when(isset($value['max']) && $value['max'] !== '', fn ($q) => $q->where('age', '<=', $value['max']))
    ),
```

## Full example

```php
NumberRangeFilter::make('amount')
    ->label('Amount (₹)')
    ->minKey('min')
    ->maxKey('max'),
```

The active filters array will look like:

```php
[
    'amount' => ['min' => '500', 'max' => '5000']
]
```
