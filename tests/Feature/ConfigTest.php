<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

it('seeds perPage from the default_per_page config', function (): void {
    config()->set('datatable.default_per_page', 25);

    Livewire::test(PostsTable::class)->assertSet('perPage', 25);
});

it('lets a per_page query value override the config default', function (): void {
    config()->set('datatable.default_per_page', 25);

    Livewire::withQueryParams(['per_page' => 50])
        ->test(PostsTable::class)
        ->assertSet('perPage', 50);
});

it('seeds cache settings from config', function (): void {
    config()->set('datatable.cache_enabled', true);

    Livewire::test(PostsTable::class)->assertSet('cacheEnabled', true);
});

it('paginates results using perPage', function (): void {
    config()->set('datatable.default_per_page', 2);

    foreach (range(1, 5) as $i) {
        \Anil\DataTable\Tests\Fixtures\Models\Post::forceCreate([
            'title'  => "Post {$i}",
            'status' => 'draft',
            'views'  => $i,
        ]);
    }

    $rows = Livewire::test(PostsTable::class)->instance()->rows;

    expect($rows->total())->toBe(5)
        ->and($rows->count())->toBe(2);
});
