<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;

/** Exercises `->exportable()` against on-screen visibility. */
class ExportFlagsPostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('title'),
            // Visible on screen, but kept out of the file.
            TextColumn::make('status')->label('Status')->exportable(false),
            // Not shown on screen, but included in the file.
            TextColumn::make('views')->label('Views')->hidden()->exportable(),
            // Hidden and untouched: stays out, exactly as before.
            TextColumn::make('id')->label('Id')->hidden(),
        ];
    }
}
