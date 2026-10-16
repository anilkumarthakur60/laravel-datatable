<?php

declare(strict_types=1);

namespace Anil\DataTable\Mcp;

use JsonException;
use RuntimeException;

/**
 * Runs each inspection in a fresh PHP process (`artisan datatable:inspect`),
 * so the result always reflects the table classes on disk.
 */
final class SubprocessRunner implements InspectorRunnerInterface
{
    /**
     * @param list<string> $command argv prefix, e.g. [PHP_BINARY, 'artisan', 'datatable:inspect']
     */
    public function __construct(
        private array $command,
        private ?string $cwd = null,
        private int $timeoutSeconds = 60,
    ) {}

    public function run(string $operation, array $arguments = []): array
    {
        $argv = [...$this->command, $operation, '--json'];

        if (is_string($arguments['class'] ?? null)) {
            $argv[] = '--class=' . $arguments['class'];
        }
        if (is_string($arguments['filter'] ?? null)) {
            $argv[] = '--filter=' . $arguments['filter'];
        }
        foreach ((array) ($arguments['directories'] ?? []) as $dir) {
            if (is_string($dir)) {
                $argv[] = '--dir=' . $dir;
            }
        }

        $process = @proc_open($argv, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->cwd);

        if (! is_resource($process)) {
            throw new RuntimeException('Could not start inspection process: ' . implode(' ', $argv));
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + $this->timeoutSeconds;

        while (true) {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);

            if (! proc_get_status($process)['running']) {
                $stdout .= (string) stream_get_contents($pipes[1]);
                $stderr .= (string) stream_get_contents($pipes[2]);

                break;
            }

            if (microtime(true) > $deadline) {
                proc_terminate($process, 9);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);

                throw new RuntimeException("Inspection exceeded {$this->timeoutSeconds}s: " . implode(' ', $argv));
            }

            usleep(20_000);
        }

        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);

        if ($exit !== 0) {
            throw new RuntimeException(sprintf("Inspection failed (exit %d)\n%s", $exit, trim($stderr) !== '' ? trim($stderr) : trim($stdout)));
        }

        try {
            $data = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Inspection did not print valid JSON: ' . $e->getMessage() . (trim($stderr) !== '' ? "\nstderr: " . trim($stderr) : ''));
        }

        if (! is_array($data)) {
            throw new RuntimeException('Inspection JSON must be an array.');
        }

        return $data;
    }
}
