<?php

declare(strict_types=1);

namespace Anil\DataTable\Columns;

/**
 * Renders the value as a coloured pill.
 *
 * Colour and label resolution live in the shared concerns, so an enum-cast
 * attribute maps correctly: the previous local implementation stringified with
 * `is_scalar($value) ? (string) $value : ''`, which turned every enum into the
 * empty string and rendered an empty grey pill for the single most common
 * real-world configuration ( `->colors(['active' => 'success'])` over an enum
 * cast).
 */
class BadgeColumn extends Column
{
    use Concerns\HasPill;
    use Concerns\ResolvesColor;
    use Concerns\ResolvesLabel;

    public function getView(): string
    {
        return 'datatable::columns.badge';
    }
}
