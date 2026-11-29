# Query Caching

Cache paginated query results to reduce database load on heavily-read tables.

## Enabling caching

```php
class ProductDataTable extends DataTableComponent
{
    public bool $cacheEnabled = true;
}
```

Or toggle it per environment via config:

```php
public bool $cacheEnabled = true; // override in __construct or mount

public function mount(): void
{
    $this->cacheEnabled = config('datatable.cache_enabled', false);
}
```

## Configuration

```php
// config/datatable.php
'cache_enabled' => env('DATATABLE_CACHE', false),
'cache_ttl'     => 60,   // seconds
'cache_store'   => null, // null = default cache store
```

Override per-component:

```php
protected int $cacheTtl = 300;        // 5 minutes
protected ?string $cacheStore = 'redis';
```

## Cache key

The cache key is derived from all state that affects the query result:

- Component class name
- `$search`
- `$sortBy` + `$sortDirection`
- `$multiSort`
- `$filters`
- `$columnSearch`
- `$perPage`
- Current page number

Any change to these values produces a different key, so stale data is never served.

## Manual invalidation

```php
$this->invalidateCache();
```

Call this after a bulk action, import, or any write that modifies the underlying data:

```php
public function bulkDelete(): void
{
    Product::whereIn('id', $this->selectedRows)->delete();
    $this->selectedRows = [];
    $this->invalidateCache();
}
```

## Event-based invalidation

```php
// In a Livewire listener:
public function on(ProductUpdated $event): void
{
    $this->invalidateCache();
}
```

## When not to use caching

- Tables where data changes frequently (order status, live inventory)
- Tables with user-specific data unless the user ID is included in the cache key
- Development: disable with `DATATABLE_CACHE=false` in `.env`

## Extending the cache key

Include extra state in the cache key by overriding `getCacheKey()`:

```php
protected function getCacheKey(): string
{
    return parent::getCacheKey().':'.auth()->id();
}
```

This scopes cache entries per user, preventing data leaks across accounts.

## Supported cache stores

Any Laravel cache driver works: `file`, `redis`, `memcached`, `array`, `dynamodb`. Set `cache_store` to the driver name from `config/cache.php` or leave `null` for the application default.

```php
protected ?string $cacheStore = 'redis';
```
