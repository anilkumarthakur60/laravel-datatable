<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as a monetary amount.
 *
 * Three fixes over the original: a non-numeric value renders the placeholder
 * instead of `Rs 0.00`; the minus sign precedes the symbol
 * (`-Rs 1,234.50`, not `Rs -1,234.50`); and amounts stored in minor units: the
 * standard way to store money: can be scaled with `minorUnits()` instead of
 * rendering cents as whole currency.
 */
class CurrencyColumn extends Column
{
    use Concerns\FormatsNumbers;

    protected string $symbol = 'Rs';

    protected bool $symbolBefore = true;

    protected int $divideBy = 1;

    protected function setUp(): void
    {
        // Money is two-decimal by default; set here rather than as a property
        // default because the trait already declares $decimals.
        $this->decimals = 2;

        $symbol = config('datatable.currency_symbol');

        if (is_string($symbol) && $symbol !== '') {
            $this->symbol = $symbol;
        }
    }

    /** @return $this */
    public function symbol(string $symbol): static
    {
        $this->symbol = $symbol;

        return $this;
    }

    /** @return $this */
    public function symbolAfter(bool $value = true): static
    {
        $this->symbolBefore = ! $value;

        return $this;
    }

    /** @return $this */
    public function symbolBefore(bool $value = true): static
    {
        $this->symbolBefore = $value;

        return $this;
    }

    /**
     * Treat the stored value as minor units (cents) and scale it down.
     *
     * @return $this
     */
    public function minorUnits(int $factor = 100): static
    {
        $this->divideBy = max(1, $factor);

        return $this;
    }

    public function getSymbol(): string
    {
        return $this->symbol;
    }

    public function isSymbolBefore(): bool
    {
        return $this->symbolBefore;
    }

    public function getDivideBy(): int
    {
        return $this->divideBy;
    }

    public function getFormatted(mixed $value): string
    {
        if (! is_numeric($value)) {
            return $this->emptyValue;
        }

        $amount = (float) $value / $this->divideBy;
        $sign = $amount < 0 ? '-' : '';
        $number = $this->formatNumber(abs($amount));

        return $this->symbolBefore
            ? $sign . $this->symbol . ' ' . $number
            : $sign . $number . ' ' . $this->symbol;
    }

    /** Exports carry the same formatting the table shows. */
    public function getExportValue(mixed $row): string
    {
        return $this->getFormatted($this->getValue($row));
    }

    public function getView(): string
    {
        return 'datatable::columns.currency';
    }
}
