# RatingColumn

Renders a numeric score as a row of stars, with half stars for fractional scores.

## Basic usage

```php
use Anil\DataTable\Columns\RatingColumn;

RatingColumn::make('average_rating')
    ->label('Rating')
    ->sortable(),
```

A value of `3.5` renders three full stars, one half star and one empty star, followed by the number (`3.5`).
A `null` or non-numeric value renders the empty label instead of stars.

## Options

### Number of stars

```php
RatingColumn::make('score')
    ->stars(10),              // scale of 10 instead of 5 (at least 1)
```

::: warning Not `max()`
`->max()` on a column means "show the SQL `MAX()` in the footer" (see [Aggregates](/features/aggregates)).
The rating scale is set with `stars()`.
:::

### Half stars

```php
RatingColumn::make('score')
    ->allowHalf(false),       // round to whole stars (default: true)
```

### Show or hide the number

```php
RatingColumn::make('score')
    ->showValue(false),       // stars only (default: true)
```

### Colors

Any palette token: `primary`, `secondary`, `success`, `danger`, `warning`, `info`, `light`, `dark`.

```php
RatingColumn::make('score')
    ->filledColor('warning')  // default: warning
    ->emptyColor('secondary'), // default: secondary
```

### Empty value

```php
RatingColumn::make('score')
    ->emptyLabel('Not rated'),  // default: an em dash
```

### Star size

```php
RatingColumn::make('score')
    ->size('dt-icon--lg'),    // dt-icon--lg | dt-icon--xl
```

## Accessibility

The stars are decorative. The cell is exposed to assistive technology as a single image with an accessible label
such as "Rating: 3.5 / 5" (translatable through `datatable.rating_value`), so a screen reader announces the score rather than five separate icons.

## Full example

```php
RatingColumn::make('customer_rating')
    ->label('Customer rating')
    ->stars(5)
    ->allowHalf()
    ->filledColor('warning')
    ->sortable(),
```
