<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Csv;
use Anil\DataTable\Tests\Fixtures\ExportablePostsTable;
use Anil\DataTable\Tests\Fixtures\ExportFlagsPostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Author;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Renderless;
use Livewire\Livewire;

/**
 * The export had zero tests, which is how formula injection, a PHP 8.4
 * deprecation written into the downloaded bytes, and a silent `false` → `''`
 * conversion all shipped together.
 *
 * Every assertion here is against the decoded download, not against internal
 * state: the file is the product.
 */
function exportPostsTable(array $state = []): string
{
    $component = Livewire::test(PostsTable::class);

    foreach ($state as $property => $value) {
        $component->set($property, $value);
    }

    return Csv::bytes($component->call('exportCsv'));
}

it('starts with a UTF-8 BOM and uses CRLF line endings', function (): void {
    Post::forceCreate(['title' => 'First', 'status' => 'draft', 'views' => 1]);

    $csv = exportPostsTable();

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain("\r\n");
});

it('writes the header row from the column labels', function (): void {
    expect(Csv::rows(exportPostsTable())[0])->toBe(['Title', 'Status', 'Views', 'Author']);
});

it('contains no PHP deprecation or warning text', function (): void {
    Post::forceCreate(['title' => 'Backslash \\', 'status' => 'draft', 'views' => 1]);

    $csv = exportPostsTable();

    expect($csv)->not->toContain('Deprecated:')
        ->and($csv)->not->toContain('Warning:')
        ->and($csv)->not->toContain('fputcsv');
});

it('round-trips values containing backslashes and quotes', function (): void {
    $title = 'C:\\exports\\ "quoted" \\';

    Post::forceCreate(['title' => $title, 'status' => 'draft', 'views' => 1]);

    expect(Csv::rows(exportPostsTable())[1][0])->toBe($title);
});

it('exports one row per record with the visible columns', function (): void {
    $author = Author::forceCreate(['name' => 'Ada']);

    Post::forceCreate(['title' => 'One', 'status' => 'draft', 'views' => 7, 'author_id' => $author->getKey()]);
    Post::forceCreate(['title' => 'Two', 'status' => 'published', 'views' => 9, 'author_id' => $author->getKey()]);

    $rows = Csv::rows(exportPostsTable());

    expect($rows)->toHaveCount(3)
        ->and($rows[1])->toBe(['One', 'draft', '7', 'Ada'])
        ->and($rows[2])->toBe(['Two', 'published', '9', 'Ada']);
});

it('respects the active search', function (): void {
    Post::forceCreate(['title' => 'Keep me', 'status' => 'draft', 'views' => 1]);
    Post::forceCreate(['title' => 'Drop me', 'status' => 'draft', 'views' => 1]);

    $rows = Csv::rows(exportPostsTable(['search' => 'Keep']));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('Keep me');
});

it('respects the active filters', function (): void {
    Post::forceCreate(['title' => 'Published', 'status' => 'published', 'views' => 1]);
    Post::forceCreate(['title' => 'Draft', 'status' => 'draft', 'views' => 1]);

    $rows = Csv::rows(exportPostsTable(['activeFilters' => ['status' => 'published']]));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('Published');
});

it('respects the active sort', function (): void {
    Post::forceCreate(['title' => 'B', 'status' => 'draft', 'views' => 1]);
    Post::forceCreate(['title' => 'A', 'status' => 'draft', 'views' => 2]);

    $rows = Csv::rows(exportPostsTable(['sortColumn' => 'title', 'sortDirection' => 'asc']));

    expect([$rows[1][0], $rows[2][0]])->toBe(['A', 'B']);
});

it('excludes columns the user toggled off', function (): void {
    Post::forceCreate(['title' => 'One', 'status' => 'draft', 'views' => 1]);

    $rows = Csv::rows(Csv::bytes(
        Livewire::test(PostsTable::class)
            ->call('toggleColumn', 'status')
            ->call('exportCsv'),
    ));

    expect($rows[0])->toBe(['Title', 'Views', 'Author'])
        ->and($rows[1])->toBe(['One', '1', '']);
});

