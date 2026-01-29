<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Whether the column is rendered, whether the user may toggle it, and whether
 * it belongs in an export.
 */
trait HasVisibility
{
    protected bool $hidden = false;

    protected bool $toggleable = true;

    /** null = follow the column's visibility. */
    protected ?bool $exportable = null;

    /** @return $this */
    public function hidden(bool $value = true): static
    {
        $this->hidden = $value;

        return $this;
    }

    /** @return $this */
    public function toggleable(bool $value = true): static
    {
        $this->toggleable = $value;

        return $this;
    }

    /**
     * Include (or exclude) this column in exports, independently of visibility.
     *
     * @return $this
     */
    public function exportable(bool $value = true): static
    {
        $this->exportable = $value;

        return $this;
    }

    public function isHidden(): bool
    {
        return $this->hidden;
    }

    public function isToggleable(): bool
    {
        return $this->toggleable;
    }

    /**
     * Whether this column belongs in an export.
     *
     * Defaults to the visibility the caller passes in, so an untouched column
     * behaves exactly as before while `->exportable(false)` can keep a visible
     * column out of the file (and `->exportable()` can put a hidden one in).
     */
    public function isExportable(bool $visible = true): bool
    {
        return $this->exportable ?? $visible;
    }
}
