<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\BooleanColumn;
use Anil\DataTable\Columns\DateColumn;
use Anil\DataTable\Columns\TagsColumn;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\CastPost;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table over attributes whose casts used to make rendering fatal: a backed
 * enum, a JSON/array cast, a boolean, a Carbon instance and a Collection
 * accessor: each of them in a column that stringifies its value, including the
 * editable and copyable paths.
 */
class CastPostsTable extends DataTableComponent
{
    public function model(): string
    {
        return CastPost::class;
    }

    /** @return Builder<CastPost> */
    public function query(): Builder
    {
        return CastPost::query();
    }

    /** @return array<int, \Anil\DataTable\Columns\Column> */
    public function columns(): array
    {
        return [
            TextColumn::make('title')->searchable()->sortable()->editable()->copyable(),
            TextColumn::make('status')->label('Status text')->editable()->copyable(),
            BadgeColumn::make('status')->label('Status badge')->colors(['draft' => 'secondary', 'published' => 'success']),
            TextColumn::make('category')->label('Category (array cast)')->copyable(),
            // ->sortable()/->searchable() on an accessor is an SQLSTATE[42S22];
            // ->virtual() is how the column tells the query layer to refuse.
            TextColumn::make('priority_level')->label('Priority (pure enum)')->virtual()->sortable()->searchable()->columnSearchable(),
            TagsColumn::make('tag_collection')->label('Tags (collection)')->virtual(),
            BooleanColumn::make('is_published'),
            DateColumn::make('created_at'),
        ];
    }
}
