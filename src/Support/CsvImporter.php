<?php

declare(strict_types=1);

namespace Anil\DataTable\Support;

use Anil\DataTable\Contracts\Importer;
use Anil\DataTable\Exceptions\DataTableException;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * CSV parsing for imports: the mirror image of {@see CsvExporter}.
 *
 * The awkward parts of real-world CSV all live here, because every one of them
 * used to abort an entire import:
 *
 * - `fgetcsv()` returns `[null]` for a blank line, not `false`, so one stray
 *   newline from Excel reached the mapper and rolled back every good row.
 * - The UTF-8 BOM this package writes on export was never stripped on import, so
 *   the package could not read its own file back.
 * - PHP 8.4 deprecates the implicit `$escape`; one notice per line, and the
 *   legacy `"\\"` default parses differently from what the exporter writes.
 * - A short row raised "Undefined array key" inside the developer's mapper; a
 *   duplicated header made a header→value map ambiguous.
 *
 * Per-row failures are contained: each row is handed to `$persist` on its own, and
 * a throw is recorded as a presentation-safe message against its line number
 * instead of taking the batch down.
 */
class CsvImporter implements Importer
{
    /**
     * @param resource $stream
     * @param Closure(array<int, string|null>, int, array<int, string>): bool $persist
     */
    public function import(mixed $stream, Closure $persist, ImportOptions $options): ImportResult
    {
        if (! is_resource($stream)) {
            throw DataTableException::importFileUnreadable(static::class);
        }

        // A remote-disk stream (S3/GCS) is not always seekable, and the BOM probe
        // has to be able to put back the bytes it read.
        $buffered = $this->isSeekable($stream) ? null : $this->bufferStream($stream);
        $stream = $buffered ?? $stream;

        try {
            return $this->read($stream, $persist, $options);
        } finally {
            if (is_resource($buffered)) {
                fclose($buffered);
            }
        }
    }

    /**
     * @param resource $stream
     * @param Closure(array<int, string|null>, int, array<int, string>): bool $persist
     */
    protected function read(mixed $stream, Closure $persist, ImportOptions $options): ImportResult
    {
        $this->skipByteOrderMark($stream);

        $delimiter = strlen($options->delimiter) === 1 ? $options->delimiter : ',';

        /** @var array<int, string> $headers */
        $headers = [];
        $headerConsumed = ! $options->skipHeader;

        $line = 0;
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $truncated = false;

        /** @var array<int, array{line: int, message: string}> $errors */
        $errors = [];

        // Every argument is explicit: PHP 8.4 deprecates the implicit $escape (one
        // notice per line of the file), and '' is the escape the exporter writes
        // with, so the two halves of the package agree.
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if ($this->isBlankRow($row)) {
                $skipped++;

                continue;
            }

            if (! $headerConsumed) {
                $headers = $this->normaliseHeaders($row);
                $headerConsumed = true;

                continue;
            }

            if ($options->maxRows > 0 && ($imported + $failed) >= $options->maxRows) {
                $truncated = true;

                break;
            }

            try {
                if ($persist($this->normaliseRow($row, count($headers)), $line, $headers)) {
                    $imported++;
                } else {
                    $skipped++;
                }
            } catch (DataTableException $e) {
                // A misconfiguration, not a bad row: it would fail identically for
                // every remaining line, so it must surface once and loudly.
                throw $e;
            } catch (Throwable $e) {
                $failed++;

                if (count($errors) < max(0, $options->maxErrors)) {
                    $errors[] = ['line' => $line, 'message' => $this->safeMessage($e)];
                }

                if (! $e instanceof ValidationException) {
                    report($e);
                }

                if ($options->stopOnError) {
                    break;
                }
            }
        }

