<?php

declare(strict_types=1);

namespace Anil\DataTable\Mcp;

use Closure;
use JsonException;
use stdClass;
use Throwable;

/**
 * Model Context Protocol server for the DataTable package: stdio transport,
 * newline-delimited JSON-RPC 2.0, no extra dependencies.
 *
 * Gives an AI coding agent what it cannot see from the source alone: which
 * tables the application declares, exactly what each one exposes (columns,
 * capabilities, filters, actions, handlers, scope), a security audit against
 * the package's threat model, the live fluent API, and the bundled reference.
 */
final class McpServer
{
    public const PROTOCOL_VERSION = '2025-06-18';

    public const NAME = 'datatable';

    public const VERSION = '1.1.0';

    /**
     * Reference topics shipped with the skill.
     *
     * @var array<string, array{0: string, 1: string}> topic => [relative file, description]
     */
    public const REFERENCES = [
        'skill'     => ['skills/datatable/SKILL.md', 'Overview, golden rules, workflow, debugging checklist'],
        'component' => ['skills/datatable/references/component.md', 'DataTableComponent: required/overridable methods, public state & URL params, Livewire actions, request lifecycle'],
        'columns'   => ['skills/datatable/references/columns.md', 'Every column type and every column method'],
        'filters'   => ['skills/datatable/references/filters.md', 'Every filter type and method, value validation, defaults'],
        'actions'   => ['skills/datatable/references/actions.md', 'Row/header/bulk actions and groups: every method, dispatch & authorization flow, handler signatures'],
        'security'  => ['skills/datatable/references/security.md', 'The security model: query() boundary, action authorization, inline edits, imports, caching, URL state'],
        'features'  => ['skills/datatable/references/features.md', 'Search, sorting, pagination, visibility, aggregates, inline filters/edits, expandable rows, export, import, caching'],
        'config'    => ['skills/datatable/references/config.md', 'Every config key with default and effect; per-table overrides'],
        'commands'  => ['skills/datatable/references/commands.md', 'make:datatable, datatable:mcp, datatable:install-ai, publish tags, styling/theme/icons/CSP'],
        'testing'   => ['skills/datatable/references/testing.md', 'Pest + Livewire::test recipes'],
        'agents'    => ['AGENTS.md', 'Short instructions block for AGENTS.md / CLAUDE.md'],
    ];

    /**
     * @param Closure(array<string, mixed>): string|null $scaffold runs make:datatable and returns its output
     */
    public function __construct(
        private InspectorRunnerInterface $runner,
        private string $resourcesPath,
        private ?Closure $scaffold = null,
    ) {}

    // ── Transport ─────────────────────────────────────────────────────────────

