<?php

declare(strict_types=1);

namespace Anil\DataTable\Support;

use Anil\DataTable\Contracts\Exporter;
use Anil\DataTable\Exceptions\DataTableException;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The only class in the package that knows what a CSV is.
 *
 * Two things here are security-critical rather than cosmetic:
 *
 * 1. **Formula neutralisation.** A cell is not just data to a spreadsheet: Excel,
 *    LibreOffice and Google Sheets evaluate anything starting with `=`, `+`, `-`,
 *    `@`, TAB or CR. Untrusted database content therefore executes on the machine
 *    of whoever opens the export (`=cmd|' /C calc'!A0`, `=IMPORTXML(...)`), which
 *    makes the exporter a privilege boundary between a low-privileged user who can
 *    type into a field and the admin who exports the table.
 * 2. **Explicit `fputcsv()` arguments.** PHP 8.4 deprecates the implicit `$escape`,
 *    and the notice is emitted while the callback writes to `php://output`: i.e.
 *    straight into the bytes of the downloaded file. The legacy default
 *    (`$escape = "\\"`) also corrupts every value ending in a backslash, so the
 *    package could not re-import its own export.
 */
class CsvExporter implements Exporter
{
    /**
     * Leading characters that make a spreadsheet client treat a cell as a formula.
     *
     * @var array<int, string>
     */
    protected const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function extension(): string
    {
        return 'csv';
    }

    public function contentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    /**
     * @param iterable<int, array<int, string>> $rows
     * @param array<int, string> $headings
     */
    public function export(iterable $rows, array $headings, string $filename): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($rows, $headings): void {
                $this->write($rows, $headings);
            },
            $this->filename($filename),
            [
                'Content-Type'  => $this->contentType(),
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma'        => 'no-cache',
            ],
        );
    }

    /**
     * Write the document to `php://output`.
     *
     * Note on memory: this writes one row at a time and never builds the whole
     * document in a PHP variable. When the response is returned from a *Livewire*
     * action it is nevertheless captured whole: Livewire's download effect runs
     * the callback inside `ob_start()` and base64-encodes the result into the JSON
     * response, so the practical ceiling is set by `datatable.max_export_rows`,
     * not by this method. Returned from a plain controller, it does stream.
     *
     * @param iterable<int, array<int, string>> $rows
     * @param array<int, string> $headings
     */
    public function write(iterable $rows, array $headings): void
    {
        $handle = fopen('php://output', 'wb');

        if ($handle === false) {
            throw DataTableException::exportStreamUnavailable();
        }

        try {
            $this->writeTo($handle, $rows, $headings);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Write the document to an already-open stream.
     *
     * @param resource $handle
     * @param iterable<int, array<int, string>> $rows
     * @param array<int, string> $headings
     */
    public function writeTo(mixed $handle, iterable $rows, array $headings): void
    {
        $encoding = $this->encoding();

        // Excel only recognises a UTF-8 file by its BOM. When the user asked for a
        // legacy encoding the BOM would be a lie, so it is omitted.
        if ($encoding === null) {
            fwrite($handle, "\xEF\xBB\xBF");
        }

        $delimiter = $this->delimiter();

        if ($headings !== []) {
            $this->putRow($handle, $headings, $delimiter, $encoding);
        }

        foreach ($rows as $row) {
            $this->putRow($handle, $row, $delimiter, $encoding);
        }
    }

    /**
     * Neutralise CSV/DDE formula injection by prefixing a risky cell with an
     * apostrophe, which every spreadsheet client reads as "this is literal text".
     *
     * Numbers are exempt so `-12.50` stays a number, but only when the leading
     * character is a sign: `is_numeric()` also accepts leading whitespace, and a
     * TAB- or CR-prefixed value has no legitimate numeric reading, so those are
     * always quoted.
     */
    public function neutralizeFormula(string $value): string
    {
        if ($value === '' || ! $this->escapesFormulas()) {
            return $value;
        }

        $first = $value[0];

        if (! in_array($first, static::FORMULA_PREFIXES, true)) {
            return $value;
        }

        if (($first === '-' || $first === '+') && is_numeric($value)) {
            return $value;
        }

        return "'" . $value;
    }

    /**
     * A single-byte delimiter. `fputcsv()` raises a `ValueError` on anything else,
     * and it would do so from inside the streaming callback, after the headers
     * were sent, leaving an orphaned output buffer and a 500. A misconfigured
     * delimiter is not worth an unrecoverable error, so it falls back to a comma.
     */
    public function delimiter(): string
    {
        $configured = config('datatable.csv_delimiter', ',');

        return is_string($configured) && strlen($configured) === 1 ? $configured : ',';
    }

    /**
     * Build a safe download filename.
     *
     * `HeaderUtils::makeDisposition()` throws on a filename containing a path
     * separator, so an unsanitised value is an uncaught 500 rather than a
     * traversal, but it is still a 500 that any client can trigger.
     */
    public function filename(string $base): string
    {
        $extension = $this->extension();
        $base = (string) preg_replace('/\.' . preg_quote($extension, '/') . '$/i', '', trim($base));
        $base = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
        $base = trim($base, '-._');

        if ($base === '') {
            $base = 'export';
        }

        return Str::limit($base, 100, '') . '.' . $extension;
    }

    /**
     * @param resource $handle
     * @param array<int, string> $fields
     */
    protected function putRow(mixed $handle, array $fields, string $delimiter, ?string $encoding): void
    {
        $fields = array_map(
            fn (mixed $field): string => $this->prepareField((string) $field, $encoding),
            array_values($fields),
        );

        // Every argument is explicit on purpose: PHP 8.4 deprecates the implicit
        // $escape, the notice would be written into the download itself, and the
        // legacy "\\" escape breaks any value ending in a backslash. RFC 4180
        // also specifies CRLF, which legacy Excel importers require.
        fputcsv($handle, $fields, $delimiter, '"', '', "\r\n");
    }

    protected function prepareField(string $value, ?string $encoding): string
    {
        $value = $this->neutralizeFormula($value);

        if ($encoding === null) {
            return $value;
        }

        return (string) mb_convert_encoding($value, $encoding, 'UTF-8');
    }

    protected function escapesFormulas(): bool
    {
        return (bool) config('datatable.csv_escape_formulas', true);
    }

    /**
     * The configured output encoding, or null for UTF-8 (which needs no
     * conversion and gets a BOM). Unknown encodings fall back to UTF-8 rather
     * than throwing from inside the response callback.
     */
    protected function encoding(): ?string
    {
        $configured = config('datatable.csv_encoding', 'UTF-8');

        if (! is_string($configured) || trim($configured) === '') {
            return null;
        }

        $configured = strtoupper(trim($configured));

        if (in_array($configured, ['UTF-8', 'UTF8'], true)) {
            return null;
        }

        if (! function_exists('mb_convert_encoding')) {
            return null;
        }

        $supported = array_map('strtoupper', mb_list_encodings());

        return in_array($configured, $supported, true) ? $configured : null;
    }
}
