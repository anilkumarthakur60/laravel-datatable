<?php

declare(strict_types=1);

use Anil\DataTable\Console\Commands\InstallAiCommand;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    $this->project = sys_get_temp_dir() . '/dt-install-ai-' . bin2hex(random_bytes(4));
    (new Filesystem)->ensureDirectoryExists($this->project);
    $this->app->setBasePath($this->project);
});

afterEach(function (): void {
    (new Filesystem)->deleteDirectory($this->project);
});

function dtInstallAi(string ...$args): int
{
    return Artisan::call('datatable:install-ai', $args === [] ? [] : ['--target' => implode(',', $args)]);
}

it('installs the claude and agents targets by default', function (): void {
    expect(dtInstallAi())->toBe(0);

    foreach ([
        '.claude/skills/datatable/SKILL.md',
        '.claude/skills/datatable/references/security.md',
        '.claude/agents/datatable.md',
        '.mcp.json',
        'CLAUDE.md',
        '.agents/skills/datatable/SKILL.md',
        'AGENTS.md',
    ] as $path) {
        expect(file_exists($this->project . '/' . $path))->toBeTrue("missing {$path}");
    }

    expect(file_exists($this->project . '/.cursor/mcp.json'))->toBeFalse()
        ->and(file_exists($this->project . '/.github/copilot-instructions.md'))->toBeFalse();
});

it('installs every target with "all"', function (): void {
    expect(Artisan::call('datatable:install-ai', ['--target' => 'all']))->toBe(0);

    foreach ([
        '.cursor/rules/datatable.mdc',
        '.cursor/skills/datatable/SKILL.md',
        '.cursor/mcp.json',
        '.github/copilot-instructions.md',
        '.vscode/mcp.json',
    ] as $path) {
        expect(file_exists($this->project . '/' . $path))->toBeTrue("missing {$path}");
    }
});

it('rejects an unknown target and writes nothing', function (): void {
    expect(Artisan::call('datatable:install-ai', ['--target' => 'vim']))->toBe(2)
        ->and(file_exists($this->project . '/AGENTS.md'))->toBeFalse();
});

it('ships a skill and an agent with valid frontmatter', function (): void {
    dtInstallAi('claude');

    foreach (['.claude/skills/datatable/SKILL.md', '.claude/agents/datatable.md'] as $path) {
        $body = (string) file_get_contents($this->project . '/' . $path);

        expect($body)->toStartWith("---\nname: datatable\n")
            ->and($body)->toMatch('/^description: .{40,}$/m');
    }
});

it('registers an MCP server that points at a command that exists', function (): void {
    Artisan::call('datatable:install-ai', ['--target' => 'all']);

    $claude = json_decode((string) file_get_contents($this->project . '/.mcp.json'), true);
    $cursor = json_decode((string) file_get_contents($this->project . '/.cursor/mcp.json'), true);
    $vscode = json_decode((string) file_get_contents($this->project . '/.vscode/mcp.json'), true);

    $entry = ['command' => 'php', 'args' => ['artisan', 'datatable:mcp']];

    expect($claude['mcpServers']['datatable'])->toBe($entry)
        ->and($cursor['mcpServers']['datatable'])->toBe($entry)
        // VS Code uses a different top-level key and requires an explicit transport.
        ->and($vscode['servers']['datatable'])->toBe(['type' => 'stdio'] + $entry)
        ->and(array_key_exists('datatable:mcp', Artisan::all()))->toBeTrue();
});

it('is idempotent: a second run changes nothing', function (): void {
    Artisan::call('datatable:install-ai', ['--target' => 'all']);

    $snapshot = static function (string $root): array {
        $out = [];
        foreach ((new Filesystem)->allFiles($root, true) as $file) {
            $out[$file->getRelativePathname()] = md5_file($file->getPathname());
        }
        ksort($out);

        return $out;
    };

    $first = $snapshot($this->project);
    Artisan::call('datatable:install-ai', ['--target' => 'all']);

    expect($snapshot($this->project))->toBe($first)
        ->and(substr_count((string) file_get_contents($this->project . '/AGENTS.md'), InstallAiCommand::MARKER_START))->toBe(1);
});

it('keeps existing instructions and replaces only its own managed block', function (): void {
    file_put_contents($this->project . '/AGENTS.md', "# My project\n\nKeep tests green.\n");

    dtInstallAi('agents');
    $once = (string) file_get_contents($this->project . '/AGENTS.md');

    expect($once)->toStartWith("# My project\n\nKeep tests green.")
        ->and($once)->toContain(InstallAiCommand::MARKER_START)
        ->and($once)->toContain('Livewire tables: anil/datatable');

    // Stale content inside the markers is refreshed; the text around it survives.
    $stale = str_replace('Livewire tables: anil/datatable', 'OLD GUIDANCE', $once);
    file_put_contents($this->project . '/AGENTS.md', $stale . "\nTrailing note.\n");

    dtInstallAi('agents');
    $after = (string) file_get_contents($this->project . '/AGENTS.md');

    expect($after)->not->toContain('OLD GUIDANCE')
        ->and($after)->toContain('Livewire tables: anil/datatable')
        ->and($after)->toContain('Trailing note.')
        ->and($after)->toStartWith("# My project\n\nKeep tests green.");
});

it('merges into an existing MCP config without dropping other servers', function (): void {
    file_put_contents($this->project . '/.mcp.json', json_encode([
        'mcpServers' => ['other' => ['command' => 'node', 'args' => ['x.js']]],
        'extra'      => true,
    ]));

    dtInstallAi('claude');
    $config = json_decode((string) file_get_contents($this->project . '/.mcp.json'), true);

    expect($config['mcpServers'])->toHaveKeys(['other', 'datatable'])
        ->and($config['mcpServers']['other'])->toBe(['command' => 'node', 'args' => ['x.js']])
        ->and($config['extra'])->toBeTrue();
});

it('leaves a malformed MCP config untouched instead of overwriting it', function (): void {
    file_put_contents($this->project . '/.mcp.json', '{ not json');

    dtInstallAi('claude');

    expect(file_get_contents($this->project . '/.mcp.json'))->toBe('{ not json');
});

it('does not clobber a locally edited skill unless --force is given', function (): void {
    dtInstallAi('claude');
    $skill = $this->project . '/.claude/skills/datatable/SKILL.md';
    file_put_contents($skill, "my local edit\n");

    dtInstallAi('claude');
    expect(file_get_contents($skill))->toBe("my local edit\n");

    Artisan::call('datatable:install-ai', ['--target' => 'claude', '--force' => true]);
    expect(file_get_contents($skill))->toStartWith("---\nname: datatable\n");
});

it('only references files that the installed skill actually ships', function (): void {
    dtInstallAi('claude');
    $root = $this->project . '/.claude/skills/datatable';
    $skill = (string) file_get_contents($root . '/SKILL.md');

    preg_match_all('#`(references/[a-z-]+\.md)`#', $skill, $m);

    expect($m[1])->not->toBeEmpty();
    foreach (array_unique($m[1]) as $ref) {
        expect(file_exists($root . '/' . $ref))->toBeTrue("SKILL.md points at missing {$ref}");
    }
});
