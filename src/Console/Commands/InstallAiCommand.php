<?php

declare(strict_types=1);

namespace Anil\DataTable\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use LogicException;

/**
 * Install AI-assistant integration into the host project: the datatable skill,
 * a subagent, an instructions block and the MCP server registration, for
 * Claude Code, AGENTS.md readers (Codex …), Cursor and GitHub Copilot.
 *
 * Idempotent: managed blocks are replaced in place; JSON configs are merged.
 */
class InstallAiCommand extends Command
{
    public const MARKER_START = '<!-- datatable:start -->';

    public const MARKER_END = '<!-- datatable:end -->';

    /** @var list<string> */
    public const TARGETS = ['claude', 'agents', 'cursor', 'copilot'];

    protected $signature = 'datatable:install-ai
        {--target=claude,agents : Comma-separated targets: claude, agents, cursor, copilot, or all}
        {--force : Overwrite skill/agent files that were modified locally}';

    protected $description = 'Install the datatable skill, agent, instructions block and MCP server config for AI coding assistants';

    private Filesystem $files;

    private string $source;

    /** @var list<string> */
    private array $written = [];

    public function handle(Filesystem $files): int
    {
        $this->files = $files;
        $this->source = dirname(__DIR__, 3) . '/resources/ai';

        $targets = $this->resolveTargets();
        if ($targets === null) {
            return self::INVALID;
        }

        foreach ($targets as $target) {
            match ($target) {
                'claude'  => $this->installClaude(),
                'agents'  => $this->installAgents(),
                'cursor'  => $this->installCursor(),
                'copilot' => $this->installCopilot(),
                default   => throw new LogicException("Unhandled target {$target}"),
            };
        }

        $this->newLine();
        $this->components->info('AI assistant integration installed for: ' . implode(', ', $targets));
        foreach ($this->written as $path) {
            $this->components->bulletList([$path]);
        }
        $this->newLine();
        $this->line('  The MCP server runs with <comment>php artisan datatable:mcp</comment> (stdio). Restart your editor/agent so it picks up the new config.');
        $this->line('  Re-run this command after upgrading the package to refresh the guidance.');

        return self::SUCCESS;
    }

    /** @return list<string>|null */
    private function resolveTargets(): ?array
    {
        $option = $this->option('target');
        $raw = is_string($option) ? $option : 'claude,agents';
        $targets = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($raw))))));

        if (in_array('all', $targets, true)) {
            return self::TARGETS;
        }
        $unknown = array_diff($targets, self::TARGETS);
        if ($unknown !== []) {
            $this->components->error('Unknown target(s): ' . implode(', ', $unknown) . '. Valid: ' . implode(', ', self::TARGETS) . ', all');

            return null;
        }

        return $targets === [] ? ['claude', 'agents'] : $targets;
    }

    private function installClaude(): void
    {
        $this->copyDirectory("{$this->source}/skills/datatable", $this->basePath('.claude/skills/datatable'));
        $this->copyFile("{$this->source}/agents/datatable.md", $this->basePath('.claude/agents/datatable.md'));
        $this->mergeMcpJson($this->basePath('.mcp.json'), 'mcpServers');
        $this->writeManagedBlock($this->basePath('CLAUDE.md'));
    }

    private function installAgents(): void
    {
        $this->copyDirectory("{$this->source}/skills/datatable", $this->basePath('.agents/skills/datatable'));
        $this->writeManagedBlock($this->basePath('AGENTS.md'));
    }

    private function installCursor(): void
    {
        $body = $this->instructionsBlock();
        $rule = <<<MDC
        ---
        description: Building Livewire DataTables with anil/datatable (columns, filters, actions, security model, inline editing, export/import)
        globs: ["app/Livewire/**/*.php", "app/Models/**/*.php", "app/Policies/**/*.php", "resources/views/**/*.blade.php", "config/datatable.php"]
        alwaysApply: false
        ---

        {$body}
        MDC;

        $this->putFile($this->basePath('.cursor/rules/datatable.mdc'), $rule);
        $this->copyDirectory("{$this->source}/skills/datatable", $this->basePath('.cursor/skills/datatable'));
        $this->mergeMcpJson($this->basePath('.cursor/mcp.json'), 'mcpServers');
    }

    private function installCopilot(): void
    {
        $this->writeManagedBlock($this->basePath('.github/copilot-instructions.md'));
        $this->mergeMcpJson($this->basePath('.vscode/mcp.json'), 'servers', vscode: true);
    }

    private function copyDirectory(string $from, string $to): void
    {
        foreach ($this->files->allFiles($from) as $file) {
            $this->copyFile($file->getPathname(), $to . '/' . $file->getRelativePathname());
        }
    }

    private function copyFile(string $from, string $to): void
    {
        $content = $this->files->get($from);

        if ($this->files->exists($to) && ! $this->option('force')) {
            if ($this->files->get($to) === $content) {
                return;
            }
            $this->components->warn("Skipped {$this->relative($to)} (differs locally: use --force to overwrite)");

            return;
        }

        $this->putFile($to, $content);
    }

    private function putFile(string $path, string $content): void
    {
        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);
        $this->written[] = $this->relative($path);
    }

    private function writeManagedBlock(string $path): void
    {
        $block = self::MARKER_START . "\n" . $this->instructionsBlock() . "\n" . self::MARKER_END;
        $existing = $this->files->exists($path) ? $this->files->get($path) : '';
        $pattern = '/' . preg_quote(self::MARKER_START, '/') . '.*?' . preg_quote(self::MARKER_END, '/') . '/s';

        $updated = preg_match($pattern, $existing) === 1
            ? (string) preg_replace($pattern, $block, $existing, 1)
            : ($existing === '' ? $block . "\n" : rtrim($existing) . "\n\n" . $block . "\n");

        if ($updated !== $existing) {
            $this->putFile($path, $updated);
        }
    }

    private function mergeMcpJson(string $path, string $key, bool $vscode = false): void
    {
        $config = [];
        if ($this->files->exists($path)) {
            $decoded = json_decode($this->files->get($path), true);
            if (! is_array($decoded)) {
                $this->components->warn("Skipped {$this->relative($path)} (not valid JSON: add the server manually, see resources/ai/mcp.json)");

                return;
            }
            $config = $decoded;
        }

        $servers = is_array($config[$key] ?? null) ? $config[$key] : [];
        $entry = ['command' => 'php', 'args' => ['artisan', 'datatable:mcp']];
        if ($vscode) {
            $entry = ['type' => 'stdio'] + $entry;
        }
        if (($servers['datatable'] ?? null) === $entry) {
            return;
        }

        $servers['datatable'] = $entry;
        $config[$key] = $servers;

        $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $this->components->warn("Could not encode {$this->relative($path)}");

            return;
        }

        $this->putFile($path, $json . "\n");
    }

    private function instructionsBlock(): string
    {
        return trim($this->files->get("{$this->source}/AGENTS.md"));
    }

    private function basePath(string $path): string
    {
        return $this->laravel->basePath($path);
    }

    private function relative(string $path): string
    {
        return ltrim(Str::after($path, $this->laravel->basePath()), '/\\');
    }
}
