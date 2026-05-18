<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Filters\Concerns\ResolvesRelatedOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RelationshipFilter extends Filter
{
    use ResolvesRelatedOptions;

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

        return $query->where($this->resolveFilterColumn($query), '=', $scalar);
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->hasScalarValue($value);
    }

    /**
     * The local column holding the related key.
     *
     * Derived from the relationship itself rather than by gluing `_id` onto its
     * name, which produced `_id` when no relationship was set and
     * `primaryAuthor_id` for a camelCase relation: both a QueryException at
     * query time instead of a clear misconfiguration error.
     *
     * @param Builder<Model> $query
     */
    private function resolveFilterColumn(Builder $query): string
    {
        if ($this->column !== null) {
            return $this->column;
        }

        $relationship = $this->relationshipName();
        $foreignKey = $this->resolveBelongsToForeignKey($query, $relationship);

        if ($foreignKey !== null) {
            return $foreignKey;
        }

        throw new DataTableException(sprintf(
            'RelationshipFilter [%s]: cannot resolve a foreign key from relationship [%s] on [%s]. Call ->column(\'author_id\') or ->relationship(\'author\').',
            $this->name,
            $relationship,
            $query->getModel()::class,
        ));
    }
}
