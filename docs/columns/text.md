# TextColumn

The most general-purpose column. Renders a scalar value as plain text.

## Basic usage

```php
use Anil\DataTable\Columns\TextColumn;

TextColumn::make('name')
    ->label('Full Name')
    ->searchable()
    ->sortable(),
```

## Options

### Prefix / suffix

```php
TextColumn::make('score')
    ->prefix('Score: ')
    ->suffix(' pts'),
```

### Character limit

Truncates long strings with an ellipsis (`…`):

```php
TextColumn::make('bio')
    ->limit(80),
```

### Word wrap

By default long values are `text-nowrap`. Enable wrapping:

```php
TextColumn::make('notes')
    ->wrap(),
```

### Format using closure

Full control over what's displayed:

```php
TextColumn::make('full_name')
    ->formatUsing(fn ($value, $row) => "{$row->first_name} {$row->last_name}"),
```

### Relationship values (dot notation)

```php
TextColumn::make('department.name')
    ->label('Department')
    ->sortable()
    ->searchable(),
```

## Full example

```php
TextColumn::make('email')
    ->label('Email Address')
    ->searchable()
    ->sortable()
    ->copyable()
    ->columnSearchable()
    ->limit(50)
    ->cellClass('font-monospace small'),
```
