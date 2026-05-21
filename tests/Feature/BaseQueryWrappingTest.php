<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\OrScopedPostsTable;

/**
 * A1-07 / D12: the developer's base query is grouped before our constraints are
 * appended. SQL binds AND tighter than OR, so an ungrouped `orWhere` in `query()`
 * turns every filter into "…OR (branch AND filter)": rows escape the filter, and
 * where the disjunction encodes visibility they escape the authorization rule.
 */
beforeEach(function (): void {
    $this->mineDraft = Post::forceCreate([
        'author_id' => 1, 'title' => 'mine-draft', 'status' => 'draft', 'is_published' => false,
    ]);
    $this->minePublished = Post::forceCreate([
        'author_id' => 1, 'title' => 'mine-pub', 'status' => 'published', 'is_published' => true,
    ]);
    $this->otherPublished = Post::forceCreate([
        'author_id' => 2, 'title' => 'other-pub', 'status' => 'published', 'is_published' => true,
    ]);
    $this->otherDraft = Post::forceCreate([
        'author_id' => 2, 'title' => 'other-draft', 'status' => 'draft', 'is_published' => false,
    ]);
});

it('parenthesises the base query so a filter cannot leak rows out of an OR branch', function (): void {
    $table = new OrScopedPostsTable;
    $table->activeFilters = ['status' => 'published'];

    $query = $table->buildWrappedQuery();

    expect($query->toSql())->toContain('where ("author_id" = ? or "is_published" = ?) and "status" = ?')
        ->and($query->getBindings())->toBe([1, true, 'published']);

    $titles = $query->pluck('title')->all();

    // Before the fix this returned mine-draft as well: the parser read the
    // clause as `author_id = 1 OR (is_published AND status = 'published')`.
    expect($titles)->not->toContain('mine-draft')
        ->and($titles)->toContain('mine-pub')
        ->and($titles)->toContain('other-pub');
});

it('groups the base query before the search term as well', function (): void {
    $table = new OrScopedPostsTable;
    $table->search = 'mine';

    $sql = $table->buildWrappedQuery()->toSql();

    expect($sql)->toContain('where ("author_id" = ? or "is_published" = ?) and ("title" LIKE ?)');
});

it('is idempotent: wrapping an already grouped query adds no second group', function (): void {
    $table = new OrScopedPostsTable;

    $once = $table->wrapBase($table->query());
    $twice = $table->wrapBase($once);

    expect($twice->toSql())->toBe($once->toSql())
        ->and($twice->getBindings())->toBe($once->getBindings());
});

it('leaves a base query that already closed its own OR group alone', function (): void {
    $table = new OrScopedPostsTable;

    $base = Post::query()->where(
        static fn ($q) => $q->where('author_id', 1)->orWhere('is_published', true),
    );

    expect($table->wrapBase($base)->toSql())->toBe($base->toSql());
});

it('does not mutate the builder query() handed back', function (): void {
    $table = new OrScopedPostsTable;

    $base = $table->query();
    $before = $base->toSql();

    $table->wrapBase($base);
    $table->wrapBase($base);

    // A memoising query() (`$this->q ??= …`) must not accumulate our wrapping.
    expect($base->toSql())->toBe($before);
});

it('leaves a base query with no constraints untouched', function (): void {
    $table = new OrScopedPostsTable;

    $base = Post::query();

    expect($table->wrapBase($base)->toSql())->toBe($base->toSql());
});

it('keeps binding order when the base query contains a subquery constraint', function (): void {
    $table = new OrScopedPostsTable;
    $table->activeFilters = ['status' => 'published'];

    $base = Post::query()
        ->whereHas('author', static fn ($q) => $q->where('name', 'Alice'))
        ->orWhere('is_published', true);

    $wrapped = $table->wrapBase($base);
    $table->applyFiltersTo($wrapped);

    expect($wrapped->toSql())->toContain('where (exists (')
        ->and($wrapped->toSql())->toEndWith('and "status" = ?')
        ->and($wrapped->getBindings())->toBe(['Alice', true, 'published']);
});
