<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\TypedFiltersTable;
use Livewire\Livewire;

function seedPosts(): void
{
    Post::forceCreate(['title' => 'Alpha', 'status' => 'draft', 'category' => 'news', 'priority' => 'low', 'views' => 10, 'is_published' => false]);
    Post::forceCreate(['title' => 'Beta', 'status' => 'published', 'category' => 'blog', 'priority' => 'high', 'views' => 20, 'is_published' => true]);
    Post::forceCreate(['title' => 'Gamma', 'status' => 'archived', 'category' => 'news', 'priority' => 'med', 'views' => 30, 'is_published' => true]);
}

function titlesFor(array $columnFilters): array
{
    return Livewire::test(TypedFiltersTable::class)
        ->set('columnFilters', $columnFilters)
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();
}

it('text type filters with LIKE', function (): void {
    seedPosts();

    expect(titlesFor(['title' => 'eta']))->toBe(['Beta']);
});

it('number type filters with exact match', function (): void {
    seedPosts();

    expect(titlesFor(['views' => '20']))->toBe(['Beta']);
});

it('select type filters with exact match', function (): void {
    seedPosts();

    expect(titlesFor(['status' => 'draft']))->toBe(['Alpha']);
});

it('multiselect type matches any of the chosen values', function (): void {
    seedPosts();

    expect(titlesFor(['category' => ['news']]))->toBe(['Alpha', 'Gamma']);
});

it('multiselect ignores an all-empty selection', function (): void {
    seedPosts();

    expect(titlesFor(['category' => ['', null]]))->toHaveCount(3);
});

it('radio type filters with exact match', function (): void {
    seedPosts();

    expect(titlesFor(['priority' => 'high']))->toBe(['Beta']);
});

it('checkbox type matches truthy rows when checked', function (): void {
    seedPosts();

    expect(titlesFor(['is_published' => true]))->toBe(['Beta', 'Gamma']);
});

it('checkbox type is ignored when unchecked', function (): void {
    seedPosts();

    expect(titlesFor(['is_published' => false]))->toHaveCount(3);
});

it('pre-seeds multiselect filter keys as arrays so checkboxes bind independently', function (): void {
    Livewire::test(TypedFiltersTable::class)
        ->assertSet('columnFilters.category', []);
});

it('clears a multiselect filter back to an empty array', function (): void {
    Livewire::test(TypedFiltersTable::class)
        ->set('columnFilters', ['category' => ['news', 'blog']])
        ->call('clearColumnFilter', 'category')
        ->assertSet('columnFilters.category', []);
});

it('exposes the configured filter type on the column', function (): void {
    $columns = (new TypedFiltersTable)->columns();

    expect($columns[0]->getInlineFilterType())->toBe('text')
        ->and($columns[1]->getInlineFilterType())->toBe('number')
        ->and($columns[2]->getInlineFilterType())->toBe('select')
        ->and($columns[3]->getInlineFilterType())->toBe('multiselect')
        ->and($columns[4]->getInlineFilterType())->toBe('radio')
        ->and($columns[5]->getInlineFilterType())->toBe('checkbox');
});

it('renders the single select as a native select element', function (): void {
    expect(Livewire::test(TypedFiltersTable::class)->html())
        ->toContain('wire:model.live="columnFilters.status"'); // native <select>
});

it('renders type-appropriate controls in the header', function (): void {
    $html = Livewire::test(TypedFiltersTable::class)->html();

    expect($html)
        ->toContain('type="number"')          // number filter
        ->toContain('type="radio"')           // radio group
        ->toContain('type="checkbox"')        // checkbox / multiselect
        ->toContain('Published only');        // checkbox label
});
