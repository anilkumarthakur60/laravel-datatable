<?php

declare(strict_types=1);

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Tests\Fixtures\Csv;
use Anil\DataTable\Tests\Fixtures\ImportablePostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/**
 * The import had exactly one test, for the exception raised when it is *not*
 * configured. The happy path, the blank line that used to roll back an entire
 * file, the BOM that made the package unable to read its own export, and the
 * `QueryException` message that leaked SQL and bindings into the browser were
 * all untested.
 */
beforeEach(function (): void {
    config()->set('datatable.import_enabled', true);
});

function importCsv(string $content, array $state = [], string $filename = 'posts.csv'): \Livewire\Features\SupportTesting\Testable
{
    $component = Livewire::test(ImportablePostsTable::class);

    foreach ($state as $property => $value) {
        $component->set($property, $value);
    }

    return $component
        ->set('importFile', UploadedFile::fake()->createWithContent($filename, $content))
        ->call('processImport');
}

it('throws when mapImportRow is not overridden', function (): void {
    (new PostsTable)->processImport();
})->throws(DataTableException::class, 'does not implement mapImportRow');

it('imports rows from a valid csv', function (): void {
    $component = importCsv("title,status,views\nAlpha,draft,3\nBeta,published,4\n");

    $component->assertSet('importedCount', 2)
        ->assertSet('importError', '');

    expect(Post::count())->toBe(2)
        ->and(Post::orderBy('id')->pluck('title')->all())->toBe(['Alpha', 'Beta'])
        ->and((int) Post::where('title', 'Beta')->value('views'))->toBe(4);
});

it('treats the first row as a header only when asked to', function (): void {
    importCsv("title,status,views\nAlpha,draft,3\n", ['importSkipHeader' => false]);

    expect(Post::pluck('title')->all())->toBe(['title', 'Alpha']);
});

it('strips a UTF-8 BOM so the header row is usable', function (): void {
    importCsv("\xEF\xBB\xBFtitle,status,views\nAlpha,draft,3\n");

    // The mapper reads $row by header name; with the BOM attached to the first
    // header the title column would be invisible to it.
    expect(Post::pluck('title')->all())->toBe(['Alpha']);
});

it('re-imports its own export', function (): void {
    Post::forceCreate(['title' => 'Round trip \\ "quoted"', 'status' => 'draft', 'views' => 5]);
    Post::forceCreate(['title' => '=1+1', 'status' => 'draft', 'views' => 6]);

    $csv = Csv::bytes(Livewire::test(ImportablePostsTable::class)->call('exportCsv'));

    Post::query()->delete();

    importCsv($csv);

    expect(Post::orderBy('id')->pluck('title')->all())
        // The formula payload comes back apostrophe-prefixed: neutralisation is
        // intentionally lossy, and that is the trade the export makes.
        ->toBe(['Round trip \\ "quoted"', "'=1+1"]);
});

it('skips blank lines instead of aborting the whole file', function (): void {
    $component = importCsv("title,status,views\nAlpha,draft,1\n\nBeta,draft,2\n\n\n");

    $component->assertSet('importedCount', 2)
        ->assertSet('importError', '');

    expect(Post::count())->toBe(2);
});

it('imports the good rows and reports the failing ones', function (): void {
    // The middle row hits a NOT NULL constraint; the previous design rolled the
    // whole file back because of it.
    $component = importCsv("title,status,views\nAlpha,draft,1\nNULL,draft,2\nGamma,draft,3\n");

    expect(Post::pluck('title')->all())->toBe(['Alpha', 'Gamma']);

    $component->assertSet('importedCount', 2);

    $errors = $component->get('importErrors');

    expect($errors)->toHaveCount(1)
        ->and($errors[0]['line'])->toBe(3)
        ->and($component->get('importError'))->not->toBe('');
});

it('rejects a row that fails validateImportRow and keeps the rest', function (): void {
    $component = importCsv(
        "title,status,views\nAlpha,draft,1\nB,draft,2\n",
        ['rules' => ['title' => ['required', 'min:3']]],
    );

    expect(Post::pluck('title')->all())->toBe(['Alpha']);

    $component->assertSet('importedCount', 1);

    expect($component->get('importErrors'))->toHaveCount(1)
        ->and($component->get('importErrors')[0]['message'])->toContain('title');
});

