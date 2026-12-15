# Query Caching

Cache paginated query results to reduce database load on heavily-read tables.

## Enabling caching

Caching is **off by default**. Turn it on for every table in the config:

```php
// config/datatable.php
'cache_enabled' => env('DATATABLE_CACHE', false),
'cache_ttl'     => 60,   // seconds
'cache_store'   => null, // null = default cache store
```

Or enable it for a single table:

```php
use Livewire\Attributes\Locked;

class ProductDataTable extends DataTableComponent
{
    #[Locked]
    public bool $cacheEnabled = true;

    protected int $cacheTtl = 300;           // 5 minutes
    protected ?string $cacheStore = 'redis';
}
```

::: danger Keep `#[Locked]` when you redeclare `$cacheEnabled`
`$cacheEnabled` is locked so the browser cannot change it. **A property you redeclare loses that attribute**, so a bare
`public bool $cacheEnabled = true;` is writable from the client, which could then switch caching on and go looking
for another user's cached page. Always repeat `#[Locked]`, or use the config instead.
:::

## Cache key

The key is a hash of everything that can change the rows, so a stale or foreign page is never served:

- the component class
- a version counter (bumped by `invalidateCache()`)
- **the authenticated user id and the auth guard**
- **the SQL and bindings of `query()`**, which captures your tenancy and ownership scopes
- `search`, the sort column and direction, and multi-sort
- filters, per-column search and per-column inline filters
- the hidden columns
- `perPage` and the current page
- `cacheKeySuffix()`, your extension point

You do **not** need to add the user to the key yourself: the actor and the base query are already part of it. Any
change to these values produces a different key.

## Extending the cache key

When rows depend on something the state above cannot see (a request header, a selected branch, an impersonation),
return it from `cacheKeySuffix()`:

```php
protected function cacheKeySuffix(): string
{
    return (string) session('active_branch_id');
}
```

## Manual invalidation

```php
$this->invalidateCache();
```

The version counter is keyed by table class **and user**, so it invalidates the current user's cached pages; other users' entries expire on their own after `cache_ttl`.

The package already calls it after bulk actions, inline edits and imports. Call it yourself after any other write that changes the table's data:

```php
public function archiveProduct(Product $product): void
{
    Gate::authorize('archive', $product);

    $product->update(['archived_at' => now()]);

    $this->invalidateCache();
}
```

## Event-based invalidation

```php
use Livewire\Attributes\On;

#[On('product-updated')]
public function refreshAfterProductUpdate(): void
{
    $this->invalidateCache();
}
```

## When not to use caching

- Tables where data changes frequently (order status, live inventory)
- Tables whose rows depend on request context the key cannot see, unless you return it from `cacheKeySuffix()`
- Development: disable with `DATATABLE_CACHE=false` in `.env`

## Supported cache stores

Any Laravel cache driver works: `file`, `redis`, `memcached`, `array`, `dynamodb`. Set `cache_store` to the driver name from `config/cache.php` or leave `null` for the application default.

```php
protected ?string $cacheStore = 'redis';
```
