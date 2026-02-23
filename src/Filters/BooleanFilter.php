<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BooleanFilter extends Filter
{
    public const TRUE = '1';

    public const FALSE = '0';

    protected string $trueLabel = '';

    protected string $falseLabel = '';

    public function trueLabel(string $label): static
    {
        $this->trueLabel = $label;

        return $this;
    }

    public function falseLabel(string $label): static
    {
        $this->falseLabel = $label;

        return $this;
    }

    public function getTrueLabel(): string
    {
        return $this->trueLabel !== ''
            ? $this->trueLabel
            : $this->translate('filters.yes', 'Yes');
    }

    public function getFalseLabel(): string
    {
        return $this->falseLabel !== ''
            ? $this->falseLabel
            : $this->translate('filters.no', 'No');
    }

    /**
     * The two states this filter offers, keyed by the value they submit.
     *
     * The keys are `int`, not `string`: PHP casts the numeric-string array keys
     * '1' and '0' to 1 and 0. The views stringify the key before comparing it to
     * the submitted value, so the option still round-trips.
     *
     * @return array<int, string>
     */
    public function getOptions(): array
    {
        return [
            self::TRUE  => $this->getTrueLabel(),
            self::FALSE => $this->getFalseLabel(),
        ];
    }

    public function getView(): string
    {
        return 'datatable::filters.boolean';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        $bool = $this->toBoolean($value);

        if ($bool === null) {
            return $query;
        }

        return $query->where($this->getColumn(), '=', $bool);
    }

    protected function valueIsPresent(mixed $value): bool
    {
        return $this->toBoolean($value) !== null;
    }

    /**
     * Interpret a client-supplied value as a boolean.
     *
     * `'1'|'true'|'on'|'yes'` and `'0'|'false'|'off'|'no'` all resolve; anything
     * else (including `'2'` and `'abc'`) is null, i.e. "any": a bookmarked
     * `?filters[active]=false` must never come back meaning true.
     */
    private function toBoolean(mixed $value): ?bool
    {
        $scalar = $this->normalizeScalar($value);

        if ($scalar === null || $scalar === '') {
            return null;
        }

        return filter_var($scalar, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }
}
