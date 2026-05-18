<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Filter test subject: soft deletes on a *custom* column, both scope styles, a
 * camelCase belongsTo with a custom foreign key, date/datetime columns.
 */
class FilterablePost extends Model
{
    use SoftDeletes;

    /** Soft deletes on a non-default column (the case that used to 500). */
    public const DELETED_AT = 'archived_at';

    protected $table = 'filter_posts';

    protected $guarded = [];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'due_on'       => 'date',
    ];

    /** Legacy scope style, taking the submitted value. */
    public function scopeStatusIs(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    /** Legacy scope style taking a list. */
    public function scopeStatusIn(Builder $query, array $statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    /** Legacy scope style taking an int, to prove parameter coercion. */
    public function scopeMinViews(Builder $query, int $views): void
    {
        $query->where('views', '>=', $views);
    }

    /** @return BelongsTo<FilterableAuthor, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(FilterableAuthor::class, 'filterable_author_id');
    }

    /** camelCase relation with a custom foreign key. */
    /** @return BelongsTo<FilterableAuthor, $this> */
    public function primaryEditor(): BelongsTo
    {
        return $this->belongsTo(FilterableAuthor::class, 'editor_id');
    }

    /** @return BelongsToMany<FilterableTag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(FilterableTag::class, 'filter_post_tag');
    }

    /** Laravel 12/13 attribute scope: invisible to method_exists('scopePublished'). */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', 'published');
    }
}
