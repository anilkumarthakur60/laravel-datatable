<?php

declare(strict_types=1);

namespace Anil\DataTable\Support;

/**
 * The outcome of one import run.
 *
 * A structured result is what makes partial failure reportable: the previous
 * all-or-nothing design threw away every good row because of one bad one, and
 * the only thing the user saw was a raw `QueryException` message.
 */
final readonly class ImportResult
{
    /**
     * @param int $imported Rows written.
     * @param int $skipped Rows the mapper declined, plus blank lines.
     * @param int $failed Rows that raised an error (may exceed count($errors)).
     * @param array<int, array{line: int, message: string}> $errors Presentation-safe per-row errors, capped.
     * @param bool $truncated Whether the row cap stopped the run early.
     */
    public function __construct(
        public int $imported = 0,
        public int $skipped = 0,
        public int $failed = 0,
        public array $errors = [],
        public bool $truncated = false,
    ) {}

    public function hasFailures(): bool
    {
        return $this->failed > 0;
    }

    public function successful(): bool
    {
        return $this->failed === 0 && ! $this->truncated;
    }
}
