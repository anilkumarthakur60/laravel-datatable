<?php

declare(strict_types=1);

namespace Anil\DataTable\Actions;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Stringable;

/**
 * A per-row action: either a link (named route or explicit URL) or a Livewire
 * method invoked with the row.
 *
 * The Livewire-target plumbing (`action()`, `getLivewireAction()`,
 * `isLivewireAction()`) lives on {@see Action} and is inherited, not copied.
 * It was duplicated verbatim in all three concrete action classes, which is how
 * `BulkAction` ended up without `isLivewireAction()` at all.
 */
class RowAction extends Action
{
    /** Named route to link to. */
    protected ?string $routeName = null;

    /**
     * The route placeholder name (e.g. 'station' for {station} in the URL).
     * Defaults to 'id': override when using Laravel resource routes.
     */
    protected string $routeParameter = 'id';

    /**
     * The model attribute whose value is passed to the route.
     *
     * Null means "the model's own primary key", which is what makes UUID, ULID
     * and otherwise custom-keyed models work: a hardcoded 'id' silently produced
     * a route with an empty parameter on a model whose key is named anything
     * else.
     */
    protected ?string $modelKey = null;

    /** @var array<string, mixed> Extra static route parameters. */
    protected array $routeParameters = [];

    /**
     * @param string $routeName The named route (e.g. 'stations.show')
     * @param string $routeParameter The route placeholder name (e.g. 'station' for {station})
     * @param string|null $modelKey The attribute to read the value from; null uses the model's primary key
     */
    public function route(string $routeName, string $routeParameter = 'id', ?string $modelKey = null): static
    {
        $this->routeName = $routeName;
        $this->routeParameter = $routeParameter;
        $this->modelKey = $modelKey;

        return $this;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function routeParameters(array $parameters): static
    {
        $this->routeParameters = $parameters;

        return $this;
    }

    /**
     * Link target: a ready-made URL, or a closure that builds one from the row.
     *
     * Both shapes are accepted on every action class that can link. The two
     * siblings used to disagree: `RowAction::url(Closure)` against
     * `HeaderAction::url(string)`, so moving a definition between `actions()`
     * and `headerActions()` was a TypeError.
     *
     * @param string|(Closure(mixed): (string|Stringable|null)) $url
     */
    public function url(string|Closure $url): static
    {
        return $this->setUrl($url);
    }

    /** Open the resolved link in a new browser tab. */
    public function newTab(bool $value = true): static
    {
        return $this->setNewTab($value);
    }

    /**
     * Resolve this action's target URL for a row.
     *
     * The signature matches {@see Action::resolveUrl()} so the class stays
     * loadable, and every branch goes through the base sanitiser: a stored
     * `javascript:` value must never reach an href.
     */
    public function resolveUrl(mixed $row = null): ?string
    {
        $fromUrl = parent::resolveUrl($row);

        if ($fromUrl !== null) {
            return $fromUrl;
        }

        if ($this->routeName === null) {
            return null;
        }

        $key = $this->resolveRouteKey($row);

        if ($key === null || $key === '') {
            // No key, no link. Building the route anyway raises
            // UrlGenerationException for the missing parameter, which is a 500
            // while *rendering* a row: the worst possible place for it.
            return null;
        }

        $params = array_merge(
            [$this->routeParameter => $key],
            $this->routeParameters,
        );

        return $this->sanitizeUrl(route($this->routeName, $params));
    }

    /**
     * The value bound to the route placeholder.
     *
     * Reads the model's primary key by default rather than a hardcoded `id`, so
     * string, UUID and ULID keys, plus models with a renamed key column, all
     * produce a real URL.
     */
    protected function resolveRouteKey(mixed $row): mixed
    {
        if ($this->modelKey !== null) {
            return data_get($row, $this->modelKey);
        }

        return $row instanceof Model ? $row->getKey() : data_get($row, 'id');
    }
}
