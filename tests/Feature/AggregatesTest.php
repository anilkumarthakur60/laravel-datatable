<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\AggregatePostsTable;
use Anil\DataTable\Tests\Fixtures\GroupedAggregatePostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Support\Facades\DB;

/**
 * A1-08: footer aggregates. A relation column was a QueryException (a 500 raised
 * from inside render()), a grouped query silently reported its first group, and
 * every aggregate column cost one more full filtered query per render.
 */
beforeEach(function (): void {
    $alice = Author::forceCreate(['name' => 'Alice']);
    $bob = Author::forceCreate(['name' => 'Bob']);

    // views 1..5 for Alice (15), 6..10 for Bob (40). Total 55.
    foreach (range(1, 5) as $views) {
        Post::forceCreate([
            'author_id' => $alice->getKey(),
            'title'     => "alice-{$views}",
            'status'    => $views % 2 === 0 ? 'published' : 'draft',
            'views'     => $views,
        ]);
    }

    foreach (range(6, 10) as $views) {
        Post::forceCreate([
            'author_id' => $bob->getKey(),
            'title'     => "bob-{$views}",
            'status'    => $views % 2 === 0 ? 'published' : 'draft',
            'views'     => $views,
        ]);
    }

    $this->alice = $alice;
    $this->bob = $bob;
});

it('computes every aggregate over the filtered set', function (): void {
    $aggregates = (new AggregatePostsTable)->aggregates();

    expect($aggregates['title'])->toEqual(10)
        ->and($aggregates['views'])->toEqual(55)
        ->and((float) $aggregates['category'])->toEqual(5.5)
        ->and($aggregates['priority'])->toEqual(1)
        ->and($aggregates['status'])->toEqual(10);
});

it('does not throw on a relation column that cannot be summed', function (): void {
    // TextColumn::make('author.name')->sum() emitted sum("author"."name"):
    // "no such column: author.name" during render.
    $aggregates = (new AggregatePostsTable)->aggregates();

    expect($aggregates)->toHaveKey('author.name');
});

it('computes a numeric relation aggregate through the relation subquery', function (): void {
    $aggregates = (new AggregatePostsTable)->aggregates();

    expect((int) $aggregates['author.id'])->toBe((int) $this->bob->getKey());
});

it('runs one query for all aggregate columns', function (): void {
    $queries = [];
    DB::listen(static function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    (new AggregatePostsTable)->aggregates();

    // Seven aggregate columns used to mean seven full filtered aggregate queries
    // on every single render, each re-running the whole where/exists chain.
    expect($queries)->toHaveCount(1)
        ->and($queries[0])->toStartWith('select count(*) as "dt_agg_0"');
});

it('reports the total across every group when query() groups', function (): void {
    $aggregates = (new GroupedAggregatePostsTable)->aggregates();

    expect($aggregates['views'])->toEqual(55)      // was 15: the first group only
        ->and($aggregates['title'])->toEqual(10)   // rows, not groups
        ->and((float) $aggregates['category'])->toEqual(5.5)
        ->and($aggregates['priority'])->toEqual(1)
        ->and($aggregates['status'])->toEqual(10);
});

it('keeps the grouped aggregate to a single query', function (): void {
    $queries = [];
    DB::listen(static function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    (new GroupedAggregatePostsTable)->aggregates();

    expect($queries)->toHaveCount(1)
        ->and($queries[0])->toContain('group by "author_id"')
        ->and($queries[0])->toContain('as "dt_agg_src"');
});

it('narrows the aggregate with the active filters', function (): void {
    $table = new AggregatePostsTable;
    $table->activeFilters = ['status' => 'published'];

    // views 2, 4, 6, 8, 10
    expect($table->aggregates()['views'])->toEqual(30);
});

it('narrows the aggregate with an inline column filter even when the column is hidden', function (): void {
    $table = new AggregatePostsTable;
    $table->columnFilters = ['status' => 'published'];

    expect($table->aggregates()['views'])->toEqual(30);
});

it('does not carry the row ordering into the aggregate query', function (): void {
    $queries = [];
    DB::listen(static function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $table = new AggregatePostsTable;
    $table->sortColumn = 'author.name';
    $table->sortDirection = 'desc';

    $table->aggregates();

    // The relation sort is a correlated subquery; running it per row for an
    // aggregate is pure waste, and it is what made SUM() nondeterministic.
    expect($queries[0])->not->toContain('order by');
});

it('computes nothing at all when aggregates are switched off', function (): void {
    $queries = [];
    DB::listen(static function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $table = new AggregatePostsTable;
    $table->showAggregates = false;

    expect($table->aggregates())->toBe([])
        ->and($queries)->toBe([]);
});

it('renders a null aggregate as the placeholder instead of failing', function (): void {
    $table = new AggregatePostsTable;

    expect($table->formatAggregateValue('views', null))->toBe('-');
});

it('survives an aggregate format the developer got wrong', function (): void {
    $table = new AggregatePostsTable;

    // The is_published column declares aggregateFormat('%d of %d'), so sprintf()
    // is one argument short: an ArgumentCountError raised inside the footer.
    expect($table->formatAggregateValue('is_published', 10))->toBe('10');
});

it('applies a valid aggregate format', function (): void {
    $table = new AggregatePostsTable;

    expect($table->formatAggregateValue('views', 55))->toBe('55');
});