it('caps the exported rows at max_export_rows', function (): void {
    foreach (range(1, 12) as $i) {
        Post::forceCreate(['title' => "Post {$i}", 'status' => 'draft', 'views' => $i]);
    }

    config()->set('datatable.max_export_rows', 5);
    // Chunk smaller than the cap, so the cap has to survive chunk boundaries.
    config()->set('datatable.export_chunk_size', 2);

    expect(Csv::rows(exportPostsTable()))->toHaveCount(6);
});

it('treats a non-positive max_export_rows as no cap rather than exporting a header only', function (): void {
    foreach (range(1, 4) as $i) {
        Post::forceCreate(['title' => "Post {$i}", 'status' => 'draft', 'views' => $i]);
    }

    config()->set('datatable.max_export_rows', 0);

    expect(Csv::rows(exportPostsTable()))->toHaveCount(5);
});

it('neither duplicates nor drops rows when sorting by a non-unique column', function (): void {
    foreach (range(1, 40) as $i) {
        Post::forceCreate(['title' => "Post {$i}", 'status' => 'draft', 'views' => 1]);
    }

    config()->set('datatable.export_chunk_size', 7);

    $rows = Csv::rows(exportPostsTable(['sortColumn' => 'status', 'sortDirection' => 'asc']));
    array_shift($rows);

    $titles = array_map(static fn (array $row): string => (string) $row[0], $rows);

    expect($titles)->toHaveCount(40)
        ->and(array_unique($titles))->toHaveCount(40);
});

it('eager-loads relation columns instead of querying once per row', function (): void {
    $author = Author::forceCreate(['name' => 'Ada']);

    foreach (range(1, 25) as $i) {
        Post::forceCreate(['title' => "Post {$i}", 'status' => 'draft', 'views' => 1, 'author_id' => $author->getKey()]);
    }

    config()->set('datatable.export_chunk_size', 100);

    $component = Livewire::test(PostsTable::class);

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    // exportCsv() is renderless, so these are the export's own queries only.
    $component->call('exportCsv');

    expect($queries)->toBeLessThanOrEqual(4);
});

it('honours a configured single-character delimiter', function (): void {
    Post::forceCreate(['title' => 'One', 'status' => 'draft', 'views' => 1]);

    config()->set('datatable.csv_delimiter', ';');

    $csv = exportPostsTable();

    expect($csv)->toContain('Title;Status;Views;Author')
        ->and(Csv::rows($csv, ';')[1][0])->toBe('One');
});

it('falls back to a comma when the configured delimiter is not a single character', function (): void {
    Post::forceCreate(['title' => 'One', 'status' => 'draft', 'views' => 1]);

    config()->set('datatable.csv_delimiter', '||');

    expect(Csv::rows(exportPostsTable())[0])->toBe(['Title', 'Status', 'Views', 'Author']);
});

it('exports every value shape without losing data', function (): void {
    Post::forceCreate(['title' => 'Shapes', 'status' => 'draft', 'views' => 1, 'is_published' => false]);

    $rows = Csv::rows(Csv::bytes(Livewire::test(ExportablePostsTable::class)->call('exportCsv')));

    expect($rows[1])->toBe([
        'Shapes',
        '0',                        // false, not an empty cell indistinguishable from NULL
        'red, green',               // Collection
        'a, b, c',                  // nested list, flattened rather than "Array, Array"
        '{"first":"A","last":"B"}', // associative array keeps its keys
        '2026-08-20 13:45:00',
        '',                         // null
    ]);
});

it('names the download from the export filename', function (): void {
    expect(Csv::filename(Livewire::test(PostsTable::class)->call('exportCsv')))->toBe('export.csv');
});

it('is renderless so the export does not re-run the paginator', function (): void {
    $attributes = (new ReflectionMethod(PostsTable::class, 'exportCsv'))->getAttributes(Renderless::class);

    expect($attributes)->not->toBeEmpty();
});

it('lets a column\'s exportable flag override its on-screen visibility', function (): void {
    Post::forceCreate(['title' => 'First', 'status' => 'draft', 'views' => 7]);

    $csv = Csv::bytes(Livewire::test(ExportFlagsPostsTable::class)->call('exportCsv'));
    $rows = Csv::rows($csv);

    expect($rows[0])->toBe(['Title', 'Views'])
        ->and($rows[1])->toBe(['First', '7']);
});
