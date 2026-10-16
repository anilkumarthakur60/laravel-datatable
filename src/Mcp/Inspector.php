<?php

declare(strict_types=1);

namespace Anil\DataTable\Mcp;

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Concerns\HasImporting;
use Anil\DataTable\Filters\Filter;
use Anil\DataTable\Livewire\DataTableComponent;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Read-only introspection of a host application's DataTable components.
 *
 * Powers the MCP tools: finds every class extending DataTableComponent,
 * describes what a table declares (columns, filters, actions, model, scope,
 * overridden hooks) and audits it against the package's security model, applying
 * the checks a reviewer would otherwise do by hand.
 */
final class Inspector
{
    /** Hooks a table may override; reported so an agent sees what is customised. */
    private const HOOKS = [
        'query', 'buildQuery', 'theme', 'authorizeInlineEdit', 'canExport', 'canImport',
        'mapImportRow', 'importRules', 'importAttributeAllowList', 'validateImportRow',
        'getExpandedContent', 'expandedRowRelations', 'cacheKeySuffix', 'getPerPageOptions',
        'exportColumns', 'exportBaseFilename', 'maxExportRows', 'maxSortColumns', 'maxSelectableRows',
        'maxExpandedRows', 'columnVisibilityKey', 'castInlineEditValue', 'reservedActionMethods',
    ];

    public function __construct(private Application $app) {}

    // ── Discovery ─────────────────────────────────────────────────────────────

