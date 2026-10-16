<?php

declare(strict_types=1);

namespace Anil\DataTable\Mcp;

use RuntimeException;

/**
 * Runs inspections in the current process. Fast, but PHP cannot reload a
 * class that is already loaded, so table edits made while the MCP server is
 * running are not seen until it restarts.
 */
final class InProcessRunner implements InspectorRunnerInterface
{
    public function __construct(private Inspector $inspector) {}

    public function run(string $operation, array $arguments = []): array
    {
        $class = is_string($arguments['class'] ?? null) ? ltrim($arguments['class'], '\\') : '';

        return match ($operation) {
            'list'     => $this->inspector->listTables(is_array($arguments['directories'] ?? null) ? array_values(array_filter($arguments['directories'], 'is_string')) : []),
            'describe' => $this->inspector->describe($class),
            'audit'    => $this->inspector->audit($class),
            'api'      => $this->inspector->apiReference(is_string($arguments['filter'] ?? null) ? $arguments['filter'] : null),
            'config'   => (array) config('datatable', []),
            default    => throw new RuntimeException("Unknown inspection: {$operation}"),
        };
    }
}
