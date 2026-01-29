<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Opt-ins for the two per-cell affordances the table can render: inline editing
 * and copy-to-clipboard.
 */
trait HasInlineEditConfig
{
    protected bool $copyable = false;

    protected bool $editable = false;

    /** @return $this */
    public function copyable(bool $value = true): static
    {
        $this->copyable = $value;

        return $this;
    }

    /** @return $this */
    public function editable(bool $value = true): static
    {
        $this->editable = $value;

        return $this;
    }

    public function isCopyable(): bool
    {
        return $this->copyable;
    }

    public function isEditable(): bool
    {
        return $this->editable;
    }
}
