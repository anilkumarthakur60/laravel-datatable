<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\DefaultFilterPostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Livewire\Livewire;

/**
 * D13 / D14: the component half of the filter contract: a declared default has
 * to reach `activeFilters` (it was dead state), `resetFilters()` has to restore
 * those defaults rather than silently widening the result set, the badge count
 * has to agree with what the query actually does, and a `queryUsing()` closure
 * that returns nothing must not lose its constraint.
 */
beforeEach(function (): void {
    foreach (range(1, 10) as $i) {
        Post::forceCreate([
            'title'  => "Post {$i}",
            'status' => $i <= 4 ? 'published' : 'draft',
            'views'  => $i,
        ]);
    }
});

it('seeds a declared filter default on mount', function (): void {
    Livewire::test(DefaultFilterPostsTable::class)
        ->assertSet('activeFilters.status', 'published');
});

it('applies the declared default to the query', function (): void {
    $table = new DefaultFilterPostsTable;
    $table->mountHasFiltering();

    expect($table->buildQuery()->count())->toBe(4);
});

it('does not re-seed a default the user deliberately cleared', function (): void {
    $table = new DefaultFilterPostsTable;
    $table->activeFilters = ['status' => ''];
    $table->mountHasFiltering();

    expect($table->activeFilters['status'])->toBe('')
        ->and($table->buildQuery()->count())->toBe(10);
});

it('restores the defaults when the filters are reset', function (): void {
    Livewire::test(DefaultFilterPostsTable::class)
        ->set('activeFilters.status', 'draft')
        ->call('resetFilters')
        // Emptying the array instead would turn a "published only" table into an
        // everything table on a button labelled "reset".
        ->assertSet('activeFilters', ['status' => 'published']);
});

it('counts only the filters that actually constrain the query', function (): void {
    $table = new DefaultFilterPostsTable;

    $table->activeFilters = [];
    expect($table->getActiveFilterCount())->toBe(1);   // the declared default

    $table->activeFilters = ['status' => ''];
    expect($table->getActiveFilterCount())->toBe(0);

    $table->activeFilters = ['status' => 'draft', 'popular' => '1'];
    expect($table->getActiveFilterCount())->toBe(2);

    $table->activeFilters = ['nonsense' => 'x'];
    expect($table->getActiveFilterCount())->toBe(1);   // default only; junk ignored
});

it('keeps a constraint added by a void queryUsing closure', function (): void {
    $table = new DefaultFilterPostsTable;
    $table->activeFilters = ['status' => '', 'popular' => '1'];

    $query = $table->buildQuery();

    expect($query->toSql())->toContain('"views" >= ?')
        ->and($query->count())->toBe(6);
});

it('drops an undeclared filter key from the state', function (): void {
    Livewire::test(DefaultFilterPostsTable::class)
        ->set('activeFilters', ['status' => 'draft', 'nonsense' => 'x'])
        ->assertSet('activeFilters', ['status' => 'draft']);
});
