<?php

declare(strict_types=1);

use Anil\DataTable\Actions\Action;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Filters\Filter;

/**
 * Load-time integrity of every shipped class.
 *
 * Two whole column types shipped broken because nothing ever instantiated them:
 * ProgressColumn had a max() signature incompatible with its parent (a fatal on
 * class load, so ProgressColumn::make() could never be called), and
 * columns/rating.blade.php had no class behind it at all. HeaderAction later
 * broke the same way through a redeclared property type. These tests are cheap
 * and make that class of defect impossible to ship again.
 */
function datatableClassesIn(string $directory, string $namespace): array
{
    $classes = [];

    foreach (glob(__DIR__.'/../../src/'.$directory.'/*.php') ?: [] as $file) {
        $class = $namespace.'\\'.basename($file, '.php');

        if (! class_exists($class)) {
            continue;
        }

        if ((new ReflectionClass($class))->isAbstract()) {
            continue;
        }

        $classes[basename($file, '.php')] = $class;
    }

    return $classes;
}

it('can instantiate every shipped column type', function (string $class): void {
    $column = $class::make('title');

    expect($column)->toBeInstanceOf(Column::class)
        ->and($column->getName())->toBe('title')
        ->and($column->getView())->toBeString()->not->toBe('');
})->with(fn (): array => datatableClassesIn('Columns', 'Anil\\DataTable\\Columns'));

it('can instantiate every shipped filter type', function (string $class): void {
    expect($class::make('status'))->toBeInstanceOf(Filter::class);
})->with(fn (): array => datatableClassesIn('Filters', 'Anil\\DataTable\\Filters'));

it('can instantiate every shipped action type', function (string $class): void {
    expect($class::make('delete'))->toBeInstanceOf(Action::class);
})->with(fn (): array => datatableClassesIn('Actions', 'Anil\\DataTable\\Actions'));

it('ships a column class for every column view', function (): void {
    $views = array_map(
        static fn (string $path): string => basename($path, '.blade.php'),
        glob(__DIR__.'/../../resources/views/columns/*.blade.php') ?: [],
    );

    $classes = array_map(
        static fn (string $name): string => strtolower(str_replace('Column', '', $name)),
        array_keys(datatableClassesIn('Columns', 'Anil\\DataTable\\Columns')),
    );

    $orphans = array_values(array_diff(array_map(
        static fn (string $view): string => str_replace('-', '', $view),
        $views,
    ), $classes));

    expect($orphans)->toBe([], 'Column views with no class behind them: '.implode(', ', $orphans));
});

it('resolves the view of every column type to an existing template', function (string $class): void {
    expect(view()->exists($class::make('x')->getView()))->toBeTrue();
})->with(fn (): array => datatableClassesIn('Columns', 'Anil\\DataTable\\Columns'));
