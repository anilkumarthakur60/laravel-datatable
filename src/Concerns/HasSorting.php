<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasSorting
{
    use ResolvesRelationColumns;

    public string $sortColumn = '';

    /** @var 'asc'|'desc' */
    public string $sortDirection = 'asc';

    /**
     * Multi-sort stack: [['column' => 'name', 'direction' => 'asc'], ...].
     *
     * @var array<array{column: string, direction: 'asc'|'desc'}>
     */
    public array $multiSort = [];

    /** @return array<int, Column> */
    abstract public function columns(): array;

    /** Toggle single-column sort (default behaviour). */
    public function sortBy(string $column): void
    {
        if (! $this->isDeclaredColumn($column, 'sortable')) {
            return;
        }

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->multiSort = [];
        $this->resetPage();
    }

    /**
     * Add / toggle a column in the multi-sort stack.
     *
     * Call this when the user Shift+clicks a sortable column header. Repeat
     * clicks cycle asc -> desc -> removed.
     *
     * The stack is rebuilt from the *validated* entries, so a malformed entry
     * injected into `$multiSort` cannot make this method throw, and the first
     * shift-click carries the currently visible single-column sort into the stack
     * instead of silently discarding it.
     */
    public function addMultiSort(string $column): void
    {
        if (! $this->isDeclaredColumn($column, 'sortable')) {
            return;
        }

        $updated = [];
        $matched = false;

        foreach ($this->multiSortEntries() as $entry) {
            if ($entry['column'] !== $column) {
                $updated[] = $entry;

                continue;
            }

            $matched = true;

            if ($entry['direction'] === 'asc') {
                $updated[] = ['column' => $column, 'direction' => 'desc'];
            }
        }

        if (! $matched) {
            if ($updated === [] && $this->sortColumn !== '' && $this->sortColumn !== $column
                && $this->isDeclaredColumn($this->sortColumn, 'sortable')) {
                $updated[] = [
                    'column'    => $this->sortColumn,
                    'direction' => $this->normaliseSortDirection($this->sortDirection),
                ];
            }

            $updated[] = ['column' => $column, 'direction' => 'asc'];
        }

        $this->multiSort = array_slice($updated, 0, $this->maxSortColumns());
        $this->sortColumn = '';
        $this->sortDirection = 'asc';

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function clearSort(): void
    {
        $this->sortColumn = '';
        $this->sortDirection = 'asc';
        $this->multiSort = [];
        $this->resetPage();
    }

    /**
     * Resolve the sort indicator icon name for a column.
     *
     * Returns a framework-independent icon key ('sort-up' | 'sort-down' | 'sort')
     * resolved by the bundled inline-SVG icon partial: never a CSS-framework class.
     */
    public function getSortIcon(string $column): string
    {
        // Multi-sort icon (with numbered badge). Read through the validated
        // entries, not the raw property: this runs once per column inside the
        // header loop, and `$this->multiSort[$i]['column']` on a client-supplied
        // `["oops"]` is a TypeError: i.e. a 500 on every render of the table.
        $entries = $this->multiSortEntries();

        if ($entries !== []) {
            foreach ($entries as $entry) {
                if ($entry['column'] === $column) {
                    return $entry['direction'] === 'asc' ? 'sort-up' : 'sort-down';
                }
            }

            return 'sort';
        }

        if ($this->sortColumn !== $column) {
            return 'sort';
        }

        return $this->normaliseSortDirection($this->sortDirection) === 'asc' ? 'sort-up' : 'sort-down';
    }

    /** Return the multi-sort position (1-based) for a column, or null. */
    public function getMultiSortIndex(string $column): ?int
    {
        foreach ($this->multiSortEntries() as $index => $entry) {
            if ($entry['column'] === $column) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * The multi-sort stack reduced to entries this table can actually honour.
     *
     * `$multiSort` is a plain public array, so every entry is client-supplied:
     * `[{"column":"password"}]` is an ordering oracle over a column the table
     * never declared, `["oops"]` is a TypeError, and a missing `direction` used to
     * reach the grammar as null. Malformed entries are dropped, not repaired, and
     * the stack is bounded so a thousand-entry ORDER BY cannot be requested.
     *
     * The badge number, the header icon and the emitted SQL all read this, so they
     * cannot disagree about what is being sorted.
     *
     * @return list<array{column: string, direction: 'asc'|'desc'}>
     */
    public function multiSortEntries(): array
    {
        $max = $this->maxSortColumns();

        /** @var array<string, array{column: string, direction: 'asc'|'desc'}> $entries */
        $entries = [];

        foreach ($this->multiSort as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $column = $entry['column'] ?? null;

            if (! is_string($column) || isset($entries[$column])) {
                continue;
            }

            if (! $this->isDeclaredColumn($column, 'sortable')) {
                continue;
            }

            $direction = $entry['direction'] ?? 'asc';

            $entries[$column] = [
                'column'    => $column,
                'direction' => $this->normaliseSortDirection(is_string($direction) ? $direction : 'asc'),
            ];

            if (count($entries) >= $max) {
                break;
            }
        }

        return array_values($entries);
    }

    /** How many columns one sort may span. */
    protected function maxSortColumns(): int
    {
        $max = (int) config('datatable.max_sort_columns', 5);

        return $max > 0 ? $max : 5;
    }

    /**
     * @param Builder<Model> $query
     */
    protected function applySorting(Builder $query): void
    {
        $stack = $this->sortableStack();

        if ($stack === []) {
            // Nothing validated: keep whatever ordering query() established. The
            // reorder() below used to run first, so a sort by an unresolvable
            // relation column destroyed the developer's default ORDER BY and left
            // an unordered LIMIT/OFFSET: rows then repeat across pages.
            return;
        }

        // Clear any default orderBy from query() before applying the user's sort.
        $query->reorder();

        foreach ($stack as [$column, $direction]) {
            $this->applyOrderBy($query, $column, $direction);
        }

        $this->applySortTiebreaker($query, $stack);
    }

    /**
     * Make the ordering total.
     *
     * `ORDER BY status` over thousands of rows sharing a status is not a stable
     * order: LIMIT/OFFSET then shows some rows on two pages and others on none.
     * Appending the primary key fixes the order without changing the user's sort.
     *
     * Skipped for grouped queries, where a bare key column is not a legal, or
     * meaningful: ordering term.
     *
     * @param Builder<Model> $query
     * @param list<array{0: string, 1: 'asc'|'desc'}> $stack
     */
    protected function applySortTiebreaker(Builder $query, array $stack): void
    {
        if (! empty($query->getQuery()->groups)) {
            return;
        }

        $model = $query->getModel();
        $key = $model->getKeyName();

        foreach ($stack as [$column]) {
            $target = $this->declaredColumn($column)?->getSortColumn() ?? $column;

            if ($target === $key || $target === $model->getQualifiedKeyName()) {
                return;
            }
        }

        $query->orderBy($model->getQualifiedKeyName());
    }

    /**
     * The validated ordering to apply, newest client state reduced to what this
     * table actually declared as sortable.
     *
     * `$sortColumn`, `$sortDirection` and `$multiSort` are all URL-bound public
     * properties, so every value here is attacker-supplied. Sorting by an
     * undeclared column is an ordering oracle (`?sort=password` leaks the sort
     * order of a hash), a malformed `multiSort` entry is a TypeError, and
     * `?dir=bogus` is an uncaught InvalidArgumentException from the grammar.
     * Anything that does not validate is dropped rather than fixed up.
     *
     * @return list<array{0: string, 1: 'asc'|'desc'}>
     */
    protected function sortableStack(): array
    {
        $stack = [];

        // Multi-sort takes priority when the stack is non-empty.
        foreach ($this->multiSortEntries() as $entry) {
            $stack[] = [$entry['column'], $entry['direction']];
        }

        if ($stack !== []) {
            return $stack;
        }

        if ($this->sortColumn === '' || ! $this->isDeclaredColumn($this->sortColumn, 'sortable')) {
            return [];
        }

        return [[$this->sortColumn, $this->normaliseSortDirection($this->sortDirection)]];
    }

    /**
     * Coerce a client-supplied direction to one the query grammar accepts.
     *
     * @return 'asc'|'desc'
     */
    protected function normaliseSortDirection(string $direction): string
    {
        return strtolower(trim($direction)) === 'desc' ? 'desc' : 'asc';
    }

    /**
     * Apply one ORDER BY term.
     *
     * The column decides *how*: a `sortable(Closure)` strategy applies its own
     * ordering (the only way to sort a computed column), `sortable('other_col')`
     * orders by a different column than the one displayed, and a dotted name
     * becomes a correlated subquery.
     *
     * @param Builder<Model> $query
     * @param 'asc'|'desc' $direction
     */
    private function applyOrderBy(Builder $query, string $column, string $direction): void
    {
        $declared = $this->declaredColumn($column);

        $using = $declared?->getSortUsing();

        if ($using !== null) {
            $using($query, $direction);

            return;
        }

        $target = $declared?->getSortColumn() ?? $column;

        // The target comes from the column definition rather than the client, but
        // it still ends up in the SQL as an identifier.
        if (! $this->isSafeColumnIdentifier($target)) {
            return;
        }

        if ($this->isRelationColumn($target)) {
            // Relation could not be resolved into a sortable subquery; skip it
            // rather than emit invalid SQL (e.g. `order by "author.name"`).
            $this->applyRelationSort($query, $target, $direction);

            return;
        }

        $query->orderBy($target, $direction);
    }

    /** The declared column with this name, if the table has one. */
    private function declaredColumn(string $name): ?Column
    {
        foreach ($this->columns() as $column) {
            if ($column instanceof Column && $column->getName() === $name) {
                return $column;
            }
        }

        return null;
    }
}
