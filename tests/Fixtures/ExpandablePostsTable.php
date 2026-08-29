<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Model;

/**
 * A table with expandable detail rows whose panel reads a relation: the shape
 * that makes an expanded detail view an N+1 (one query per open panel).
 */
class ExpandablePostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title')->searchable()->sortable(),
            TextColumn::make('status'),
        ];
    }

    public function expandedRowRelations(): array
    {
        return ['author'];
    }

    public function getExpandedContent(Model $row): string
    {
        return 'Author: ' . (string) $row->getAttribute('title') . ' / ' . (string) ($row->author->name ?? '-');
    }
}
