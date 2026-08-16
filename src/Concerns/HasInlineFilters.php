<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-column inline select filters rendered in the header row.
 *
 * Columns opt in with ->inlineFilter([...options], 'db_column'). Values are
 * keyed by the underlying filter column (not the display column name), so
 * relation columns such as "station.name" filter cleanly on "station_id".
 */
trait HasInlineFilters
{
    use ResolvesRelationColumns;

    /**
     * Active inline filter values. key = filter column, value = selected value
     * (scalar for text/number/select/radio/checkbox, array for multiselect).
     *
     * @var array<string, mixed>
     */
    public array $columnFilters = [];

    /** @return array<int, Column> */
    abstract public function columns(): array;

    /** @return array<int, Column> */
    abstract public function getVisibleColumns(): array;

    /**
     * Livewire trait mount hook: pre-seed multiselect filter keys as arrays.
     *
     * Without this, a group of checkboxes bound to an uninitialised key is
     * treated by Livewire as a single boolean: checking one checks them all.
     */
    public function initializeHasInlineFilters(): void
    {
        foreach ($this->columns() as $column) {
            if ($column->hasInlineFilter() && $column->getInlineFilterType() === 'multiselect') {
                $key = $this->inlineFilterKey($column);

                if ($key !== '' && (! isset($this->columnFilters[$key]) || ! is_array($this->columnFilters[$key]))) {
                    $this->columnFilters[$key] = [];
                }
            }
        }
    }

    public function updatedColumnFilters(): void
    {
        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    public function clearColumnFilter(string $column): void
    {
        // Reset multiselect keys to an empty array (keep array-typed for binding);
        // drop scalar keys entirely.
        if (isset($this->columnFilters[$column]) && is_array($this->columnFilters[$column])) {
            $this->columnFilters[$column] = [];
        } else {
            unset($this->columnFilters[$column]);
        }

        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }

    /** Whether any visible column exposes an inline filter dropdown. */
    public function hasInlineFilterColumns(): bool
    {
        foreach ($this->getVisibleColumns() as $column) {
            if ($column->hasInlineFilter()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Apply every declared column's inline filter.
     *
     * Deliberately iterates `columns()` and not `getVisibleColumns()`: column
     * visibility is presentation, and it must not change the result set. Hiding
     * the "status" column used to drop its `status = published` predicate, so the
     * table silently grew from 7 rows to 15, with the filter still shown as
     * active in the toolbar, and (under caching) sharing a key with the narrower
     * result it no longer produces.
     *
     * @param Builder<Model> $query
     */
    protected function applyColumnFilters(Builder $query): void
    {
        foreach ($this->columns() as $column) {
            if (! $column->hasInlineFilter()) {
                continue;
            }

            $filterColumn = $this->inlineFilterKey($column);

            if ($filterColumn === '') {
                continue;
            }

            $value = $this->columnFilters[$filterColumn] ?? null;
            $type = (string) $column->getInlineFilterType();

            if (! $this->inlineFilterValueMatchesType($type, $value)) {
                continue;
            }

            if (! $column->inlineFilterHasValue($value)) {
                continue;
            }

            $this->applyInlineFilter($query, $type, $filterColumn, $value);
        }
    }

    /**
     * @param Builder<Model> $query
     */
    protected function applyInlineFilter(Builder $query, string $type, string $filterColumn, mixed $value): void
    {
        if ($type === 'text') {
            // Goes through the shared LIKE helper: relation-aware, and it escapes
            // the term's own % / _ so a search for "50%" is not a match-everything.
            $this->applyRelationLike($query, $filterColumn, (string) $value);

            return;
        }

        if ($type === 'multiselect') {
            $values = $this->inlineFilterInValues($value);

            if ($values === []) {
                return;
            }

            $this->applyRelationConstraint(
                $query,
                $filterColumn,
                static function (Builder $target, string $field, string $boolean) use ($values): void {
                    $target->whereIn($field, $values, $boolean);
                },
            );

            return;
        }

        $comparison = $type === 'checkbox' ? true : $value;

        $this->applyRelationConstraint(
            $query,
            $filterColumn,
            static function (Builder $target, string $field, string $boolean) use ($comparison): void {
                $target->where($field, '=', $comparison, $boolean);
            },
        );
    }

    /**
     * The state key an inline filter reads its value from.
     *
     * Falls back to the column name so a column that declared an inline filter
     * can never resolve to `''` and hand a null identifier to the builder.
     */
    protected function inlineFilterKey(Column $column): string
    {
        return $column->getInlineFilterColumn() ?? $column->getName();
    }

    /**
     * Whether a client-supplied value has the shape this filter type binds.
     *
     * `$columnFilters` is wire:model-bound, so the value is whatever the browser
     * sent. An array in a scalar slot used to reach `"%Array%"` (an "Array to
     * string conversion" warning, which Laravel rethrows as an ErrorException →
     * HTTP 500), and a scalar in the multiselect slot reached `whereIn` with a
     * string. Both are dropped instead.
     */
    protected function inlineFilterValueMatchesType(string $type, mixed $value): bool
    {
        if ($type === 'multiselect') {
            return is_array($value);
        }

        return is_scalar($value) || $value === null;
    }

    /**
     * Normalise a multiselect value into a bounded list of scalars.
     *
     * @return array<int, scalar>
     */
    protected function inlineFilterInValues(mixed $value): array
    {
        $max = (int) config('datatable.filter_max_values', 500);
        $max = $max > 0 ? $max : 500;

        $values = [];

        foreach ((array) $value as $item) {
            if (! is_scalar($item) || $item === '') {
                continue;
            }

            $values[] = $item;

            if (count($values) >= $max) {
                break;
            }
        }

        return array_values(array_unique($values, SORT_REGULAR));
    }
}
