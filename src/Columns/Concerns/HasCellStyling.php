<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Presentation of the column's own cells and header: classes, inline style,
 * alignment, stickiness and the header tooltip.
 */
trait HasCellStyling
{
    protected string $cellClass = '';

    protected string $cellStyle = '';

    protected string $headerClass = '';

    protected ?string $tooltip = null;

    protected bool $sticky = false;

    protected string $stickyPosition = 'left';

    protected string $alignment = '';

    /** @return $this */
    public function cellClass(string $class): static
    {
        $this->cellClass = $class;

        return $this;
    }

    /** @return $this */
    public function headerClass(string $class): static
    {
        $this->headerClass = $class;

        return $this;
    }

    /** @return $this */
    public function cellStyle(string $style): static
    {
        $this->cellStyle = $style;

        return $this;
    }

    /** @return $this */
    public function tooltip(string $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    /** @return $this */
    public function sticky(bool $value = true, string $position = 'left'): static
    {
        $this->sticky = $value;
        $this->stickyPosition = $position;

        return $this;
    }

    /** @return $this */
    public function alignLeft(): static
    {
        $this->alignment = 'dt-text-start';

        return $this;
    }

    /** @return $this */
    public function alignCenter(): static
    {
        $this->alignment = 'dt-text-center';

        return $this;
    }

    /** @return $this */
    public function alignRight(): static
    {
        $this->alignment = 'dt-text-end';

        return $this;
    }

    public function isSticky(): bool
    {
        return $this->sticky;
    }

    public function getStickyPosition(): string
    {
        return $this->stickyPosition;
    }

    public function getAlignment(): string
    {
        return $this->alignment;
    }

    public function getCellClass(): string
    {
        return trim($this->cellClass . ' ' . $this->alignment);
    }

    public function getHeaderClass(): string
    {
        return trim($this->headerClass . ' ' . $this->alignment);
    }

    public function getCellStyle(): string
    {
        return $this->cellStyle;
    }

    public function getTooltip(): ?string
    {
        return $this->tooltip;
    }
}
