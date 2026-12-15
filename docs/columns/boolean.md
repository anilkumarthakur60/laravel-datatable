# BooleanColumn

Renders a boolean (true/false) value as either an icon or a badge.

## Basic usage

```php
use Anil\DataTable\Columns\BooleanColumn;

BooleanColumn::make('is_active')
    ->label('Active'),
```

By default renders the package's built-in check-circle icon (green) for truthy and x-circle icon (red) for falsy.

## Options

### Custom labels

```php
BooleanColumn::make('email_verified_at')
    ->trueLabel('Verified')
    ->falseLabel('Unverified'),
```

### Custom colors

```php
BooleanColumn::make('is_published')
    ->trueColor('success')
    ->falseColor('secondary'),
```

### Badge mode (no icon)

```php
BooleanColumn::make('is_active')
    ->icons(false)          // renders a badge instead of an icon
    ->trueLabel('Active')
    ->falseLabel('Inactive'),
```

## Full example

```php
BooleanColumn::make('email_verified_at')
    ->label('Email Verified')
    ->trueLabel('Yes')
    ->falseLabel('No')
    ->trueColor('success')
    ->falseColor('warning')
    ->sortable(),
```
