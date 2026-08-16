<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\InlineFilterVariantsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;

/**
 * A1-06: an inline filter is part of the *query*, not of the header. Iterating
 * the visible columns meant hiding a column silently dropped its predicate and
 * the result set grew, while the toolbar still showed the filter as active.
 *
 * A1-17, and every one of those values is wire:model-bound, so its shape is
 * whatever the browser sent.
 */
beforeEach(function (): void {
    foreach (range(1, 20) as $i) {
        Post::forceCreate([
            'title'        => "Post {$i}",
            'status'       => $i <= 8 ? 'published' : 'draft',
            'category'     => $i % 2 === 0 ? 'news' : 'guides',
            'priority'     => $i % 3 === 0 ? 'high' : 'low',
            'views'        => $i,
            'is_published' => $i <= 8,
        ]);
    }
});

it('keeps an inline filter applied when its column is hidden', function (): void {
    $table = new PostsTable;
    $table->columnFilters = ['status' => 'published'];

    expect($table->buildQuery()->count())->toBe(8);

    $table->toggleColumn('status');

    expect($table->isColumnHidden('status'))->toBeTrue()
        // Before the fix this returned all 20 rows: presentation state silently
        // rewrote the WHERE clause.
        ->and($table->buildQuery()->count())->toBe(8)
        ->and($table->buildQuery()->toSql())->toContain('"status" = ?');
});

it('resets the page when a column is toggled', function (): void {
    $table = new PostsTable;
    $table->setPage(2);

    $table->toggleColumn('status');

    // The result set can change shape (aggregates, colspans, exports); leaving
    // the user on page 2 of a different table is the bug that follows.
    expect($table->getPage())->toBe(1);
});

it('filters a relation column whose inline filter has no explicit column', function (): void {
    $alice = Author::forceCreate(['name' => 'Alice']);
    Post::forceCreate(['author_id' => $alice->getKey(), 'title' => 'by alice', 'status' => 'draft']);

    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['author.name' => 'Alic'];

    $sql = $table->buildQuery()->toSql();

    // `where "author.name" LIKE ?` is a QueryException; it has to become an
    // EXISTS against the related table.
    expect($sql)->toContain('exists (select * from "authors"')
        ->and($table->buildQuery()->count())->toBe(1);
});

it('drops an array supplied to a scalar inline filter instead of binding "%Array%"', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['title' => ['a', 'b']];

    // "Array to string conversion" is rethrown by Laravel as an ErrorException,
    // i.e. an HTTP 500 from a wire:model value.
    $query = $table->buildQuery();

    expect($query->toSql())->not->toContain('like')
        ->and($query->getBindings())->toBe([])
        ->and($query->count())->toBe(20);
});

it('drops a scalar supplied to a multiselect inline filter', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['category' => 'news'];

    expect($table->buildQuery()->toSql())->not->toContain('in (');
});

it('applies a multiselect inline filter as an IN clause', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['category' => ['news', '', null]];

    $query = $table->buildQuery();

    expect($query->toSql())->toContain('"category" in (?)')
        ->and($query->getBindings())->toBe(['news'])
        ->and($query->count())->toBe(10);
});

it('bounds the number of values a multiselect inline filter binds', function (): void {
    config()->set('datatable.filter_max_values', 3);

    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['category' => range(1, 500)];

    expect($table->buildQuery()->getBindings())->toHaveCount(3);
});

it('escapes LIKE wildcards in an inline text filter', function (): void {
    Post::forceCreate(['title' => 'literal_match', 'status' => 'draft']);

    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['title' => '%'];

    // Unescaped, '%' matched every row and turned the filter into a full scan.
    expect($table->buildQuery()->count())->toBe(0);
});

it('applies a checkbox inline filter as a truth test', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['is_published' => true];

    $query = $table->buildQuery();

    expect($query->toSql())->toContain('"is_published" = ?')
        ->and($query->count())->toBe(8);
});

it('ignores an inline filter key the table never declared', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['secret' => 'x'];

    expect($table->buildQuery()->toSql())->not->toContain('secret');
});

it('applies a number inline filter as an exact match', function (): void {
    $table = new InlineFilterVariantsTable;
    $table->columnFilters = ['views' => 7];

    expect($table->buildQuery()->count())->toBe(1);
});
