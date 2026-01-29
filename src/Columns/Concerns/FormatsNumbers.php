<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Grouping/decimal configuration and safe numeric coercion, shared by
 * {@see \Anil\DataTable\Columns\NumberColumn} and
 * {@see \Anil\DataTable\Columns\CurrencyColumn}.
 *
 * The two classes carried divergent copies of this: only one guarded the empty
 * value, and neither guarded a non-numeric one, so `'abc'` rendered as a
 * confident `0` and `->decimals(-1)` raised a ValueError from number_format().
 */
trait FormatsNumbers
{
    protected int $decimals = 0;

    protected string $thousandsSeparator = ',';

    protected string $decimalSeparator = '.';

    /**
     * Number of decimal places. Clamped to number_format()'s valid range so a
     * negative value cannot raise a ValueError mid-render.
     *
     * @return $this
     */
    public function decimals(int $decimals): static
    {
        $this->decimals = max(0, min(20, $decimals));

        return $this;
    }

    /** @return $this */
    public function thousandsSeparator(string $separator): static
    {
        $this->thousandsSeparator = $separator;

        return $this;
    }

    /** @return $this */
    public function decimalSeparator(string $separator): static
    {
        $this->decimalSeparator = $separator;

        return $this;
    }

    public function getDecimals(): int
    {
        return $this->decimals;
    }

    public function getThousandsSeparator(): string
    {
        return $this->thousandsSeparator;
    }

    public function getDecimalSeparator(): string
    {
        return $this->decimalSeparator;
    }

    /** Group and round a float with this column's separators. */
    protected function formatNumber(float $value): string
    {
        return number_format($value, $this->decimals, $this->decimalSeparator, $this->thousandsSeparator);
    }
}
