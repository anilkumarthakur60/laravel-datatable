<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\BooleanFilter;
use Anil\DataTable\Filters\DateRangeFilter;
use Anil\DataTable\Filters\MultiSelectFilter;
use Anil\DataTable\Filters\NullFilter;
use Anil\DataTable\Filters\NumberRangeFilter;
use Anil\DataTable\Filters\RelationshipFilter;
use Anil\DataTable\Filters\RelationshipMultiFilter;
use Anil\DataTable\Filters\ScopeFilter;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Filters\TextFilter;
use Anil\DataTable\Filters\TrashedFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\FilterableAuthor;
use Anil\DataTable\Tests\Fixtures\Models\FilterablePost;
use Anil\DataTable\Tests\Fixtures\Models\FilterableTag;

/**
 * One of every shipped typed filter, on a model that has soft deletes (on a
 * custom column), both scope styles, and both kinds of relation.
 */
class FilterPanelTable extends DataTableComponent
{
    /** Stands in for "the current user may see trashed rows". */
    public bool $canSeeTrashed = false;

    public function model(): string
    {
        return FilterablePost::class;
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
            TextFilter::make('title'),
            SelectFilter::make('status')->options([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
            MultiSelectFilter::make('category')->options([
                'news' => 'News',
                'blog' => 'Blog',
            ]),
            BooleanFilter::make('is_published'),
            NullFilter::make('empty_category')->column('category'),
            DateRangeFilter::make('published_at'),
            NumberRangeFilter::make('views'),
            ScopeFilter::make('published'),
            TrashedFilter::make('trashed')->visible(fn (): bool => $this->canSeeTrashed),
            RelationshipFilter::make('author')->modelClass(FilterableAuthor::class),
            RelationshipMultiFilter::make('tags')->modelClass(FilterableTag::class),
        ];
    }
}
