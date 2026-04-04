<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;

class PostsTable extends DataTableComponent
{
    use HasImporting;

    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->searchable()->sortable()->editable(),
            TextColumn::make('status')->sortable()->editable()->inlineFilter([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            TextColumn::make('views')->sortable()->sum(),
            TextColumn::make('author.name')->label('Author')->searchable()->sortable()->columnSearchable()
                ->inlineFilter(fn () => Author::orderBy('name')->pluck('name', 'id')->all(), 'author_id'),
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
