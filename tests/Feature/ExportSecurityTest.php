<?php

declare(strict_types=1);

use Anil\DataTable\Tests\Fixtures\Csv;
use Anil\DataTable\Tests\Fixtures\ExportablePostsTable;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Anil\DataTable\Tests\Fixtures\ScopedPostsTable;
use Livewire\Livewire;

/**
 * The export is a privilege boundary: whatever a low-privileged user can type
 * into a field ends up in a file an administrator opens on their own machine.
 * A spreadsheet evaluates cells, so "just data" is not just data.
 */
it('neutralises a DDE command payload', function (): void {
    Post::forceCreate(['title' => "=cmd|' /C calc'!A0", 'status' => 'draft', 'views' => 1]);

    $rows = Csv::rows(Csv::bytes(Livewire::test(PostsTable::class)->call('exportCsv')));

    expect($rows[1][0])->toBe("'=cmd|' /C calc'!A0");
});

it('neutralises every leading character a spreadsheet treats as a formula', function (): void {
    $payloads = [
        '=1+1',
        '+HYPERLINK("http://evil.test","click")',
        '-2+3',
        '@SUM(A1:A9)',
        "\tTAB",
        "\rCR",
    ];

    foreach ($payloads as $payload) {
        Post::forceCreate(['title' => $payload, 'status' => 'draft', 'views' => 1]);
    }

    $rows = Csv::rows(Csv::bytes(Livewire::test(PostsTable::class)->call('exportCsv')));
    array_shift($rows);

    expect($rows)->toHaveCount(count($payloads));

    foreach ($rows as $index => $row) {
        expect($row[0])->toBe("'" . $payloads[$index]);
    }
});

it('leaves negative and positive numbers alone', function (): void {
    foreach (['-12.50', '+3', '-0', '12.50'] as $number) {
        Post::forceCreate(['title' => $number, 'status' => 'draft', 'views' => 1]);
    }

    $rows = Csv::rows(Csv::bytes(Livewire::test(PostsTable::class)->call('exportCsv')));

    expect([$rows[1][0], $rows[2][0], $rows[3][0], $rows[4][0]])
        ->toBe(['-12.50', '+3', '-0', '12.50']);
});

it('neutralises a hostile column label in the header row', function (): void {
    $rows = Csv::rows(Csv::bytes(
        Livewire::test(ExportablePostsTable::class)
            ->set('titleLabel', '=IMPORTXML("http://evil.test","//a")')
            ->call('exportCsv'),
    ));

    expect($rows[0][0])->toBe('\'=IMPORTXML("http://evil.test","//a")');
});

it('can be opted out of, but only explicitly', function (): void {
    Post::forceCreate(['title' => '=1+1', 'status' => 'draft', 'views' => 1]);

    config()->set('datatable.csv_escape_formulas', false);

    $rows = Csv::rows(Csv::bytes(Livewire::test(PostsTable::class)->call('exportCsv')));

    expect($rows[1][0])->toBe('=1+1');
});

it('exports only rows inside the table query scope', function (): void {
    Post::forceCreate(['title' => 'Published', 'status' => 'published', 'views' => 1]);
    Post::forceCreate(['title' => 'Draft', 'status' => 'draft', 'views' => 1]);

    $rows = Csv::rows(Csv::bytes(Livewire::test(ScopedPostsTable::class)->call('exportCsv')));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('Published');
});

it('refuses to export when canExport() denies', function (): void {
    // Livewire renders an AuthorizationException as a 403 rather than letting it
    // escape the action, so the assertion is on the response, not the exception.
    Livewire::test(ExportablePostsTable::class)
        ->set('allowExport', false)
        ->call('exportCsv')
        ->assertForbidden()
        ->assertNoFileDownloaded();
});

it('refuses to export when export_enabled is off', function (): void {
    config()->set('datatable.export_enabled', false);

    Livewire::test(PostsTable::class)
        ->call('exportCsv')
        ->assertForbidden()
        ->assertNoFileDownloaded();
});

it('sanitises a filename that would otherwise throw from the response', function (): void {
    // A path separator makes HeaderUtils::makeDisposition() throw, i.e. a 500 on
    // an endpoint any client can reach.
    $component = Livewire::test(ExportablePostsTable::class)
        ->set('baseFilename', '../../etc/passwd')
        ->call('exportCsv');

    expect(Csv::filename($component))->toBe('etc-passwd.csv');
});

it('does not expose the value caster as a livewire action', function (): void {
    expect((new ReflectionMethod(PostsTable::class, 'castValueForCsv'))->isPublic())->toBeFalse()
        ->and((new ReflectionMethod(PostsTable::class, 'exportRows'))->isPublic())->toBeFalse();
});
