<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Symfony\Component\HttpFoundation\Response;

/**
 * Turns an already-flattened result set into a downloadable document.
 *
 * The DataTable component knows how to build the rows; it must not know what a
 * CSV is. Bind an implementation to this interface to ship a different format
 * (XLSX, ODS, JSON) without touching the package:
 *
 * ```php
 * $this->app->bind(\Anil\DataTable\Contracts\Exporter::class, MyXlsxExporter::class);
 * ```
 */
interface Exporter
{
    /** File extension, without the leading dot (e.g. `csv`). */
    public function extension(): string;

    /** Value for the response's Content-Type header. */
    public function contentType(): string;

    /**
     * Build the download response.
     *
     * `$rows` is produced lazily and MUST NOT be materialised into an array:
     * the whole point of the generator is that one row exists at a time.
     *
     * @param iterable<int, array<int, string>> $rows One array of cell strings per record.
     * @param array<int, string> $headings Header labels, already ordered like the cells.
     * @param string $filename Base filename, without an extension.
     */
    public function export(iterable $rows, array $headings, string $filename): Response;
}
