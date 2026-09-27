<?php

declare(strict_types=1);

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Tests\Fixtures\Csv;
use Anil\DataTable\Tests\Fixtures\ImportableAuthorsTable;
use Anil\DataTable\Tests\Fixtures\ImportablePostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;

/**
 * `processImport()` writes to the database and is a public Livewire method: an
 * HTTP endpoint. Everything here is an attack shape, not a feature:
 * calling it while import is switched off, calling the developer's mapper
 * directly, and using a CSV to reach rows the table would never show.
 */
it('refuses to import while import_enabled is false', function (): void {
    config()->set('datatable.import_enabled', false);

    Livewire::test(ImportablePostsTable::class)
        ->set('importFile', Csv::upload("title,status,views\nAlpha,draft,1\n"))
        ->call('processImport')
        ->assertForbidden();

    expect(Post::count())->toBe(0);
});

it('refuses to import when canImport() denies', function (): void {
    config()->set('datatable.import_enabled', true);

    Livewire::test(ImportablePostsTable::class)
        ->set('allowImport', false)
        ->set('importFile', Csv::upload("title,status,views\nAlpha,draft,1\n"))
        ->call('processImport')
        ->assertForbidden();

    expect(Post::count())->toBe(0);
});

it('refuses to open the import modal while import is disabled', function (): void {
    config()->set('datatable.import_enabled', false);

    Livewire::test(ImportablePostsTable::class)
        ->call('openImportModal')
        ->assertForbidden()
        ->assertSet('showImportModal', false);
});

it('does not expose the row mapper as a livewire action', function (): void {
    config()->set('datatable.import_enabled', true);

    // The canonical mapper has side effects (firstOrCreate), so a callable mapper
    // is unauthenticated row creation with no file and no validation.
    expect((new ReflectionMethod(ImportablePostsTable::class, 'mapImportRow'))->isPublic())->toBeFalse();

    Livewire::test(ImportablePostsTable::class)->call('mapImportRow', ['x', 'draft', '1'], 1);
})->throws(MethodNotFoundException::class);

it('will not update a record outside the table query scope', function (): void {
    config()->set('datatable.import_enabled', true);

    $draft = Post::forceCreate(['title' => 'Hidden draft', 'status' => 'draft', 'views' => 1]);

    // The file addresses an existing row by id. The table only shows published
    // posts, so this row is not the importer's to touch.
    $component = Livewire::test(ImportablePostsTable::class)
        ->set('scoped', true)
        ->set('importFile', Csv::upload("id,title,status,views\n{$draft->getKey()},Rewritten,draft,99\n"))
        ->call('processImport');

    expect($draft->refresh()->title)->toBe('Hidden draft');

    $component->assertSet('importedCount', 0);

    expect($component->get('importErrors'))->toHaveCount(1);
});

it('updates a record that is inside the table query scope', function (): void {
    config()->set('datatable.import_enabled', true);

    $published = Post::forceCreate(['title' => 'Before', 'status' => 'published', 'views' => 1]);

    Livewire::test(ImportablePostsTable::class)
        ->set('scoped', true)
        ->set('importFile', Csv::upload("id,title,status,views\n{$published->getKey()},After,published,2\n"))
        ->call('processImport')
        ->assertSet('importedCount', 1);

    expect($published->refresh()->title)->toBe('After')
        ->and(Post::count())->toBe(1);
});

it('will not create a record the table itself could not show', function (): void {
    config()->set('datatable.import_enabled', true);

    // status is not writable by an import, so every created row is a draft, and
    // this table only shows published posts.
    $component = Livewire::test(ImportablePostsTable::class)
        ->set('scoped', true)
        ->set('importFile', Csv::upload("title,status,views\nSmuggled,published,1\n"))
        ->call('processImport');

    expect(Post::count())->toBe(0);

    $component->assertSet('importedCount', 0);

    expect($component->get('importErrors'))->toHaveCount(1);
});

it('never lets an import choose a primary key', function (): void {
    config()->set('datatable.import_enabled', true);

    Livewire::test(ImportablePostsTable::class)
        ->set('importFile', Csv::upload("title,status,views\nAlpha,draft,1\n"))
        ->set('extraAttributes', ['id' => 4242])
        ->call('processImport');

    // The id located nothing, so the row was rejected rather than inserted with
    // an attacker-chosen key.
    expect(Post::whereKey(4242)->exists())->toBeFalse()
        ->and(Post::count())->toBe(0);
});

it('refuses to import into an unguarded model with no allow-list', function (): void {
    config()->set('datatable.import_enabled', true);

    Livewire::test(ImportableAuthorsTable::class)
        ->set('importFile', Csv::upload("name,email\nAda,ada@example.test\n"))
        ->call('processImport');
})->throws(DataTableException::class, 'no attribute allow-list');

it('imports into an unguarded model once the table declares an allow-list', function (): void {
    config()->set('datatable.import_enabled', true);

    Livewire::test(ImportableAuthorsTable::class)
        ->set('allowedAttributes', ['name'])
        ->set('importFile', Csv::upload("name,email\nAda,ada@example.test\n"))
        ->call('processImport')
        ->assertSet('importedCount', 1);

    $author = Author::firstOrFail();

    expect($author->name)->toBe('Ada')
        ->and($author->email)->toBeNull();
});
