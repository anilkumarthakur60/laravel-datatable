<?php

declare(strict_types=1);

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Livewire\Livewire;

it('saves an inline edit to a fillable column', function (): void {
    $post = Post::forceCreate(['title' => 'Old', 'status' => 'draft', 'views' => 0]);

    Livewire::test(PostsTable::class)
        ->call('startEditing', $post->id, 'title', 'New')
        ->call('saveInlineEdit');

    expect($post->fresh()->title)->toBe('New');
});

it('dispatches the saved event with the edited values, not the reset state', function (): void {
    $post = Post::forceCreate(['title' => 'Old', 'status' => 'draft', 'views' => 0]);

    Livewire::test(PostsTable::class)
        ->call('startEditing', $post->id, 'title', 'New')
        ->call('saveInlineEdit')
        ->assertDispatched(
            'datatable:inline-edit-saved',
            fn (string $event, array $params): bool => $params[0] === [
                'rowId'  => $post->id,
                'column' => 'title',
                'value'  => 'New',
            ],
        );
});

it('clears editing state after saving', function (): void {
    $post = Post::forceCreate(['title' => 'Old', 'status' => 'draft', 'views' => 0]);

    Livewire::test(PostsTable::class)
        ->call('startEditing', $post->id, 'title', 'New')
        ->call('saveInlineEdit')
        ->assertSet('editingRowId', null)
        ->assertSet('editingColumn', '');
});

it('throws when editing a non-fillable column', function (): void {
    $post = Post::forceCreate(['title' => 'Old', 'status' => 'draft', 'views' => 0]);

    Livewire::test(PostsTable::class)
        ->call('startEditing', $post->id, 'status', 'published')
        ->call('saveInlineEdit');
})->throws(DataTableException::class);
