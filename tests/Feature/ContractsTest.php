<?php

declare(strict_types=1);

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Actions\ActionGroup;
use Anil\DataTable\Actions\BulkAction;
use Anil\DataTable\Actions\HeaderAction;
use Anil\DataTable\Actions\RowAction;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Contracts\DataTableContract;
use Anil\DataTable\Contracts\HasActions;
use Anil\DataTable\Contracts\HasBulkActions;
use Anil\DataTable\Contracts\HasColumns;
use Anil\DataTable\Contracts\HasFilters;
use Anil\DataTable\Filters\Filter;
use Anil\DataTable\Livewire\DataTableComponent;
use Anil\DataTable\Tests\Fixtures\GroupedActionsTable;
use Anil\DataTable\Tests\Fixtures\PostsTable;
use Anil\DataTable\Tests\Fixtures\ScopedPostsTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The contracts were decorative: five interfaces, zero type hints, and one
 * annotation (`actions(): RowAction[]`) that every implementation contradicted.
 * These tests make the contract load-bearing, if it drifts from what the
 * component really offers, the suite says so.
 */

/** The whole surface a consumer implements or overrides. */
function contractMethods(): array
{
    return ['model', 'query', 'columns', 'filters', 'actions', 'headerActions', 'bulkActions'];
}

it('is implemented by the component', function (): void {
    expect(DataTableComponent::class)->toImplement(DataTableContract::class);
});

it('declares exactly the surface a table defines', function (): void {
    $declared = array_map(
        fn (ReflectionMethod $method): string => $method->getName(),
        (new ReflectionClass(DataTableContract::class))->getMethods(),
    );

    // Growth here is a deliberate act, not an accident: every method added is a
    // new obligation on all 13 host-app tables.
    expect($declared)->toEqualCanonicalizing(contractMethods());
});

it('is honest: the component really implements every declared method', function (string $method): void {
    $component = new ReflectionClass(DataTableComponent::class);

    expect($component->hasMethod($method))->toBeTrue();

    $implementation = $component->getMethod($method);
    $declaration = (new ReflectionClass(DataTableContract::class))->getMethod($method);

    expect($implementation->isPublic())->toBeTrue()
        ->and($implementation->getNumberOfParameters())->toBe($declaration->getNumberOfParameters())
        ->and((string) $implementation->getReturnType())->toBe((string) $declaration->getReturnType());
})->with(fn (): array => contractMethods());

it('keeps the deprecated role interfaces usable', function (string $role): void {
    // They are merged into DataTableContract, but an existing
    // `implements HasColumns` or type hint must keep compiling.
    expect(is_subclass_of(DataTableContract::class, $role))->toBeTrue()
        ->and(DataTableComponent::class)->toImplement($role);
})->with([HasActions::class, HasBulkActions::class, HasColumns::class, HasFilters::class]);

it('marks every merged role interface deprecated', function (string $role): void {
    expect((string) (new ReflectionClass($role))->getDocComment())->toContain('@deprecated');
})->with([HasActions::class, HasBulkActions::class, HasColumns::class, HasFilters::class]);

it('is satisfied by a real table', function (string $table): void {
    /** @var class-string<DataTableContract> $table */
    $instance = new $table;

    expect($instance)->toBeInstanceOf(DataTableContract::class)
        ->and($instance->model())->toBeString()
        ->and(is_a($instance->model(), Model::class, true))->toBeTrue()
        ->and($instance->query())->toBeInstanceOf(Builder::class);
})->with([PostsTable::class, ScopedPostsTable::class, GroupedActionsTable::class]);

it('returns the annotated shapes at runtime', function (string $table): void {
    /** @var class-string<DataTableContract> $table */
    $instance = new $table;

    foreach ($instance->columns() as $column) {
        expect($column)->toBeInstanceOf(Column::class);
    }

    foreach ($instance->filters() as $filter) {
        expect($filter)->toBeInstanceOf(Filter::class);
    }

    foreach ($instance->actions() as $action) {
        // The declared union: widened from the RowAction[] the interface used
        // to promise, which no implementation ever honoured.
        expect($action)->toBeInstanceOf(Action::class)
            ->and($action instanceof RowAction || $action instanceof ActionGroup)->toBeTrue();
    }

    foreach ($instance->headerActions() as $action) {
        expect($action)->toBeInstanceOf(HeaderAction::class);
    }

    foreach ($instance->bulkActions() as $action) {
        expect($action)->toBeInstanceOf(BulkAction::class);
    }
})->with([PostsTable::class, ScopedPostsTable::class, GroupedActionsTable::class]);

