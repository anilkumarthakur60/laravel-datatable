<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FilterableAuthor extends Model
{
    use SoftDeletes;

    protected $table = 'filter_authors';

    protected $guarded = [];

    /** @return HasMany<FilterablePost, $this> */
    public function posts(): HasMany
    {
        return $this->hasMany(FilterablePost::class);
    }
}
