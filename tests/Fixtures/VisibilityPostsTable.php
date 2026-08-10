<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/**
 * A table with a column the developer pinned (`toggleable(false)`) and a hidden
 * one (`hidden()`), so the column-visibility rules have something to enforce.
 */
class VisibilityPostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->toggleable(false),
            TextColumn::make('status')->inlineFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            TextColumn::make('views')->sortable()->sum(),
            TextColumn::make('category')->hidden(),
        ];
    }
}
