# SelectFilter

A dropdown filter that applies `where(column, value)`.

## Basic usage

```php
use Anil\DataTable\Filters\SelectFilter;

SelectFilter::make('status')
    ->label('Status')
    ->options([
        'active'   => 'Active',
        'inactive' => 'Inactive',
        'pending'  => 'Pending',
    ]),
```

## Options

### Target a different column

```php
SelectFilter::make('role_filter')
    ->label('Role')
    ->column('role')          // if filter name differs from column
    ->options(['admin' => 'Admin', 'user' => 'User']),
```

### Dynamic options from the database

```php
SelectFilter::make('category_id')
    ->label('Category')
    ->options(fn () => Category::query()->pluck('name', 'id')->toArray()),
```

### Custom query

```php
SelectFilter::make('status')
    ->options(['1' => 'Active', '0' => 'Inactive'])
    ->queryUsing(fn ($query, $value) => $query->where('status', (bool) $value)),
```

## Full example

```php
SelectFilter::make('payment_method')
    ->label('Payment Method')
    ->placeholder('All Methods')
    ->options([
        'card'   => 'Credit / Debit Card',
        'upi'    => 'UPI',
        'bank'   => 'Bank Transfer',
        'cash'   => 'Cash on Delivery',
    ]),
```
