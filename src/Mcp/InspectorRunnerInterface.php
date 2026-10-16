<?php

declare(strict_types=1);

namespace Anil\DataTable\Mcp;

use RuntimeException;

interface InspectorRunnerInterface
{
    /**
     * Run one inspection: 'list' | 'describe' | 'audit' | 'api' | 'config'.
     *
     * @param array<string, mixed> $arguments
     *
     * @throws RuntimeException when the inspection cannot run
     *
     * @return array<string, mixed>|list<mixed>
     */
    public function run(string $operation, array $arguments = []): array;
}
