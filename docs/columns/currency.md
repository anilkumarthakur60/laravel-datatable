# CurrencyColumn

Renders a numeric value as a formatted monetary amount with a currency symbol.

## Basic usage

```php
use Anil\DataTable\Columns\CurrencyColumn;

CurrencyColumn::make('total_amount')
    ->label('Total'),
```

Defaults: symbol `Rs`, 2 decimal places, thousands separator `,`, decimal separator `.`, symbol before value.

## Options

### Symbol

```php
CurrencyColumn::make('price')
    ->symbol('$'),

CurrencyColumn::make('price')
    ->symbol('€'),
```

### Symbol position

```php
CurrencyColumn::make('price')
    ->symbol('USD')
    ->symbolAfter(),       // renders "1,234.00 USD"
```

### Decimal places

```php
CurrencyColumn::make('price')
    ->decimals(0),         // "Rs 1,234"
```

### Separators

```php
CurrencyColumn::make('price')
    ->symbol('€')
    ->thousandsSeparator('.')
    ->decimalSeparator(','),   // European format: "1.234,00 €"
```

### Aggregates (totals row)

```php
CurrencyColumn::make('revenue')
    ->symbol('$')
    ->sum('revenue', 'Total Revenue'),
```

## Full example

```php
CurrencyColumn::make('invoice_total')
    ->label('Invoice Total')
    ->symbol('$')
    ->decimals(2)
    ->thousandsSeparator(',')
    ->decimalSeparator('.')
    ->alignRight()
    ->sortable()
    ->sum(),
```
