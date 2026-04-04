<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Deliberately has NO SoftDeletes trait: TrashedFilter must fail with a package
 * exception rather than a QueryException about a missing deleted_at column.
 */
class PlainPost extends Model
{
    public $timestamps = false;

    protected $table = 'plain_posts';

    protected $guarded = [];
}
