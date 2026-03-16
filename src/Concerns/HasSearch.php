<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasSearch
{
    use ResolvesRelationColumns;

    public string $search = '';

    /** @return array<int, Column> */
    abstract public function columns(): array;

    public function updatedSearch(): void
    {
        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    /**
     * Apply the global search box across every searchable column.
     *
     * Iterates all declared columns, not the visible ones: hiding a column is a
     * presentation choice and must not change which rows match.
     *
     * The disjunction is wrapped in its own group, so a subsequent filter is ANDed
     * against the whole OR-group rather than against its last branch.
     *
     * @param Builder<Model> $query
     */
    protected function applySearch(Builder $query): void
    {
        $search = $this->searchTerm();

        if ($search === '') {
            return;
        }

        $searchableColumns = array_filter(
            $this->columns(),
            static fn (Column $col): bool => $col->isSearchable(),
        );

        if ($searchableColumns === []) {
            return;
        }

        $query->where(function (Builder $q) use ($searchableColumns, $search): void {
            foreach ($searchableColumns as $column) {
                $this->applyRelationLike($q, $column->getName(), $search, or: true);
            }
        });
    }

    /**
     * The term to actually search for.
     *
     * Trimmed: a search of `'   '` is not a search, but it used to run
     * `LIKE '%   %'` against every searchable column and every relation EXISTS
     * subquery: on every keystroke through the debounce. Length is capped so a
     * pathological term cannot be amplified across N columns.
     */
    protected function searchTerm(): string
    {
        $search = trim($this->search);

        if ($search === '') {
            return '';
        }

        $max = (int) config('datatable.max_search_length', 255);
        $max = $max > 0 ? $max : 255;

        return mb_substr($search, 0, $max);
    }
}
