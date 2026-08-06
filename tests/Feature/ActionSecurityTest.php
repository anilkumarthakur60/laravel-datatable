<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\ScopedPostsTable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/**
 * Livewire lets the client call any public component method with any arguments,
 * so hiding a button is not a permission check and an id in a payload is not a
 * row the table owns. These tests pin both boundaries.
 */
beforeEach(function (): void {
    $this->published = Post::forceCreate(['title' => 'Published', 'status' => 'published']);
    $this->draft = Post::forceCreate(['title' => 'Draft', 'status' => 'draft']);
});

it('dispatches a permitted row action', function (): void {
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'delete', $this->published->getKey());

    expect(Post::whereKey($this->published->getKey())->exists())->toBeFalse();
});

it('refuses to dispatch an action hidden by visible()', function (): void {
    // The button is never rendered, but the method is callable by name.
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'hidden_delete', $this->published->getKey())
        ->assertForbidden();
});

it('refuses to dispatch an action whose gate denies', function (): void {
    // The parameter is nullable so the gate is evaluated for a guest too,
    // instead of Laravel short-circuiting to "deny" before the callback runs.
    Gate::define('destroy-post', fn (?Authenticatable $user): bool => false);

    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'gated_delete', $this->published->getKey())
        ->assertForbidden();

    expect(Post::whereKey($this->published->getKey())->exists())->toBeTrue();
});

it('dispatches a gated action when the gate allows', function (): void {
    Gate::define('destroy-post', fn (?Authenticatable $user): bool => true);

    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'gated_delete', $this->published->getKey());

    expect(Post::whereKey($this->published->getKey())->exists())->toBeFalse();
});

it('leaves a hidden action untouched in the database', function (): void {
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'hidden_delete', $this->published->getKey())
        ->assertForbidden();

    expect(Post::whereKey($this->published->getKey())->exists())->toBeTrue();
});

it('cannot reach a row outside the table query scope', function (): void {
    // The draft row is not in query(); no id the client sends may reach it.
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'delete', $this->draft->getKey());

    expect(Post::whereKey($this->draft->getKey())->exists())->toBeTrue();
});

it('passes the primary key to a handler that expects an id', function (): void {
    $component = Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'delete', $this->published->getKey());

    expect($component->get('receivedRowIds'))->toBe([$this->published->getKey()]);
});

it('passes the resolved model to a handler that type-hints one', function (): void {
    $component = Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'takes_model', $this->published->getKey());

    expect($component->get('receivedModelTitles'))->toBe(['Published']);
});

it('rejects a client write to a locked pending action', function (): void {
    Livewire::test(ScopedPostsTable::class)->set('pendingActionName', 'delete');
})->throws(Exception::class);

it('stages a confirmable row action instead of running it', function (): void {
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'confirmed_delete', $this->published->getKey())
        ->assertSet('showConfirmModal', true);

    expect(Post::whereKey($this->published->getKey())->exists())->toBeTrue();
});

it('runs a confirmable row action once confirmed', function (): void {
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'confirmed_delete', $this->published->getKey())
        ->call('confirmAction');

    expect(Post::whereKey($this->published->getKey())->exists())->toBeFalse();
});

it('forgets a dismissed action so the next confirm cannot replay it', function (): void {
    Livewire::test(ScopedPostsTable::class)
        ->call('handleRowAction', 'confirmed_delete', $this->published->getKey())
        ->call('cancelAction')
        ->call('confirmAction');

    expect(Post::whereKey($this->published->getKey())->exists())->toBeTrue();
});

it('refuses a header action that is not visible', function (): void {
    Livewire::test(ScopedPostsTable::class)->call('handleHeaderAction', 'nope');
})->throwsNoExceptions();
