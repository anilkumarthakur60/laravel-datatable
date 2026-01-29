<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

/**
 * Whether this column takes part in the global search and in per-column search.
 *
 * Both predicates answer false for a column with no database backing: see
 * {@see HasSortMetadata}, because a LIKE against an accessor is the same
 * `Unknown column` error the sort was.
 */
trait HasSearchMetadata
{
    protected bool $searchable = false;

    protected bool $columnSearchable = false;

    /**
     * Include this column in the global search.
     *
     * @return $this
     */
    public function searchable(bool $value = true): static
    {
        $this->searchable = $value;

        return $this;
    }

    /**
     * Give this column its own search input in the header.
     *
     * @return $this
     */
    public function columnSearchable(bool $value = true): static
    {
        $this->columnSearchable = $value;

        return $this;
    }

    public function isSearchable(): bool
    {
        return $this->searchable && $this->hasDatabaseBacking();
    }

    public function isColumnSearchable(): bool
    {
        return $this->columnSearchable && $this->hasDatabaseBacking();
    }
}
