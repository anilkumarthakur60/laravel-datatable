<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/**
 * Every inline-filter type at once, plus a relation column that never declared an
 * explicit filter column: its filter key is the dotted name itself, which as a
 * bare SQL identifier is a QueryException.
 */
class InlineFilterVariantsTable extends DataTableComponent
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
            TextColumn::make('status')->toggleable()->inlineFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            TextColumn::make('category')->inlineMultiSelectFilter([
                'news'    => 'News',
                'guides'  => 'Guides',
                'opinion' => 'Opinion',
            ]),
            TextColumn::make('priority')->inlineRadioFilter([
                'low'  => 'Low',
                'high' => 'High',
            ]),
            TextColumn::make('is_published')->inlineCheckboxFilter(null, 'Published only'),
            TextColumn::make('author.name')->label('Author')->inlineTextFilter(),
        ];
    }
}
