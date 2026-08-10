<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Livewire\Attributes\Locked;

/**
 * User-controlled column visibility.
 *
 * Visibility is presentation only: it must never change which rows the table
 * returns (see {@see HasInlineFilters::applyColumnFilters()}), but it does change
 * which aggregates are computed and which cells are rendered, so it takes part in
 * the query cache key and drops the memoised reads when it changes.
 */
trait HasColumnVisibility
{
    /**
     * Column names the user has explicitly hidden.
     *
     * Locked: `toggleColumn()` is the only legitimate mutator. Left writable, a
     * client could hide a column the developer marked `toggleable(false)`, hide
     * every column at once (the table then renders `<td colspan="0">`), or push an
     * unbounded array into the snapshot that is scanned once per column per row.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $hiddenColumns = [];

    /** @return array<int, Column> */
    abstract public function columns(): array;

    /**
     * Livewire trait hook: restore the visibility this user last chose.
     *
     * Runs on mount and on hydrate; both are wanted. On mount it restores the
     * saved choice (the state otherwise lives only in the Livewire snapshot, so a
     * page reload silently un-hid every column); on hydrate it re-validates the
     * incoming snapshot against the columns that are actually toggleable today.
     */
    public function initializeHasColumnVisibility(): void
    {
        if ($this->hiddenColumns === [] && $this->columnVisibilityIsPersisted()) {
            $stored = session()->get($this->columnVisibilityKey(), []);

            if (is_array($stored)) {
                $this->hiddenColumns = $this->sanitiseHiddenColumns($stored);

                return;
            }
        }

        $this->hiddenColumns = $this->sanitiseHiddenColumns($this->hiddenColumns);
    }

    public function toggleColumn(string $columnName): void
    {
        // Only a column that opted in to toggling may be hidden or shown.
        if (! in_array($columnName, $this->toggleableColumnNames(), true)) {
            return;
        }

        if ($this->isColumnHidden($columnName)) {
            $this->hiddenColumns = array_values(
                array_filter($this->hiddenColumns, static fn (string $c): bool => $c !== $columnName),
            );
        } else {
            // Never hide the last visible column: the header would render with
            // nothing but the checkbox/actions cells and colspan="0".
            if (count($this->getVisibleColumns()) <= 1) {
                return;
            }

            $this->hiddenColumns[] = $columnName;
        }

        $this->persistColumnVisibility();

        $this->forgetVisibilityDependentState();
    }

    /** Show every column again (and forget the persisted choice). */
    public function resetColumnVisibility(): void
    {
        $this->hiddenColumns = [];

        $this->persistColumnVisibility();

        $this->forgetVisibilityDependentState();
    }

    /** @return array<int, Column> */
    public function getVisibleColumns(): array
    {
        return array_values(array_filter(
            $this->columns(),
            fn (Column $col): bool => ! $col->isHidden()
                && ! in_array($col->getName(), $this->hiddenColumns, true),
        ));
    }

    /** @return array<int, Column> Only columns that can be toggled by the user. */
    public function getToggleableColumns(): array
    {
        return array_values(array_filter(
            $this->columns(),
            static fn (Column $col): bool => $col->isToggleable(),
        ));
    }

    public function isColumnHidden(string $columnName): bool
    {
        return in_array($columnName, $this->hiddenColumns, true);
    }

    /** @return array<int, string> */
    protected function toggleableColumnNames(): array
    {
        return array_map(
            static fn (Column $col): string => $col->getName(),
            $this->getToggleableColumns(),
        );
    }

    /**
     * Session key for the persisted choice.
     *
     * Keyed on the component class, so two *different* tables on one page keep
     * separate preferences. Two instances of the same class share one preference;
     * override this (e.g. with a mount parameter) to separate them.
     */
    protected function columnVisibilityKey(): string
    {
        return 'datatable.hidden-columns.' . hash('xxh128', static::class);
    }

    protected function columnVisibilityIsPersisted(): bool
    {
        if (! (bool) config('datatable.persist_column_visibility', true)) {
            return false;
        }

        // Only ever touch a session that this request actually has: a datatable
        // rendered from a context without the session middleware (an API route,
        // a console-driven render) must not start one.
        return app()->bound('session.store') && session()->isStarted();
    }

    protected function persistColumnVisibility(): void
    {
        if ($this->columnVisibilityIsPersisted()) {
            session()->put($this->columnVisibilityKey(), $this->hiddenColumns);
        }
    }

    /**
     * Reduce a stored / round-tripped list to names that are hideable right now.
     *
     * @param array<array-key, mixed> $names
     *
     * @return array<int, string>
     */
    protected function sanitiseHiddenColumns(array $names): array
    {
        $toggleable = $this->toggleableColumnNames();

        $clean = [];

        foreach ($names as $name) {
            if (is_string($name) && in_array($name, $toggleable, true) && ! in_array($name, $clean, true)) {
                $clean[] = $name;
            }
        }

        $renderable = [];

        foreach ($this->columns() as $column) {
            if (! $column->isHidden()) {
                $renderable[] = $column->getName();
            }
        }

        // Everything hidden is the same as a table with no columns: the header
        // renders with only the checkbox/actions cells and `<td colspan="0">`.
        // Give up the most recently hidden columns until something is left.
        while ($clean !== [] && array_diff($renderable, $clean) === []) {
            array_pop($clean);
        }

        return $clean;
    }

    /**
     * Visibility feeds the aggregate footer and the rendered cells, and takes part
     * in the query cache key, so a change invalidates the memoised reads.
     *
     * The cached page itself does not need explicit invalidation: `hiddenColumns`
     * is part of {@see HasQueryCaching::getCacheKey()}, so the new visibility
     * simply reads (and fills) a different entry instead of serving rows that were
     * computed under the old one.
     */
    protected function forgetVisibilityDependentState(): void
    {
        unset($this->rows, $this->aggregates);

        $this->resetPage();
    }
}
