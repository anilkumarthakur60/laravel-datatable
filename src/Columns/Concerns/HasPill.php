<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/** Rounded ("pill") badge styling, shared by the badge-rendering column types. */
trait HasPill
{
    protected bool $pill = false;

    /** @return $this */
    public function pill(bool $value = true): static
    {
        $this->pill = $value;

        return $this;
    }

    public function isPill(): bool
    {
        return $this->pill;
    }

    /** The extra badge class for the current pill setting (may be empty). */
    public function getPillClass(): string
    {
        return $this->pill ? 'dt-badge--pill' : '';
    }
}
