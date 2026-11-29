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
    ->aggregateFormat('$%.2f'),      // e.g. "$12,345.67"
```

## Hiding the totals row

```php
public bool $showAggregates = false;
```

Or toggle it:

```php
public function toggleAggregates(): void
{
    $this->showAggregates = ! $this->showAggregates;
}
```

## How aggregates are computed

Each aggregate runs a **separate query** sharing the same WHERE clauses as the main paginated query. This means aggregates reflect the current search/filter state, not just the visible page.
