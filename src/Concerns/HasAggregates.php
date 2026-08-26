<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Footer aggregates (SUM / AVG / MIN / MAX / COUNT) over the filtered result set.
 *
 * Everything here is computed in a single query, over the same query the rows
 * come from, so the footer can never contradict the table above it.
 */
trait HasAggregates
{
    use ResolvesRelationColumns;

    /** Aggregate functions that may be emitted. Anything else is ignored. */
    private const AGGREGATE_FUNCTIONS = ['count', 'sum', 'avg', 'min', 'max'];

    /**
     * Whether to show the aggregate footer row.
     *
     * Locked: this is the table's own presentation decision, and it also gates
     * the aggregate query: a client that could flip it on would be turning on
     * work the developer switched off.
     */
    #[Locked]
    public bool $showAggregates = true;

    /** @return array<int, Column> */
    abstract public function columns(): array;

    /** @return array<int, Column> */
    abstract public function getVisibleColumns(): array;

    /** @return Builder<Model> */
    abstract public function buildQuery(): Builder;

    /**
     * Computed aggregate per column name.
     *
     * A column whose aggregate cannot be expressed (an unresolvable relation, an
     * unknown function) yields null, which `formatAggregateValue()` renders as a
     * placeholder. It must never take the page down: this runs inside render().
     *
     * @return array<string, mixed> column name => computed aggregate value
     */
    #[Computed]
    public function aggregates(): array
    {
        if (! $this->showAggregates) {
            return [];
        }

        $targets = $this->aggregateTargets();

        if ($targets === []) {
            return [];
        }

        try {
            return $this->computeAggregates($targets);
        } catch (Throwable) {
            // A footer total is never worth a 500. Fail to placeholders instead.
            return array_fill_keys(array_keys($targets), null);
        }
    }

    public function hasAnyAggregate(): bool
    {
        foreach ($this->getVisibleColumns() as $column) {
            if ($column->hasAggregate()) {
                return true;
            }
        }

        return false;
    }

    public function formatAggregateValue(string $columnName, mixed $value): string
    {
        foreach ($this->getVisibleColumns() as $col) {
            if ($col->getName() === $columnName) {
                $fmt = $col->getAggregateFormat();

                if ($fmt !== '' && ($value !== null)) {
                    // A developer-supplied format with two specifiers would throw
                    // ArgumentCountError; a bad total must not break the page.
                    try {
                        return sprintf($fmt, $value);
                    } catch (Throwable) {
                        break;
                    }
                }

                break;
            }
        }

        if (is_float($value)) {
            return number_format($value, 2);
        }

        return (string) ($value ?? '-');
    }

    /**
     * The aggregate each visible column asked for, keyed by column name.
     *
     * @return array<string, array{function: string, column: string}>
     */
    protected function aggregateTargets(): array
    {
        $targets = [];

        foreach ($this->getVisibleColumns() as $column) {
            if (! $column->hasAggregate()) {
                continue;
            }

            $function = strtolower((string) $column->getAggregateFunction());

            if (! in_array($function, self::AGGREGATE_FUNCTIONS, true)) {
                continue;
            }

            $targets[$column->getName()] = [
                'function' => $function,
                'column'   => $column->getAggregateColumn() ?? $column->getName(),
            ];
        }

        return $targets;
    }

    /**
     * Run every aggregate in one query.
     *
     * The previous implementation called `$this->buildQuery()->sum($col)` inside
     * the column loop: one full filtered aggregate query per aggregate column, on
     * top of the paginator's two, each re-running every whereHas/exists in the
     * pipeline. It also handed a dotted "author.name" straight to SUM(), which is
     * a QueryException during render, and silently returned only the first group
     * when `query()` used groupBy.
     *
     * @param array<string, array{function: string, column: string}> $targets
     *
     * @return array<string, mixed>
     */
    protected function computeAggregates(array $targets): array
    {
        $results = array_fill_keys(array_keys($targets), null);

        $source = $this->buildQuery();
        $query = $source->toBase()->clone();

        // ORDER BY is meaningless for an aggregate and expensive when it is a
        // correlated subquery, which is exactly what relation sorting produces.
        $query->orders = null;
        $query->bindings['order'] = [];

        /** @var array<string, array{function: string, alias: string, sum: string, count: string}> $plan */
        $plan = [];
        $selects = [];
        $index = 0;

        foreach ($targets as $name => $target) {
            $expression = $this->aggregateSourceExpression($source, $target['column'], $target['function']);

            if ($expression === null) {
                continue;
            }

            $alias = 'dt_agg_' . $index++;

            $plan[$name] = [
                'function' => $target['function'],
                'alias'    => $alias,
                'sum'      => $alias . '_s',
                'count'    => $alias . '_c',
            ];

            $selects[] = [$target['function'], $expression, $plan[$name]];
        }

        if ($selects === []) {
            return $results;
        }

        $grouped = $this->queryIsGrouped($query);

        $query->select([]);

        foreach ($selects as [$function, $expression, $aliases]) {
            foreach ($this->aggregateSelects($query, $function, $expression, $aliases, $grouped) as $sql => $bindings) {
                $query->selectRaw($sql, $bindings);
            }
        }

        $row = $grouped
            ? $this->firstRowOverDerivedTable($query, $plan)
            : (array) $query->first();

        foreach ($plan as $name => $aliases) {
            $results[$name] = $this->resolveAggregateValue($row, $aliases);
        }

        return $results;
    }

