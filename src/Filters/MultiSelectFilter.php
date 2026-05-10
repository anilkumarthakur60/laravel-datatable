<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Filters\Concerns\InteractsWithOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MultiSelectFilter extends Filter
{
    use InteractsWithOptions;

    public function getView(): string
    {
        return 'datatable::filters.multi-select';
    }

    /** Hint shown under the multi-select control. */
    public function getHint(): string
    {
        return $this->translate('filters.multi_select_hint', 'Hold Ctrl/Cmd to select multiple.');
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        $values = $this->normalizeList($value);

        if ($values === []) {
            return $query;
        }

        $allowed = $this->allowedOptions($values);

        if ($allowed === []) {
            return $this->matchNothing($query);
        }

        return $query->whereIn($this->getColumn(), $allowed);
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->normalizeList($value) !== [];
    }
}
