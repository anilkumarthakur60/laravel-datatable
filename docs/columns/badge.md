# BadgeColumn

Renders the cell value as a badge. Maps values to contextual colors.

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

## Color reference

| Key | Badge class |
|---|---|
| `primary` | `dt-badge--primary` |
| `secondary` | `dt-badge--secondary` |
| `success` | `dt-badge--success` |
| `danger` | `dt-badge--danger` |
| `warning` | `dt-badge--warning` |
| `info` | `dt-badge--info` |
| `light` | `dt-badge--light` |
| `dark` | `dt-badge--dark` |
