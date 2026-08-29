<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\AbstractPaginator;
use Livewire\Attributes\Locked;
use ReflectionClass;
use ReflectionMethod;

trait HasExpandableRows
{
    /**
     * IDs of currently expanded rows.
     *
     * Locked: `toggleRowExpansion()` / `expandAllRows()` are the only legitimate
     * mutators. Left writable, `$wire.set('expandedRows', range(1, 2_000_000))`
     * round-trips a multi-megabyte array in the Livewire snapshot on every
     * subsequent request: pure amplification, no query needed.
     *
     * @var array<int, string>
     */
    #[Locked]
    public array $expandedRows = [];

    /**
     * Whether the eager loads for the expanded panels have already run this
     * request. Private, so it never enters the Livewire snapshot.
     */
    private bool $expandedRelationsLoaded = false;

    /** @return Builder<Model> */
    abstract public function buildQuery(): Builder;

    abstract public function getModel(): Model;

    public function toggleRowExpansion(int|string $rowId): void
    {
        $rowId = (string) $rowId;

        if (in_array($rowId, $this->expandedRows, true)) {
            $this->expandedRows = array_values(
                array_filter($this->expandedRows, static fn (string $id): bool => $id !== $rowId),
            );

            return;
        }

        if (count($this->expandedRows) >= $this->maxExpandedRows()) {
            return;
        }

        // Re-read the id through the table's own query(), so only a row this
        // table would actually display can be expanded.
        $row = $this->resolveRowInScope($rowId);

        if ($row === null) {
            return;
        }

        $this->expandedRows[] = (string) $row->getKey();
    }

    public function isRowExpanded(int|string $rowId): bool
    {
        return in_array((string) $rowId, $this->expandedRows, true);
    }

    public function collapseAllRows(): void
    {
        $this->expandedRows = [];
    }

    /**
     * Expand the rows of the current result set, up to a hard ceiling.
     *
     * The ceiling is the point: this plucks through the *whole filtered set*, and
     * the result lands in a public property that Livewire serialises into the
     * snapshot and ships both ways on every subsequent request. Unbounded, one
     * click on a large table is a memory and bandwidth denial of service, and it
     * is publicly callable, so no UI has to offer the button.
     */
    public function expandAllRows(): void
    {
        $max = $this->maxExpandedRows();

        $this->expandedRows = array_values(array_map(
            static fn (mixed $id): string => is_scalar($id) ? (string) $id : '',
            $this->buildQuery()
                ->limit($max)
                ->pluck($this->getModel()->getQualifiedKeyName())
                ->all(),
        ));

        $this->expandedRows = array_values(array_filter(
            $this->expandedRows,
            static fn (string $id): bool => $id !== '',
        ));
    }

    /**
     * Override in the DataTable component to provide custom expanded content.
     * Return an HTML string or a rendered view.
     */
    public function getExpandedContent(Model $row): string
    {
        return '';
    }

    /**
     * Relations the expanded panel reads.
     *
     * Declaring them here loads them once for every expanded row on the page,
     * instead of one query per panel: an expanded detail view that renders
     * `$row->customer->name` is the textbook N+1, and it multiplies by however
     * many rows the user expanded.
     *
     * @return array<int|string, mixed> anything `loadMissing()` accepts
     */
    public function expandedRowRelations(): array
    {
        return [];
    }

    /**
     * Render one expanded panel.
     *
     * Views should call this rather than `getExpandedContent()` directly, so the
     * declared relations are batched before the first panel renders.
     */
    public function renderExpandedContent(Model $row): string
    {
        $this->loadExpandedRowRelations();

        return $this->getExpandedContent($row);
    }

    /**
     * Whether this table actually has expandable detail rows.
     *
     * This trait lives in the base component, so its mere presence cannot mean
     * "show the expand column". Instead we treat a table as expandable only when
     * it overrides getExpandedContent(): i.e. the method is declared somewhere
     * other than this trait's own file. Keeps the expand toggle column off every
     * table that doesn't opt in.
     */
    public function hasExpandableContent(): bool
    {
        static $cache = [];

        return $cache[static::class] ??= (new ReflectionMethod(static::class, 'getExpandedContent'))->getFileName()
            !== (new ReflectionClass(__TRAIT__))->getFileName();
    }

    /** Number of extra columns to span in the expanded detail row. */
    public function getExpandColspan(int $baseColCount): int
    {
        return $baseColCount;
    }

    abstract protected function resolveRowInScope(mixed $rowId): ?Model;

    /** Hard ceiling on how many rows may be expanded at once. Override per table. */
    protected function maxExpandedRows(): int
    {
        $max = (int) config('datatable.max_expanded_rows', 100);

        return $max > 0 ? $max : 100;
    }

    /**
     * Eager-load {@see expandedRowRelations()} onto the rows on this page, once.
     */
    protected function loadExpandedRowRelations(): void
    {
        if ($this->expandedRelationsLoaded) {
            return;
        }

        $this->expandedRelationsLoaded = true;

        $relations = $this->expandedRowRelations();

        if ($relations === [] || $this->expandedRows === []) {
            return;
        }

        $rows = $this->rows;

        if (! $rows instanceof AbstractPaginator) {
            return;
        }

        $collection = $rows->getCollection();

        // getCollection() is typed as the base Support collection, and only an
        // Eloquent one can eager-load. A table whose rows() returns a paginator
        // over something else simply gets no eager load, rather than a fatal
        // "undefined method loadMissing()".
        if (! $collection instanceof EloquentCollection) {
            return;
        }

        $collection
            ->filter(fn (Model $row): bool => $this->isRowExpanded((string) $row->getKey()))
            ->loadMissing($relations);
    }
}
