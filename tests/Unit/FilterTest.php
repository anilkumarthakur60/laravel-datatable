<?php

declare(strict_types=1);

use Anil\DataTable\Filters\BooleanFilter;
use Anil\DataTable\Filters\DateRangeFilter;
use Anil\DataTable\Filters\Filter;
use Anil\DataTable\Filters\MultiSelectFilter;
use Anil\DataTable\Filters\NullFilter;
use Anil\DataTable\Filters\NumberRangeFilter;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Filters\TextFilter;
use Anil\DataTable\Filters\TrashedFilter;
use Anil\DataTable\Tests\Fixtures\Models\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * A filter type defined outside the package: it must apply and render without
 * any package edit (the OCP guarantee the typed hierarchy exists for).
 */
final class UppercaseTitleFilter extends Filter
{
    public function getView(): string
    {
        return 'datatable::filters.text';
    }

    protected function applyDefault(Builder $query, mixed $value): Builder
    {
        return $query->where($this->getColumn(), '=', strtoupper((string) $value));
    }
}

// ── hasValue(): the "0 is not empty" contract ────────────────────────────────

it('treats falsy-but-real values as values', function (mixed $value): void {
    expect(SelectFilter::make('status')->hasValue($value))->toBeTrue();
})->with([[0], ['0'], [false], [0.0], ['a']]);

it('treats only null, empty string and empty array as no value', function (mixed $value): void {
    expect(SelectFilter::make('status')->hasValue($value))->toBeFalse();
})->with([[null], [''], [[]]]);

// ── default() ────────────────────────────────────────────────────────────────

it('applies a declared default when the client sent nothing', function (): void {
    $query = SelectFilter::make('status')->default('published')->apply(Post::query(), null);

    expect($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['published']);
});

it('counts a declared default as an active value', function (): void {
    expect(SelectFilter::make('status')->default('published')->hasValue(null))->toBeTrue()
        ->and(SelectFilter::make('status')->hasValue(null))->toBeFalse();
});

it('does not re-apply the default once the user has cleared the filter', function (): void {
    $filter = SelectFilter::make('status')->default('published');

    expect($filter->hasValue(''))->toBeFalse()
        ->and($filter->apply(Post::query(), '')->getBindings())->toBe([]);
});

it('lets a submitted value win over the default', function (): void {
    $query = SelectFilter::make('status')->default('published')->apply(Post::query(), 'draft');

    expect($query->getBindings())->toBe(['draft']);
});

it('reports whether a default was declared', function (): void {
    expect(SelectFilter::make('status')->hasDefault())->toBeFalse()
        ->and(SelectFilter::make('status')->default(null)->hasDefault())->toBeTrue()
        ->and(SelectFilter::make('status')->default('x')->getDefault())->toBe('x');
});

// ── queryUsing(): both closure styles (D13) ──────────────────────────────────

it('supports a queryUsing closure that returns nothing', function (): void {
    $filter = TextFilter::make('title')->queryUsing(
        function (Builder $query, mixed $value): void {
            $query->where('status', '=', $value);
        },
    );

    $query = $filter->apply(Post::query(), 'published');

    expect($query)->toBeInstanceOf(Builder::class)
        ->and($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['published']);
});

it('honours a queryUsing closure that returns a different builder', function (): void {
    $filter = TextFilter::make('title')->queryUsing(
        fn (Builder $query, mixed $value): Builder => Post::query()->where('status', '=', $value),
    );

    $query = $filter->apply(Post::query(), 'published');

    expect($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['published']);
});

it('passes the resolved default into a queryUsing closure', function (): void {
    $seen = null;

    $filter = TextFilter::make('title')
        ->default('fallback')
        ->queryUsing(function (Builder $query, mixed $value) use (&$seen): void {
            $seen = $value;
        });

    $filter->apply(Post::query(), null);

    expect($seen)->toBe('fallback');
});

// ── visible() / hidden() ─────────────────────────────────────────────────────

it('never applies a filter that is not visible', function (): void {
    $query = TrashedFilter::make('trashed')->visible(false)->apply(Post::query(), 'only');

    expect($query->toSql())->toBe('select * from "posts"')
        ->and($query->getBindings())->toBe([]);
});

it('supports a visibility closure and its inverse', function (): void {
    expect(SelectFilter::make('status')->visible(fn (): bool => false)->isVisible())->toBeFalse()
        ->and(SelectFilter::make('status')->hidden(fn (): bool => true)->isVisible())->toBeFalse()
        ->and(SelectFilter::make('status')->hidden(false)->isVisible())->toBeTrue()
        ->and(SelectFilter::make('status')->isVisible())->toBeTrue();
});

// ── column() ─────────────────────────────────────────────────────────────────

it('targets a column whose name differs from the filter key', function (): void {
    $query = SelectFilter::make('q')->column('status')->apply(Post::query(), 'draft');

    expect($query->toSql())->toContain('"status" = ?')
        ->and(SelectFilter::make('q')->getColumn())->toBe('q');
});

it('exposes column() on every filter that binds a column', function (string $class): void {
    expect($class::make('q')->column('status')->getColumn())->toBe('status');
})->with([
    TextFilter::class,
    SelectFilter::class,
    MultiSelectFilter::class,
    BooleanFilter::class,
    NullFilter::class,
    DateRangeFilter::class,
    NumberRangeFilter::class,
]);

// ── maxValues ────────────────────────────────────────────────────────────────

it('caps how many values an array filter binds', function (): void {
    $query = MultiSelectFilter::make('status')
        ->maxValues(2)
        ->apply(Post::query(), ['a', 'b', 'c', 'd']);

    expect($query->getBindings())->toBe(['a', 'b']);
});

it('de-duplicates array values', function (): void {
    $query = MultiSelectFilter::make('status')->apply(Post::query(), ['a', 'a', 'b']);

    expect($query->getBindings())->toBe(['a', 'b']);
});

// ── labels, placeholders, views ──────────────────────────────────────────────

it('derives a human label from the filter name', function (): void {
    expect(SelectFilter::make('author_id')->getLabel())->toBe('Author Id')
        ->and(SelectFilter::make('author_id')->label('Writer')->getLabel())->toBe('Writer');
});

it('falls back to a translated placeholder', function (): void {
    expect(SelectFilter::make('status')->getPlaceholder())->toBe('All')
        ->and(SelectFilter::make('status')->placeholder('Any')->getPlaceholder())->toBe('Any');
});

it('resolves the view of every shipped filter type to an existing template', function (string $class): void {
    expect(view()->exists($class::make('x')->getView()))->toBeTrue();
})->with(function (): array {
    $classes = [];

    foreach (glob(__DIR__.'/../../src/Filters/*.php') ?: [] as $file) {
        $class = 'Anil\\DataTable\\Filters\\'.basename($file, '.php');

        if (class_exists($class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[basename($file, '.php')] = $class;
        }
    }

    return $classes;
});

// ── open for extension ──────────────────────────────────────────────────────

it('applies a filter type declared outside the package', function (): void {
    $query = UppercaseTitleFilter::make('title')->apply(Post::query(), 'hello');

    expect($query->getBindings())->toBe(['HELLO'])
        ->and(view()->exists(UppercaseTitleFilter::make('title')->getView()))->toBeTrue();
});
