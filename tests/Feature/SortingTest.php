<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\AuthorsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

it('sorts by a direct column', function (): void {
    Post::forceCreate(['title' => 'Beta', 'status' => 'draft', 'views' => 1]);
    Post::forceCreate(['title' => 'Alpha', 'status' => 'draft', 'views' => 2]);

    $titles = Livewire::test(PostsTable::class)
        ->set('sortColumn', 'title')
        ->set('sortDirection', 'asc')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Alpha', 'Beta']);
});

it('sorts by a BelongsTo relation column', function (): void {
    $zoe = Author::forceCreate(['name' => 'Zoe']);
    $ana = Author::forceCreate(['name' => 'Ana']);

    Post::forceCreate(['author_id' => $zoe->id, 'title' => 'Z post', 'views' => 0]);
    Post::forceCreate(['author_id' => $ana->id, 'title' => 'A post', 'views' => 0]);

    $titles = Livewire::test(PostsTable::class)
        ->set('sortColumn', 'author.name')
        ->set('sortDirection', 'asc')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    // Ana < Zoe, so Ana's post comes first.
    expect($titles)->toBe(['A post', 'Z post']);
});

it('sorts by a HasMany relation column', function (): void {
    $smith = Author::forceCreate(['name' => 'Smith']);
    $jones = Author::forceCreate(['name' => 'Jones']);

    Post::forceCreate(['author_id' => $smith->id, 'title' => 'Banana', 'views' => 0]);
    Post::forceCreate(['author_id' => $jones->id, 'title' => 'Apple', 'views' => 0]);

    $names = Livewire::test(AuthorsTable::class)
        ->set('sortColumn', 'posts.title')
        ->set('sortDirection', 'asc')
        ->instance()
        ->buildQuery()
        ->pluck('name')
        ->all();

    // Apple (Jones) < Banana (Smith).
    expect($names)->toBe(['Jones', 'Smith']);
});

it('does not emit invalid SQL for an unresolvable relation sort', function (): void {
    Author::forceCreate(['name' => 'Solo']);

    $names = Livewire::test(AuthorsTable::class)
        ->set('sortColumn', 'missing.column')
        ->set('sortDirection', 'asc')
        ->instance()
        ->buildQuery()
        ->pluck('name')
        ->all();

    expect($names)->toBe(['Solo']);
});
