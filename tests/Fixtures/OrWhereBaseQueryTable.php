<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table whose base query ends in an ungrouped orWhere(): the shape that made
 * every filter bind to only one branch of the disjunction.
 */
class OrWhereBaseQueryTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query()
            ->where('author_id', 1)
            ->orWhere('is_published', true);
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->sortable()->searchable(),
            TextColumn::make('status'),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('status')->options([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
        ];
    }
}
