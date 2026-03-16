<?php

declare(strict_types=1);

namespace Anil\DataTable\Concerns;

use Anil\DataTable\Columns\Column;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

/**
 * Shared helpers for working with dotted "relation.column" identifiers.
 *
 * Centralises the parsing and query construction that was previously duplicated
 * across {@see HasSearch}, {@see HasColumnSearch} and {@see HasSorting}.
 *
 * SECURITY CONTRACT
 * -----------------
 * Identifiers handed to these helpers may originate from client state
 * (`?sort=`, `columnSearch` array keys). Two rules keep that safe:
 *
 * 1. Callers MUST validate the identifier against the server-declared column set
 *    first: {@see self::isDeclaredColumn()}. A name the table never declared is
 *    dropped before it reaches a builder.
 * 2. A relation is only ever resolved through {@see self::resolveRelationInstance()},
 *    which verifies an actual {@see Relation} instance. `method_exists()` is NOT a
 *    relation check: every zero-argument public model method would otherwise be
 *    invokable by name (`?sort=save.x` inserted a row; `columnSearch['truncate.x']`
 *    emptied the table).
 */
trait ResolvesRelationColumns
{
    /**
     * Member names that must never be invoked while resolving a relation, even
     * when an application model re-declares them outside the framework namespace.
     *
     * Lower-cased because PHP method names are case-insensitive (`?sort=SAVE.x`).
     *
     * @var list<string>
     */
    private const NEVER_INVOKABLE_MEMBERS = [
        'save', 'savequietly', 'saveorfail', 'push', 'pushquietly',
        'update', 'updatequietly', 'updateorfail', 'updateorcreate',
        'delete', 'deletequietly', 'deleteorfail', 'forcedelete', 'forcedeletequietly',
        'restore', 'restorequietly', 'touch', 'touchquietly',
        'truncate', 'insert', 'insertorignore', 'insertgetid', 'upsert',
        'create', 'forcecreate', 'forcecreatequietly', 'createquietly', 'firstorcreate',
        'increment', 'decrement', 'incrementquietly', 'decrementquietly',
        'incrementeach', 'decrementeach', 'incrementeachquietly', 'decrementeachquietly',
        'refresh', 'fresh', 'replicate', 'replicatequietly', 'finish', 'flush',
    ];

    /** Maximum identifier length accepted for a column / relation segment. */
    private const MAX_IDENTIFIER_LENGTH = 128;

    /** Escape character used with LIKE. Safe as a literal in every supported grammar. */
    private const LIKE_ESCAPE = '!';

    /** Whether a column identifier targets a related model (e.g. "author.name"). */
    protected function isRelationColumn(string $column): bool
    {
        return str_contains($column, '.');
    }

    /**
     * Split "relation.column" into its relation path and final field.
     *
     * The relation path keeps any nested dot notation (e.g. "author.company"),
     * while the field is always the segment after the last dot.
     *
     * @return array{0: string, 1: string} [relationPath, field]
     */
    protected function splitRelationColumn(string $column): array
    {
        $lastDot = strrpos($column, '.');

        if ($lastDot === false) {
            return ['', $column];
        }

        return [substr($column, 0, $lastDot), substr($column, $lastDot + 1)];
    }

    /**
     * Column names this table declared, optionally narrowed to a capability.
     *
     * @param 'any'|'sortable'|'searchable'|'columnSearchable' $capability
     *
     * @return list<string>
     */
    protected function declaredColumnNames(string $capability = 'any'): array
    {
        $names = [];

        foreach ($this->columns() as $column) {
            if (! $column instanceof Column) {
                continue;
            }

            $allowed = match ($capability) {
                'sortable'         => $column->isSortable(),
                'searchable'       => $column->isSearchable(),
                'columnSearchable' => $column->isColumnSearchable(),
                default            => true,
            };

            if ($allowed) {
                $names[] = $column->getName();
            }
        }

        return $names;
    }

    /**
     * Whether $column is a column this table declared (and opted in to $capability).
     *
     * Client-supplied identifiers (`?sort=`, `columnSearch` keys) MUST pass through
     * here before they are used as a relation name or a SQL identifier.
     *
     * @param 'any'|'sortable'|'searchable'|'columnSearchable' $capability
     */
    protected function isDeclaredColumn(string $column, string $capability = 'any'): bool
    {
        if (! $this->isSafeColumnIdentifier($column)) {
            return false;
        }

        return in_array($column, $this->declaredColumnNames($capability), true);
    }

