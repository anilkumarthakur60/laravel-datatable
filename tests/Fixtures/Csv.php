<?php

declare(strict_types=1);

namespace Anil\DataTable\Tests\Fixtures;

use Illuminate\Http\UploadedFile;

/**
 * Helpers for asserting against the *bytes a user would actually receive*.
 *
 * Livewire's download effect base64-encodes the whole response body into its JSON
 * response, so decoding that field is the only way to test what lands in the
 * spreadsheet, which is where formula injection, a stray deprecation notice or a
 * broken escape character would do their damage.
 */
final class Csv
{
    /** The decoded bytes of the file the component offered for download. */
    public static function bytes(mixed $component): string
    {
        $encoded = data_get($component->effects, 'download.content');

        if (! is_string($encoded)) {
            return '';
        }

        return (string) base64_decode($encoded, true);
    }

    /**
     * Parse a CSV document with the same dialect the exporter writes.
     *
     * @return array<int, array<int, string|null>>
     */
    public static function rows(string $csv, string $delimiter = ','): array
    {
        $csv = (string) preg_replace('/^\xEF\xBB\xBF/', '', $csv);

        $handle = fopen('php://memory', 'r+b');

        if ($handle === false) {
            return [];
        }

        fwrite($handle, $csv);
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($row !== [null]) {
                $rows[] = $row;
            }
        }

        fclose($handle);

        return $rows;
    }

    /** A fake CSV upload, ready for `->set('importFile', ...)`. */
    public static function upload(string $content, string $name = 'posts.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** Name of the file the download effect advertised. */
    public static function filename(mixed $component): string
    {
        return (string) data_get($component->effects, 'download.name');
    }
}
