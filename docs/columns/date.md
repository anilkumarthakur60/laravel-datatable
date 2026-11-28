# DateColumn

Renders date/datetime values using Carbon. Supports formatting, timezone conversion, and relative time.

## Basic usage

```php
use Anil\DataTable\Columns\DateColumn;

DateColumn::make('created_at')
    ->label('Created')
    ->sortable(),
```

## Options

### Custom format

```php
DateColumn::make('published_at')
    ->format('Y-m-d'),        // PHP date format string
```

### Show time

```php
DateColumn::make('created_at')
    ->showTime()              // appends H:i to the date format
    ->timeFormat('H:i:s'),   // custom time format
```

### Timezone

```php
DateColumn::make('created_at')
    ->timezone('Asia/Kolkata'),
```

### Relative time (diffForHumans)

Shows "3 days ago" with the full date in a tooltip:

```php
DateColumn::make('created_at')
    ->diffForHumans(),
```

## Full example

```php
DateColumn::make('last_login_at')
    ->label('Last Login')
    ->format('d M Y')
    ->showTime()
    ->timezone(auth()->user()->timezone)
    ->sortable()
    ->diffForHumans(),
```

## Default format

If not specified, the package uses `config('datatable.date_format')` which defaults to `d M Y`.
