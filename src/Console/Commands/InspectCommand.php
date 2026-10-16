<?php

declare(strict_types=1);

namespace Anil\DataTable\Console\Commands;

use Anil\DataTable\Mcp\InProcessRunner;
use Anil\DataTable\Mcp\Inspector;
use Illuminate\Console\Command;
use Throwable;

/**
 * Prints one inspection as JSON. Run by `datatable:mcp` in a fresh process per
 * call so the answer reflects the table classes on disk. Hidden from `artisan list`.
 */
class InspectCommand extends Command
{
    protected $signature = 'datatable:inspect
        {operation : list | describe | audit | api | config}
        {--class= : Table class for describe/audit}
        {--filter= : Class-name filter for api}
        {--dir=* : Directories to scan for list}
        {--json : Print JSON (always on; kept for explicitness)}';

    protected $description = 'Inspect DataTable components (used by datatable:mcp)';

    protected $hidden = true;

    public function handle(Inspector $inspector): int
    {
        $operation = (string) $this->argument('operation');
        $class = $this->option('class');
        $filter = $this->option('filter');
        $dirs = array_values(array_filter((array) $this->option('dir'), 'is_string'));

        try {
            $result = (new InProcessRunner($inspector))->run($operation, [
                'class'       => is_string($class) ? $class : null,
                'filter'      => is_string($filter) ? $filter : null,
                'directories' => $dirs,
            ]);
        } catch (Throwable $e) {
            // stdout must stay pure JSON for the parent process; report on stderr.
            fwrite(STDERR, $e::class . ': ' . $e->getMessage() . PHP_EOL);

            return self::FAILURE;
        }

        $this->output->writeln((string) json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        return self::SUCCESS;
    }
}
