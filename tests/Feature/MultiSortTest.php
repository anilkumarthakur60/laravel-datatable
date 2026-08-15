<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

/**
 * A1-23 / A1-24 / A8-06: multi-sort is advertised in composer.json, and every
 * entry in `$multiSort` is client-supplied. A malformed entry
 * (`[{"column":"title"}]`, `["oops"]`) was a TypeError raised once per column
 * inside the header loop, and an undeclared column was an ordering oracle
 * (`ORDER BY password` leaks the sort order of a hash).
 */
beforeEach(function (): void {
    foreach ([['b', 2], ['a', 1], ['b', 1], ['a', 2]] as [$title, $views]) {
        Post::forceCreate(['title' => $title, 'status' => 'draft', 'views' => $views]);
    }
});

it('applies every validated entry in order, then a stable tiebreaker', function (): void {
    $table = new PostsTable;
    $table->multiSort = [
        ['column' => 'title', 'direction' => 'asc'],
        ['column' => 'views', 'direction' => 'desc'],
    ];

    $sql = $table->buildQuery()->toSql();

    expect($sql)->toContain('order by "title" asc, "views" desc, "posts"."id" asc');
});

it('adds a stable tiebreaker to a single-column sort', function (): void {
    $table = new PostsTable;
    $table->sortColumn = 'status';

    // Without it, LIMIT/OFFSET over a non-unique ORDER BY shows some rows on two
    // pages and others on none.
    expect($table->buildQuery()->toSql())->toContain('order by "status" asc, "posts"."id" asc');
});

it('does not add the tiebreaker twice when sorting by the key', function (): void {
    $table = new PostsTable;
    $table->multiSort = [['column' => 'title', 'direction' => 'asc']];

    expect(substr_count($table->buildQuery()->toSql(), '"posts"."id"'))->toBe(1);
});

it('carries the visible single-column sort into the stack on the first shift-click', function (): void {
    $table = new PostsTable;
    $table->sortColumn = 'title';
    $table->sortDirection = 'desc';

    $table->addMultiSort('views');

    expect($table->multiSort)->toBe([
        ['column' => 'title', 'direction' => 'desc'],
        ['column' => 'views', 'direction' => 'asc'],
    ])
        ->and($table->sortColumn)->toBe('')
        ->and($table->getMultiSortIndex('title'))->toBe(1)
        ->and($table->getMultiSortIndex('views'))->toBe(2);
});

it('cycles a column asc then desc then out of the stack', function (): void {
    $table = new PostsTable;

    $table->addMultiSort('title');
    expect($table->multiSort)->toBe([['column' => 'title', 'direction' => 'asc']]);

    $table->addMultiSort('title');
    expect($table->multiSort)->toBe([['column' => 'title', 'direction' => 'desc']]);

    $table->addMultiSort('title');
    expect($table->multiSort)->toBe([]);
});

it('refuses to add a column that was never declared sortable', function (): void {
    $table = new PostsTable;

    $table->addMultiSort('category');

    expect($table->multiSort)->toBe([]);
});

it('bounds the size of the sort stack', function (): void {
    config()->set('datatable.max_sort_columns', 1);

    $table = new PostsTable;
    $table->multiSort = [
        ['column' => 'title', 'direction' => 'asc'],
        ['column' => 'views', 'direction' => 'asc'],
    ];

    expect($table->multiSortEntries())->toHaveCount(1)
        ->and($table->buildQuery()->toSql())->not->toContain('"views" asc');
});

it('drops malformed multi-sort entries instead of ordering by them', function (): void {
    $table = new PostsTable;
    $table->multiSort = [
        'oops',
        ['direction' => 'asc'],
        ['column'    => 'category', 'direction' => 'asc'],
        ['column'    => 'title', 'direction' => 'sideways'],
        ['column'    => 'title', 'direction' => 'asc'],
    ];

    $sql = $table->buildQuery()->toSql();

    expect($table->multiSortEntries())->toBe([['column' => 'title', 'direction' => 'asc']])
        ->and($sql)->toContain('order by "title" asc')
        ->and($sql)->not->toContain('category');
});

it('does not throw while resolving the header icon for a malformed stack', function (): void {
    $table = new PostsTable;
    $table->multiSort = ['oops', ['column' => 12], ['nope' => 'nope']];

    // getSortIcon()/getMultiSortIndex() run once per column in the header loop.
    expect($table->getSortIcon('title'))->toBe('sort')
        ->and($table->getMultiSortIndex('title'))->toBeNull();
});

it('shows the multi-sort direction icon for a validated entry', function (): void {
    $table = new PostsTable;
    $table->multiSort = [['column' => 'title', 'direction' => 'desc']];

    expect($table->getSortIcon('title'))->toBe('sort-down')
        ->and($table->getSortIcon('views'))->toBe('sort');
});

it('normalises a hostile single sort direction for the icon', function (): void {
    $table = new PostsTable;
    $table->sortColumn = 'title';
    $table->sortDirection = 'DESC; drop table posts';

    expect($table->getSortIcon('title'))->toBe('sort-up');
});

it('clears the multi-sort stack when a header is plain-clicked', function (): void {
    Livewire::test(PostsTable::class)
        ->call('addMultiSort', 'title')
        ->call('sortBy', 'views')
        ->assertSet('multiSort', [])
        ->assertSet('sortColumn', 'views');
});

it('orders rows by both keys', function (): void {
    $table = new PostsTable;
    $table->multiSort = [
        ['column' => 'title', 'direction' => 'asc'],
        ['column' => 'views', 'direction' => 'desc'],
    ];

    $rows = $table->buildQuery()->get()->map(
        static fn (Post $post): string => $post->title . $post->views,
    )->all();

    expect($rows)->toBe(['a2', 'a1', 'b2', 'b1']);
});
