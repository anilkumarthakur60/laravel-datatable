<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\ExpandablePostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\ScopedPostsTable;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/**
 * A8-11(c): `expandAllRows()` plucked the *whole filtered set* into a public
 * property, which Livewire then ships in the snapshot both ways on every
 * subsequent request. It is publicly callable, so no UI has to offer the button.
 */
beforeEach(function (): void {
    $author = Author::forceCreate(['name' => 'Alice']);

    foreach (range(1, 25) as $i) {
        Post::forceCreate([
            'author_id' => $author->getKey(),
            'title'     => "Post {$i}",
            'status'    => $i <= 10 ? 'published' : 'draft',
        ]);
    }

    $this->author = $author;
});

it('bounds how many rows expandAllRows may open', function (): void {
    config()->set('datatable.max_expanded_rows', 5);

    $table = new ExpandablePostsTable;
    $table->expandAllRows();

    expect($table->expandedRows)->toHaveCount(5);
});

it('expands only rows inside the current result set', function (): void {
    $table = new ScopedPostsTable;   // query() is scoped to status = published
    $table->expandAllRows();

    expect($table->expandedRows)->toHaveCount(10);
});

it('refuses to expand a row the table would never display', function (): void {
    $outOfScope = Post::where('status', 'draft')->firstOrFail();

    $table = new ScopedPostsTable;
    $table->toggleRowExpansion($outOfScope->getKey());

    expect($table->expandedRows)->toBe([])
        ->and($table->isRowExpanded($outOfScope->getKey()))->toBeFalse();
});

it('expands a row inside scope and collapses it again', function (): void {
    $inScope = Post::where('status', 'published')->firstOrFail();

    $table = new ScopedPostsTable;
    $table->toggleRowExpansion($inScope->getKey());

    expect($table->isRowExpanded($inScope->getKey()))->toBeTrue();

    $table->toggleRowExpansion($inScope->getKey());

    expect($table->expandedRows)->toBe([]);
});

it('bounds how many rows can be expanded one click at a time', function (): void {
    config()->set('datatable.max_expanded_rows', 2);

    $table = new ExpandablePostsTable;

    foreach (Post::limit(5)->pluck('id') as $id) {
        $table->toggleRowExpansion($id);
    }

    expect($table->expandedRows)->toHaveCount(2);
});

it('cannot have its expanded rows rewritten from the browser', function (): void {
    expect(static fn () => Livewire::test(ExpandablePostsTable::class)->set('expandedRows', range(1, 1000)))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('collapses everything on request', function (): void {
    $table = new ExpandablePostsTable;
    $table->expandAllRows();

    $table->collapseAllRows();

    expect($table->expandedRows)->toBe([]);
});

it('loads the declared relations once for every expanded panel', function (): void {
    $table = new ExpandablePostsTable;

    foreach (Post::limit(3)->pluck('id') as $id) {
        $table->toggleRowExpansion($id);
    }

    $rows = $table->rows;

    $queries = [];
    DB::listen(static function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    foreach ($rows as $row) {
        if ($table->isRowExpanded($row->getKey())) {
            expect($table->renderExpandedContent($row))->toContain('Alice');
        }
    }

    // One eager load for the whole page instead of one lazy load per open panel.
    expect($queries)->toHaveCount(1)
        ->and($queries[0])->toContain('from "authors"');
});

it('reports expandability only for a table that provides content', function (): void {
    expect((new ExpandablePostsTable)->hasExpandableContent())->toBeTrue()
        ->and((new ScopedPostsTable)->hasExpandableContent())->toBeFalse();
});
