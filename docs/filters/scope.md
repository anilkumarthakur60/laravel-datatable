# ScopeFilter

Applies a named Eloquent local scope with the selected value. Great for reusing query logic already defined on your model.

## Basic usage

```php
use Anil\DataTable\Filters\ScopeFilter;

ScopeFilter::make('status')
    ->label('Status')
    ->scope('status')           // calls ->status($value) on the query
    ->options([
        'published' => 'Published',
        'draft'     => 'Draft',
        'archived'  => 'Archived',
    ]),
```

Your model must define the scope:

```php
// app/Models/Post.php
public function scopeStatus(Builder $query, string $status): Builder
{
    return $query->where('status', $status);
}
```

## Options

### Implicit scope name

If `scope()` is not called, the filter name is used as the scope method:

```php
ScopeFilter::make('popular')        // calls ->popular($value)
    ->options(['yes' => 'Popular only']),
```

### Dynamic options

```php
ScopeFilter::make('period')
    ->scope('forPeriod')
    ->options(fn () => [
        'today'   => 'Today',
        'week'    => 'This Week',
        'month'   => 'This Month',
    ]),
```

## Full example

```php
// In model
public function scopeByRegion(Builder $query, string $region): Builder
{
    return $query->whereHas('address', fn ($q) => $q->where('region', $region));
}

// In DataTable
ScopeFilter::make('region')
    ->label('Region')
    ->scope('byRegion')
    ->options(fn () => Address::distinct()->pluck('region', 'region')->toArray()),
```
