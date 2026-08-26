<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/**
 * Every aggregate shape at once, including two relation columns: a numeric one
 * and the nonsensical `sum(author.name)` that used to be a QueryException during
 * render, i.e. a 500 caused by one mis-typed builder call in columns().
 */
class AggregatePostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->searchable()->count('Rows'),
            TextColumn::make('views')->sortable()->sum(),
            TextColumn::make('category')->avg('views', 'Avg views'),
            TextColumn::make('priority')->min('views', 'Min views'),
            TextColumn::make('status')->max('views', 'Max views')->inlineFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            TextColumn::make('author.name')->label('Author')->sortable()->sum(),
            TextColumn::make('author.id')->label('Author id')->max(),
            // A format string with more specifiers than arguments: sprintf()
            // raises ArgumentCountError in PHP 8, which must not reach the view.
            TextColumn::make('is_published')->count('Published')->aggregateFormat('%d of %d'),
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
