# NullFilter

A dropdown that filters rows where a column IS NULL or IS NOT NULL.

## Basic usage

```php
use Anil\DataTable\Filters\NullFilter;

NullFilter::make('email_verified_at')
    ->label('Email Verified'),
```

The three options are:

| Value | SQL effect |
|---|---|
| `""` (empty) | No filter |
| `"null"` | `WHERE email_verified_at IS NULL` |
| `"not_null"` | `WHERE email_verified_at IS NOT NULL` |

## Options

### Custom labels

```php
NullFilter::make('deleted_at')
    ->label('Status')
    ->nullLabel('Not deleted')
    ->notNullLabel('Deleted'),
```

### Target a different column

```php
NullFilter::make('verified')
    ->column('email_verified_at')
    ->nullLabel('Unverified')
    ->notNullLabel('Verified'),
```

## Full example

```php
NullFilter::make('completed_at')
    ->label('Completion')
    ->nullLabel('Not completed')
    ->notNullLabel('Completed')
    ->placeholder('Any'),
```
