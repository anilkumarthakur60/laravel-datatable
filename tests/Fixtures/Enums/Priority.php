<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Enums;

/** Pure (non-backed) enum: has a name but no value. */
enum Priority
{
    case Low;
    case High;
}
