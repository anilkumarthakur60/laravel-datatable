<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\OrWhereBaseQueryTable;
use Livewire\Livewire;

/**
 * The unit test for wrapBaseQueryConstraints() passed for a while *without the
 * method being called by anything*: buildQuery() lives in a different file and
 * the wiring was a separate hand-off. These tests drive the real component, so
 * the fix cannot silently come unplugged again.
 */
beforeEach(function (): void {
    // Matches the base query through `author_id = 1`, and is a draft.
    $this->ownDraft = Post::forceCreate([
        'title' => 'Own draft', 'status' => 'draft', 'author_id' => 1, 'is_published' => false,
    ]);

    // Matches through `is_published = true`, and is a draft.
    $this->publishedDraft = Post::forceCreate([
        'title' => 'Someone else, published flag', 'status' => 'draft', 'author_id' => 2, 'is_published' => true,
    ]);

    // Matches through `author_id = 1`, and is published.
    $this->ownPublished = Post::forceCreate([
        'title' => 'Own published', 'status' => 'published', 'author_id' => 1, 'is_published' => false,
    ]);
});

it('parenthesises the base query in the SQL the component actually runs', function (): void {
    $sql = Livewire::test(OrWhereBaseQueryTable::class)
        ->instance()
        ->buildQuery()
        ->toSql();

    // Ungrouped, this reads `author_id = ? or is_published = ? and status = ?`,
    // and AND binds tighter, so the whole first branch escapes the filter.
    expect($sql)->toContain('("author_id" = ? or "is_published" = ?)');
});

it('does not let a filter be escaped by an ungrouped orWhere in query()', function (): void {
    $rows = Livewire::test(OrWhereBaseQueryTable::class)
        ->set('activeFilters', ['status' => 'published'])
        ->instance()
        ->rows;

    $titles = $rows->pluck('title')->all();

    expect($titles)->toBe(['Own published'])
        ->and($titles)->not->toContain('Own draft')
        ->and($rows->total())->toBe(1);
});

it('still returns the full base set when no filter is applied', function (): void {
    $rows = Livewire::test(OrWhereBaseQueryTable::class)->instance()->rows;

    expect($rows->total())->toBe(3);
});

it('wraps only once, however many times the query is built', function (): void {
    $component = Livewire::test(OrWhereBaseQueryTable::class)->instance();

    $first = $component->buildQuery()->toSql();
    $second = $component->buildQuery()->toSql();

    expect($second)->toBe($first)
        ->and(substr_count($second, '("author_id" = ? or "is_published" = ?)'))->toBe(1);
});
