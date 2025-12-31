<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The whole surface a DataTable component defines.
 *
 * Everything a consumer implements or overrides is declared here, in one place,
 * so the contract can be read without chasing four one-method parents. The
 * `extends` clause below is a compatibility bridge only: `HasActions`,
 * `HasBulkActions`, `HasColumns` and `HasFilters` are deprecated, and keeping
 * them in the hierarchy means an `instanceof`/type hint against one of them
 * still accepts a component.
 *
 * The annotations here are load-bearing and were previously wrong:
 * `actions()` promised `RowAction[]` while every implementation, including the
 * package's own base class: returns a `RowAction|ActionGroup` union, and
 * `model()` promised a bare `string` with nothing tying it to the `Model`
 * subclass `getModel()` insists on at runtime.
 *
 * Implementations of `actions()`, `headerActions()` and `bulkActions()` must be
 * **pure**: they are re-invoked on every request (render and dispatch are
 * separate requests, and no Action ever enters the Livewire snapshot), so an
 * action list that depends on transient component state would let the set that
 * was authorized differ from the set that was rendered.
 */
interface DataTableContract extends HasActions, HasBulkActions, HasColumns, HasFilters
{
    /**
     * The Eloquent model this table lists.
     *
     * @return class-string<Model>
     */
    public function model(): string;

    /**
     * The base query, and the table's authorization boundary.
     *
     * Search, sort and filter state is applied on top of whatever this returns,
     * and every action re-reads its target rows through it, so a tenancy or
     * ownership scope applied here is enforced for reads *and* writes.
     *
     * @return Builder<Model>
     */
    public function query(): Builder;

    /** @return array<int, Column> */
    public function columns(): array;

    /** @return array<int, Filter> */
    public function filters(): array;

    /**
     * Per-row actions, optionally grouped into dropdowns.
     *
     * @return array<int, RowAction|ActionGroup>
     */
    public function actions(): array;

    /** @return array<int, HeaderAction> */
    public function headerActions(): array;

    /** @return array<int, BulkAction> */
    public function bulkActions(): array;
}
