<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NullFilter extends Filter
{
    /** Submitted value meaning "the column is null". */
    public const IS_NULL = 'null';

    /** Submitted value meaning "the column has a value". */
    public const NOT_NULL = 'not_null';

    protected string $nullLabel = '';

    protected string $notNullLabel = '';

    public function nullLabel(string $label): static
    {
        $this->nullLabel = $label;

        return $this;
    }

    public function notNullLabel(string $label): static
    {
        $this->notNullLabel = $label;

        return $this;
    }

    public function getNullLabel(): string
    {
        return $this->nullLabel !== ''
            ? $this->nullLabel
            : $this->translate('filters.is_empty', 'Is empty');
    }

    public function getNotNullLabel(): string
    {
        return $this->notNullLabel !== ''
            ? $this->notNullLabel
            : $this->translate('filters.has_value', 'Has value');
    }

    /**
     * The two states this filter offers, keyed by the value they submit.
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        return [
            self::IS_NULL  => $this->getNullLabel(),
            self::NOT_NULL => $this->getNotNullLabel(),
        ];
    }

    public function getView(): string
    {
        return 'datatable::filters.null';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        return match ($value) {
            self::IS_NULL  => $query->whereNull($this->getColumn()),
            self::NOT_NULL => $query->whereNotNull($this->getColumn()),
            default        => $query,
        };
    }

    /**
     * Only the two sentinels count: an unrecognised value must not light up the
     * "1 filter" badge while the query is left untouched.
     */
    protected function valueIsPresent(mixed $value): bool
    {
        return $value === self::IS_NULL || $value === self::NOT_NULL;
    }
}
