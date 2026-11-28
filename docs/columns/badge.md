# BadgeColumn

Renders the cell value as a Bootstrap badge. Maps values to Bootstrap contextual colors.

## Basic usage

```php
use Anil\DataTable\Columns\BadgeColumn;

BadgeColumn::make('status')
    ->colors([
        'active'   => 'success',
        'inactive' => 'danger',
        'pending'  => 'warning',
        'draft'    => 'secondary',
    ]),
```

## Options

### Default color

Applied when the value doesn't match any key in `colors()`:

```php
BadgeColumn::make('status')
    ->colors(['active' => 'success'], default: 'secondary'),
```

### Pill style

```php
BadgeColumn::make('status')
    ->colors(['active' => 'success'])
    ->pill(),
```

### Custom label mapping

Override the displayed text without changing the stored value:

```php
BadgeColumn::make('payment_status')
    ->colors(['paid' => 'success', 'failed' => 'danger'])
    ->labels([
        'paid'   => 'Paid ✓',
        'failed' => 'Failed ✗',
    ]),
```

### Dynamic color via closure

```php
BadgeColumn::make('score')
    ->colorUsing(fn ($value) => match (true) {
        $value >= 80 => 'success',
        $value >= 50 => 'warning',
        default      => 'danger',
    }),
```

## Bootstrap color reference

| Key | Badge class |
|---|---|
| `primary` | `bg-primary` |
| `secondary` | `bg-secondary` |
| `success` | `bg-success` |
| `danger` | `bg-danger` |
| `warning` | `bg-warning text-dark` |
| `info` | `bg-info text-dark` |
| `light` | `bg-light text-dark` |
| `dark` | `bg-dark` |