it('never leaks SQL or bindings in an import error', function (): void {
    $component = importCsv("title,status,views\nNULL,draft,1\n");

    $message = (string) $component->get('importError') . ' ' . json_encode($component->get('importErrors'));

    expect($message)->not->toContain('insert into')
        ->and($message)->not->toContain('SQLSTATE')
        ->and($message)->not->toContain('Connection: ')
        ->and($message)->not->toBe('');
});

it('drops attributes the model does not declare fillable', function (): void {
    // The fixture's mapper always returns a status, which Post does not declare
    // fillable: a header-driven mapper is exactly how is_admin gets smuggled in.
    importCsv("title,status,views\nAlpha,published,1\n");

    expect(Post::where('title', 'Alpha')->value('status'))->toBe('draft');
});

it('stops at max_import_rows and says so', function (): void {
    config()->set('datatable.max_import_rows', 2);

    $component = importCsv("title,status,views\nA,draft,1\nB,draft,2\nC,draft,3\nD,draft,4\n");

    expect(Post::count())->toBe(2);

    $component->assertSet('importedCount', 2)
        ->assertSet('importErrors', []);

    expect((string) $component->get('importError'))->not->toBe('');
});

it('deletes the temporary upload once the rows are read', function (): void {
    $component = Livewire::test(ImportablePostsTable::class)
        ->set('importFile', UploadedFile::fake()->createWithContent('posts.csv', "title,status,views\nAlpha,draft,1\n"));

    $temporaryPath = $component->instance()->importFile->getRealPath();

    expect(file_exists($temporaryPath))->toBeTrue();

    $component->call('processImport');

    expect(file_exists($temporaryPath))->toBeFalse()
        ->and($component->get('importFile'))->toBeNull();
});

it('invalidates the cached result set and resets the page', function (): void {
    config()->set('datatable.cache_enabled', true);

    importCsv("title,status,views\nAlpha,draft,1\n")
        ->assertDispatched('datatable:cache-invalidated')
        ->assertSet('paginators.page', 1);
});

it('dispatches import-complete with a named count', function (): void {
    importCsv("title,status,views\nAlpha,draft,1\nBeta,draft,2\n")
        ->assertDispatched('datatable:import-complete', count: 2);
});

it('keeps the modal open so the success message can be seen', function (): void {
    $component = Livewire::test(ImportablePostsTable::class)->call('openImportModal');

    $component->assertSet('showImportModal', true)
        ->set('importFile', UploadedFile::fake()->createWithContent('posts.csv', "title,status,views\nAlpha,draft,1\n"))
        ->call('processImport')
        ->assertSet('showImportModal', true)
        ->assertSet('importedCount', 1);
});

it('normalises duplicate, blank and extra headers', function (): void {
    // Two "title" columns, one unnamed column, and a data row wider than the
    // header: none of these may raise, and the first title must still map.
    $component = importCsv("title,,title\nAlpha,x,Beta,extra\n");

    expect(Post::pluck('title')->all())->toBe(['Alpha']);

    $component->assertSet('importError', '');
});

it('pads short rows so a mapper cannot read past the end', function (): void {
    importCsv("title,status,views\nAlpha\n");

    expect(Post::where('title', 'Alpha')->exists())->toBeTrue();
});

it('rejects an upload that is not a csv', function (): void {
    Livewire::test(ImportablePostsTable::class)
        ->set('importFile', UploadedFile::fake()->create('report.xlsx', 10))
        ->call('processImport')
        ->assertHasErrors('importFile');

    expect(Post::count())->toBe(0);
});

it('rejects an oversized upload', function (): void {
    config()->set('datatable.import_max_size', 1);

    Livewire::test(ImportablePostsTable::class)
        ->set('importFile', UploadedFile::fake()->createWithContent('posts.csv', str_repeat('a,b,c' . PHP_EOL, 60000)))
        ->call('processImport')
        ->assertHasErrors('importFile');

    expect(Post::count())->toBe(0);
});

it('skips rows the mapper declines', function (): void {
    $component = importCsv("title,status,views\n,draft,1\nBeta,draft,2\n");

    expect(Post::pluck('title')->all())->toBe(['Beta']);

    $component->assertSet('importedCount', 1)
        ->assertSet('importSkippedCount', 1);
});
