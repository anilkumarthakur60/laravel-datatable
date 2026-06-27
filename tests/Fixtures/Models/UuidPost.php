<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A string-keyed model. UUID and ULID primary keys are the default for a large
 * share of modern Laravel apps, and every id in the action layer travels through
 * the browser as a string, so nothing may assume an integer key.
 */
class UuidPost extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $table = 'uuid_posts';

    protected $keyType = 'string';

    protected $guarded = [];
}
