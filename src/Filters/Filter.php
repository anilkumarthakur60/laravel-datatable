<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Stringable;

abstract class Filter
{
    protected string $name;

    protected string $label = '';

    protected mixed $default = null;

    protected bool $hasDefault = false;

    /** @var (Closure(Builder<Model>, mixed): (Builder<Model>|null))|null */
    protected ?Closure $queryUsing = null;

    protected ?string $placeholder = null;

    /** Column this filter constrains; defaults to the filter name. */
    protected ?string $column = null;

    /** Hard cap on the number of values an array-shaped filter will bind. */
    protected ?int $maxValues = null;

    /** @var (Closure(): bool)|bool */
    protected Closure|bool $visible = true;

    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = Str::of($name)->replace('_', ' ')->title()->toString();
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;
        $this->hasDefault = true;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * Constrain a column whose name differs from the filter (URL) key.
     */
    public function column(string $column): static
    {
        $this->column = $column;

        return $this;
    }

    /**
     * Cap how many values an array-shaped filter binds (null = the configured default).
     */
    public function maxValues(?int $maxValues): static
    {
        $this->maxValues = $maxValues;

        return $this;
    }

    /**
     * Only offer and apply this filter when the condition holds.
     *
     * @param (Closure(): bool)|bool $condition
     */
    public function visible(Closure|bool $condition = true): static
    {
        $this->visible = $condition;

        return $this;
    }

    /**
     * Inverse of visible().
     *
     * @param (Closure(): bool)|bool $condition
     */
    public function hidden(Closure|bool $condition = true): static
    {
        $this->visible = is_bool($condition)
            ? ! $condition
            : static fn (): bool => ! $condition();

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible instanceof Closure
            ? (bool) ($this->visible)()
            : $this->visible;
    }

    /**
     * Override the default query constraint with a custom closure.
     *
     * The closure may either mutate the builder and return nothing, or return a
     * builder (which then replaces the current one). Both styles are supported.
     *
     * @param Closure(Builder<Model>, mixed): (Builder<Model>|null) $callback
     */
    public function queryUsing(Closure $callback): static
    {
        $this->queryUsing = $callback;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    /** Whether a default value was explicitly declared. */
    public function hasDefault(): bool
    {
        return $this->hasDefault;
    }

    public function getColumn(): string
    {
        return $this->column ?? $this->name;
    }

    public function getPlaceholder(): string
    {
        return $this->placeholder ?? $this->translate('filters.all', 'All');
    }

    /**
     * Substitute the declared default when the client supplied nothing at all.
     *
     * A key that is present but empty (`''` from clearing a select) means the
     * user switched the filter off deliberately, and is never re-seeded.
     */
    public function resolveValue(mixed $value): mixed
    {
        return $value === null && $this->hasDefault ? $this->default : $value;
    }

    /**
     * Whether this filter will actually constrain the query for the given raw
     * (client-supplied) value: the single source of truth for both the query
     * and the "active filters" badge.
     */
    public function hasValue(mixed $value): bool
    {
        return $this->valueIsPresent($this->resolveValue($value));
    }

    /**
     * Apply this filter's constraint to the query.
     *
     * Always returns a builder: a `queryUsing()` closure that mutates the builder
     * and returns nothing is as valid as one that returns a (possibly different)
     * builder.
     *
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    public function apply(Builder $query, mixed $value): Builder
    {
        if (! $this->isVisible()) {
            return $query;
        }

        $value = $this->resolveValue($value);

        if ($this->queryUsing !== null) {
            $result = ($this->queryUsing)($query, $value);

            return $result instanceof Builder ? $result : $query;
        }

        return $this->applyDefault($query, $value);
    }

    /** The datatable::filters.{type} view this filter renders with. */
    abstract public function getView(): string;

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    abstract protected function applyDefault(Builder $query, mixed $value): Builder;

    /**
     * Per-type "is this a usable value" test.
     *
     * Override this rather than hasValue() so that declared defaults and the
     * badge count keep agreeing with what apply() does.
     */
    protected function valueIsPresent(mixed $value): bool
    {
        return $value !== null && $value !== '' && $value !== [];
    }

    /**
     * Whether the value is usable as a single bindable scalar: the value test
     * for every filter that binds exactly one value.
     */
    protected function hasScalarValue(mixed $value): bool
    {
        $scalar = $this->normalizeScalar($value);

        return $scalar !== null && $scalar !== '';
    }

    /**
     * Constrain the query so that it matches nothing.
     *
     * Used to fail closed when a submitted value is not one this filter offers:
     * dropping the clause instead would widen the result set, which is the wrong
     * direction when the option list encodes visibility. Emits `0 = 1` through
     * the grammar rather than raw SQL.
     *
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function matchNothing(Builder $query): Builder
    {
        return $query->whereIn($query->getModel()->getQualifiedKeyName(), []);
    }

    /**
     * Escape the LIKE metacharacters in a user-supplied search term so that a
     * term of `%` matches a literal percent sign instead of every row.
     */
    protected function escapeLike(string $term): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term);
    }

    /**
     * Coerce a client-supplied value to a bindable scalar, or null when unusable.
     */
    protected function normalizeScalar(mixed $value): string|int|float|bool|null
    {
        if ($value instanceof Stringable) {
            return (string) $value;
        }

        return is_scalar($value) ? $value : null;
    }

    /**
     * Coerce a client-supplied value to a flat, de-duplicated, capped list of
     * bindable scalars. A lone scalar is wrapped; nested arrays and objects are
     * dropped rather than mangled.
     *
     * @return list<string|int|float|bool>
     */
    protected function normalizeList(mixed $value): array
    {
        if (! is_array($value)) {
            $scalar = $this->normalizeScalar($value);

            return $scalar === null || $scalar === '' ? [] : [$scalar];
        }

        $out = [];

        foreach ($value as $item) {
            $scalar = $this->normalizeScalar($item);

            if ($scalar !== null && $scalar !== '') {
                $out[] = $scalar;
            }
        }

        /** @var list<string|int|float|bool> $unique */
        $unique = array_values(array_unique($out, SORT_REGULAR));

        $max = $this->resolveMaxValues();

        return $max === null ? $unique : array_slice($unique, 0, $max);
    }

    protected function resolveMaxValues(): ?int
    {
        if ($this->maxValues !== null) {
            return max(1, $this->maxValues);
        }

        $configured = config('datatable.filter_max_values', 500);

        return is_numeric($configured) ? max(1, (int) $configured) : null;
    }

    /**
     * Resolve a package translation, falling back to the shipped English string
     * while the key is absent from the published language files.
     */
    protected function translate(string $key, string $fallback): string
    {
        $id = 'datatable::datatable.' . $key;

        if (! app()->bound('translator')) {
            return $fallback;
        }

        $line = __($id);

        return is_string($line) && $line !== $id ? $line : $fallback;
    }
}
