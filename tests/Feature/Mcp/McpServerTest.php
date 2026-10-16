<?php

declare(strict_types=1);

use Anil\DataTable\Console\Commands\InstallAiCommand;
use Anil\DataTable\Mcp\InProcessRunner;
use Anil\DataTable\Mcp\Inspector;
use Anil\DataTable\Mcp\InspectorRunnerInterface;
use Anil\DataTable\Mcp\McpServer;
use Anil\DataTable\Tests\Fixtures\GatedActionsTable;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Anil\DataTable\Tests\Fixtures\ScopedPostsTable;
use Illuminate\Filesystem\Filesystem;

/*
 * The MCP server, driven through the in-process runner against the package's
 * own fixture tables, plus the installer command.
 */

function mcpServer(): McpServer
{
    return new McpServer(new InProcessRunner(app(Inspector::class)), dirname(__DIR__, 3) . '/resources/ai', fn (array $args): string => 'scaffolded ' . json_encode($args));
}

/** @return array<string, mixed> */
function mcpCall(McpServer $server, string $method, array $params = []): array
{
    $response = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
    expect($response)->toBeArray();

    return $response;
}

function mcpTool(McpServer $server, string $name, array $arguments = []): mixed
{
    $response = mcpCall($server, 'tools/call', ['name' => $name, 'arguments' => $arguments]);
    if (! array_key_exists('result', $response)) {
        test()->fail('Tool call failed: ' . json_encode($response['error'] ?? null));
    }
    $result = $response['result'];
    if (($result['isError'] ?? false) === true) {
        test()->fail('Tool returned isError: ' . ($result['content'][0]['text'] ?? ''));
    }
    $text = $result['content'][0]['text'];

    return json_decode($text, true) ?? $text;
}

it('answers initialize and lists tools, resources and prompts', function (): void {
    $server = mcpServer();

    $init = mcpCall($server, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 'pest', 'version' => '1']]);
    expect($init['result']['serverInfo']['name'])->toBe('datatable')
        ->and($init['result']['protocolVersion'])->toBe(McpServer::PROTOCOL_VERSION);

    expect(array_column(mcpCall($server, 'tools/list')['result']['tools'], 'name'))
        ->toBe(['list_tables', 'describe_table', 'audit_table', 'api_reference', 'get_config', 'scaffold', 'read_reference', 'search_reference']);

    $uris = array_column(mcpCall($server, 'resources/list')['result']['resources'], 'uri');
    expect($uris)->toContain('datatable://skill', 'datatable://skill/security', 'datatable://config', 'datatable://tables')
        ->and($uris)->toHaveCount(count(McpServer::REFERENCES) + 2);

    expect(array_column(mcpCall($server, 'prompts/list')['result']['prompts'], 'name'))->toBe(['build-table', 'harden-table', 'debug-table']);
});

