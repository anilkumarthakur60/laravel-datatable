# BooleanFilter

A three-option dropdown: "All" (no filter), "Yes" (where column = true), "No" (where column = false).

## Basic usage

```php
use Anil\DataTable\Filters\BooleanFilter;

BooleanFilter::make('is_active')
    ->label('Status'),
```

## Options

### Custom labels

```php
BooleanFilter::make('email_verified_at')
    ->label('Email Verified')
    ->trueLabel('Verified')
    ->falseLabel('Not Verified'),
```

## Full example

```php
BooleanFilter::make('is_published')
    ->label('Published')
    ->trueLabel('Published')
    ->falseLabel('Draft')
    ->placeholder('All'),
```

::: tip Nullable columns
For columns that can be NULL (like `email_verified_at`), use [NullFilter](/filters/null) or a custom `queryUsing()` to distinguish between `false` and `null`.
:::
