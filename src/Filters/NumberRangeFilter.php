<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NumberRangeFilter extends Filter
{
    protected string $minKey = 'min';

    protected string $maxKey = 'max';

    public function minKey(string $key): static
    {
        $this->minKey = $key;

        return $this;
    }

    public function maxKey(string $key): static
    {
        $this->maxKey = $key;

        return $this;
    }

    public function getMinKey(): string
    {
        return $this->minKey;
    }

    public function getMaxKey(): string
    {
        return $this->maxKey;
    }

    public function getView(): string
    {
        return 'datatable::filters.number-range';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        if (! is_array($value)) {
            return $query;
        }

        $min = $this->toNumber($value[$this->minKey] ?? null);
        $max = $this->toNumber($value[$this->maxKey] ?? null);

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $column = $this->getColumn();

        if ($min !== null) {
            $query->where($column, '>=', $min);
        }

        if ($max !== null) {
            $query->where($column, '<=', $max);
        }

        return $query;
    }

    /**
     * A bound that is not a number is not a bound, and must not inflate the
     * active-filter badge either.
     */
    protected function valueIsPresent(mixed $value): bool
    {
        if (! is_array($value)) {
            return false;
        }

        return $this->toNumber($value[$this->minKey] ?? null) !== null
            || $this->toNumber($value[$this->maxKey] ?? null) !== null;
    }

    /**
     * Cast a client-supplied bound to a real number, or null when unusable.
     *
     * Binding a real int/float rather than the submitted string matters on
     * stricter engines: Postgres rejects `'1e3'` for an integer column.
     */
    private function toNumber(mixed $raw): int|float|null
    {
        if (is_int($raw) || is_float($raw)) {
            return $raw;
        }

        if (! is_string($raw)) {
            return null;
        }

        $trimmed = trim($raw);

        if ($trimmed === '') {
            return null;
        }

        // A single comma is a decimal separator in most locales; <input
        // type="number"> always submits a dot, but a hand-typed URL may not.
        if (substr_count($trimmed, ',') === 1 && ! str_contains($trimmed, '.')) {
            $trimmed = str_replace(',', '.', $trimmed);
        }

        return is_numeric($trimmed) ? $trimmed + 0 : null;
    }
}
