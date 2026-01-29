<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Footer-aggregate configuration.
 *
 * This concern is about a *footer cell*, not about the column's own value: it
 * records which SQL aggregate the table should run and how to label it. It was
 * ~50 lines of the 582-line Column base class and is unrelated to every other
 * thing a column does, so it lives here.
 *
 * Note the method names `sum`/`avg`/`count`/`min`/`max` are part of the public
 * API and cannot be renamed, but they are *aggregate* setters: they are not
 * about the cell value. `ProgressColumn` once redeclared `max()` as a scale
 * setter and the resulting signature clash made the whole class fail to load,
 * so subclasses must use distinct names (e.g. `maxValue()`, `stars()`).
 * The `summarize*()` aliases below are the unambiguous spelling.
 */
trait HasAggregate
{
    /** 'sum'|'avg'|'count'|'min'|'max'|null */
    protected ?string $aggregateFunction = null;

    protected ?string $aggregateColumn = null;

    protected ?string $aggregateLabel = null;

    protected string $aggregateFormat = '';

    /**
     * Mark this column to show a SUM in the footer.
     *
     * @return $this
     */
    public function sum(?string $column = null, string $label = 'Total'): static
    {
        return $this->aggregate('sum', $column, $label);
    }

    /**
     * Mark this column to show an AVG in the footer.
     *
     * @return $this
     */
    public function avg(?string $column = null, string $label = 'Avg'): static
    {
        return $this->aggregate('avg', $column, $label);
    }

    /**
     * Mark this column to show a COUNT in the footer.
     *
     * @return $this
     */
    public function count(string $label = 'Count'): static
    {
        return $this->aggregate('count', null, $label);
    }

    /**
     * Mark this column to show a MIN in the footer.
     *
     * @return $this
     */
    public function min(?string $column = null, string $label = 'Min'): static
    {
        return $this->aggregate('min', $column, $label);
    }

    /**
     * Mark this column to show a MAX in the footer.
     *
     * @return $this
     */
    public function max(?string $column = null, string $label = 'Max'): static
    {
        return $this->aggregate('max', $column, $label);
    }

    /**
     * Unambiguous alias for {@see self::sum()}.
     *
     * @return $this
     */
    public function summarizeSum(?string $column = null, string $label = 'Total'): static
    {
        return $this->aggregate('sum', $column, $label);
    }

    /**
     * Unambiguous alias for {@see self::avg()}.
     *
     * @return $this
     */
    public function summarizeAvg(?string $column = null, string $label = 'Avg'): static
    {
        return $this->aggregate('avg', $column, $label);
    }

    /**
     * Unambiguous alias for {@see self::count()}.
     *
     * @return $this
     */
    public function summarizeCount(string $label = 'Count'): static
    {
        return $this->aggregate('count', null, $label);
    }

    /**
     * Unambiguous alias for {@see self::min()}.
     *
     * @return $this
     */
    public function summarizeMin(?string $column = null, string $label = 'Min'): static
    {
        return $this->aggregate('min', $column, $label);
    }

    /**
     * Unambiguous alias for {@see self::max()}.
     *
     * @return $this
     */
    public function summarizeMax(?string $column = null, string $label = 'Max'): static
    {
        return $this->aggregate('max', $column, $label);
    }

    /** @return $this */
    public function aggregateFormat(string $format): static
    {
        $this->aggregateFormat = $format;

        return $this;
    }

    public function getAggregateFunction(): ?string
    {
        return $this->aggregateFunction;
    }

    public function getAggregateColumn(): ?string
    {
        return $this->aggregateColumn;
    }

    public function getAggregateLabel(): ?string
    {
        return $this->aggregateLabel;
    }

    public function getAggregateFormat(): string
    {
        return $this->aggregateFormat;
    }

    public function hasAggregate(): bool
    {
        return $this->aggregateFunction !== null;
    }

    /**
     * @param 'sum'|'avg'|'count'|'min'|'max' $function
     *
     * @return $this
     */
    private function aggregate(string $function, ?string $column, string $label): static
    {
        $this->aggregateFunction = $function;
        $this->aggregateColumn = $column;
        $this->aggregateLabel = $label;

        return $this;
    }
}
