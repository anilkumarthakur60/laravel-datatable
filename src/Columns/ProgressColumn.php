<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders a value as a progress bar.
 *
 * The denominator is set with maxValue(), not max(): Column::max() already means
 * "aggregate this column with SQL MAX()", and overriding it here with a different
 * signature made this class fail to load at all: ProgressColumn::make() was a
 * fatal error, so the whole column type was unusable.
 */
class ProgressColumn extends Column
{
    use Concerns\ResolvesColor;

    protected float $maxValue = 100.0;

    protected bool $showLabel = true;

    protected bool $striped = false;

    protected bool $animated = false;

    protected string $labelSuffix = '%';

    protected function setUp(): void
    {
        $this->defaultColor = 'primary';
    }

    /**
     * Set the denominator the value is measured against (default 100).
     *
     * @return $this
     */
    public function maxValue(int|float $max): static
    {
        $this->maxValue = (float) $max;

        return $this;
    }

    /**
     * Pick the bar colour from the percentage instead of a fixed token.
     *
     * Replaces the undiscoverable `->color('auto')` magic string, which had no
     * setter of its own.
     *
     * @return $this
     */
    public function autoColor(bool $value = true): static
    {
        $this->defaultColor = $value ? 'auto' : 'primary';

        return $this;
    }

    /** @return $this */
    public function showLabel(bool $value = true): static
    {
        $this->showLabel = $value;

        return $this;
    }

    /** @return $this */
    public function striped(bool $value = true): static
    {
        $this->striped = $value;

        return $this;
    }

    /** @return $this */
    public function animated(bool $value = true): static
    {
        $this->animated = $value;

        return $this;
    }

    /** @return $this */
    public function labelSuffix(string $suffix): static
    {
        $this->labelSuffix = $suffix;

        return $this;
    }

    public function getMaxValue(): float
    {
        return $this->maxValue;
    }

    public function isShowLabel(): bool
    {
        return $this->showLabel;
    }

    /** Whether the percentage label is rendered beside the bar. */
    public function showsLabel(): bool
    {
        return $this->showLabel;
    }

    public function isStriped(): bool
    {
        return $this->striped;
    }

    public function isAnimated(): bool
    {
        return $this->animated;
    }

    public function isAutoColor(): bool
    {
        return $this->defaultColor === 'auto';
    }

    public function getLabelSuffix(): string
    {
        return $this->labelSuffix;
    }

    public function resolveColor(mixed $value): string
    {
        if ($this->colorUsing !== null) {
            return $this->normalizeColorToken(($this->colorUsing)($value), 'primary');
        }

        if (! $this->isAutoColor()) {
            return $this->normalizeColorToken($this->defaultColor, 'primary');
        }

        $percentage = $this->getPercentage($value);

        return match (true) {
            $percentage >= 80.0 => 'success',
            $percentage >= 50.0 => 'info',
            $percentage >= 25.0 => 'warning',
            default             => 'danger',
        };
    }

    /**
     * The bar's CSS classes for the given value.
     *
     * Kept in the class so the blade cannot drift from the modifier names.
     */
    public function getBarClass(mixed $value): string
    {
        $classes = 'dt-progress__bar dt-progress__bar--' . $this->resolveColor($value);

        if ($this->striped) {
            $classes .= ' dt-progress__bar--striped';
        }

        if ($this->animated) {
            $classes .= ' dt-progress__bar--animated';
        }

        return $classes;
    }

    /**
     * The value as a percentage of maxValue(), clamped to 0-100.
     *
     * A non-numeric or absent value reads as 0 rather than raising, and a
     * maxValue of 0 cannot divide by zero.
     */
    public function getPercentage(mixed $value): float
    {
        if ($this->maxValue <= 0.0) {
            return 0.0;
        }

        $numeric = is_numeric($value) ? (float) $value : 0.0;

        return min(100.0, max(0.0, ($numeric / $this->maxValue) * 100));
    }

    public function getView(): string
    {
        return 'datatable::columns.progress';
    }
}
