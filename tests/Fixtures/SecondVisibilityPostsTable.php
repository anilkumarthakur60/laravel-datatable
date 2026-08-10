<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

/**
 * A second table class, to prove the persisted visibility of one table cannot
 * leak into another table rendered on the same page.
 */
class SecondVisibilityPostsTable extends VisibilityPostsTable {}
