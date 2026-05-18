<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table whose toolbar filter declares a default, plus one that constrains the
 * query through a void-returning queryUsing() closure.
 */
class DefaultFilterPostsTable extends DataTableComponent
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

    public function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->options(['draft' => 'Draft', 'published' => 'Published'])
                ->default('published'),

            SelectFilter::make('popular')
                ->options(['1' => 'Popular'])
                ->queryUsing(static function (Builder $query, mixed $value): void {
                    // Returns nothing: the caller must keep the constraint anyway.
                    $query->where('views', '>=', 5);
                }),
        ];
    }
}
