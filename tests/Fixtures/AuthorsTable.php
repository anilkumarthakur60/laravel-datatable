<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Illuminate\Database\Eloquent\Builder;

class AuthorsTable extends DataTableComponent
{
    public function model(): string
    {
        return Author::class;
    }

    public function query(): Builder
    {
        return Author::query();
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            // Sort authors by a column on their related posts (HasMany).
            TextColumn::make('posts.title')->label('First Post')->sortable(),
        ];
    }
}
