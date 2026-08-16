<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

it('filters by an inline select on the same column', function (): void {
    Post::forceCreate(['title' => 'A', 'status' => 'draft', 'views' => 0]);
    Post::forceCreate(['title' => 'B', 'status' => 'published', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('columnFilters', ['status' => 'published'])
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['B']);
});

it('filters a relation column by its foreign key', function (): void {
    $ana = Author::forceCreate(['name' => 'Ana']);
    $bob = Author::forceCreate(['name' => 'Bob']);

    Post::forceCreate(['author_id' => $ana->id, 'title' => 'One', 'views' => 0]);
    Post::forceCreate(['author_id' => $bob->id, 'title' => 'Two', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('columnFilters', ['author_id' => (string) $bob->id])
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Two']);
});

it('ignores an empty inline filter value', function (): void {
    Post::forceCreate(['title' => 'A', 'status' => 'draft', 'views' => 0]);
    Post::forceCreate(['title' => 'B', 'status' => 'published', 'views' => 0]);

    $count = Livewire::test(PostsTable::class)
        ->set('columnFilters', ['status' => ''])
        ->instance()
        ->buildQuery()
        ->count();

    expect($count)->toBe(2);
});

it('clears an inline filter', function (): void {
    Livewire::test(PostsTable::class)
        ->set('columnFilters', ['status' => 'draft'])
        ->call('clearColumnFilter', 'status')
        ->assertSet('columnFilters', []);
});

it('reports that the table has inline filter columns', function (): void {
    expect(Livewire::test(PostsTable::class)->instance()->hasInlineFilterColumns())->toBeTrue();
});

it('renders the inline filter dropdown options in the header', function (): void {
    Author::forceCreate(['name' => 'Ana']);

    Livewire::test(PostsTable::class)
        ->assertSee('Draft')
        ->assertSee('Published')
        ->assertSeeHtml('wire:model.live="columnFilters.status"');
});
