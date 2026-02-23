<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Filters\Concerns\InteractsWithOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SelectFilter extends Filter
{
    use InteractsWithOptions;

    public function getView(): string
    {
        return 'datatable::filters.select';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        $scalar = $this->normalizeScalar($value);

        if ($scalar === null || $scalar === '') {
            return $query;
        }

        if (! $this->isAllowedOption($scalar)) {
            return $this->matchNothing($query);
        }

        return $query->where($this->getColumn(), '=', $scalar);
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->hasScalarValue($value);
    }
}
