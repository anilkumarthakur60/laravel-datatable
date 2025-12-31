<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Filters\Filter;

/**
 * @deprecated Merged into {@see DataTableContract}. Retained for compatibility
 *             only; it will be removed in the next major version.
 */
interface HasFilters
{
    /** @return array<int, Filter> */
    public function filters(): array;
}
