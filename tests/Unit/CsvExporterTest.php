<?php

declare(strict_types=1);

use Anil\DataTable\Contracts\Exporter;
use Anil\DataTable\Support\CsvExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The CSV writer is deliberately a plain class with no Livewire dependency, so
 * the byte-level guarantees can be pinned without a component.
 */
function csvOf(array $rows, array $headings = []): string
{
    $exporter = new CsvExporter;

    $handle = fopen('php://memory', 'r+b');
    $exporter->writeTo($handle, $rows, $headings);
    rewind($handle);
    $csv = (string) stream_get_contents($handle);
    fclose($handle);

    return $csv;
}

it('implements the exporter contract', function (): void {
    expect(new CsvExporter)->toBeInstanceOf(Exporter::class);
});

it('advertises its extension and content type', function (): void {
    $exporter = new CsvExporter;

    expect($exporter->extension())->toBe('csv')
        ->and($exporter->contentType())->toBe('text/csv; charset=UTF-8');
});

it('prefixes the characters a spreadsheet evaluates', function (string $value): void {
    expect((new CsvExporter)->neutralizeFormula($value))->toBe("'" . $value);
})->with([
    '=1+1',
    '+1+1',
    '-1+1',
    '@SUM(A1)',
    "\t=1+1",
    "\r=1+1",
    '=cmd|\' /C calc\'!A0',
]);

it('leaves harmless values untouched', function (string $value): void {
    expect((new CsvExporter)->neutralizeFormula($value))->toBe($value);
})->with([
    '',
    'Alice',
    '-12.50',
    '+3',
    '-0',
    '1e5',
    'a=b',
]);

it('does not treat a control-prefixed number as a number', function (): void {
    // is_numeric() accepts leading whitespace, so the numeric exemption must be
    // limited to a leading sign or a TAB-prefixed payload slips through.
    expect((new CsvExporter)->neutralizeFormula("\t1"))->toBe("'\t1");
});

it('writes a BOM, CRLF line endings and RFC 4180 quoting', function (): void {
    $csv = csvOf([['a', 'b,c', 'say "hi"']], ['One', 'Two', 'Three']);

    expect($csv)->toBe("\xEF\xBB\xBFOne,Two,Three\r\na,\"b,c\",\"say \"\"hi\"\"\"\r\n");
});

it('does not corrupt a value ending in a backslash', function (): void {
    $csv = csvOf([['ends with backslash\\']]);

    // With the legacy escape character the trailing backslash escapes the closing
    // quote and every later column of the row shifts.
    $handle = fopen('php://memory', 'r+b');
    fwrite($handle, substr($csv, 3));
    rewind($handle);
    $parsed = fgetcsv($handle, 0, ',', '"', '');
    fclose($handle);

    expect($parsed)->toBe(['ends with backslash\\']);
});

it('honours a single-character delimiter from config and rejects anything else', function (): void {
    config()->set('datatable.csv_delimiter', ';');
    expect((new CsvExporter)->delimiter())->toBe(';');

    config()->set('datatable.csv_delimiter', '||');
    expect((new CsvExporter)->delimiter())->toBe(',');

    config()->set('datatable.csv_delimiter', ['x']);
    expect((new CsvExporter)->delimiter())->toBe(',');
});

it('omits the BOM and converts the payload for a legacy encoding', function (): void {
    config()->set('datatable.csv_encoding', 'ISO-8859-1');

    $csv = csvOf([['Ünicode']]);

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeFalse()
        ->and($csv)->toBe(mb_convert_encoding('Ünicode', 'ISO-8859-1', 'UTF-8') . "\r\n");
});

it('falls back to UTF-8 for an unknown encoding instead of throwing', function (): void {
    config()->set('datatable.csv_encoding', 'KLINGON-1');

    expect(csvOf([['ok']]))->toBe("\xEF\xBB\xBFok\r\n");
});

it('sanitises filenames', function (string $input, string $expected): void {
    expect((new CsvExporter)->filename($input))->toBe($expected);
})->with([
    ['export', 'export.csv'],
    ['export.csv', 'export.csv'],
    ['a/b', 'a-b.csv'],
    ['..\\..\\windows', 'windows.csv'],
    ['', 'export.csv'],
    ['   ', 'export.csv'],
    ['my report 2026', 'my-report-2026.csv'],
]);

it('caps an absurdly long filename', function (): void {
    expect(strlen((new CsvExporter)->filename(str_repeat('a', 4096))))->toBe(104);
});

it('builds a streamed download response with no-store headers', function (): void {
    $response = (new CsvExporter)->export([['a']], ['A'], 'report');

    expect($response)->toBeInstanceOf(StreamedResponse::class)
        ->and($response->headers->get('Content-Type'))->toBe('text/csv; charset=UTF-8')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Content-Disposition'))->toContain('report.csv');
});

it('never materialises the row generator', function (): void {
    $consumed = 0;

    $rows = (function () use (&$consumed): Generator {
        foreach (range(1, 3) as $i) {
            $consumed++;

            yield [(string) $i];
        }
    })();

    $response = (new CsvExporter)->export($rows, ['N'], 'lazy');

    expect($consumed)->toBe(0);

    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();

    expect($consumed)->toBe(3)
        ->and($csv)->toBe("\xEF\xBB\xBFN\r\n1\r\n2\r\n3\r\n");
});
