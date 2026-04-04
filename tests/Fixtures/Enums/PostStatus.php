<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Enums;

/** Backed enum, the shape Laravel's `Enum` cast hands back. */
enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}
