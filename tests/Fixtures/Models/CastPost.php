<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures\Models;

use Anil\DataTable\Tests\Fixtures\Enums\Priority;
use Anil\DataTable\Tests\Fixtures\Enums\PostStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The posts table with the casts that used to make a column render fatal:
 * a backed enum, a JSON/array cast and a boolean, plus accessors returning a
 * pure enum and a Collection.
 *
 * @property PostStatus $status
 * @property array<int, string>|null $category
 */
class CastPost extends Model
{
    protected $table = 'posts';

    protected $guarded = [];

    /** @var array<string, string> */
    protected $casts = [
        'status'       => PostStatus::class,
        'category'     => 'array',
        'is_published' => 'boolean',
    ];

    /** @return Attribute<Priority, never> */
    protected function priorityLevel(): Attribute
    {
        return Attribute::get(fn (): Priority => $this->attributes['priority'] === 'high' ? Priority::High : Priority::Low);
    }

    /** @return Attribute<Collection<int, string>, never> */
    protected function tagCollection(): Attribute
    {
        return Attribute::get(fn (): Collection => collect(['php', 'laravel', 'livewire']));
    }
}
