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
    ->max(50),              // percentage = (value / 50) * 100
```

### Color

```php
ProgressColumn::make('progress')
    ->color('success'),     // success | danger | warning | info | primary | secondary
```

### Auto color (traffic light)

```php
ProgressColumn::make('progress')
    ->color('auto'),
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

```php
ProgressColumn::make('score')
    ->max(1000)
    ->labelSuffix(' / 1000'),
```

## Full example

```php
ProgressColumn::make('profile_completion')
    ->label('Profile')
    ->color('auto')
    ->showLabel(true)
    ->labelSuffix('%')
    ->sortable(),
```
