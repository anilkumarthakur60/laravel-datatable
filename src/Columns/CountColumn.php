<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

use Closure;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * Renders a relation count as a badge.
 *
 * Two defects made this column quietly wrong. `thresholds()` sorted the map
 * with `arsort()`, i.e. by colour *name*, so `[10 => 'success', 5 => 'warning']`
 * answered "warning" for a count of 10. And nothing in the package ever called
 * `withCount()`, so unless the developer remembered it in their own `query()`
 * every row displayed a plausible-looking `0`, with no warning, and with an
 * `Unknown column` 500 the moment the column was also `->sortable()`. The
 * column now declares its own aggregate through
 * {@see Column::applyToQuery()}.
 */
class CountColumn extends Column
{
    use Concerns\HasPill;
    use Concerns\ResolvesColor;

    protected bool $showZero = true;

    protected string $emptyValue = '0';

    /** @var list<array{threshold: int, color: string}> Sorted descending by threshold. */
    protected array $thresholds = [];

    /** @var (Closure(mixed): ?string)|null */
    protected ?Closure $hrefUsing = null;

    /** Relation whose children are counted; defaults to the name minus "_count". */
    protected ?string $relation = null;

    /** @var (Closure(Builder<Model>): mixed)|null */
    protected ?Closure $modifyCountUsing = null;

    protected function setUp(): void
    {
        $this->defaultColor = 'secondary';
    }

    /**
     * Colour thresholds: the colour changes when count >= threshold.
     *
     * e.g. `->thresholds([10 => 'success', 5 => 'warning', 1 => 'info'])`.
     *
     * @param array<int, string> $thresholds [minCount => color]
     *
     * @return $this
     */
    public function thresholds(array $thresholds): static
    {
        krsort($thresholds, SORT_NUMERIC);

        $this->thresholds = [];

        foreach ($thresholds as $min => $color) {
            $this->thresholds[] = ['threshold' => (int) $min, 'color' => $color];
        }

        return $this;
    }

    /** @return $this */
    public function showZero(bool $value = true): static
    {
        $this->showZero = $value;

        return $this;
    }

    /**
     * Link the badge to a URL derived from the row.
     *
     * The result is scheme-checked, so a stored `javascript:` target cannot
     * reach the rendered href.
     *
     * @param Closure(mixed $row): ?string $callback
     *
     * @return $this
     */
    public function hrefUsing(Closure $callback): static
    {
        $this->hrefUsing = $callback;

        return $this;
    }

    /**
     * The relation to count, when it is not derivable from the column name.
     *
     * @return $this
     */
    public function relation(string $relation): static
    {
        $this->relation = $relation;

        return $this;
    }

    /**
     * Constrain the counted relation.
     *
     * @param Closure(Builder<Model>): mixed $callback
     *
     * @return $this
     */
    public function counts(Closure $callback): static
    {
        $this->modifyCountUsing = $callback;

        return $this;
    }

    /** The relation name passed to withCount(). */
    public function getRelation(): string
    {
        return $this->relation ?? (string) Str::of($this->name)->beforeLast('_count');
    }

    public function isShowZero(): bool
    {
        return $this->showZero;
    }

    /** Whether a zero count is rendered as a badge rather than the placeholder. */
    public function showsZero(): bool
    {
        return $this->showZero;
    }

    /** The count as an int; a missing or non-numeric attribute reads as 0. */
    public function resolveCount(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * The palette token for a count.
     *
     * @param mixed $count the resolved count
     */
    public function resolveColor(mixed $count): string
    {
        if ($this->colorUsing !== null) {
            return $this->normalizeColorToken(($this->colorUsing)($count), $this->defaultColor);
        }

        $numeric = $this->resolveCount($count);

        foreach ($this->thresholds as $item) {
            if ($numeric >= $item['threshold']) {
                return $this->normalizeColorToken($item['color'], $this->defaultColor);
            }
        }

        return $this->normalizeColorToken($this->defaultColor, 'secondary');
    }

    /** The badge's link target for this row, or null when it is not a link. */
    public function resolveHref(mixed $row): ?string
    {
        if ($this->hrefUsing === null) {
            return null;
        }

        return $this->safeUrl(($this->hrefUsing)($row));
    }

    /**
     * Add the relation count this column displays to the query.
     *
     * Skipped when the model has no such relation (the name may be a real DB
     * column) and when the aggregate alias is already selected, so an explicit
     * `withCount()` in the developer's own `query()` is never duplicated.
     *
     * @param Builder<Model> $query
     */
    public function applyToQuery(Builder $query): void
    {
        parent::applyToQuery($query);

        $relation = $this->getRelation();

        if ($relation === '' || $relation === $this->name) {
            return;
        }

        $model = $query->getModel();

        if (! $model->isRelation($relation)) {
            return;
        }

        if ($this->isAliasSelected($query)) {
            return;
        }

        $expression = $relation . ' as ' . $this->name;

        $query->withCount(
            $this->modifyCountUsing !== null
                ? [$expression => $this->modifyCountUsing]
                : $expression,
        );
    }

    public function getView(): string
    {
        return 'datatable::columns.count';
    }

    /**
     * Whether this column's aggregate alias is already in the select list.
     *
     * @param Builder<Model> $query
     */
    private function isAliasSelected(Builder $query): bool
    {
        $grammar = $query->getQuery()->getGrammar();

        foreach ($query->getQuery()->columns ?? [] as $column) {
            try {
                $sql = $column instanceof Expression
                    ? (string) $column->getValue($grammar)
                    : $this->toValueString($column);
            } catch (Throwable) {
                continue;
            }

            if (str_contains($sql, $this->name)) {
                return true;
            }
        }

        return false;
    }
}
