<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasFiltering
{
    /** @var array<string, mixed> Active filter values keyed by filter name. */
    public array $activeFilters = [];

    public bool $showFilters = false;

    /** @return array<int, Filter> */
    abstract public function filters(): array;

    /**
     * Livewire trait hook: seed the filters that declared a default().
     *
     * Runs on mount only. `$activeFilters` is `#[Url]`-bound, so anything the
     * query string supplied is already in place by now and outranks the default:
     * re-seeding on hydrate would fight the user on every interaction.
     */
    public function mountHasFiltering(): void
    {
        foreach ($this->filters() as $filter) {
            if ($filter->hasDefault() && ! array_key_exists($filter->getName(), $this->activeFilters)) {
                $this->activeFilters[$filter->getName()] = $filter->getDefault();
            }
        }
    }

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    /**
     * Return every filter to its declared default.
     *
     * Emptying the array instead would silently *widen* the result set of a table
     * whose filter declared a default (a "only open tickets" default becomes
     * "all tickets"), which is the opposite of what the reset button promises.
     */
    public function resetFilters(): void
    {
        $this->activeFilters = $this->defaultFilterValues();

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function updatedActiveFilters(): void
    {
        $this->pruneActiveFilters();

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    /**
     * Active filter count for the badge indicator.
     *
     * Delegates to each filter's own `hasValue()` so the badge cannot claim
     * "1 filter" while nothing is actually constrained (or stay silent while a
     * declared default is filtering). Undeclared keys are never counted.
     */
    public function getActiveFilterCount(): int
    {
        $count = 0;

        foreach ($this->filters() as $filter) {
            if (! $filter->isVisible()) {
                continue;
            }

            if ($filter->hasValue($this->activeFilters[$filter->getName()] ?? null)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Group the developer's own constraints so ours are ANDed against all of them.
     *
     * `buildQuery()` appends its constraints to whatever `query()` returned. SQL
     * binds AND tighter than OR, so a base query written the ordinary way:
     *
     *     Post::query()->where('owner_id', $me)->orWhere('is_public', true)
     *
     * combined with a `status = published` filter parses as
     * `owner_id = ? OR (is_public = ? AND status = ?)`: rows from the first branch
     * come back regardless of the filter. Where the disjunction expresses
     * visibility (mine OR public) that is an authorization bypass, and it is
     * silent: the developer sees a filter that "sometimes doesn't work".
     *
     * Wrapping the base wheres in a single nested group restores the intent:
     * `(owner_id = ? OR is_public = ?) AND status = ?`.
     *
     * Idempotent: a base query that is already one AND-ed group (because it was
     * written that way, or because this method already ran) is left alone, so
     * calling it twice cannot nest twice. The returned builder is a clone, so the
     * builder the developer handed back from `query()` is never mutated, that
     * also makes a memoising `query()` (`$this->q ??= …`) safe.
     *
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function wrapBaseQueryConstraints(Builder $query): Builder
    {
        $query = $query->clone();
        $inner = $query->getQuery();

        if ($this->baseWheresAlreadyGrouped($inner->wheres)) {
            return $query;
        }

        $nested = $inner->forNestedWhere();
        $nested->wheres = $inner->wheres;
        $nested->setBindings($inner->getRawBindings()['where'] ?? [], 'where');

        $inner->wheres = [];
        $inner->setBindings([], 'where');

        // addNestedWhereQuery() re-adds the group's bindings in the right slot,
        // which is why the parent's where bindings are cleared first.
        $inner->addNestedWhereQuery($nested);

        return $query;
    }

    /**
     * @param Builder<Model> $query
     */
    protected function applyFilters(Builder $query): void
    {
        foreach ($this->filters() as $filter) {
            $value = $this->activeFilters[$filter->getName()] ?? null;

            if (! $filter->hasValue($value)) {
                continue;
            }

            // apply() may either mutate $query or hand back a different builder;
            // re-assigning keeps a returned builder in the chain instead of
            // silently dropping the constraint it carries.
            $query = $filter->apply($query, $value);
        }
    }

    /**
     * Whether these top-level wheres are already a single AND-ed group.
     *
     * That is exactly the shape this trait produces, and also the shape a
     * developer writing `->where(fn ($q) => $q->where(…)->orWhere(…))` produces the
     * same shape. In both cases another wrap would only add redundant parentheses.
     *
     * @param array<int, array<string, mixed>> $wheres
     */
    private function baseWheresAlreadyGrouped(array $wheres): bool
    {
        if ($wheres === []) {
            return true;
        }

        if (count($wheres) > 1) {
            return false;
        }

        $where = reset($wheres);

        return ($where['type'] ?? null) === 'Nested'
            && strtolower((string) ($where['boolean'] ?? 'and')) === 'and';
    }

    /**
     * The value every filter starts from: its declared default, or nothing.
     *
     * @return array<string, mixed>
     */
    private function defaultFilterValues(): array
    {
        $defaults = [];

        foreach ($this->filters() as $filter) {
            if ($filter->hasDefault()) {
                $defaults[$filter->getName()] = $filter->getDefault();
            }
        }

        return $defaults;
    }

    /**
     * Drop filter keys this table never declared.
     *
     * `$activeFilters` is `#[Url(as: 'filters')]`-bound, so `?filters[bogus]=1`
     * lands in it verbatim. `applyFilters()` iterates the declared filters and so
     * never queries an unknown key, but leaving the junk in place pollutes the
     * cache key and the "active filters" state the view renders.
     */
    private function pruneActiveFilters(): void
    {
        $declared = [];

        foreach ($this->filters() as $filter) {
            $declared[] = $filter->getName();
        }

        foreach (array_keys($this->activeFilters) as $name) {
            if (! in_array((string) $name, $declared, true)) {
                unset($this->activeFilters[$name]);
            }
        }
    }
}
