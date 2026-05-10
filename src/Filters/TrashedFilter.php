<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Exceptions\DataTableException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TrashedFilter extends Filter
{
    /** Submitted value meaning "trashed rows alongside the live ones". */
    public const WITH = 'with';

    /** Submitted value meaning "trashed rows only". */
    public const ONLY = 'only';

    protected string $withLabel = '';

    protected string $onlyLabel = '';

    public function withLabel(string $label): static
    {
        $this->withLabel = $label;

        return $this;
    }

    public function onlyLabel(string $label): static
    {
        $this->onlyLabel = $label;

        return $this;
    }

    public function getWithLabel(): string
    {
        return $this->withLabel !== ''
            ? $this->withLabel
            : $this->translate('filters.with_trashed', 'With trashed');
    }

    public function getOnlyLabel(): string
    {
        return $this->onlyLabel !== ''
            ? $this->onlyLabel
            : $this->translate('filters.only_trashed', 'Only trashed');
    }

    /**
     * The two states this filter offers, keyed by the value they submit.
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        return [
            self::WITH => $this->getWithLabel(),
            self::ONLY => $this->getOnlyLabel(),
        ];
    }

    public function getView(): string
    {
        return 'datatable::filters.trashed';
    }

    /**
     * Spell out what the framework's own soft-delete macros do.
     *
     * `withTrashed()` is `withoutGlobalScope(SoftDeletingScope::class)`, and
     * `onlyTrashed()` is that plus `whereNotNull()` on the qualified deleted-at
     * column: see SoftDeletingScope::addWithTrashed()/addOnlyTrashed(), and
     * HasGlobalScopes::addGlobalScope(), which keys the scope registered by
     * bootSoftDeletes() under its own class name. The macros themselves are
     * attached to the builder at runtime by a trait, so they belong to no type;
     * calling them here would be an unchecked dynamic call on Builder<Model>.
     *
     * The column is still resolved through getQualifiedDeletedAtColumn(), so a
     * model with a custom `DELETED_AT` works, and so does a query carrying joins
     *: neither of which a hardcoded `deleted_at` predicate could handle.
     *
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        if ($value !== self::WITH && $value !== self::ONLY) {
            return $query;
        }

        $model = $query->getModel();

        // Two halves of one fact: the trait is what registers the global scope,
        // and its column accessors live on the trait rather than on Model, so
        // neither the scope nor the accessor can be assumed from the other.
        if (! in_array(SoftDeletes::class, class_uses_recursive($model::class), true)
            || ! method_exists($model, 'getQualifiedDeletedAtColumn')) {
            throw new DataTableException(sprintf(
                'TrashedFilter [%s]: model [%s] does not use the SoftDeletes trait, so there are no trashed records to show. Remove the filter or add the trait.',
                $this->name,
                $model::class,
            ));
        }

        $query->withoutGlobalScope(SoftDeletingScope::class);

        if ($value === self::ONLY) {
            $query->whereNotNull($model->getQualifiedDeletedAtColumn());
        }

        return $query;
    }

    /**
     * Only the two sentinels count: `['only']` from a crafted payload is not a
     * value, and must not reach a string cast.
     */
    protected function valueIsPresent(mixed $value): bool
    {
        return $value === self::WITH || $value === self::ONLY;
    }
}
