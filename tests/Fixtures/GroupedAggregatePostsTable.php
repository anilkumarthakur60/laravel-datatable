<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table that groups in query(): one row per author. `Query\Builder::aggregate()`
 * returns `$results[0]['aggregate']` here, i.e. the *first group*, which is how a
 * footer total of 30 was reported for a table whose rows add up to 55.
 */
class GroupedAggregatePostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query()->groupBy('author_id');
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->count('Rows'),
            TextColumn::make('views')->sum(),
            TextColumn::make('category')->avg('views', 'Avg views'),
            TextColumn::make('priority')->min('views', 'Min views'),
            TextColumn::make('status')->max('views', 'Max views'),
        ];
    }
}
