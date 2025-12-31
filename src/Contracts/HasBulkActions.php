<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Actions\BulkAction;

/**
 * @deprecated Merged into {@see DataTableContract}. Retained for compatibility
 *             only; it will be removed in the next major version.
 */
interface HasBulkActions
{
    /** @return array<int, BulkAction> */
    public function bulkActions(): array;
}