    /**
     * @param resource $input
     * @param resource $output
     */
    public function serve($input, $output): void
    {
        while (($line = fgets($input)) !== false) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $response = $this->handleRaw($line);
            if ($response !== null) {
                fwrite($output, $response . "\n");
                fflush($output);
            }
        }
    }

    public function handleRaw(string $json): ?string
    {
        try {
            $message = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            return $this->encode(self::error(null, -32700, 'Parse error: ' . $e->getMessage()));
        }

        if (! is_array($message)) {
            return $this->encode(self::error(null, -32600, 'Invalid Request'));
        }

        $response = $this->handle($message);

        return $response === null ? null : $this->encode($response);
    }

    /**
     * @param array<array-key, mixed> $message
     *
     * @return array<string, mixed>|null
     */
    public function handle(array $message): ?array
    {
        $id = $message['id'] ?? null;
        $method = $message['method'] ?? null;
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];
        $isNotification = ! array_key_exists('id', $message);

        if (! is_string($method)) {
            return $isNotification ? null : self::error($id, -32600, 'Invalid Request: missing method');
        }
        if (str_starts_with($method, 'notifications/')) {
            return null;
        }

        try {
            $result = match ($method) {
                'initialize'     => $this->initialize(),
                'ping'           => [],
                'tools/list'     => ['tools' => $this->toolDefinitions()],
                'tools/call'     => $this->callTool($params),
                'resources/list' => ['resources' => $this->resourceDefinitions()],
                'resources/read' => $this->readResource($params),
                'prompts/list'   => ['prompts' => $this->promptDefinitions()],
                'prompts/get'    => $this->getPrompt($params),
                default          => throw new McpException("Method not found: {$method}", -32601),
            };
        } catch (McpException $e) {
            return $isNotification ? null : self::error($id, $e->getCode(), $e->getMessage());
        } catch (Throwable $e) {
            return $isNotification ? null : self::error($id, -32603, $e->getMessage());
        }

        return $isNotification ? null : ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    // ── Tools ─────────────────────────────────────────────────────────────────

    /** @return list<array<string, mixed>> */
    public function toolDefinitions(): array
    {
        $ro = ['readOnlyHint' => true, 'destructiveHint' => false, 'idempotentHint' => true, 'openWorldHint' => false];
        $classArg = ['class' => ['type' => 'string', 'description' => 'Fully-qualified table class, e.g. App\Livewire\DataTables\UsersTable']];

        return [
            [
                'name'        => 'list_tables',
                'description' => 'Every DataTableComponent subclass in the application (default: whole app/ tree) with its Livewire tag, model, counts, and whether query() is scoped.',
                'inputSchema' => ['type' => 'object', 'properties' => ['directories' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Absolute directories to scan instead of app/']], 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'List tables'],
            ],
            [
                'name'        => 'describe_table',
                'description' => 'Full declaration of one table as the package sees it: model, base query SQL, every column with its capability flags (sortable/searchable/columnSearchable/editable/toggleable/exportable/virtual/aggregate/inline filter), filters, row/header/bulk actions with handler status and authorization predicates, overridden hooks, enabled features, public handler methods.',
                'inputSchema' => ['type' => 'object', 'properties' => $classArg, 'required' => ['class'], 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'Describe table'],
            ],
            [
                'name'        => 'audit_table',
                'description' => 'Security review of one table against the package threat model: unscoped query(), editable columns without authorizeInlineEdit(), actions dispatchable without can()/authorize(), missing/non-public/reserved handlers, header/bulk can() without passRow:false, ungated export/import, missing mapImportRow(), filters accepting arbitrary values, cache key context, expanded-row N+1. Each finding has severity, rule, message and fix.',
                'inputSchema' => ['type' => 'object', 'properties' => $classArg, 'required' => ['class'], 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'Audit table'],
            ],
            [
                'name'        => 'api_reference',
                'description' => 'Live reflection of the public API of every Column, Filter, Action and the DataTableComponent: exact signatures, which methods are fluent (return static), inherited or abstract. Optionally filter by class short name (e.g. "BadgeColumn", "Filter", "RowAction").',
                'inputSchema' => ['type' => 'object', 'properties' => ['filter' => ['type' => 'string']], 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'API reference'],
            ],
            [
                'name'        => 'get_config',
                'description' => 'The effective datatable config (pagination, formats, appearance/theme/styles, export/import limits, search/sort caps, caching, icon set, URL persistence).',
                'inputSchema' => ['type' => 'object', 'properties' => new stdClass, 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'Get config'],
            ],
            [
                'name'        => 'scaffold',
                'description' => 'Run `php artisan make:datatable {name} --model={model}` to generate a table class in app/Livewire/DataTables (never overwrites unless force=true). Returns the command output including the Livewire tag.',
                'inputSchema' => [
                    'type'       => 'object',
                    'properties' => [
                        'name'  => ['type' => 'string', 'description' => 'Table name, e.g. UsersTable or Admin/OrdersTable'],
                        'model' => ['type' => 'string', 'description' => 'Model class, short (User) or fully-qualified'],
                        'force' => ['type' => 'boolean', 'default' => false],
                    ],
                    'required'             => ['name'],
                    'additionalProperties' => false,
                ],
                'annotations' => ['title' => 'Scaffold table', 'readOnlyHint' => false, 'destructiveHint' => false, 'idempotentHint' => false, 'openWorldHint' => false],
            ],
            [
                'name'        => 'read_reference',
                'description' => 'Read one topic of the bundled datatable reference (derived from the package source). Topics: ' . implode(', ', array_keys(self::REFERENCES)) . '.',
                'inputSchema' => ['type' => 'object', 'properties' => ['topic' => ['type' => 'string', 'enum' => array_keys(self::REFERENCES)]], 'required' => ['topic'], 'additionalProperties' => false],
                'annotations' => $ro + ['title' => 'Read reference'],
            ],
            [
                'name'        => 'search_reference',
                'description' => 'Case-insensitive full-text search across every reference topic; returns matching lines with topic, line and context.',
                'inputSchema' => [
                    'type'                 => 'object',
                    'properties'           => ['query' => ['type' => 'string', 'minLength' => 2], 'context' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 10, 'default' => 2]],
                    'required'             => ['query'],
                    'additionalProperties' => false,
                ],
                'annotations' => $ro + ['title' => 'Search reference'],
            ],
        ];
    }

    // ── Resources ─────────────────────────────────────────────────────────────

    /** @return list<array<string, string>> */
    public function resourceDefinitions(): array
    {
        $resources = [];
        foreach (self::REFERENCES as $topic => [, $description]) {
            $resources[] = ['uri' => self::referenceUri($topic), 'name' => "datatable: {$topic}", 'description' => $description, 'mimeType' => 'text/markdown'];
        }
        $resources[] = ['uri' => 'datatable://config', 'name' => 'Effective datatable config', 'description' => 'config(\'datatable\') as JSON', 'mimeType' => 'application/json'];
        $resources[] = ['uri' => 'datatable://tables', 'name' => 'Declared tables', 'description' => 'Every DataTableComponent in the app', 'mimeType' => 'application/json'];

        return $resources;
    }

    public static function referenceUri(string $topic): string
    {
        return match ($topic) {
            'skill'  => 'datatable://skill',
            'agents' => 'datatable://agents',
            default  => "datatable://skill/{$topic}",
        };
    }

    // ── Prompts ───────────────────────────────────────────────────────────────

    /** @return list<array<string, mixed>> */
    public function promptDefinitions(): array
    {
        return [
            ['name' => 'build-table', 'description' => 'Create a complete, secure DataTable for a model.', 'arguments' => [
                ['name' => 'model', 'description' => 'Model class, e.g. Order', 'required' => true],
                ['name' => 'requirements', 'description' => 'What the table must show/do (columns, filters, actions)', 'required' => false],
            ]],
            ['name' => 'harden-table', 'description' => 'Fix every finding of audit_table for one table.', 'arguments' => [['name' => 'class', 'description' => 'Table class', 'required' => true]]],
            ['name' => 'debug-table', 'description' => 'Diagnose a misbehaving table (rows missing, filter ignored, action refused, sort/search not working, styling).', 'arguments' => [
                ['name' => 'class', 'description' => 'Table class', 'required' => true],
                ['name' => 'symptom', 'description' => 'What happens', 'required' => true],
            ]],
        ];
    }

    /** @return array<string, mixed> */
    private function initialize(): array
    {
        return [
            'protocolVersion' => self::PROTOCOL_VERSION,
            'capabilities'    => [
                'tools'     => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
                'prompts'   => ['listChanged' => false],
            ],
            'serverInfo'   => ['name' => self::NAME, 'version' => self::VERSION],
            'instructions' => 'Livewire DataTables (anil/datatable) in this application. Start with list_tables; '
                . 'describe_table before editing a table; audit_table after any change to actions, editable columns, '
                . 'imports or query(); api_reference for exact method signatures; read_reference/search_reference for behaviour.',
        ];
    }

    /**
     * @param array<array-key, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function callTool(array $params): array
    {
        $name = $params['name'] ?? null;
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        if (! is_string($name)) {
            throw new McpException('tools/call requires a "name"', -32602);
        }

        try {
            $result = match ($name) {
                'list_tables'      => $this->runner->run('list', $args),
                'describe_table'   => $this->runner->run('describe', ['class' => self::str($args, 'class')]),
                'audit_table'      => $this->runner->run('audit', ['class' => self::str($args, 'class')]),
                'api_reference'    => $this->runner->run('api', ['filter' => self::optStr($args, 'filter')]),
                'get_config'       => $this->runner->run('config'),
                'scaffold'         => $this->scaffold($args),
                'read_reference'   => $this->readReference(self::str($args, 'topic')),
                'search_reference' => $this->searchReference(self::str($args, 'query'), is_int($args['context'] ?? null) ? $args['context'] : 2),
                default            => throw new McpException("Unknown tool: {$name}", -32602),
            };
        } catch (McpException $e) {
            throw $e;
        } catch (Throwable $e) {
            return self::toolText($e::class . ': ' . $e->getMessage(), isError: true);
        }

        return self::toolText(is_string($result) ? $result : $this->encode($result, pretty: true));
    }

    /** @param array<array-key, mixed> $args */
    private function scaffold(array $args): string
    {
        if ($this->scaffold === null) {
            throw new McpException('Scaffolding is not available in this server mode', -32601);
        }

        $name = self::str($args, 'name');
        if (preg_match('~^[A-Za-z_][A-Za-z0-9_/\\\-]*$~', $name) !== 1) {
            throw new McpException('Argument "name" must be a class-like name (letters, digits, / for namespaces)', -32602);
        }

        $model = self::optStr($args, 'model');
        if ($model !== null && preg_match('~^[A-Za-z_][A-Za-z0-9_\\\]*$~', $model) !== 1) {
            throw new McpException('Argument "model" must be a class name', -32602);
        }

        return ($this->scaffold)(['name' => $name, 'model' => $model, 'force' => ($args['force'] ?? false) === true]);
    }

    /**
     * @param array<array-key, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function readResource(array $params): array
    {
        $uri = $params['uri'] ?? null;
        if (! is_string($uri)) {
            throw new McpException('resources/read requires a "uri"', -32602);
        }

        if ($uri === 'datatable://config') {
            return ['contents' => [['uri' => $uri, 'mimeType' => 'application/json', 'text' => $this->encode($this->runner->run('config'), pretty: true)]]];
        }
        if ($uri === 'datatable://tables') {
            return ['contents' => [['uri' => $uri, 'mimeType' => 'application/json', 'text' => $this->encode($this->runner->run('list'), pretty: true)]]];
        }
        foreach (array_keys(self::REFERENCES) as $topic) {
            if (self::referenceUri($topic) === $uri) {
                return ['contents' => [['uri' => $uri, 'mimeType' => 'text/markdown', 'text' => $this->readReference($topic)]]];
            }
        }

        throw new McpException("Unknown resource: {$uri}", -32002);
    }

    private function readReference(string $topic): string
    {
        if (! isset(self::REFERENCES[$topic])) {
            throw new McpException("Unknown reference topic: {$topic}. Available: " . implode(', ', array_keys(self::REFERENCES)), -32602);
        }
        $path = $this->resourcesPath . '/' . self::REFERENCES[$topic][0];
        $text = is_file($path) ? file_get_contents($path) : false;
        if ($text === false) {
            throw new McpException("Reference file missing: {$path}", -32603);
        }

        return $text;
    }

    /** @return array<string, mixed> */
    private function searchReference(string $query, int $context): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            throw new McpException('Argument "query" must be at least 2 characters', -32602);
        }
        $context = max(0, min(10, $context));
        $needle = mb_strtolower($query);
        $hits = [];

        foreach (array_keys(self::REFERENCES) as $topic) {
            $lines = preg_split('/\r?\n/', $this->readReference($topic)) ?: [];
            $total = count($lines);
            foreach ($lines as $index => $line) {
                if (! str_contains(mb_strtolower($line), $needle)) {
                    continue;
                }
                $from = max(0, $index - $context);
                $to = min($total - 1, $index + $context);
                $hits[] = ['topic' => $topic, 'line' => $index + 1, 'match' => trim($line), 'context' => implode("\n", array_slice($lines, $from, $to - $from + 1))];
                if (count($hits) >= 50) {
                    break 2;
                }
            }
        }

        return ['query' => $query, 'hits' => count($hits), 'truncated' => count($hits) >= 50, 'results' => $hits];
    }

    /**
     * @param array<array-key, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function getPrompt(array $params): array
    {
        $name = $params['name'] ?? null;
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
        $class = self::optStr($args, 'class') ?? 'App\Livewire\DataTables\ExampleTable';

        $text = match ($name) {
            'build-table'  => $this->buildTablePrompt(self::optStr($args, 'model') ?? 'Model', self::optStr($args, 'requirements') ?? ''),
            'harden-table' => <<<MD
            Harden {$class} until audit_table reports no errors or warnings.

            1. `audit_table` (class "{$class}") and `describe_table`.
            2. Read `read_reference` topic `security`.
            3. For each finding apply its `fix`: scope query(), add ->can()/->authorize() to every action that dispatches a handler (passRow: false for header/bulk), Gate::authorize() inside handlers, resolveRowInScope() for id handlers, authorizeInlineEdit() when columns are editable, canImport()/canExport() gates, expandedRowRelations() for panels.
            4. Re-run `audit_table`; then run the table's tests (`Livewire::test`). Report what changed.
            MD,
            'debug-table' => <<<MD
            Diagnose {$class}: {$args['symptom']}

            1. `describe_table` (class "{$class}"): check capability flags (sortable/searchable/columnSearchable/editable) on the relevant column, filter types and `restricts_to_options`, action `handler_status` and `authorization`, `query.sql`.
            2. `get_config`: per_page_options, max_* caps, theme/styles/icon_set, cache_enabled.
            3. Match against the checklist in `read_reference` topic `skill` (e.g. undeclared sort column is dropped; a filter value outside options() matches NOTHING; hidden action = failed can()/authorize()/visible(); 403 = dispatch-time authorization; orWhere in query() is auto-grouped; cache hides edits until invalidateCache()).
            4. Propose the smallest fix in the table class or config and a Livewire::test that reproduces it.
            MD,
            default => throw new McpException('Unknown prompt: ' . (is_string($name) ? $name : '(none)'), -32602),
        };

        return ['description' => $name, 'messages' => [['role' => 'user', 'content' => ['type' => 'text', 'text' => $text]]]];
    }

    private function buildTablePrompt(string $model, string $requirements): string
    {
        $short = class_basename($model);
        $table = \Illuminate\Support\Str::plural($short) . 'Table';

        return <<<MD
        Build a production-quality DataTable for {$model} with anil/datatable.
        {$requirements}

        1. Read `read_reference` topics `component`, `columns`, `filters`, `actions`, `security`; call `get_config`.
        2. `scaffold` (name: "{$table}", model: "{$short}") or write app/Livewire/DataTables/{$table}.php extending DataTableComponent.
        3. Override query() with the tenancy/ownership scope and eager loads (`->with()` for every relation column).
        4. Columns: pick the right type per attribute (TextColumn/BadgeColumn/BooleanColumn/DateColumn/NumberColumn/CurrencyColumn/CountColumn/…); mark sortable()/searchable()/columnSearchable() deliberately; editable() only where browser writes are acceptable, then implement authorizeInlineEdit().
        5. Filters: SelectFilter/MultiSelectFilter with options as the allow-list, DateRangeFilter for dates, RelationshipFilter with optionsQueryUsing() scoped to the tenant, TrashedFilter for soft deletes.
        6. Actions: every ->action() gets ->can('ability') (passRow: false on header/bulk) or ->authorize(); handlers type-hint the Model or call resolveRowInScope(); destructive ones ->confirm(); call \$this->invalidateCache() after writes.
        7. `audit_table` until clean; `describe_table` to confirm; add Pest tests (`read_reference` topic `testing`); render with the tag from list_tables.
        MD;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @param array<array-key, mixed> $args */
    private static function str(array $args, string $key): string
    {
        $value = $args[$key] ?? null;
        if (! is_string($value) || trim($value) === '') {
            throw new McpException("Argument \"{$key}\" is required", -32602);
        }

        return $value;
    }

    /** @param array<array-key, mixed> $args */
    private static function optStr(array $args, string $key): ?string
    {
        $value = $args[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /** @return array<string, mixed> */
    private static function toolText(string $text, bool $isError = false): array
    {
        $result = ['content' => [['type' => 'text', 'text' => $text]]];
        if ($isError) {
            $result['isError'] = true;
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private static function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    private function encode(mixed $value, bool $pretty = false): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | ($pretty ? JSON_PRETTY_PRINT : 0));

        return $json === false ? '{"jsonrpc":"2.0","id":null,"error":{"code":-32603,"message":"Failed to encode response"}}' : $json;
    }
}