    /**
     * Structural sanity check for a (possibly dotted) column identifier.
     *
     * Rejects empty segments, `*`, quoting attempts and anything that is not a
     * plain identifier, so an unusable name can never reach the grammar.
     */
    protected function isSafeColumnIdentifier(string $column): bool
    {
        if ($column === '' || strlen($column) > self::MAX_IDENTIFIER_LENGTH) {
            return false;
        }

        foreach (explode('.', $column) as $segment) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve a single relation name on $model into its Relation instance.
     *
     * Returns null when the name is not a relation. It never throws or falls through
     * to a raw identifier. The method is invoked only after its declared return
     * type (or a registered relation resolver) proves it produces a
     * Relation, so no arbitrary model member can be triggered by name.
     */
    protected function resolveRelationInstance(Model $model, string $name): ?Relation
    {
        if (! $this->isSafeColumnIdentifier($name) || str_contains($name, '.')) {
            return null;
        }

        if (in_array(strtolower($name), self::NEVER_INVOKABLE_MEMBERS, true)) {
            return null;
        }

        // Catches Throwable, not ReflectionException: the reflection call is
        // already guarded by method_exists(), and relationResolver() runs host
        // application code that may raise anything at all. A leaked exception
        // here would turn a crafted ?sort= into a 500.
        try {
            // Relations registered at runtime via Model::resolveRelationUsing().
            $resolver = $model->relationResolver($model::class, $name);

            if ($resolver instanceof Closure) {
                return $this->relationFrom(static fn (): mixed => $resolver($model));
            }

            if (! method_exists($model, $name)) {
                return null;
            }

            $method = new ReflectionMethod($model, $name);
        } catch (Throwable) {
            return null;
        }

        if (! $method->isPublic() || $method->isStatic() || $method->getNumberOfParameters() > 0) {
            return null;
        }

        if (! $this->isInvokableRelationMethod($method)) {
            return null;
        }

        return $this->relationFrom(static fn (): mixed => $model->{$name}());
    }

    /**
     * Walk a dotted relation path and return the model it terminates on.
     *
     * @return Model|null null when any segment is not a real relation
     */
    protected function resolveRelationPathModel(Model $model, string $path): ?Model
    {
        if ($path === '') {
            return null;
        }

        foreach (explode('.', $path) as $segment) {
            $relation = $this->resolveRelationInstance($model, $segment);

            if ($relation === null) {
                return null;
            }

            $model = $relation->getRelated();
        }

        return $model;
    }

    /**
     * Escape LIKE metacharacters so user input is matched literally.
     *
     * Pair with an `ESCAPE '!'` clause: see {@see self::addLikeConstraint()}.
     */
    protected function escapeLikeTerm(string $term): string
    {
        $escape = self::LIKE_ESCAPE;

        return str_replace(
            [$escape, '%', '_'],
            [$escape . $escape, $escape . '%', $escape . '_'],
            $term,
        );
    }

    /**
     * Apply a LIKE constraint against a (possibly related) column.
     *
     * A column that does not resolve to a real relation is skipped entirely; it is
     * never emitted as a raw identifier.
     *
     * @param Builder<Model> $query
     */
    protected function applyRelationLike(Builder $query, string $column, string $term, bool $or = false): void
    {
        if ($term === '') {
            return;
        }

        $this->applyRelationConstraint(
            $query,
            $column,
            function (Builder $target, string $field, string $boolean) use ($term): void {
                $this->addLikeConstraint($target, $field, $term, $boolean);
            },
            $or,
        );
    }

    /**
     * Apply an arbitrary constraint to a column that may live on a related table.
     *
     * The callback receives the builder to constrain, the *final* field name on
     * that builder, and the boolean it should join with, so a caller never has
     * to know whether it ended up on the base table or inside a `whereHas()`.
     *
     * A column that does not resolve to a real relation is skipped entirely; it
     * is never emitted as a raw identifier, and no member of the model is ever
     * invoked by name.
     *
     * @param Builder<Model> $query
     * @param Closure(Builder<Model>, string, 'and'|'or'): void $constraint
     */
    protected function applyRelationConstraint(Builder $query, string $column, Closure $constraint, bool $or = false): void
    {
        if (! $this->isSafeColumnIdentifier($column)) {
            return;
        }

        if (! $this->isRelationColumn($column)) {
            $constraint($query, $column, $or ? 'or' : 'and');

            return;
        }

        [$relationPath, $field] = $this->splitRelationColumn($column);

        // Every segment of the path must resolve to a real relation before the
        // name is handed to whereHas(), which would otherwise invoke it blindly.
        if ($this->resolveRelationPathModel($query->getModel(), $relationPath) === null) {
            return;
        }

        $method = $or ? 'orWhereHas' : 'whereHas';

        $query->{$method}(
            $relationPath,
            static function (Builder $relationQuery) use ($constraint, $field): void {
                // The disjunction is carried by orWhereHas(); inside the closure
                // the constraint is always an AND against the related row.
                $constraint($relationQuery, $field, 'and');
            },
        );
    }

    /**
     * Apply an ORDER BY for a related column using a correlated subquery.
     *
     * Returns false when the relation cannot be resolved (unknown relation,
     * nested path, or unsupported relation type) so the caller can fall back.
     *
     * @param Builder<Model> $query
     * @param 'asc'|'desc' $direction
     */
    protected function applyRelationSort(Builder $query, string $column, string $direction): bool
    {
        $subQuery = $this->relationValueSubQuery($query, $column);

        if ($subQuery === null) {
            return false;
        }

        $query->orderBy($subQuery, $direction);

        return true;
    }

    /**
     * Build the correlated subquery that yields a related column's value for the
     * current row: the expression behind both relation sorting and relation
     * aggregates.
     *
     * Returns null (never a raw identifier, never a thrown exception) when the
     * relation cannot be resolved: an unknown name, a nested path, or a relation
     * type that has no single-value correlation.
     *
     * @param Builder<Model> $query
     */
    protected function relationValueSubQuery(Builder $query, string $column): ?QueryBuilder
    {
        if (! $this->isSafeColumnIdentifier($column)) {
            return null;
        }

        [$relationPath, $field] = $this->splitRelationColumn($column);

        // Only single-level relations can be expressed as a correlated subquery here.
        if ($relationPath === '' || str_contains($relationPath, '.')) {
            return null;
        }

        $parent = $query->getModel();
        $relation = $this->resolveRelationInstance($parent, $relationPath);

        if ($relation === null || $relation instanceof MorphTo) {
            return null;
        }

        $related = $relation->getRelated();

        // A self-referencing relation ("Category::parent()") must be aliased or the
        // inner FROM shadows the outer row and the correlation silently evaluates
        // to NULL for every row, turning the ORDER BY into a no-op.
        $alias = $related->getTable() === $parent->getTable()
            ? 'dt_rel_' . substr(hash('xxh128', $relationPath . '|' . $field), 0, 12)
            : null;

        // Build from the relation's own query so its constraints
        // (->where('status', 'published'), soft deletes, ...) are preserved.
        $subQuery = $relation->getQuery()->clone();

        if ($alias !== null) {
            $subQuery->from($related->getTable() . ' as ' . $alias);
        }

        $qualify = static fn (string $name): string => ($alias ?? $related->getTable()) . '.' . $name;

        $subQuery->select($qualify($field))->limit(1);

        if ($relation instanceof BelongsTo) {
            $subQuery->whereColumn(
                $qualify($relation->getOwnerKeyName()),
                $relation->getQualifiedForeignKeyName(),
            );
        } elseif ($relation instanceof HasOneOrMany) {
            $subQuery->whereColumn(
                $qualify($relation->getForeignKeyName()),
                $relation->getQualifiedParentKeyName(),
            );

            // LIMIT 1 without an ORDER BY picks an engine-dependent row; make the
            // sort key deterministic for to-many relations.
            $subQuery->orderBy($qualify($related->getKeyName()));
        } else {
            return null;
        }

        return $subQuery->toBase();
    }

    /**
     * Add `column LIKE %term%`, escaping LIKE metacharacters in the term.
     *
     * The escaped form is only emitted when the term actually contains a
     * metacharacter, so ordinary searches keep producing plain `LIKE ?` SQL.
     *
     * @param Builder<Model> $query
     * @param 'and'|'or' $boolean
     */
    private function addLikeConstraint(Builder $query, string $column, string $term, string $boolean): void
    {
        if (strpbrk($term, '%_' . self::LIKE_ESCAPE) === false) {
            $method = $boolean === 'or' ? 'orWhere' : 'where';
            $query->{$method}($column, 'LIKE', '%' . $term . '%');

            return;
        }

        $sql = $query->getQuery()->getGrammar()->wrap($column)
            . " like ? escape '" . self::LIKE_ESCAPE . "'";

        $method = $boolean === 'or' ? 'orWhereRaw' : 'whereRaw';
        $query->{$method}($sql, ['%' . $this->escapeLikeTerm($term) . '%']);
    }

    /**
     * Whether a reflected model method may be invoked to obtain a relation.
     *
     * A declared `Relation` return type is the primary proof. Legacy relations
     * without a return type stay supported (backward compatibility) but only when
     * declared by the application's own model, never by the framework, that is
     * what keeps `save`, `touch`, `restore` and friends unreachable.
     */
    private function isInvokableRelationMethod(ReflectionMethod $method): bool
    {
        $returnType = $method->getReturnType();

        if ($returnType instanceof ReflectionNamedType && ! $returnType->isBuiltin()) {
            return is_a($returnType->getName(), Relation::class, true);
        }

        if ($returnType !== null) {
            return false;
        }

        return ! str_starts_with($method->getDeclaringClass()->getName(), 'Illuminate\\');
    }

    /**
     * Invoke a relation factory without the parent-key constraint and verify the
     * result really is a Relation.
     *
     * @param Closure(): mixed $factory
     */
    private function relationFrom(Closure $factory): ?Relation
    {
        try {
            $relation = Relation::noConstraints($factory);
        } catch (Throwable) {
            return null;
        }

        return $relation instanceof Relation ? $relation : null;
    }
}