    /**
     * The SQL fragment an aggregate function is applied to.
     *
     * Local columns go through the grammar's identifier wrapper. A relation
     * column becomes the same correlated subquery relation *sorting* uses, so
     * `sum('orders.total')` means "sum, across the filtered rows, of each row's
     * related value", and a relation that cannot be resolved yields null rather
     * than `sum("author"."name")`, which is a QueryException.
     *
     * @param Builder<Model> $source
     *
     * @return array{0: string, 1: array<int, mixed>}|null [sql, bindings]
     */
    protected function aggregateSourceExpression(Builder $source, string $column, string $function): ?array
    {
        if ($function === 'count') {
            return ['*', []];
        }

        if (! $this->isSafeColumnIdentifier($column)) {
            return null;
        }

        if (! $this->isRelationColumn($column)) {
            return [$source->getQuery()->getGrammar()->wrap($column), []];
        }

        $subQuery = $this->relationValueSubQuery($source, $column);

        if ($subQuery === null) {
            return null;
        }

        return ['(' . $subQuery->toSql() . ')', $subQuery->getBindings()];
    }

    /**
     * The raw select fragments one aggregate needs.
     *
     * AVG is split into a SUM and a COUNT so a grouped query can be combined
     * exactly (an average of per-group averages is not the overall average).
     *
     * @param array{0: string, 1: array<int, mixed>} $expression
     * @param array{function: string, alias: string, sum: string, count: string} $aliases
     *
     * @return array<string, array<int, mixed>> sql => bindings
     */
    protected function aggregateSelects(
        QueryBuilder $query,
        string $function,
        array $expression,
        array $aliases,
        bool $grouped,
    ): array {
        $grammar = $query->getGrammar();
        [$sql, $bindings] = $expression;

        if ($function === 'avg' && $grouped) {
            return [
                'sum(' . $sql . ') as ' . $grammar->wrap($aliases['sum'])     => $bindings,
                'count(' . $sql . ') as ' . $grammar->wrap($aliases['count']) => $bindings,
            ];
        }

        return [
            $function . '(' . $sql . ') as ' . $grammar->wrap($aliases['alias']) => $bindings,
        ];
    }

    /**
     * Combine per-group aggregates into one row.
     *
     * `Query\Builder::aggregate()` returns `$results[0]['aggregate']`, so with a
     * GROUP BY in play it silently reports the *first group*: 30 instead of 55 on
     * a two-author table. Wrapping the grouped query in a derived table and
     * combining the per-group values gives the answer for the whole filtered set,
     * exactly for every supported function.
     *
     * @param array<string, array{function: string, alias: string, sum: string, count: string}> $plan
     *
     * @return array<string, mixed>
     */
    protected function firstRowOverDerivedTable(QueryBuilder $inner, array $plan): array
    {
        $outer = $inner->newQuery()->fromSub($inner, 'dt_agg_src');
        $grammar = $outer->getGrammar();
        $selects = [];

        foreach ($plan as $aliases) {
            // count(*) per group sums to the total row count; sums add up; the
            // smallest of the group minima is the overall minimum, and so on.
            $selects[] = match ($aliases['function']) {
                'min' => 'min(' . $grammar->wrap($aliases['alias']) . ') as ' . $grammar->wrap($aliases['alias']),
                'max' => 'max(' . $grammar->wrap($aliases['alias']) . ') as ' . $grammar->wrap($aliases['alias']),
                'avg' => 'sum(' . $grammar->wrap($aliases['sum']) . ') as ' . $grammar->wrap($aliases['sum'])
                    . ', sum(' . $grammar->wrap($aliases['count']) . ') as ' . $grammar->wrap($aliases['count']),
                default => 'sum(' . $grammar->wrap($aliases['alias']) . ') as ' . $grammar->wrap($aliases['alias']),
            };
        }

        $outer->selectRaw(implode(', ', $selects));

        return (array) $outer->first();
    }

    /**
     * @param array<string, mixed> $row
     * @param array{function: string, alias: string, sum: string, count: string} $aliases
     */
    protected function resolveAggregateValue(array $row, array $aliases): mixed
    {
        if (array_key_exists($aliases['alias'], $row)) {
            return $row[$aliases['alias']];
        }

        $sum = $row[$aliases['sum']] ?? null;
        $count = $row[$aliases['count']] ?? null;

        if ($sum === null || ! is_numeric($count) || (float) $count === 0.0) {
            return null;
        }

        return (float) $sum / (float) $count;
    }

    /**
     * Whether the aggregate has to be combined over groups rather than computed
     * directly. `having` counts: it can only be evaluated per group.
     */
    private function queryIsGrouped(QueryBuilder $query): bool
    {
        return ! empty($query->groups) || ! empty($query->havings) || ! empty($query->unions);
    }
}
