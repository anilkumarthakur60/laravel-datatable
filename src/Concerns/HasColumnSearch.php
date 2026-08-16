<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Adds per-column inline search inputs rendered inside the <thead>.
 *
 * Usage in a DataTable component:
 *   use HasColumnSearch;
 *
 * Columns opt in with ->columnSearchable(); this trait reads
 * {@see Column::isColumnSearchable()}.
 */
trait HasColumnSearch
{
    use ResolvesRelationColumns;

    /**
     * Per-column search terms. key = column name, value = search string.
     *
     * Typed loosely on purpose: the keys and the values both come from the
     * browser, so "array<string, string>" would be a lie the guards below exist
     * to deal with.
     *
     * @var array<array-key, mixed>
     */
    public array $columnSearch = [];

    /** @return array<int, Column> */
    abstract public function columns(): array;

    public function updatedColumnSearch(): void
    {
        $this->pruneColumnSearch();

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function clearColumnSearch(string $column): void
    {
        unset($this->columnSearch[$column]);

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function clearAllColumnSearch(): void
    {
        $this->columnSearch = [];

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function hasColumnSearch(): bool
    {
        foreach ($this->columnSearch as $column => $term) {
            if (is_string($column) && is_scalar($term) && (string) $term !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Drop any per-column search key the table did not declare as
     * columnSearchable().
     *
     * The keys of this property come straight from the browser, so without this
     * an attacker can name any database column and read it back one LIKE at a
     * time (`columnSearch['password'] => '$2y$10$a'` is a working oracle). The
     * query-time guard in applyColumnSearch() is the real enforcement point;
     * this keeps the round-tripped state clean as well.
     */
    protected function pruneColumnSearch(): void
    {
        foreach (array_keys($this->columnSearch) as $columnName) {
            if (! is_string($columnName) || ! $this->isDeclaredColumn($columnName, 'columnSearchable')) {
                unset($this->columnSearch[$columnName]);
            }
        }
    }

    /**
     * @param Builder<Model> $query
     */
    protected function applyColumnSearch(Builder $query): void
    {
        foreach ($this->columnSearch as $columnName => $term) {
            if (! is_string($columnName) || ! is_scalar($term)) {
                continue;
            }

            $term = $this->columnSearchTerm((string) $term);

            if ($term === '') {
                continue;
            }

            // Client-supplied key: it must name a column this table declared AND
            // opted in to per-column search. Anything else is dropped silently and
            // never passed through as a SQL identifier.
            if (! $this->isDeclaredColumn($columnName, 'columnSearchable')) {
                continue;
            }

            $this->applyRelationLike($query, $columnName, $term);
        }
    }

    /**
     * Trim and cap one per-column term.
     *
     * A term of spaces is not a search but still costs a LIKE against the column
     * (and an EXISTS subquery for a relation column) on every keystroke.
     */
    protected function columnSearchTerm(string $term): string
    {
        $term = trim($term);

        if ($term === '') {
            return '';
        }

        $max = (int) config('datatable.max_search_length', 255);

        return mb_substr($term, 0, $max > 0 ? $max : 255);
    }
}
