<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Columns\Column;

/**
 * @deprecated Merged into {@see DataTableContract}. Retained for compatibility
 *             only; it will be removed in the next major version.
 */
interface HasColumns
{
    /** @return array<int, Column> */
    public function columns(): array;
}
