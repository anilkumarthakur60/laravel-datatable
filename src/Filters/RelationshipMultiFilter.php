<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Filters\Concerns\ResolvesRelatedOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RelationshipMultiFilter extends Filter
{
    use ResolvesRelatedOptions;

    /** Use whereIn on a FK column instead of whereHas. */
    protected ?string $foreignKey = null;

    /**
     * Whether the related model's own scopes (notably soft deletes) take part in
     * the match. True keeps the `whereHas` sub-query, which applies them; false
     * lets a `belongsTo` be matched on its foreign key instead: faster, but it
     * also matches rows whose related record is soft-deleted.
     */
    protected bool $respectRelatedScopes = true;

    public function foreignKey(string $column): static
    {
        $this->foreignKey = $column;

        return $this;
    }

    public function respectRelatedScopes(bool $value = true): static
    {
        $this->respectRelatedScopes = $value;

        return $this;
    }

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

        $foreignKey = $this->resolveForeignKey($query);

        if ($foreignKey !== null) {
            return $query->whereIn($query->getModel()->qualifyColumn($foreignKey), $allowed);
        }

        return $query->whereHas(
            $this->relationshipName(),
            // Qualified: an unqualified column is ambiguous the moment the outer
            // query carries a join, or the relation is nested.
            fn (Builder $related): Builder => $related->whereIn(
                $related->getModel()->qualifyColumn($this->valueColumn),
                $allowed,
            ),
        );
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->normalizeList($value) !== [];
    }

    /**
     * The FK column to match on, or null to go through the relationship.
     *
     * @param Builder<Model> $query
     */
    private function resolveForeignKey(Builder $query): ?string
    {
        if ($this->foreignKey !== null) {
            return $this->foreignKey;
        }

        if ($this->respectRelatedScopes) {
            return null;
        }

        return $this->resolveBelongsToForeignKey($query, $this->relationshipName());
    }
}
