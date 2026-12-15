# Aggregates & Totals

Show a **tfoot row** with computed aggregates (SUM, AVG, COUNT, MIN, MAX) for any column.

## Quick setup

Add `HasAggregates` is included by default in `DataTableComponent`. Just call aggregate methods on your columns:

```php
public function columns(): array
{
    return [
        TextColumn::make('id'),

        TextColumn::make('name'),

        NumberColumn::make('quantity')
            ->sortable()
            ->alignRight()
            ->sum(),                    // SUM in tfoot

        CurrencyColumn::make('unit_price')
            ->symbol('$')
            ->alignRight()
            ->avg('unit_price', 'Avg'), // AVG with custom label

        CurrencyColumn::make('total')
            ->symbol('$')
            ->alignRight()
            ->sum('total', 'Grand Total'),
    ];
}
```

## Available aggregates

```php
->sum()                     // SUM of this column
->sum('amount', 'Total')    // SUM of 'amount' column with label
->avg()                     // AVG
->count()                   // COUNT (uses total row count)
->min()                     // MIN
->max()                     // MAX
```

## Custom column for aggregate

By default the aggregate uses the column's own name. Override:

```php
NumberColumn::make('display_qty')
    ->formatUsing(fn ($v) => $v.' units')
    ->sum('quantity'),               // aggregate on 'quantity', not 'display_qty'
```

## Format the aggregate value

Use a `sprintf` format string:

```php
CurrencyColumn::make('revenue')
    ->sum()
    ->aggregateFormat('$%.2f'),      // e.g. "$12345.67"
```

`aggregateFormat()` is a plain `sprintf()` format, so it adds no thousands separator. Without a format, a float total is
shown with `number_format($value, 2)`, e.g. `12,345.67`.

## Hiding the totals row

```php
use Livewire\Attributes\Locked;

#[Locked]
public bool $showAggregates = false;
```

`$showAggregates` also gates the aggregate query, so it is `#[Locked]`: repeat the attribute when you redeclare it, or the
browser could switch the extra query on.

## How aggregates are computed

All aggregates are computed in **one query** over the same query the rows come from (same WHERE clauses, search and filters), so the footer reflects the whole filtered result set, not just the visible page, and can never contradict the table above it. ORDER BY is dropped from that query, and an `AVG` over a grouped query is combined from a `SUM` and a `COUNT`.
