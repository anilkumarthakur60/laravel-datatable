# ProgressColumn

Renders a progress bar for numeric values.

## Basic usage

```php
use Anil\DataTable\Columns\ProgressColumn;

ProgressColumn::make('completion_rate')
    ->label('Progress'),
```

Value is expected to be 0–100 by default.

## Options

### Custom maximum

```php
ProgressColumn::make('tasks_done')
    ->maxValue(50),         // percentage = (value / 50) * 100
```

::: warning Not `max()`
On every column `->max()` means "show the SQL `MAX()` of this column in the footer" (see
[Aggregates](/features/aggregates)). The progress bar's scale is set with `maxValue()`.
:::

### Color

```php
ProgressColumn::make('progress')
    ->color('success'),     // success | danger | warning | info | primary | secondary
```

### Auto color (traffic light)

```php
ProgressColumn::make('progress')
    ->autoColor(),
// >= 80% → success | >= 50% → info | >= 25% → warning | else → danger
```

### Dynamic color via closure

```php
ProgressColumn::make('uptime')
    ->colorUsing(fn ($value) => $value >= 99 ? 'success' : 'danger'),
```

### Striped / animated

```php
ProgressColumn::make('upload_progress')
    ->striped()
    ->animated(),
```

### Hide label

```php
ProgressColumn::make('progress')
    ->showLabel(false),
```

### Custom label suffix

The label is the **percentage** of `maxValue()` (rounded, 0 to 100) followed by the suffix, which defaults to `%`:

```php
ProgressColumn::make('score')
    ->maxValue(1000)
    ->labelSuffix(' pct'),    // a score of 750 reads "75 pct"
```

The bar and the label always show the percentage, never the raw value. Use `->showLabel(false)` to hide it.

## Full example

```php
ProgressColumn::make('profile_completion')
    ->label('Profile')
    ->autoColor()
    ->showLabel(true)
    ->labelSuffix('%')
    ->sortable(),
```
