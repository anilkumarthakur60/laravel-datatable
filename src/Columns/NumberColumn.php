<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as a grouped number.
 *
 * A non-numeric value now renders the placeholder rather than a confident `0`:
 * `(float) 'abc'` is `0.0`, so a data-quality problem was displayed as a real
 * measurement. `->decimals(-1)` no longer raises a ValueError either.
 */
class NumberColumn extends Column
{
    use Concerns\FormatsNumbers;

    protected ?string $prefix = null;

    protected ?string $suffix = null;

    /** @return $this */
    public function prefix(string $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    /** @return $this */
    public function suffix(string $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    /**
     * Placeholder rendered when there is no numeric value.
     *
     * @return $this
     */
    public function emptyValue(string $emptyValue): static
    {
        return parent::emptyValue($emptyValue);
    }

    public function getPrefix(): ?string
    {
        return $this->prefix;
    }

    public function getSuffix(): ?string
    {
        return $this->suffix;
    }

    public function getFormatted(mixed $value): string
    {
        if (! is_numeric($value)) {
            return $this->emptyValue;
        }

        return ($this->prefix ?? '') . $this->formatNumber((float) $value) . ($this->suffix ?? '');
    }

    /** Exports carry the same formatting the table shows. */
    public function getExportValue(mixed $row): string
    {
        return $this->getFormatted($this->getValue($row));
    }

    public function getView(): string
    {
        return 'datatable::columns.number';
    }
}