    /**
     * Every concrete DataTableComponent subclass under the given directories
     * (default: the whole app/ tree).
     *
     * @param list<string> $directories
     *
     * @return list<class-string<DataTableComponent>>
     */
    public function tableClasses(array $directories = []): array
    {
        $directories = $directories !== [] ? $directories : [$this->app->path()];
        $directories = array_values(array_filter($directories, 'is_dir'));

        if ($directories === []) {
            return [];
        }

        $classes = [];

        foreach (Finder::create()->files()->in($directories)->name('*.php') as $file) {
            $class = $this->classFromFile($file->getPathname());

            if ($class === null || ! class_exists($class)) {
                continue;
            }

            if (is_subclass_of($class, DataTableComponent::class) && ! (new ReflectionClass($class))->isAbstract()) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return array_values(array_unique($classes));
    }

    /**
     * @param list<string> $directories
     *
     * @return list<array<string, mixed>>
     */
    public function listTables(array $directories = []): array
    {
        $out = [];

        foreach ($this->tableClasses($directories) as $class) {
            try {
                $table = $this->instantiate($class);
                $out[] = [
                    'class'   => $class,
                    'tag'     => $this->livewireTag($class),
                    'model'   => $table->model(),
                    'columns' => count($table->columns()),
                    'filters' => count($table->filters()),
                    'actions' => count($table->actions()),
                    'scoped'  => $this->overrides($class, 'query'),
                    'file'    => (new ReflectionClass($class))->getFileName(),
                ];
            } catch (Throwable $e) {
                $out[] = ['class' => $class, 'error' => $e::class . ': ' . $e->getMessage()];
            }
        }

        return $out;
    }

    // ── Description ───────────────────────────────────────────────────────────

    /**
     * @param class-string $class
     *
     * @return array<string, mixed>
     */
    public function describe(string $class): array
    {
        $table = $this->instantiate($class);
        $reflection = new ReflectionClass($class);

        $sql = null;

        try {
            $query = $table->query();
            $sql = ['sql' => $query->toSql(), 'bindings' => array_map(static fn (mixed $b): mixed => is_scalar($b) || $b === null ? $b : get_debug_type($b), $query->getBindings())];
        } catch (Throwable $e) {
            $sql = ['error' => $e->getMessage()];
        }

        return [
            'class'         => $class,
            'tag'           => $this->livewireTag($class),
            'file'          => $reflection->getFileName(),
            'model'         => $table->model(),
            'theme'         => $table->theme(),
            'traits'        => array_values(array_map(static fn (string $t): string => class_basename($t), array_diff(class_uses_recursive($class), class_uses_recursive(DataTableComponent::class)))),
            'overrides'     => array_values(array_filter(self::HOOKS, fn (string $m): bool => $this->overrides($class, $m))),
            'query'         => $sql,
            'columns'       => array_map(fn (Column $c): array => $this->describeColumn($c), $table->columns()),
            'filters'       => array_map(fn (Filter $f): array => $this->describeFilter($f), $table->filters()),
            'actions'       => array_map(fn (Action $a): array => $this->describeAction($a, 'row', $class), $table->actions()),
            'headerActions' => array_map(fn (Action $a): array => $this->describeAction($a, 'header', $class), $table->headerActions()),
            'bulkActions'   => array_map(fn (Action $a): array => $this->describeAction($a, 'bulk', $class), $table->bulkActions()),
            'features'      => [
                'export'          => $table->exportEnabled(),
                'import'          => in_array(HasImporting::class, class_uses_recursive($class), true),
                'expandable_rows' => $table->hasExpandableContent(),
                'inline_editing'  => count(array_filter($table->columns(), static fn (Column $c): bool => $c->isEditable())) > 0,
                'aggregates'      => $table->hasAnyAggregate(),
                'column_search'   => $table->hasColumnSearchableColumns(),
                'inline_filters'  => $table->hasInlineFilterColumns(),
                'cache'           => (bool) config('datatable.cache_enabled', false),
            ],
            'handlers' => $this->publicHandlers($class),
        ];
    }

    // ── Audit ─────────────────────────────────────────────────────────────────

    /**
     * Check a table against the package's security model.
     *
     * @param class-string $class
     *
     * @return array<string, mixed>
     */
    public function audit(string $class): array
    {
        $table = $this->instantiate($class);
        $findings = [];

        $add = static function (string $severity, string $rule, string $message, string $fix) use (&$findings): void {
            $findings[] = ['severity' => $severity, 'rule' => $rule, 'message' => $message, 'fix' => $fix];
        };

        // 1. Scope
        if (! $this->overrides($class, 'query')) {
            $add('info', 'unscoped-query', 'query() is not overridden: every row of ' . $table->model() . ' is listed and every action can reach every row.',
                'Override query() with the tenancy/ownership scope; it is the authorization boundary for reads and writes.');
        }

        // 2. Inline editing
        $editable = array_values(array_map(static fn (Column $c): string => $c->getName(), array_filter($table->columns(), static fn (Column $c): bool => $c->isEditable())));
        if ($editable !== [] && ! $this->overrides($class, 'authorizeInlineEdit')) {
            $add('warning', 'inline-edit-unauthorized', 'Columns ' . implode(', ', $editable) . ' are editable() but authorizeInlineEdit() is not overridden: anyone who can load the page can write them (within query() scope and $fillable).',
                'protected function authorizeInlineEdit(Model $row, string $column): void { Gate::authorize(\'update\', $row); }');
        }
        foreach ($table->columns() as $column) {
            if ($column->isEditable() && str_contains($column->getName(), '.')) {
                $add('warning', 'inline-edit-relation', "Column {$column->getName()} is editable() but is a relation column; inline edits write the local attribute name only.", 'Remove editable() from relation columns.');
            }
        }

        // 3. Actions
        $handlers = $this->publicHandlers($class);
        foreach ([['row', $table->actions()], ['header', $table->headerActions()], ['bulk', $table->bulkActions()]] as [$kind, $actions]) {
            foreach ($this->flattenActions($actions) as $action) {
                $handler = $action->getLivewireAction();
                $ability = $this->protectedValue($action, 'ability');
                $hasAuth = is_array($ability) || $this->protectedValue($action, 'authorize') instanceof Closure;
                $hasVisible = $this->protectedValue($action, 'visible') instanceof Closure;
                $name = "{$kind} action '{$action->getName()}'";

                if ($handler !== null) {
                    $status = $this->handlerStatus($class, $handler, $kind);
                    if ($status['exists'] === false) {
                        $add('error', 'handler-missing', "{$name} targets ->action('{$handler}') but no such method exists on {$class}.", "Add public function {$handler}(...) to the component.");
                    } elseif ($status['public'] === false) {
                        $add('error', 'handler-not-public', "{$name} targets '{$handler}', which is not public: dispatch will be refused.", 'Make the handler public (Livewire actions must be public).');
                    } elseif ($status['reserved'] === true) {
                        $add('error', 'handler-reserved', "{$name} targets '{$handler}', a reserved dispatcher method.", 'Point the action at your own handler method.');
                    }

                    if (! $hasAuth) {
                        $add('warning', 'action-unauthorized', "{$name} runs '{$handler}' without ->can() or ->authorize(). " . ($hasVisible ? 'It only has ->visible(), which is rendering-only.' : 'Anyone who can load the page can dispatch it by name.'),
                            "Add ->can('ability'" . ($kind === 'row' ? '' : ', passRow: false') . ') or ->authorize(fn (...) => ...), and Gate::authorize() inside the handler too.');
                    }

                    if ($kind === 'row' && is_array($ability) && ($ability[1] ?? true) === false) {
                        $add('info', 'row-ability-no-row', "{$name} uses ->can(..., passRow: false) on a row action; the row is not passed to the policy.", 'Drop passRow: false unless the ability is genuinely class-level.');
                    }
                    if ($kind !== 'row' && is_array($ability) && ($ability[1] ?? true) === true) {
                        $add('warning', 'header-ability-needs-row', "{$name} uses ->can('{$ability[0]}') without passRow: false; header/bulk actions have no row, so a row-scoped ability fails closed and the action never renders.", "Use ->can('{$ability[0]}', passRow: false).");
                    }
                }

                if ($action instanceof BulkAction && $action->getActionUsing() !== null && ! $hasAuth) {
                    $add('warning', 'bulk-closure-unauthorized', "{$name} runs a closure via actionUsing() without ->can()/->authorize().", "Add ->can('ability', passRow: false).");
                }
            }
        }

        // 4. Handlers whose first parameter is a Model receive scoped rows; int handlers must scope themselves.
        foreach ($handlers as $method => $meta) {
            if ($meta['first_param'] !== null && ! $meta['first_param_is_model'] && $meta['used_by_row_action']) {
                $add('info', 'handler-receives-id', "{$method}() receives the primary key; it must call resolveRowInScope(\$rowId) and authorize before writing.", 'Type-hint the Model on the first parameter to receive the already-scoped record instead.');
            }
        }

        // 5. Export / import gates
        if ($table->exportEnabled() && ! $this->overrides($class, 'canExport')) {
            $add('info', 'export-ungated', 'Export is enabled and canExport() is not overridden: exportCsv() is callable by any visitor of the page.', 'Override canExport() if the data is sensitive, or set datatable.export_enabled = false.');
        }
        if (in_array(HasImporting::class, class_uses_recursive($class), true)) {
            if (! $this->overrides($class, 'canImport')) {
                $add('warning', 'import-ungated', 'HasImporting is used but canImport() is not overridden, with import_enabled on, any visitor can import rows.', 'public function canImport(): bool { return auth()->user()?->can(\'import\', ' . class_basename($table->model()) . '::class) ?? false; }');
            }
            if (! $this->overrides($class, 'mapImportRow')) {
                $add('error', 'import-mapper-missing', 'HasImporting is used but mapImportRow() is not implemented: processImport() throws.', 'protected function mapImportRow(array $row, int $lineNumber): ?array { ... }');
            }
        }

        // 6. Filters
        foreach ($table->filters() as $filter) {
            $restricts = [$filter, 'restrictsToOptions'];
            if (is_callable($restricts) && ! $restricts()) {
                $add('info', 'filter-arbitrary-values', "Filter '{$filter->getName()}' accepts values outside its options (allowArbitraryValues()).", 'Keep the option list as the allow-list unless free input is intended.');
            }
        }

        // 7. Caching
        if ((bool) config('datatable.cache_enabled', false) && ! $this->overrides($class, 'cacheKeySuffix')) {
            $add('info', 'cache-key-suffix', 'Query caching is on; the key covers user + query() SQL, but not request-only context (branch, impersonation).', 'Override cacheKeySuffix() if rows depend on something outside the component state.');
        }

        // 8. Expandable rows without eager loads
        if ($table->hasExpandableContent() && ! $this->overrides($class, 'expandedRowRelations')) {
            $add('info', 'expanded-rows-n+1', 'getExpandedContent() is implemented but expandedRowRelations() is not: relations read in the panel cost one query per expanded row.', 'public function expandedRowRelations(): array { return [\'relation\']; }');
        }

        $bySeverity = ['error' => 0, 'warning' => 0, 'info' => 0];
        foreach ($findings as $f) {
            $bySeverity[$f['severity']]++;
        }

        return ['class' => $class, 'summary' => $bySeverity, 'findings' => $findings];
    }

    // ── API reference (live reflection) ───────────────────────────────────────

    /**
     * Public fluent API of the package's column, filter, action and component
     * classes, straight from reflection.
     *
     * @return list<array<string, mixed>>
     */
    public function apiReference(?string $filter = null): array
    {
        $root = dirname(__DIR__);
        $out = [];

        foreach (Finder::create()->files()->in([$root . '/Columns', $root . '/Filters', $root . '/Actions', $root . '/Livewire'])->name('*.php')->depth(0) as $file) {
            $class = 'Anil\DataTable\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($root) + 1, -4));

            if (! class_exists($class)) {
                continue;
            }
            if ($filter !== null && stripos(class_basename($class), $filter) === false) {
                continue;
            }

            $reflection = new ReflectionClass($class);
            $methods = [];

            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() === \Livewire\Component::class || str_starts_with($method->getName(), '__')) {
                    continue;
                }
                // Fluent configuration methods return static; getters are listed separately.
                $returns = (string) ($method->getReturnType() ?? 'mixed');
                $methods[] = [
                    'name'      => $method->getName(),
                    'signature' => $this->signature($method),
                    'fluent'    => $returns === 'static',
                    'static'    => $method->isStatic(),
                    'abstract'  => $method->isAbstract(),
                    'inherited' => $method->getDeclaringClass()->getName() !== $class,
                ];
            }

            $out[] = [
                'class'   => $class,
                'kind'    => $reflection->isAbstract() ? 'abstract' : 'class',
                'extends' => $reflection->getParentClass() !== false ? $reflection->getParentClass()->getName() : null,
                'methods' => $methods,
            ];
        }

