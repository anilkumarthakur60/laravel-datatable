<?php

declare(strict_types=1);

namespace Anil\DataTable\Filters;

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Filters\Concerns\InteractsWithOptions;
use Illuminate\Database\Eloquent\Attributes\Scope as LocalScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

class ScopeFilter extends Filter
{
    use InteractsWithOptions;

    /** Named Eloquent scope (e.g. 'status' for ->scopeStatus() or #[Scope] status()). */
    protected ?string $scopeName = null;

    public function scope(string $scopeName): static
    {
        $this->scopeName = $scopeName;

        return $this;
    }

    public function getScopeName(): string
    {
        return $this->scopeName ?? $this->name;
    }

    public function getView(): string
    {
        return 'datatable::filters.scope';
    }

    /**
     * @param Builder<Model> $query
     *
     * @return Builder<Model>
     */
    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        if (! $this->isAllowedOption($value)) {
            return $this->matchNothing($query);
        }

        $scope = $this->getScopeName();
        $model = $query->getModel();

        // hasNamedScope() also recognises #[Scope]-attribute scopes, the Laravel
        // 12/13 idiom. Matching only scopeFoo() made those filters no-op, i.e.
        // return every row: a silent failure whenever the scope is a visibility
        // boundary.
        if (! $model->hasNamedScope($scope)) {
            throw new DataTableException(sprintf(
                'ScopeFilter [%s]: model [%s] has no named scope [%s]. Define scope%s() or annotate a method with #[Scope].',
                $this->name,
                $model::class,
                $scope,
                ucfirst($scope),
            ));
        }

        $arguments = $this->scopeArguments($model, $scope, $value);

        if ($arguments === null) {
            return $query;
        }

        /** @var Builder<Model> */
        return $query->{$scope}(...$arguments);
    }

    /**
     * The arguments to invoke the scope with: an empty list when the scope takes
     * only the builder, or null when the submitted value cannot be passed to it
     * at all (which drops the clause instead of raising a TypeError).
     *
     * @return list<mixed>|null
     */
    private function scopeArguments(Model $model, string $scope, mixed $value): ?array
    {
        $parameter = $this->scopeValueParameter($model, $scope);

        if ($parameter === null) {
            return [];
        }

        $type = $parameter->getType();

        if (! $type instanceof ReflectionNamedType || ! $type->isBuiltin()) {
            return [$value];
        }

        return match ($type->getName()) {
            'array', 'iterable' => ($list = $this->normalizeList($value)) === [] ? null : [$list],
            'string'            => ($string = $this->normalizeScalar($value)) === null
                ? null
                : [is_bool($string) ? ($string ? '1' : '0') : (string) $string],
            'int' => is_numeric($this->normalizeScalar($value))
                ? [(int) $this->normalizeScalar($value)]
                : null,
            'float' => is_numeric($this->normalizeScalar($value))
                ? [(float) $this->normalizeScalar($value)]
                : null,
            'bool' => is_bool($bool = filter_var(
                $this->normalizeScalar($value),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            )) ? [$bool] : null,
            default => [$value],
        };
    }

    /**
     * The scope's value parameter (the one after the builder), or null when the
     * scope declares none.
     */
    private function scopeValueParameter(Model $model, string $scope): ?ReflectionParameter
    {
        $method = $this->scopeMethod($model, $scope);

        if ($method === null) {
            return null;
        }

        return (new ReflectionMethod($model, $method))->getParameters()[1] ?? null;
    }

    /**
     * The method Eloquent will actually call for this scope, resolved in the same
     * order as Model::callNamedScope().
     */
    private function scopeMethod(Model $model, string $scope): ?string
    {
        if (method_exists($model, $scope)) {
            $reflection = new ReflectionMethod($model, $scope);

            if (! $reflection->isPrivate() && $reflection->getAttributes(LocalScope::class) !== []) {
                return $scope;
            }
        }

        $legacy = 'scope' . ucfirst($scope);

        return method_exists($model, $legacy) ? $legacy : null;
    }
}
