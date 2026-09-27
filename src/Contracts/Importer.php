<?php

declare(strict_types=1);

namespace Anil\DataTable\Contracts;

use Anil\DataTable\Support\ImportOptions;
use Anil\DataTable\Support\ImportResult;
use Closure;

/**
 * Parses an uploaded document into rows and hands each one to a persister.
 *
 * The implementation owns *parsing* only: file format, encoding, header
 * normalisation, blank lines, the row cap and per-row error collection. It never
 * decides what a row means: authorization, mapping, validation and persistence
 * all live in the component, behind the `$persist` closure.
 *
 * Bind an implementation to this interface to support another format:
 *
 * ```php
 * $this->app->bind(\Anil\DataTable\Contracts\Importer::class, MyXlsxImporter::class);
 * ```
 */
interface Importer
{
    /**
     * @param resource $stream Readable stream of the uploaded document.
     * @param Closure(array<int, string|null>, int, array<int, string>): bool $persist Returns true when the row was written, false when skipped; throwing marks the row failed.
     */
    public function import(mixed $stream, Closure $persist, ImportOptions $options): ImportResult;
}
