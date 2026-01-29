<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns\Concerns;

use Closure;

/**
 * A CSS class contributed to the whole *row*: not to this column's cell.
 *
 * It lives on the column only for backwards compatibility; the table asks every
 * column for it once per row.
 */
trait HasRowClass
{
    /** @var (Closure(mixed): string)|null */
    protected ?Closure $rowClass = null;

    /**
     * @param Closure(mixed $row): string $callback
     *
     * @return $this
     */
    public function rowClass(Closure $callback): static
    {
        $this->rowClass = $callback;

        return $this;
    }

    public function getRowClass(mixed $row): string
    {
        if ($this->rowClass === null) {
            return '';
        }

        return (string) ($this->rowClass)($row);
    }
}
