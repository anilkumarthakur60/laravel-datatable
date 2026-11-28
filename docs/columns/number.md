# NumberColumn

Renders a numeric value with thousands separators, optional prefix/suffix, and configurable decimal places.

## Basic usage

```php
use Anil\DataTable\Columns\NumberColumn;

NumberColumn::make('quantity')
    ->label('Qty'),
```

## Options

### Decimal places

```php
NumberColumn::make('weight')
    ->decimals(3),         // "1,234.567"
```

### Separators

```php
NumberColumn::make('population')
    ->thousandsSeparator('.')
    ->decimalSeparator(','),  // "1.234.567,00"
```

### Prefix / suffix

```php
NumberColumn::make('distance')
    ->suffix(' km'),

NumberColumn::make('temperature')
    ->suffix('°C'),

NumberColumn::make('percentage')
    ->suffix('%')
    ->decimals(1),
```

### Empty value

Shown when the cell value is `null` or empty:

```php
NumberColumn::make('score')
    ->emptyValue('N/A'),
```

### Aggregates

```php
NumberColumn::make('units_sold')
    ->sum()
    ->alignRight(),
```

## Full example

```php
NumberColumn::make('download_count')
    ->label('Downloads')
    ->thousandsSeparator(',')
    ->decimals(0)
    ->suffix(' dl')
    ->emptyValue('-')
    ->alignRight()
    ->sortable()
    ->sum('download_count', 'Total'),
```
