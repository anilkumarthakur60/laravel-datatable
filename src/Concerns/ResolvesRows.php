<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Exceptions\DataTableException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

/**
 * The single seam through which every mutating entry point resolves the records
 * it is about to touch.
 *
 * Row ids and selection arrays arrive from the browser, so they are attacker
 * controlled: an id the table would never display is one `$wire` call away.
 * Everything here re-reads the record through {@see query()}: the authorization
 * boundary a host app scopes with tenancy/ownership constraints, so an action
 * physically cannot reach outside the table.
 *
 * `query()` is used deliberately in preference to `buildQuery()`: the latter also
 * applies the *current* search/sort/filter state, which would make a legitimate
 * action fail merely because the user had typed something into the search box.
 */
trait ResolvesRows
{
    /**
     * The table's base query: the authorization boundary.
     *
     * @return Builder<Model>
     */
    abstract public function query(): Builder;

    abstract public function getModel(): Model;

    /**
     * Re-read a client-supplied row id through the table's own base query.
     *
     * Returns null for null, '', booleans, arrays, objects, and for any id the
     * table's query would not return. Callers treat null as "stale row" and
     * quietly do nothing: it is indistinguishable from another user having
     * deleted the record a moment earlier, and must never become a 500.
     */
    protected function resolveRowInScope(mixed $rowId): ?Model
    {
        if (! is_scalar($rowId) || is_bool($rowId) || $rowId === '') {
            return null;
        }

        return $this->query()->whereKey($rowId)->first();
    }

    /**
     * Re-resolve the client-supplied bulk selection through the table's query.
     *
     * Requires the {@see HasBulkSelection} trait, which declares `$selectedRows`.
     *
     * @return array<int, string> Only the ids that survived re-scoping.
     */
    protected function resolveSelectedIdsInScope(): array
    {
        return $this->resolveIdsInScope($this->selectedRows);
    }

    /**
     * Intersect a set of candidate ids with the table's own query.
     *
     * @param array<array-key, mixed> $ids
     *
     * @return array<int, string>
     */
    protected function resolveIdsInScope(array $ids): array
    {
        $candidates = $this->normaliseRowIds($ids);

        if ($candidates === []) {
            return [];
        }

        return $this->query()
            ->whereKey($candidates)
            ->limit($this->maxSelectableRows())
            ->pluck($this->getModel()->getQualifiedKeyName())
            ->map(static fn (mixed $id): string => (string) $id)
            ->all();
    }

    /**
     * Normalise a client id array: drop non-scalars and blanks, de-duplicate,
     * cast to string so page checkboxes (always strings) and programmatic
     * selections compare consistently, and cap the cardinality.
     *
     * The cap is the load-bearing part: without it a single `$wire.$set` of
     * 100 000 ids turns one bulk action into a whole-table operation.
     *
     * @param array<array-key, mixed> $ids
     *
     * @return array<int, string>
     */
    protected function normaliseRowIds(array $ids): array
    {
        $max = $this->maxSelectableRows();

        /** @var array<string, string> $normalised */
        $normalised = [];

        foreach ($ids as $id) {
            if (! is_scalar($id) || is_bool($id)) {
                continue;
            }

            $id = (string) $id;

            if ($id === '') {
                continue;
            }

            $normalised[$id] = $id;

            if (count($normalised) >= $max) {
                break;
            }
        }

        return array_values($normalised);
    }

    /**
     * Hard ceiling on how many rows one selection may carry. Override per table.
     */
    protected function maxSelectableRows(): int
    {
        return max(1, (int) config('datatable.max_bulk_rows', 1000));
    }

    /**
     * Assert that an action's target method is a public method of this component.
     *
     * `$this->{$method}()` is an in-class call, so without this check it reaches
     * `protected` internals and bypasses the very allow-list Livewire uses to
     * keep them off the wire; a typo'd method name reaches `Component::__call`
     * and becomes an uncaught 500 on a user's click.
     *
     * @throws DataTableException when the target is missing, non-public or reserved
     */
    protected function assertCallableAction(?string $method): string
    {
        if ($method === null || trim($method) === '') {
            throw new DataTableException(sprintf(
                'A DataTable action on [%s] has no target method. Pass a public method name to action().',
                static::class,
            ));
        }

        if (in_array($method, $this->reservedActionMethods(), true) || ! $this->isPublicActionTarget($method)) {
            throw new DataTableException(sprintf(
                'DataTable action targets [%s], which is not a callable public method on [%s]. '
                . 'Action methods must be public methods declared by the component itself.',
                $method,
                static::class,
            ));
        }

        return $method;
    }

    /**
     * Invoke a row action's handler with the resolved, in-scope record.
     *
     * Backwards compatibility: the handler keeps receiving the primary key by
     * default, so `public function deleteRow(int $rowId)` goes on working. A
     * handler that type-hints a Model on its first parameter opts in to being
     * handed the already-scoped model instead.
     */
    protected function callRowHandler(string $method, Model $row): void
    {
        $method = $this->assertCallableAction($method);

        $this->{$method}($this->rowHandlerArgument($method, $row));
    }

    /**
     * Decide what a row handler receives: the model, or its primary key.
     */
    protected function rowHandlerArgument(string $method, Model $row): mixed
    {
        $parameters = (new ReflectionMethod($this, $method))->getParameters();

        if ($parameters === []) {
            return $row->getKey();
        }

        return $this->parameterAcceptsModel($parameters[0]) ? $row : $row->getKey();
    }

    /**
     * Method names that may never be an action target, because dispatching one
     * from inside a dispatch would re-enter the dispatcher.
     *
     * @return array<int, string>
     */
    protected function reservedActionMethods(): array
    {
        return [
            'render',
            'mount',
            'boot',
            'booted',
            'handleRowAction',
            'handleHeaderAction',
            'confirmBulkAction',
            'executeBulkAction',
            'confirmAction',
            'cancelAction',
            'openConfirmModal',
        ];
    }

    private function isPublicActionTarget(string $method): bool
    {
        if (! method_exists($this, $method)) {
            return false;
        }

        $reflection = new ReflectionMethod($this, $method);

        return $reflection->isPublic()
            && ! $reflection->isStatic()
            && $reflection->getDeclaringClass()->getName() !== Component::class;
    }

    private function parameterAcceptsModel(ReflectionParameter $parameter): bool
    {
        $type = $parameter->getType();

        if ($type === null) {
            return false;
        }

        $candidates = $type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType
            ? $type->getTypes()
            : [$type];

        foreach ($candidates as $candidate) {
            if ($candidate instanceof ReflectionNamedType
                && ! $candidate->isBuiltin()
                && is_a($candidate->getName(), Model::class, true)) {
                return true;
            }
        }

        return false;
    }
}
