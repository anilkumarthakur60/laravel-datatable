<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/**
 * Exercises every inline filter type against the Post model.
 */
class TypedFiltersTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->inlineTextFilter(),
            TextColumn::make('views')->inlineNumberFilter(),
            TextColumn::make('status')->inlineSelectFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
                'archived'  => 'Archived',
            ]),
            TextColumn::make('category')->inlineMultiSelectFilter([
                'news' => 'News',
                'blog' => 'Blog',
                'docs' => 'Docs',
            ]),
            TextColumn::make('priority')->inlineRadioFilter([
                'low'  => 'Low',
                'med'  => 'Medium',
                'high' => 'High',
            ]),
            TextColumn::make('is_published')->inlineCheckboxFilter('is_published', 'Published only'),
        ];
    }
}