it('rejects malformed input with JSON-RPC errors', function (): void {
    $server = mcpServer();

    expect($server->handle(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']))->toBeNull();
    expect(json_decode((string) $server->handleRaw('{nope'), true)['error']['code'])->toBe(-32700);
    expect(mcpCall($server, 'nope/x')['error']['code'])->toBe(-32601);
    expect(mcpCall($server, 'tools/call', ['name' => 'nope'])['error']['code'])->toBe(-32602);
    expect(mcpCall($server, 'tools/call', ['name' => 'describe_table', 'arguments' => []])['error']['code'])->toBe(-32602);
});

it('discovers the fixture tables', function (): void {
    $tables = mcpTool(mcpServer(), 'list_tables', ['directories' => [dirname(__DIR__, 2) . '/Fixtures']]);

    $byClass = array_column($tables, null, 'class');
    expect($byClass)->toHaveKeys([PostsTable::class, GatedActionsTable::class, ScopedPostsTable::class])
        ->and($byClass[PostsTable::class]['columns'])->toBe(4)
        ->and($byClass[PostsTable::class]['scoped'])->toBeFalse()
        ->and($byClass[GatedActionsTable::class]['scoped'])->toBeTrue();
});

it('describes a table with columns, filters, actions and features', function (): void {
    $d = mcpTool(mcpServer(), 'describe_table', ['class' => PostsTable::class]);

    expect($d['model'])->toBe(\Anil\DataTable\Tests\Fixtures\Models\Post::class)
        ->and($d['query']['sql'])->toContain('posts')
        ->and($d['traits'])->toContain('HasImporting')
        ->and($d['features']['import'])->toBeTrue()
        ->and($d['features']['inline_editing'])->toBeTrue()
        ->and($d['features']['aggregates'])->toBeTrue()
        ->and($d['features']['column_search'])->toBeTrue();

    $columns = array_column($d['columns'], null, 'name');
    expect($columns['title']['sortable'])->toBeTrue()
        ->and($columns['title']['editable'])->toBeTrue()
        ->and($columns['views']['aggregate']['function'])->toBe('sum')
        ->and($columns['author.name']['relation'])->toBeTrue()
        ->and($columns['author.name']['inline_filter']['column'])->toBe('author_id')
        ->and($columns['status']['inline_filter']['type'])->toBe('select');

    expect($d['filters'][0])->toMatchArray(['name' => 'status', 'type' => 'SelectFilter', 'restricts_to_options' => true, 'options' => 2]);
});

it('describes actions with handler status and authorization predicates', function (): void {
    $d = mcpTool(mcpServer(), 'describe_table', ['class' => GatedActionsTable::class]);

    $header = array_column($d['headerActions'], null, 'name');
    expect($header['export_all']['handler'])->toBe('exportAll')
        ->and($header['export_all']['handler_status'])->toBe(['exists' => true, 'public' => true, 'reserved' => false])
        ->and($header['hidden_export']['authorization']['visible'])->toBeTrue()
        ->and($header['gated_export']['authorization']['can'])->toBe('manage-posts')
        ->and($header['gated_export']['authorization']['pass_row'])->toBeFalse()
        ->and($header['create']['url'])->toBeTrue();

    $bulk = array_column($d['bulkActions'], null, 'name');
    expect($bulk['closure_purge']['action_using'])->toBeTrue();
});

it('audits a table against the security model', function (): void {
    $server = mcpServer();

    $posts = mcpTool($server, 'audit_table', ['class' => PostsTable::class]);
    $rules = array_column($posts['findings'], 'rule');
    expect($rules)->toContain('unscoped-query', 'inline-edit-unauthorized', 'import-ungated', 'import-mapper-missing')
        ->and($posts['summary']['error'])->toBeGreaterThanOrEqual(1);

    $gated = mcpTool($server, 'audit_table', ['class' => GatedActionsTable::class]);
    $byRule = [];
    foreach ($gated['findings'] as $f) {
        $byRule[$f['rule']][] = $f['message'];
    }
    expect($byRule)->not->toHaveKey('unscoped-query')
        ->and($byRule['action-unauthorized'])->toContain("header action 'export_all' runs 'exportAll' without ->can() or ->authorize(). Anyone who can load the page can dispatch it by name.")
        ->and(implode(' ', $byRule['action-unauthorized']))->toContain("'hidden_export'")
        ->and(implode(' ', $byRule['action-unauthorized']))->not->toContain("'gated_export'")
        ->and($byRule)->toHaveKey('bulk-closure-unauthorized');

    foreach ($gated['findings'] as $f) {
        expect($f)->toHaveKeys(['severity', 'rule', 'message', 'fix'])
            ->and($f['severity'])->toBeIn(['error', 'warning', 'info']);
    }
});

it('reflects the fluent API', function (): void {
    $server = mcpServer();

    $all = mcpTool($server, 'api_reference');
    $classes = array_column($all, 'class');
    expect($classes)->toContain(\Anil\DataTable\Columns\BadgeColumn::class, \Anil\DataTable\Filters\SelectFilter::class, \Anil\DataTable\Actions\RowAction::class, \Anil\DataTable\Livewire\DataTableComponent::class);

    $badge = mcpTool($server, 'api_reference', ['filter' => 'BadgeColumn']);
    expect($badge)->toHaveCount(1);
    $methods = array_column($badge[0]['methods'], null, 'name');
    expect($methods['colors']['signature'])->toBe("colors(array \$colors, string \$default = 'secondary'): static")
        ->and($methods['colors']['fluent'])->toBeTrue()
        ->and($methods['sortable']['inherited'])->toBeTrue()
        ->and($methods['make']['static'])->toBeTrue();
});

it('returns config, scaffolds through the callback, and validates scaffold input', function (): void {
    $server = mcpServer();

    config(['datatable.max_export_rows' => 42]);
    expect(mcpTool($server, 'get_config')['max_export_rows'])->toBe(42);

    expect(mcpTool($server, 'scaffold', ['name' => 'Admin/OrdersTable', 'model' => 'Order']))->toContain('scaffolded');
    expect(mcpCall($server, 'tools/call', ['name' => 'scaffold', 'arguments' => ['name' => '../evil']])['error']['code'])->toBe(-32602);
    expect(mcpCall($server, 'tools/call', ['name' => 'scaffold', 'arguments' => ['name' => 'X', 'model' => 'bad name']])['error']['code'])->toBe(-32602);
});

it('serves every reference topic and searches them', function (): void {
    $server = mcpServer();

    foreach (array_keys(McpServer::REFERENCES) as $topic) {
        $text = mcpTool($server, 'read_reference', ['topic' => $topic]);
        expect($text)->toBeString()->not->toBeEmpty();
        expect(mcpCall($server, 'resources/read', ['uri' => McpServer::referenceUri($topic)])['result']['contents'][0]['text'])->toBe($text);
    }

    $hits = mcpTool($server, 'search_reference', ['query' => 'authorizeInlineEdit', 'context' => 1]);
    expect($hits['hits'])->toBeGreaterThan(0)
        ->and(array_column($hits['results'], 'topic'))->toContain('security');

    expect(mcpCall($server, 'tools/call', ['name' => 'read_reference', 'arguments' => ['topic' => 'nope']])['error']['code'])->toBe(-32602);
});

it('documents every public fluent method of every column, filter and action', function (): void {
    $server = mcpServer();
    $all = implode("\n", array_map(fn (string $t): string => mcpTool($server, 'read_reference', ['topic' => $t]), array_keys(McpServer::REFERENCES)));

    $missing = [];
    foreach (mcpTool($server, 'api_reference') as $class) {
        if ($class['class'] === \Anil\DataTable\Livewire\DataTableComponent::class) {
            continue;
        }
        if (! str_contains($all, class_basename($class['class']))) {
            $missing[] = $class['class'];
        }
        foreach ($class['methods'] as $method) {
            if ($method['fluent'] && ! $method['inherited'] && ! str_contains($all, $method['name'] . '(') && ! str_contains($all, '`' . $method['name'])) {
                $missing[] = class_basename($class['class']) . '::' . $method['name'];
            }
        }
    }

    // Every config key too.
    foreach (array_keys(require dirname(__DIR__, 3) . '/config/datatable.php') as $key) {
        if (! str_contains($all, (string) $key)) {
            $missing[] = 'config.' . $key;
        }
    }

    expect($missing)->toBe([]);
});

it('renders prompts and reports runner failures as tool errors', function (): void {
    $server = mcpServer();

    $prompt = mcpCall($server, 'prompts/get', ['name' => 'harden-table', 'arguments' => ['class' => PostsTable::class]])['result'];
    expect($prompt['messages'][0]['content']['text'])->toContain(PostsTable::class)->toContain('audit_table');
    expect(mcpCall($server, 'prompts/get', ['name' => 'nope'])['error']['code'])->toBe(-32602);

    $failing = new McpServer(new class implements InspectorRunnerInterface
    {
        public function run(string $operation, array $arguments = []): array
        {
            throw new RuntimeException('boom');
        }
    }, dirname(__DIR__, 3) . '/resources/ai');

    $r = mcpCall($failing, 'tools/call', ['name' => 'list_tables', 'arguments' => []]);
    expect($r['result']['isError'])->toBeTrue()->and($r['result']['content'][0]['text'])->toContain('boom');
});

it('serves newline-delimited JSON-RPC over streams', function (): void {
    $in = fopen('php://memory', 'w+b');
    $out = fopen('php://memory', 'w+b');
    fwrite($in, json_encode(['jsonrpc' => '2.0', 'id' => 'a', 'method' => 'ping']) . "\n");
    fwrite($in, json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']) . "\n\n");
    fwrite($in, json_encode(['jsonrpc' => '2.0', 'id' => 'b', 'method' => 'tools/list']) . "\n");
    rewind($in);

    mcpServer()->serve($in, $out);
    rewind($out);
    $lines = array_values(array_filter(explode("\n", (string) stream_get_contents($out))));

    expect($lines)->toHaveCount(2)
        ->and(json_decode($lines[0], true))->toBe(['jsonrpc' => '2.0', 'id' => 'a', 'result' => []])
        ->and(json_decode($lines[1], true)['id'])->toBe('b');
});

// ── datatable:inspect (the subprocess payload) ──────────────────────────────

it('datatable:inspect prints JSON for every operation and fails cleanly', function (): void {
    $this->artisan('datatable:inspect', ['operation' => 'describe', '--class' => PostsTable::class])->assertSuccessful();
    $this->artisan('datatable:inspect', ['operation' => 'config'])->assertSuccessful();
    $this->artisan('datatable:inspect', ['operation' => 'describe', '--class' => 'App\\Nope'])->assertFailed();

    expect($this->app[Illuminate\Contracts\Console\Kernel::class]->all()['datatable:inspect']->isHidden())->toBeTrue();
});

// ── datatable:install-ai ─────────────────────────────────────────────────────

describe('install-ai', function (): void {
    beforeEach(function (): void {
        $this->projectRoot = sys_get_temp_dir() . '/datatable_ai_' . uniqid();
        (new Filesystem)->ensureDirectoryExists($this->projectRoot);
        $this->app->setBasePath($this->projectRoot);
    });

    afterEach(function (): void {
        (new Filesystem)->deleteDirectory($this->projectRoot);
    });

    it('installs claude + agents by default, merges and stays idempotent', function (): void {
        $root = $this->projectRoot;
        file_put_contents("{$root}/CLAUDE.md", "# App\n\nKeep.\n");
        file_put_contents("{$root}/.mcp.json", json_encode(['mcpServers' => ['other' => ['command' => 'npx']]]));

        $this->artisan('datatable:install-ai')->assertSuccessful();
        $this->artisan('datatable:install-ai')->assertSuccessful();

        expect("{$root}/.claude/skills/datatable/SKILL.md")->toBeFile()
            ->and("{$root}/.claude/skills/datatable/references/security.md")->toBeFile()
            ->and("{$root}/.claude/agents/datatable.md")->toBeFile()
            ->and("{$root}/.agents/skills/datatable/SKILL.md")->toBeFile()
            ->and("{$root}/.cursor")->not->toBeDirectory();

        $claude = file_get_contents("{$root}/CLAUDE.md");
        expect($claude)->toStartWith("# App\n\nKeep.")
            ->and(substr_count($claude, InstallAiCommand::MARKER_START))->toBe(1)
            ->and(file_get_contents("{$root}/AGENTS.md"))->toContain('anil/datatable');

        $mcp = json_decode(file_get_contents("{$root}/.mcp.json"), true);
        expect($mcp['mcpServers'])->toHaveKeys(['other', 'datatable'])
            ->and($mcp['mcpServers']['datatable'])->toBe(['command' => 'php', 'args' => ['artisan', 'datatable:mcp']]);
    });

    it('installs cursor + copilot, rejects unknown targets, honours --force', function (): void {
        $root = $this->projectRoot;

        $this->artisan('datatable:install-ai', ['--target' => 'cursor,copilot'])->assertSuccessful();
        expect("{$root}/.cursor/rules/datatable.mdc")->toBeFile()
            ->and("{$root}/.github/copilot-instructions.md")->toBeFile()
            ->and(json_decode(file_get_contents("{$root}/.vscode/mcp.json"), true)['servers']['datatable']['type'])->toBe('stdio');

        $this->artisan('datatable:install-ai', ['--target' => 'vim'])->assertExitCode(2);

        $skill = "{$root}/.cursor/skills/datatable/SKILL.md";
        file_put_contents($skill, "mine\n");
        $this->artisan('datatable:install-ai', ['--target' => 'cursor'])->assertSuccessful();
        expect(file_get_contents($skill))->toBe("mine\n");
        $this->artisan('datatable:install-ai', ['--target' => 'cursor', '--force' => true])->assertSuccessful();
        expect(file_get_contents($skill))->toContain('name: datatable');
    });
});