        return new ImportResult(
            imported: $imported,
            skipped: $skipped,
            failed: $failed,
            errors: $errors,
            truncated: $truncated,
        );
    }

    /**
     * Consume a leading UTF-8 BOM so the first header cell is `name` and not
     * `"\xEF\xBB\xBFname"`; otherwise any mapper that keys on header names misses
     * the first column of every file this package exported.
     *
     * @param resource $stream
     */
    protected function skipByteOrderMark(mixed $stream): void
    {
        if (fread($stream, 3) !== "\xEF\xBB\xBF") {
            rewind($stream);
        }
    }

    /** @param resource $stream */
    protected function isSeekable(mixed $stream): bool
    {
        return stream_get_meta_data($stream)['seekable'];
    }

    /**
     * Copy a non-seekable stream into a seekable one. `php://temp` keeps small
     * files in memory and spills larger ones to disk, so this stays bounded.
     *
     * @param resource $stream
     *
     * @return resource
     */
    protected function bufferStream(mixed $stream): mixed
    {
        $buffer = fopen('php://temp', 'w+b');

        if ($buffer === false) {
            throw DataTableException::importFileUnreadable(static::class);
        }

        stream_copy_to_stream($stream, $buffer);
        rewind($buffer);

        return $buffer;
    }

    /**
     * `fgetcsv()` yields `[null]` for a blank line. Rows that are entirely empty
     * carry no data either way, so both are skipped rather than mapped.
     *
     * @param array<int, string|null> $row
     */
    protected function isBlankRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Make the header row usable as a lookup: trim, drop a stray BOM, name the
     * blanks, and disambiguate duplicates so `column => index` is well-defined.
     *
     * @param array<int, string|null> $row
     *
     * @return array<int, string>
     */
    protected function normaliseHeaders(array $row): array
    {
        /** @var array<int, string> $headers */
        $headers = [];

        /** @var array<string, int> $seen */
        $seen = [];

        foreach (array_values($row) as $index => $value) {
            $name = trim(str_replace("\xEF\xBB\xBF", '', (string) $value));

            if ($name === '') {
                $name = 'column_' . ($index + 1);
            }

            if (isset($seen[$name])) {
                $seen[$name]++;
                $name .= '_' . $seen[$name];
            } else {
                $seen[$name] = 1;
            }

            $headers[] = $name;
        }

        return $headers;
    }

    /**
     * Pad a short row out to the header width so `$row[3]` in a mapper cannot
     * raise "Undefined array key". Extra cells are kept: silently dropping data
     * is worse than handing the mapper more than it asked for.
     *
     * @param array<int, string|null> $row
     *
     * @return array<int, string|null>
     */
    protected function normaliseRow(array $row, int $width): array
    {
        $row = array_values($row);

        return count($row) >= $width ? $row : array_pad($row, $width, null);
    }

    /**
     * A message that can be shown to the person who uploaded the file.
     *
     * `QueryException::getMessage()` contains the SQL *and its bindings*: other
     * rows' values, the schema, the connection name, so it can never reach the
     * browser. Validation messages are developer-authored and safe to show.
     */
    protected function safeMessage(Throwable $e): string
    {
        if ($e instanceof ValidationException) {
            return $this->message(
                'import_row_invalid',
                ['error' => (string) $e->validator->errors()->first()],
                'Invalid row: :error',
            );
        }

        if ($e instanceof UniqueConstraintViolationException) {
            return $this->message('import_row_duplicate', [], 'This record already exists.');
        }

        return $this->message('import_row_failed', [], 'This row could not be imported.');
    }

    /**
     * Translate, but never render a raw translation key at the user.
     *
     * The package's language file is published and may lag behind the code, so a
     * missing key falls back to the English text supplied at the call site.
     *
     * @param array<string, string> $replace
     */
    protected function message(string $key, array $replace, string $fallback): string
    {
        $id = 'datatable::datatable.' . $key;

        if (Lang::has($id)) {
            return (string) __($id, $replace);
        }

        $substitutions = [];

        foreach ($replace as $name => $value) {
            $substitutions[':' . $name] = $value;
        }

        return strtr($fallback, $substitutions);
    }
}