        usort($out, static fn (array $a, array $b): int => strcmp((string) $a['class'], (string) $b['class']));

        return $out;
    }

    /** @return array<string, mixed> */
    private function describeColumn(Column $column): array
    {
        $out = [
            'name'              => $column->getName(),
            'type'              => class_basename($column),
            'label'             => $column->getLabel(),
            'sortable'          => $column->isSortable(),
            'sort_column'       => $column->isSortable() ? ($column->getSortUsing() !== null ? '{closure}' : $column->getSortColumn()) : null,
            'searchable'        => $column->isSearchable(),
            'column_searchable' => $column->isColumnSearchable(),
            'editable'          => $column->isEditable(),
            'copyable'          => $column->isCopyable(),
            'toggleable'        => $column->isToggleable(),
            'hidden'            => $column->isHidden(),
            'exportable'        => $column->isExportable(),
            'virtual'           => $column->isVirtual(),
            'relation'          => str_contains($column->getName(), '.'),
            'aggregate'         => $column->hasAggregate() ? ['function' => $column->getAggregateFunction(), 'column' => $column->getAggregateColumn(), 'label' => $column->getAggregateLabel()] : null,
            'inline_filter'     => $column->hasInlineFilter() ? ['type' => $column->getInlineFilterType(), 'column' => $column->getInlineFilterColumn()] : null,
            'formatter'         => $column->hasCustomFormatter(),
        ];

        if ($column->getDescription() !== null) {
            $out['description'] = $column->getDescription();
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function describeFilter(Filter $filter): array
    {
        $out = [
            'name'         => $filter->getName(),
            'type'         => class_basename($filter),
            'label'        => $filter->getLabel(),
            'column'       => $filter->getColumn(),
            'default'      => $filter->hasDefault() ? $filter->getDefault() : null,
            'visible'      => $filter->isVisible(),
            'custom_query' => $this->protectedValue($filter, 'queryUsing') !== null,
        ];

        $restricts = [$filter, 'restrictsToOptions'];
        $options = [$filter, 'getOptions'];

        if (is_callable($restricts) && is_callable($options)) {
            $out['restricts_to_options'] = (bool) $restricts();

            try {
                $out['options'] = count((array) $options());
            } catch (Throwable $e) {
                $out['options'] = 'error: ' . $e->getMessage();
            }
        }

        return $out;
    }

    /**
     * @param class-string $class
     *
     * @return array<string, mixed>
     */
    private function describeAction(Action $action, string $kind, string $class): array
    {
        $handler = $action->getLivewireAction();
        $ability = $this->protectedValue($action, 'ability');

        $out = [
            'name'          => $action->getName(),
            'kind'          => $kind,
            'type'          => class_basename($action),
            'label'         => $action->getLabel(),
            'icon'          => $action->getIcon(),
            'handler'       => $handler,
            'url'           => $this->protectedValue($action, 'url') !== null,
            'confirm'       => $action->requiresConfirm(),
            'authorization' => [
                'can'       => is_array($ability) ? ($ability[0] ?? null) : null,
                'pass_row'  => is_array($ability) ? ($ability[1] ?? null) : null,
                'authorize' => $this->protectedValue($action, 'authorize') instanceof Closure,
                'visible'   => $this->protectedValue($action, 'visible') instanceof Closure,
                'disabled'  => $this->protectedValue($action, 'disabled') instanceof Closure,
            ],
        ];

        if ($action instanceof BulkAction) {
            $out['action_using'] = $action->getActionUsing() !== null;
            $out['deselect_after'] = $action->shouldDeselectAfter();
        }

        if ($handler !== null) {
            $out['handler_status'] = $this->handlerStatus($class, $handler, $kind);
        }

        if ($action instanceof ActionGroup) {
            $out['actions'] = array_map(fn (Action $a): array => $this->describeAction($a, $kind, $class), $action->getActions());
        }

        return $out;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * @param class-string $class
     */
    private function instantiate(string $class): DataTableComponent
    {
        if (! class_exists($class) || ! is_subclass_of($class, DataTableComponent::class)) {
            throw new InvalidArgumentException("{$class} is not a DataTableComponent subclass.");
        }

        $table = $this->app->make($class);

        if (! $table instanceof DataTableComponent) {
            throw new InvalidArgumentException("{$class} did not resolve to a DataTableComponent.");
        }

        return $table;
    }

    /**
     * @param class-string $class
     */
    private function overrides(string $class, string $method): bool
    {
        if (! method_exists($class, $method)) {
            return false;
        }

        // getDeclaringClass() reports the *using* class for trait methods, so the
        // only reliable signal is where the method body lives: anything inside
        // this package (or Livewire) is a default, anything else is the host's.
        $file = (new ReflectionMethod($class, $method))->getFileName();

        if ($file === false) {
            return false;
        }

        $file = str_replace('\\', '/', (string) realpath($file));
        $package = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));

        return ! str_starts_with($file, $package . '/') && ! str_contains($file, '/vendor/livewire/');
    }

    /**
     * @param class-string $class
     *
     * @return array{exists: bool, public: bool, reserved: bool}
     */
    private function handlerStatus(string $class, string $handler, string $kind): array
    {
        $exists = method_exists($class, $handler);
        $public = $exists && (new ReflectionMethod($class, $handler))->isPublic();
        $reserved = in_array($handler, ['handleRowAction', 'handleHeaderAction', 'executeBulkAction', 'confirmAction', 'render', 'mount', 'hydrate', 'dehydrate'], true);

        return ['exists' => $exists, 'public' => $public, 'reserved' => $reserved];
    }

    /**
     * Public methods declared on the table itself (candidate action handlers).
     *
     * @param class-string $class
     *
     * @return array<string, array{first_param: string|null, first_param_is_model: bool, used_by_row_action: bool}>
     */
    private function publicHandlers(string $class): array
    {
        $table = $this->instantiate($class);
        $rowHandlers = array_map(static fn (Action $a): ?string => $a->getLivewireAction(), $this->flattenActions($table->actions()));

        $out = [];
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $class || in_array($method->getName(), ['model', 'columns', 'filters', 'actions', 'headerActions', 'bulkActions', 'query', 'theme'], true)) {
                continue;
            }
            $first = $method->getParameters()[0] ?? null;
            $type = $first?->getType();

            $out[$method->getName()] = [
                'first_param'          => $first !== null ? ($type !== null ? (string) $type : 'mixed') . ' $' . $first->getName() : null,
                'first_param_is_model' => $type instanceof ReflectionNamedType && ! $type->isBuiltin() && is_subclass_of($type->getName(), Model::class),
                'used_by_row_action'   => in_array($method->getName(), $rowHandlers, true),
            ];
        }

        return $out;
    }

    /**
     * @param array<int, Action> $actions
     *
     * @return list<Action>
     */
    private function flattenActions(array $actions): array
    {
        $out = [];
        foreach ($actions as $action) {
            if ($action instanceof ActionGroup) {
                array_push($out, ...$this->flattenActions($action->getActions()));
            } else {
                $out[] = $action;
            }
        }

        return $out;
    }

    private function protectedValue(object $object, string $property): mixed
    {
        $reflection = new ReflectionClass($object);
        while ($reflection !== false) {
            if ($reflection->hasProperty($property)) {
                $prop = $reflection->getProperty($property);

                return $prop->isInitialized($object) ? $prop->getValue($object) : null;
            }
            $reflection = $reflection->getParentClass();
        }

        return null;
    }

    private function signature(ReflectionMethod $method): string
    {
        $params = [];
        foreach ($method->getParameters() as $p) {
            $s = ($p->getType() !== null ? $p->getType() . ' ' : '') . ($p->isVariadic() ? '...' : '') . '$' . $p->getName();
            if ($p->isDefaultValueAvailable()) {
                $default = $p->getDefaultValue();
                $s .= ' = ' . (is_array($default) ? '[]' : var_export($default, true));
            }
            $params[] = $s;
        }

        return $method->getName() . '(' . implode(', ', $params) . ')' . ($method->getReturnType() !== null ? ': ' . $method->getReturnType() : '');
    }

    private function livewireTag(string $class): string
    {
        $root = $this->app->getNamespace();
        $relative = str_starts_with($class, $root . 'Livewire\\') ? substr($class, strlen($root . 'Livewire\\')) : $class;

        return implode('.', array_map(static fn (string $s): string => \Illuminate\Support\Str::kebab($s), explode('\\', $relative)));
    }

    private function classFromFile(string $path): ?string
    {
        $source = @file_get_contents($path);
        if ($source === false || ! str_contains($source, 'DataTableComponent')) {
            return null;
        }
        if (preg_match('/^namespace\s+([^;]+);/m', $source, $ns) !== 1 || preg_match('/^(?:final\s+|abstract\s+)?class\s+(\w+)/m', $source, $cls) !== 1) {
            return null;
        }

        return $ns[1] . '\\' . $cls[1];
    }
}
