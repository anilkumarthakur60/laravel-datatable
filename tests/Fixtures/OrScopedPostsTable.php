<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A table whose base query expresses visibility as a disjunction: "mine OR
 * public", the ordinary way to write it. Appending our constraints without
 * grouping this first lets a filter pull rows out of the other branch.
 */
class OrScopedPostsTable extends DataTableComponent
{
    public function model(): string
    {
        return Post::class;
    }

    public function query(): Builder
    {
        return Post::query()
            ->where('author_id', 1)
            ->orWhere('is_published', true);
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
            SelectFilter::make('status')->options([
                'draft'     => 'Draft',
                'published' => 'Published',
            ]),
        ];
    }

    /**
     * The pipeline `DataTableComponent::buildQuery()` must run: the developer's
     * own constraints are grouped once, before any of ours are appended.
     *
     * @return Builder<Post>
     */
    public function buildWrappedQuery(): Builder
    {
        $query = $this->wrapBaseQueryConstraints($this->query());

        $this->applySearch($query);
        $this->applyFilters($query);
        $this->applyColumnSearch($query);
        $this->applyColumnFilters($query);
        $this->applySorting($query);

        return $query;
    }

    /**
     * @param Builder<Post> $query
     *
     * @return Builder<Post>
     */
    public function wrapBase(Builder $query): Builder
    {
        return $this->wrapBaseQueryConstraints($query);
    }

    /**
     * @param Builder<Post> $query
     */
    public function applyFiltersTo(Builder $query): void
    {
        $this->applyFilters($query);
    }
}
