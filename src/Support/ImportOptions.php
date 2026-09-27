<?php

declare(strict_types=1);

namespace Anil\DataTable\Support;

/**
 * Everything an {@see \Anil\DataTable\Contracts\Importer} needs to know about one
 * import run, so the interface does not grow a parameter every time a knob is added.
 */
final readonly class ImportOptions
{
    /**
     * @param string $delimiter Single-byte field separator; anything else falls back to a comma.
     * @param bool $skipHeader Treat the first non-blank row as a header row.
     * @param int $maxRows Hard cap on the rows processed; 0 or less means no cap.
     * @param int $maxErrors How many per-row errors to keep for reporting; 0 or less keeps none.
     * @param bool $stopOnError Abort the run at the first failing row instead of continuing.
     */
    public function __construct(
        public string $delimiter = ',',
        public bool $skipHeader = true,
        public int $maxRows = 5000,
        public int $maxErrors = 25,
        public bool $stopOnError = false,
    ) {}
}
