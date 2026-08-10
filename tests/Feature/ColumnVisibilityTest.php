<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\SecondVisibilityPostsTable;
use Anil\DataTable\Tests\Fixtures\VisibilityPostsTable;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * A8-20 / A2 item 7: `hiddenColumns` was a plain public array with no allow-list:
 * a client could hide a column marked `toggleable(false)`, hide every column (the
 * table then renders `<td colspan="0">`), or push an unbounded array into the
 * snapshot that is re-scanned per column per row. It was also not persisted at
 * all, so a page reload silently restored every hidden column.
 */
beforeEach(function (): void {
    foreach (range(1, 6) as $i) {
        Post::forceCreate([
            'title'  => "Post {$i}",
            'status' => $i <= 2 ? 'published' : 'draft',
            'views'  => $i,
        ]);
    }
});

it('refuses to hide a column the developer pinned', function (): void {
    $table = new VisibilityPostsTable;

    $table->toggleColumn('title');

    expect($table->hiddenColumns)->toBe([])
        ->and($table->isColumnHidden('title'))->toBeFalse();
});

it('refuses to hide a column that does not exist', function (): void {
    $table = new VisibilityPostsTable;

    $table->toggleColumn('password');

    expect($table->hiddenColumns)->toBe([]);
});

it('never hides the last visible column', function (): void {
    $table = new VisibilityPostsTable;

    // title is pinned, category is hidden(): status and views are all that can go.
    $table->toggleColumn('status');
    $table->toggleColumn('views');

    expect($table->getVisibleColumns())->not->toBeEmpty();
});

it('drops a stale hidden column that is no longer toggleable', function (): void {
    $table = new VisibilityPostsTable;
    $table->hiddenColumns = ['title', 'status', 'nonsense'];

    $table->initializeHasColumnVisibility();

    expect($table->hiddenColumns)->toBe(['status']);
});

it('cannot be rewritten from the browser', function (): void {
    expect(static fn () => Livewire::test(VisibilityPostsTable::class)->set('hiddenColumns', ['title']))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('remembers the hidden columns across a fresh mount', function (): void {
    $this->withSession([]);

    Livewire::test(VisibilityPostsTable::class)
        ->call('toggleColumn', 'status')
        ->assertSet('hiddenColumns', ['status']);

    // A new component instance: without persistence the choice lived only in the
    // previous snapshot and a page reload undid it.
    Livewire::test(VisibilityPostsTable::class)
        ->assertSet('hiddenColumns', ['status']);
});

it('keeps the persisted choice separate per table class', function (): void {
    $this->withSession([]);

    Livewire::test(VisibilityPostsTable::class)->call('toggleColumn', 'status');

    Livewire::test(SecondVisibilityPostsTable::class)
        ->assertSet('hiddenColumns', []);
});

it('forgets the persisted choice on reset', function (): void {
    $this->withSession([]);

    Livewire::test(VisibilityPostsTable::class)->call('toggleColumn', 'status');

    Livewire::test(VisibilityPostsTable::class)
        ->call('resetColumnVisibility')
        ->assertSet('hiddenColumns', []);

    Livewire::test(VisibilityPostsTable::class)->assertSet('hiddenColumns', []);
});

it('never starts a session just to remember a column', function (): void {
    // No session on this request (an API route, a console render): the choice
    // stays in the snapshot rather than reaching for a session that is not there.
    Livewire::test(VisibilityPostsTable::class)->call('toggleColumn', 'status');

    Livewire::test(VisibilityPostsTable::class)->assertSet('hiddenColumns', []);
});

it('does not persist when the feature is switched off', function (): void {
    $this->withSession([]);
    config()->set('datatable.persist_column_visibility', false);

    Livewire::test(VisibilityPostsTable::class)->call('toggleColumn', 'status');

    Livewire::test(VisibilityPostsTable::class)->assertSet('hiddenColumns', []);
});

it('changes the query cache key when visibility changes', function (): void {
    $visible = new VisibilityPostsTable;

    $hidden = new VisibilityPostsTable;
    $hidden->hiddenColumns = ['status'];

    $key = static function (VisibilityPostsTable $table): string {
        $method = new ReflectionMethod($table, 'getCacheKey');

        return (string) $method->invoke($table);
    };

    // Visibility changes which aggregates are computed, so two visibility states
    // must never share one cached page.
    expect($key($visible))->not->toBe($key($hidden));
});

it('drops the memoised rows when a column is toggled', function (): void {
    $table = new VisibilityPostsTable;
    $table->columnFilters = ['status' => 'published'];

    expect($table->rows->total())->toBe(2);

    $table->toggleColumn('status');

    // Same request, second read: a memoised paginator would still say 2 even if
    // the query had changed underneath it.
    expect($table->rows->total())->toBe(2)
        ->and($table->aggregates()['views'])->toEqual(3);
});
