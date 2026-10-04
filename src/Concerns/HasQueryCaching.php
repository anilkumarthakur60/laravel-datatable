<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;

/**
 * Optional caching of the paginated result set.
 *
 * The cache key is the security-critical part of this trait. It has to describe
 * every input that can change the rows, including the ones the host application
 * contributes through query(): a key that omits the current tenant serves one
 * user's rows to another.
 */
trait HasQueryCaching
{
    /**
     * Whether result caching is on.
     *
     * Locked: this is server configuration, not user input. Left writable, a
     * client could switch caching on for itself and then go looking for another
     * user's cached page.
     */
    #[Locked]
    public bool $cacheEnabled = false;

    /** Cache TTL in seconds. */
    protected int $cacheTtl = 60;

    /** Cache store (null = default). */
    protected ?string $cacheStore = null;

    /**
     * The base query whose SQL and bindings make the key tenant-aware.
     *
     * @return Builder<Model>
     */
    abstract public function query(): Builder;

    /** Livewire trait mount hook: seed cache settings from config. */
    public function initializeHasQueryCaching(): void
    {
        $this->cacheEnabled = (bool) config('datatable.cache_enabled', $this->cacheEnabled);
        $this->cacheTtl = (int) config('datatable.cache_ttl', $this->cacheTtl);

        $store = config('datatable.cache_store');
        if (is_string($store) && $store !== '') {
            $this->cacheStore = $store;
        }
    }

    public function setCacheTtl(int $seconds): static
    {
        $this->cacheTtl = $seconds;

        return $this;
    }

    public function setCacheStore(string $store): static
    {
        $this->cacheStore = $store;

        return $this;
    }

    /**
     * Invalidate every cached page of this table for this actor.
     *
     * Forgetting the current key alone would leave every other page and every
     * other filter combination stale, so the version counter that takes part in
     * the key is bumped instead: all previously cached entries become
     * unreachable at once and expire on their own.
     */
    public function invalidateCache(): void
    {
        $store = Cache::store($this->cacheStore);
        $version = (int) $store->get($this->cacheVersionKey(), 1);

        $store->forever($this->cacheVersionKey(), $version + 1);

        $this->dispatch('datatable:cache-invalidated');
    }

    /**
     * A key that fully describes the rows this table is about to return.
     *
     * Every component of the state that can change the result set takes part,
     * plus two things that are easy to forget and both of them data leaks:
     *   - the authenticated actor, and
     *   - the SQL of query() with its bindings, which is what captures the host
     *     app's own tenancy/ownership scopes.
     * The payload is hashed rather than concatenated: an "a|b" + "c" style key
     * collides with "a" + "b|c", so two different states can share a cache entry.
     */
    protected function getCacheKey(): string
    {
        $base = $this->query();

        $payload = [
            'table'         => static::class,
            'version'       => $this->cacheVersion(),
            'actor'         => Auth::id(),
            'guard'         => Auth::getDefaultDriver(),
            'sql'           => $base->toSql(),
            'bindings'      => $base->getBindings(),
            'search'        => $this->search,
            'sort'          => $this->sortColumn,
            'direction'     => $this->sortDirection,
            'multiSort'     => $this->multiSort,
            'filters'       => $this->activeFilters,
            'columnSearch'  => $this->columnSearch,
            'columnFilters' => $this->columnFilters,
            'hidden'        => $this->hiddenColumns,
            'perPage'       => $this->perPage,
            'page'          => $this->getPage(),
            'suffix'        => $this->cacheKeySuffix(),
        ];

        $this->sortPayloadKeys($payload);

        return 'datatable:' . hash('xxh128', (string) json_encode($payload));
    }

    /**
     * Extra key material for tables whose rows depend on something the state
     * above cannot see (a request header, a selected branch, an impersonation).
     */
    protected function cacheKeySuffix(): string
    {
        return '';
    }

    private function cacheVersion(): int
    {
        return (int) Cache::store($this->cacheStore)->get($this->cacheVersionKey(), 1);
    }

    private function cacheVersionKey(): string
    {
        return 'datatable:version:' . hash('xxh128', static::class . '|' . (string) Auth::id());
    }

    /**
     * Sort array keys recursively so that reordering the same filters cannot
     * fragment the cache into different entries for identical results.
     *
     * @param array<array-key, mixed> $payload
     */
    private function sortPayloadKeys(array &$payload): void
    {
        ksort($payload);

        foreach ($payload as &$value) {
            if (is_array($value)) {
                $this->sortPayloadKeys($value);
            }
        }
    }
}
