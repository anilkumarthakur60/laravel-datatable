<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

it('searches across direct searchable columns', function (): void {
    Post::forceCreate(['title' => 'Laravel tips', 'status' => 'draft', 'views' => 0]);
    Post::forceCreate(['title' => 'Vue guide', 'status' => 'draft', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('search', 'laravel')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Laravel tips']);
});

it('searches across a relation column', function (): void {
    $ana = Author::forceCreate(['name' => 'Ana']);
    $bob = Author::forceCreate(['name' => 'Bob']);

    Post::forceCreate(['author_id' => $ana->id, 'title' => 'One', 'views' => 0]);
    Post::forceCreate(['author_id' => $bob->id, 'title' => 'Two', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('search', 'Ana')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['One']);
});

it('applies per-column search against a relation', function (): void {
    $ana = Author::forceCreate(['name' => 'Ana']);
    $bob = Author::forceCreate(['name' => 'Bob']);

    Post::forceCreate(['author_id' => $ana->id, 'title' => 'One', 'views' => 0]);
    Post::forceCreate(['author_id' => $bob->id, 'title' => 'Two', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('columnSearch', ['author.name' => 'Bob'])
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Two']);
});

it('filters via a select filter', function (): void {
    Post::forceCreate(['title' => 'A', 'status' => 'draft', 'views' => 0]);
    Post::forceCreate(['title' => 'B', 'status' => 'published', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('activeFilters.status', 'published')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['B']);
});
