<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TextFilter extends Filter
{
    protected bool $caseInsensitive = true;

    public function caseInsensitive(bool $value = true): static
    {
        $this->caseInsensitive = $value;

        return $this;
    }

    public function isCaseInsensitive(): bool
    {
        return $this->caseInsensitive;
    }

    public function getView(): string
    {
        return 'datatable::filters.text';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        $term = $this->searchTerm($value);

        if ($term === null) {
            return $query;
        }

        return $query->whereLike(
            $this->getColumn(),
            '%' . $this->escapeLike($term) . '%',
            ! $this->caseInsensitive,
        );
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->searchTerm($value) !== null;
    }

    /**
     * The term to search for, or null when the value is empty or not a string at
     * all (an array must drop the clause, never be stringified into `%Array%`).
     */
    private function searchTerm(mixed $value): ?string
    {
        $scalar = $this->normalizeScalar($value);

        if ($scalar === null) {
            return null;
        }

        $term = is_bool($scalar) ? ($scalar ? '1' : '0') : (string) $scalar;

        return $term === '' ? null : $term;
    }
}