it('gives every shipped action the shared base class', function (): void {
    $classes = [];

    foreach (glob(__DIR__ . '/../../src/Actions/*.php') ?: [] as $file) {
        $class = 'Anil\DataTable\Actions\\' . basename($file, '.php');

        if (class_exists($class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    expect($classes)->not->toBeEmpty();

    foreach ($classes as $class) {
        expect(is_subclass_of($class, Action::class))->toBeTrue($class . ' must extend ' . Action::class);
    }
});

/**
 * Every public fluent setter on Action, mapped to the reader that exposes what
 * it stored. A6-08 was a whole family of bugs of one shape: the fluent API
 * accepted visible(), disabled() and confirm() on header and bulk actions,
 * returned $this, and discarded them. A setter with no reader is that bug.
 */
function actionSetterReaders(): array
{
    return [
        'label'     => 'getLabel',
        'ariaLabel' => 'getAriaLabel',
        'tooltip'   => 'getTooltip',
        'icon'      => 'getIcon',
        'class'     => 'getClass',
        'confirm'   => 'requiresConfirm',
        'visible'   => 'isVisible',
        'disabled'  => 'isDisabled',
        'authorize' => 'isActionable',
        'can'       => 'isActionable',
        'action'    => 'getLivewireAction',
    ];
}

it('exposes a reader for every fluent setter the base action declares', function (): void {
    $setters = array_map(
        fn (ReflectionMethod $method): string => $method->getName(),
        array_values(array_filter(
            (new ReflectionClass(Action::class))->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method): bool => ! $method->isStatic()
                && ! $method->isConstructor()
                && (string) $method->getReturnType() === 'static',
        )),
    );

    // A new fluent setter must be added to the map above, which forces the
    // author to name the reader that makes it observable.
    expect($setters)->toEqualCanonicalizing(array_keys(actionSetterReaders()));

    foreach (actionSetterReaders() as $setter => $reader) {
        expect(method_exists(Action::class, $reader))
            ->toBeTrue("Action::{$setter}() is accepted but {$reader}() does not exist to read it back.");
    }
});

it('has a consumer outside the action classes for every gate it declares', function (array $readers): void {
    // The readers the dispatcher and the template must actually call. Reads
    // inside src/Actions are excluded: a getter calling itself is not a
    // consumer, which is how a setter can look wired while nothing uses it.
    // Each row lists the acceptable readers for one concern: isActionable()
    // subsumes isVisible()/isDisabled(), so either shape counts.
    $sources = '';

    foreach ([__DIR__ . '/../../src', __DIR__ . '/../../resources'] as $root) {
        /** @var iterable<SplFileInfo> $files */
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            if (! $file->isFile() || ! in_array($file->getExtension(), ['php', 'blade'], true)) {
                continue;
            }

            if (str_contains(str_replace('\\', '/', $file->getPathname()), '/src/Actions/')) {
                continue;
            }

            $sources .= (string) file_get_contents($file->getPathname());
        }
    }

    $found = array_values(array_filter(
        $readers,
        fn (string $reader): bool => str_contains($sources, '->' . $reader . '('),
    ));

    expect($found)->not->toBeEmpty(
        'Nothing outside src/Actions calls any of: ' . implode(', ', $readers) . '().',
    );
})->with([
    'authorization gate' => [['isActionable']],
    'visibility'         => [['isActionable', 'isVisible']],
    'disabled state'     => [['isActionable', 'isDisabled', 'getAriaDisabled']],
    'confirmation'       => [['requiresConfirm']],
    'livewire target'    => [['getLivewireAction', 'isLivewireAction']],
    'label'              => [['getLabel', 'getAriaLabel']],
    'icon'               => [['getIcon']],
    'css class'          => [['getClass']],
    'url'                => [['resolveUrl', 'hasUrl']],
    'new tab'            => [['isNewTab']],
    'group members'      => [['getActions', 'getActionableActions']],
]);
