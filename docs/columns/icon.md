# IconColumn

Renders the cell value as an icon with configurable icon name and color per value.

## Basic usage

```php
use Anil\DataTable\Columns\IconColumn;

IconColumn::make('status')
    ->icons([
        'active'   => 'check-circle-fill',
        'inactive' => 'x-circle-fill',
        'pending'  => 'clock-fill',
    ])
    ->colors([
        'active'   => 'success',
        'inactive' => 'danger',
        'pending'  => 'warning',
    ]),
```

## Options

### Default icon

```php
IconColumn::make('type')
    ->icons(['file' => 'file-earmark', 'folder' => 'folder-fill'], default: 'question-circle'),
```

### Default color

```php
IconColumn::make('status')
    ->icons(['ok' => 'check'])
    ->colors(['ok' => 'success'], default: 'secondary'),
```

### Dynamic icon / color via closures

```php
IconColumn::make('priority')
    ->iconUsing(fn ($value) => match ($value) {
        'high'   => 'exclamation-triangle-fill',
        'medium' => 'dash-circle-fill',
        'low'    => 'arrow-down-circle-fill',
        default  => 'circle',
    })
    ->colorUsing(fn ($value) => match ($value) {
        'high'   => 'danger',
        'medium' => 'warning',
        'low'    => 'info',
        default  => 'secondary',
    }),
```

### Icon size

Takes a size class from the package stylesheet:

```php
IconColumn::make('rating')
    ->size('dt-icon--lg'),    // default: 'dt-icon--lg'
```

### Disable tooltip

By default the raw value is shown as a tooltip. Disable it:

```php
IconColumn::make('status')
    ->showTooltip(false),
```

## Full example

```php
IconColumn::make('verification_status')
    ->label('KYC')
    ->icons([
        'verified'   => 'shield-fill-check',
        'rejected'   => 'shield-fill-x',
        'pending'    => 'shield-fill-exclamation',
    ])
    ->colors([
        'verified' => 'success',
        'rejected' => 'danger',
        'pending'  => 'warning',
    ])
    ->size('fs-4')
    ->sortable(),
```
