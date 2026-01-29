<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether and how the table may sort by this column.
 *
 * `sortable()` used to set a bare bool that nothing validated, so
 * `->sortable()` on an accessor emitted `orderBy('full_name')` and answered the
 * first header click with `SQLSTATE[42S22] Unknown column`. The column now
 * declares its own sort target, and a column with no database column behind it
 * reports itself unsortable instead of handing the query layer a clause it
 * cannot satisfy.
 */
trait HasSortMetadata
{
    protected bool $sortable = false;

    /** DB column to ORDER BY, when it differs from this column's name. */
    protected ?string $sortColumn = null;

    /** @var (Closure(Builder<Model>, 'asc'|'desc'): void)|null */
    protected ?Closure $sortUsing = null;

    /** True when the column has no database column behind it (accessor, computed). */
    protected bool $virtual = false;

    /**
     * Allow sorting by this column.
     *
     * Pass a string to ORDER BY a different DB column (or relation path) than
     * the one displayed, or a closure to apply the ORDER BY yourself, which is
     * the only way to sort a computed column, since `orderBy('accessor_name')`
     * is an `SQLSTATE[42S22]` on every click.
     *
     * @param bool|string|Closure(Builder<Model>, 'asc'|'desc'): void $value
     *
     * @return $this
     */
    public function sortable(bool|string|Closure $value = true): static
    {
        $this->sortable = $value !== false;

        if (is_string($value)) {
            $this->sortColumn = $value;
        } elseif ($value instanceof Closure) {
            $this->sortUsing = $value;
        }

        return $this;
    }

    /**
     * Declare that this column has no database column behind it.
     *
     * An accessor, an appended attribute or anything computed in PHP cannot be
     * sorted or searched in SQL: `->sortable()` on such a column produced
     * `Unknown column` and a 500 on the first header click. Marking it virtual
     * makes {@see self::isSortable()} and the searchable predicates report
     * false unless an explicit `sortable('real_column')` /
     * `sortable(Closure)` strategy was given, so the query layer never emits a
     * clause it cannot satisfy.
     *
     * @return $this
     */
    public function virtual(bool $value = true): static
    {
        $this->virtual = $value;

        return $this;
    }

    /**
     * Whether the table may ORDER BY this column.
     *
     * False for a virtual column with no sort strategy, so the header is not
     * clickable and the query layer has nothing to reject.
     */
    public function isSortable(): bool
    {
        return $this->sortable && ($this->hasDatabaseBacking() || $this->sortUsing !== null || $this->sortColumn !== null);
    }

    /** Whether this column maps to something SQL can sort/filter on. */
    public function hasDatabaseBacking(): bool
    {
        return ! $this->virtual;
    }

    public function isVirtual(): bool
    {
        return $this->virtual;
    }

    /** The DB column (or dotted relation path) to ORDER BY. */
    public function getSortColumn(): string
    {
        return $this->sortColumn ?? $this->name;
    }

    /**
     * A custom ORDER BY applier, or null to use {@see self::getSortColumn()}.
     *
     * @return (Closure(Builder<Model>, 'asc'|'desc'): void)|null
     */
    public function getSortUsing(): ?Closure
    {
        return $this->sortUsing;
    }
}
