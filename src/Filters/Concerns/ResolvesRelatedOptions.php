<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters\Concerns;

use Anil\DataTable\Exceptions\DataTableException;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stringable;

/**
 * Shared plumbing for the filters whose options come from a related model.
 *
 * Three things matter here: the option query runs at most once per instance (the
 * views ask for the list twice per render), it is bounded so a million-row
 * relation cannot be hydrated into a PHP array on every Livewire request, and a
 * submitted value is validated through the *same* (optionally scoped) query that
 * produced the options, so a tenant-scoped option list is also a tenant-scoped
 * allow-list.
 */
trait ResolvesRelatedOptions
{
    /** Fallback cap when neither the filter nor the config sets one. */
    public const DEFAULT_OPTIONS_LIMIT = 1000;

    protected string $relationship = '';

    protected string $labelColumn = 'name';

    protected string $valueColumn = 'id';

    /** @var class-string<Model>|null */
    protected ?string $modelClass = null;

    protected bool $restrictToOptions = true;

    /**
     * Hard cap on the number of options fetched; null falls back to the
     * `datatable.filter_options_limit` config value.
     */
    protected ?int $optionsLimit = null;

    /** @var (Closure(Builder<Model>): Builder<Model>)|null */
    protected ?Closure $optionsQueryUsing = null;

    /** @var array<string|int, string>|null */
    private ?array $resolvedOptions = null;

    public function relationship(string $relationship): static
    {
        $this->relationship = $relationship;

        return $this;
    }

    public function labelColumn(string $column): static
    {
        $this->labelColumn = $column;

        return $this;
    }

    public function valueColumn(string $column): static
    {
        $this->valueColumn = $column;

        return $this;
    }

    /**
     * @param class-string<Model> $class
     */
    public function modelClass(string $class): static
    {
        $this->modelClass = $class;
        $this->resolvedOptions = null;

        return $this;
    }

    /**
     * Cap how many options are fetched. Pass null to fall back to the
     * `datatable.filter_options_limit` config value, or 0 for no cap at all.
     */
    public function optionsLimit(?int $limit): static
    {
        $this->optionsLimit = $limit;
        $this->resolvedOptions = null;

        return $this;
    }

    /**
     * Scope the option query, and, with option validation on, the allow-list it
     * implies.
     *
     * @param Closure(Builder<Model>): Builder<Model> $callback
     */
    public function optionsQueryUsing(Closure $callback): static
    {
        $this->optionsQueryUsing = $callback;
        $this->resolvedOptions = null;

        return $this;
    }

    /**
     * Accept values outside the option query's result set.
     */
    public function allowArbitraryValues(bool $value = true): static
    {
        $this->restrictToOptions = ! $value;

        return $this;
    }

    /** Whether submitted values are checked against the option query. */
    public function restrictsToOptions(): bool
    {
        return $this->restrictToOptions;
    }

    /**
     * The related records offered by this filter, resolved once per instance.
     *
     * @return array<string|int, string>
     */
    public function getOptions(): array
    {
        if ($this->resolvedOptions !== null) {
            return $this->resolvedOptions;
        }

        $query = $this->optionsQuery();
        $limit = $this->resolveOptionsLimit();

        if ($limit !== null) {
            $query->limit($limit);
        }

        /** @var array<string|int, string> $options */
        $options = $query->pluck($this->labelColumn, $this->valueColumn)->toArray();

        return $this->resolvedOptions = $options;
    }

    /**
     * The query the options (and the allow-list) are drawn from.
     *
     * @return Builder<Model>
     */
    protected function optionsQuery(): Builder
    {
        if ($this->modelClass === null) {
            throw new DataTableException(sprintf(
                '%s [%s]: modelClass must be set. Call ->modelClass(MyModel::class).',
                class_basename(static::class),
                $this->name,
            ));
        }

        $modelClass = $this->modelClass;

        $query = $modelClass::query()->orderBy($this->labelColumn);

        if ($this->optionsQueryUsing !== null) {
            $query = ($this->optionsQueryUsing)($query);
        }

        return $query;
    }

    protected function resolveOptionsLimit(): ?int
    {
        $limit = $this->optionsLimit ?? config('datatable.filter_options_limit', self::DEFAULT_OPTIONS_LIMIT);

        if (! is_numeric($limit)) {
            return null;
        }

        $limit = (int) $limit;

        // A dropdown never sensibly holds this many entries, and hydrating a
        // whole related table into a PHP array on every Livewire request (i.e.
        // on every keystroke elsewhere in the component) is the actual cost.
        // Validation does not depend on this list, so capping it cannot make a
        // legitimate value unfilterable.
        return $limit > 0 ? $limit : null;
    }

    /**
     * Whether the related record a submitted value points at is one this filter
     * offers. Validation is skipped when there is nothing to validate against.
     */
    protected function isAllowedOption(mixed $value): bool
    {
        if (! $this->restrictToOptions || $this->modelClass === null) {
            return true;
        }

        if (! is_scalar($value) && ! $value instanceof Stringable) {
            return false;
        }

        return $this->allowedOptions([is_scalar($value) ? $value : (string) $value]) !== [];
    }

    /**
     * Keep only the submitted values that exist in the option query.
     *
     * Resolved with one `whereIn` rather than the (possibly capped) option list,
     * so a searchable dropdown beyond `optionsLimit()` still filters correctly.
     *
     * @param list<string|int|float|bool> $values
     *
     * @return list<string|int|float|bool>
     */
    protected function allowedOptions(array $values): array
    {
        if (! $this->restrictToOptions || $this->modelClass === null || $values === []) {
            return $values;
        }

        $existing = $this->optionsQuery()
            ->whereIn($this->valueColumn, $values)
            ->pluck($this->valueColumn)
            ->map(static fn (mixed $key): string => (string) $key)
            ->all();

        return array_values(array_filter(
            $values,
            static fn (mixed $value): bool => in_array((string) $value, $existing, true),
        ));
    }

    /** The relationship name this filter traverses. */
    protected function relationshipName(): string
    {
        return $this->relationship !== '' ? $this->relationship : $this->name;
    }

    /**
     * The foreign key of a `belongsTo` relationship, or null when the relation is
     * nested, missing, or of another type.
     *
     * @param Builder<Model> $query
     */
    protected function resolveBelongsToForeignKey(Builder $query, string $relationship): ?string
    {
        $model = $query->getModel();

        if (str_contains($relationship, '.') || ! $model->isRelation($relationship)) {
            return null;
        }

        $relation = $model->{$relationship}();

        return $relation instanceof BelongsTo ? $relation->getForeignKeyName() : null;
    }
}
