<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;

/**
 * @deprecated Merged into {@see DataTableContract}, which declares the whole
 *             table surface in one place. Retained so an existing
 *             `implements HasActions` or a type hint against this role keeps
 *             compiling; it will be removed in the next major version.
 */
interface HasActions
{
    /**
     * Per-row actions, optionally grouped into dropdowns.
     *
     * @return array<int, RowAction|ActionGroup>
     */
    public function actions(): array;

    /** @return array<int, HeaderAction> */
    public function headerActions(): array;
}
