<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * The client controls `columnSearch` keys, `sortColumn`, `sortDirection` and
 * `perPage`. These tests pin the guards that keep those values from reaching the
 * query builder as identifiers, model members, or an unbounded LIMIT.
 */
beforeEach(function (): void {
    foreach (range(1, 5) as $i) {
        Post::forceCreate(['title' => "Post {$i}", 'status' => 'draft', 'views' => $i]);
    }
});

it('does not invoke a model method named by a columnSearch key', function (): void {
    // `truncate.x` was resolved as a relation and invoked Post::truncate(),
    // emptying the table through a per-column search box.
    Livewire::test(PostsTable::class)
        ->set('columnSearch', ['truncate.x' => 'anything'])
        ->instance()
        ->rows;

    expect(Post::count())->toBe(5);
});

it('ignores a columnSearch key that is not a declared searchable column', function (): void {
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    Livewire::test(PostsTable::class)
        ->set('columnSearch', ['status' => 'draft'])
        ->instance()
        ->rows;

    // `status` is declared but never marked columnSearchable(), so it must not
    // become a LIKE predicate; otherwise any column is a readable oracle.
    expect(implode(' ', $queries))->not->toContain('"status" like');
});

it('applies a columnSearch key that IS declared columnSearchable', function (): void {
    $rows = Livewire::test(PostsTable::class)
        ->set('columnSearch', ['author.name' => 'nobody-matches-this'])
        ->instance()
        ->rows;

    expect($rows->total())->toBe(0);
});

it('does not invoke a model method named by the sort column', function (): void {
    // `?sort=save.x` reached $model->save() from a plain GET request.
    Livewire::withQueryParams(['sort' => 'save.x'])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    expect(Post::count())->toBe(5);
});

it('ignores a sort column the table did not declare sortable', function (): void {
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    Livewire::withQueryParams(['sort' => 'category'])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    expect(implode(' ', $queries))->not->toContain('order by "category"');
});

it('does not fail on a hostile sort direction', function (): void {
    $rows = Livewire::withQueryParams(['sort' => 'title', 'dir' => 'desc; drop table posts'])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    // Unrecognised directions fall back to asc rather than reaching the grammar.
    expect($rows->total())->toBe(5)
        ->and(Post::count())->toBe(5);
});

it('refuses to sort by an undeclared column through sortBy()', function (): void {
    Livewire::test(PostsTable::class)
        ->call('sortBy', 'category')
        ->assertSet('sortColumn', '');
});

it('clamps a hostile perPage instead of dropping the SQL limit', function (): void {
    // ?per_page=-1 made Eloquent omit LIMIT entirely and select the whole table.
    $rows = Livewire::withQueryParams(['per_page' => -1])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    expect($rows->perPage())->toBe(10);
});

it('clamps a zero perPage that would divide by zero', function (): void {
    $rows = Livewire::withQueryParams(['per_page' => 0])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    expect($rows->perPage())->toBe(10);
});

it('clamps an absurdly large perPage to an offered option', function (): void {
    $rows = Livewire::withQueryParams(['per_page' => 1000000])
        ->test(PostsTable::class)
        ->instance()
        ->rows;

    expect($rows->perPage())->toBe(10);
});

it('keeps a chosen page size across the next interaction', function (): void {
    // initialize* hooks run on hydrate too, so the configured default used to
    // overwrite the user's choice on their very next click.
    Livewire::test(PostsTable::class)
        ->set('perPage', 25)
        ->assertSet('perPage', 25)
        ->call('$refresh')
        ->assertSet('perPage', 25);
});
