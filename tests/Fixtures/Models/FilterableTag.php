<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FilterableTag extends Model
{
    public $timestamps = false;

    protected $table = 'filter_tags';

    protected $guarded = [];

    /** @return BelongsToMany<FilterablePost, $this> */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(FilterablePost::class, 'filter_post_tag');
    }
}
