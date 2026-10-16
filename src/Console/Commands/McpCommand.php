<?php

declare(strict_types=1);

namespace Anil\DataTable\Console\Commands;

use Anil\DataTable\Mcp\InProcessRunner;
use Anil\DataTable\Mcp\Inspector;
use Anil\DataTable\Mcp\McpServer;
use Anil\DataTable\Mcp\SubprocessRunner;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Kernel;

class McpCommand extends Command
{
    protected $signature = 'datatable:mcp
        {--in-process : Inspect in this process (faster, but table edits are not seen until restart)}
        {--timeout=60 : Seconds one inspection subprocess may take}';

    protected $description = 'Serve the DataTable Model Context Protocol server over stdio (Claude Code, Cursor, Copilot, Codex and other MCP clients)';

    public function handle(Inspector $inspector, Kernel $artisan): int
    {
        $runner = $this->option('in-process')
            ? new InProcessRunner($inspector)
            : new SubprocessRunner([PHP_BINARY, base_path('artisan'), 'datatable:inspect'], base_path(), max(5, (int) $this->option('timeout')));

        $scaffold = static function (array $args) use ($artisan): string {
            $parameters = ['name' => $args['name']];
            if (is_string($args['model'] ?? null)) {
                $parameters['--model'] = $args['model'];
            }
            if (($args['force'] ?? false) === true) {
                $parameters['--force'] = true;
            }
            $exit = $artisan->call('make:datatable', $parameters);

            return ($exit === 0 ? 'OK' : "FAILED (exit {$exit})") . "\n" . trim($artisan->output());
        };

        $server = new McpServer($runner, dirname(__DIR__, 3) . '/resources/ai', $scaffold);

        $input = fopen('php://stdin', 'rb');
        $output = fopen('php://stdout', 'wb');
        if ($input === false || $output === false) {
            $this->error('Unable to open stdio streams.');

            return self::FAILURE;
        }

        $server->serve($input, $output);

        return self::SUCCESS;
    }
}
