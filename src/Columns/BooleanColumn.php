<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders a boolean-ish value as an icon or a badge.
 *
 * The value is interpreted as a tri-state: `(bool) $value` reported the string
 * "false" (a very common shape from a CSV import or a varchar flag) as true,
 * and gave a null column no state of its own.
 */
class BooleanColumn extends Column
{
    protected string $trueLabel = 'Yes';

    protected string $falseLabel = 'No';

    protected string $trueColor = 'success';

    protected string $falseColor = 'danger';

    protected bool $useIcon = true;

    /** Shown when the value is null/absent; falls back to the false state. */
    protected ?string $nullLabel = null;

    /** @return $this */
    public function trueLabel(string $label): static
    {
        $this->trueLabel = $label;

        return $this;
    }

    /** @return $this */
    public function falseLabel(string $label): static
    {
        $this->falseLabel = $label;

        return $this;
    }

    /**
     * Distinguish "no value" from "false".
     *
     * @return $this
     */
    public function nullLabel(string $label): static
    {
        $this->nullLabel = $label;

        return $this;
    }

    /** @return $this */
    public function trueColor(string $color): static
    {
        $this->trueColor = $color;

        return $this;
    }

    /** @return $this */
    public function falseColor(string $color): static
    {
        $this->falseColor = $color;

        return $this;
    }

    /**
     * Render an icon (default) rather than a labelled badge.
     *
     * @return $this
     */
    public function icons(bool $value = true): static
    {
        $this->useIcon = $value;

        return $this;
    }

    public function getTrueLabel(): string
    {
        return $this->trueLabel;
    }

    public function getFalseLabel(): string
    {
        return $this->falseLabel;
    }

    public function getNullLabel(): ?string
    {
        return $this->nullLabel;
    }

    public function getTrueColor(): string
    {
        return $this->normalizeColorToken($this->trueColor, 'success');
    }

    public function getFalseColor(): string
    {
        return $this->normalizeColorToken($this->falseColor, 'danger');
    }

    public function isUseIcon(): bool
    {
        return $this->useIcon;
    }

    /** Whether icons are used instead of labelled badges. */
    public function usesIcons(): bool
    {
        return $this->useIcon;
    }

    /**
     * Interpret the stored value as a tri-state boolean.
     *
     * Returns null when there is no value at all; otherwise uses PHP's own
     * boolean filter, which maps "false", "off" and "no" to false.
     */
    public function resolveState(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_scalar($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
        }

        return (bool) $value;
    }

    /** The label for the resolved state. */
    public function resolveLabel(mixed $value): string
    {
        $state = $this->resolveState($value);

        if ($state === null && $this->nullLabel !== null) {
            return $this->nullLabel;
        }

        return $state === true ? $this->trueLabel : $this->falseLabel;
    }

    /** The palette token for the resolved state. */
    public function resolveColor(mixed $value): string
    {
        return $this->resolveState($value) === true ? $this->getTrueColor() : $this->getFalseColor();
    }

    /** The icon name for the resolved state. */
    public function resolveIcon(mixed $value): string
    {
        return $this->resolveState($value) === true ? 'check-circle-fill' : 'x-circle-fill';
    }

    public function getView(): string
    {
        return 'datatable::columns.boolean';
    }
}
