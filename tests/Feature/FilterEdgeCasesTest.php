<?php

declare(strict_types=1);

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Filters\BooleanFilter;
use Anil\DataTable\Filters\DateRangeFilter;
use Anil\DataTable\Filters\MultiSelectFilter;
use Anil\DataTable\Filters\NullFilter;
use Anil\DataTable\Filters\NumberRangeFilter;
use Anil\DataTable\Filters\RelationshipFilter;
use Anil\DataTable\Filters\RelationshipMultiFilter;
use Anil\DataTable\Filters\ScopeFilter;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Filters\TextFilter;
use Anil\DataTable\Filters\TrashedFilter;
use Anil\DataTable\Tests\Fixtures\FilterSchema;
use Anil\DataTable\Tests\Fixtures\Models\FilterableAuthor;
use Anil\DataTable\Tests\Fixtures\Models\FilterablePost;
use Anil\DataTable\Tests\Fixtures\Models\PlainPost;

/**
 * Crafted and mistyped filter values. Every case below used to be a 500, a PHP
 * warning, or a silently mangled query; none of them may be any of those now.
 * With failOnWarning/failOnNotice on, "the test passed" is itself the assertion
 * that no warning was raised.
 */
beforeEach(function (): void {
    FilterSchema::create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function edgePost(array $attributes = []): FilterablePost
{
    return FilterablePost::create(array_merge([
        'title'  => 'Untitled',
        'status' => 'draft',
    ], $attributes));
}

function unfilteredSql(): string
{
    return FilterablePost::query()->toSql();
}

// ── array values where a scalar is expected ──────────────────────────────────

it('drops the clause instead of stringifying an array', function (callable $apply): void {
    $query = $apply(FilterablePost::query());

    expect($query->toSql())->toBe(unfilteredSql())
        ->and($query->getBindings())->toBe([]);
})->with([
    'text'     => [fn ($q) => TextFilter::make('title')->apply($q, ['a'])],
    'select'   => [fn ($q) => SelectFilter::make('status')->apply($q, ['draft'])],
    'boolean'  => [fn ($q) => BooleanFilter::make('is_published')->apply($q, ['1'])],
    'null'     => [fn ($q) => NullFilter::make('category')->apply($q, ['null'])],
    'trashed'  => [fn ($q) => TrashedFilter::make('trashed')->apply($q, ['only'])],
    'daterange' => [fn ($q) => DateRangeFilter::make('published_at')
        ->apply($q, ['from' => ['2026-01-06', 'x']])],
]);

it('never counts an array handed to a scalar filter as an active value', function (): void {
    expect(TextFilter::make('title')->hasValue(['a']))->toBeFalse()
        ->and(SelectFilter::make('status')->hasValue(['draft']))->toBeFalse()
        ->and(BooleanFilter::make('is_published')->hasValue(['1']))->toBeFalse()
        ->and(NullFilter::make('category')->hasValue(['null']))->toBeFalse()
        ->and(TrashedFilter::make('trashed')->hasValue(['only']))->toBeFalse();
});

it('drops a nested array from a multi-select instead of raising', function (): void {
    edgePost(['title' => 'News', 'category' => 'news']);

    $filter = MultiSelectFilter::make('category')->allowArbitraryValues();

    expect($filter->apply(FilterablePost::query(), [['news']])->toSql())->toBe(unfilteredSql())
        ->and($filter->hasValue([['news']]))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), ['news', ['blog']])->getBindings())
        ->toBe(['news']);
});

it('drops a nested array from a relationship multi filter instead of raising', function (): void {
    $filter = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->foreignKey('filterable_author_id');

    expect($filter->apply(FilterablePost::query(), [['1']])->toSql())->toBe(unfilteredSql());
});

it('does not pass an array to a scope that declares a string parameter', function (): void {
    edgePost(['title' => 'Draft', 'status' => 'draft']);

    $filter = ScopeFilter::make('state')->scope('statusIs');

    expect($filter->apply(FilterablePost::query(), ['draft', 'published'])->toSql())
        ->toBe(unfilteredSql());
});

it('ignores a scalar handed to a range filter', function (): void {
    expect(NumberRangeFilter::make('views')->hasValue('5'))->toBeFalse()
        ->and(NumberRangeFilter::make('views')->apply(FilterablePost::query(), '5')->toSql())
        ->toBe(unfilteredSql())
        ->and(DateRangeFilter::make('published_at')->hasValue('2026-01-05'))->toBeFalse()
        ->and(DateRangeFilter::make('published_at')->apply(FilterablePost::query(), '2026-01-05')->toSql())
        ->toBe(unfilteredSql());
});

it('drops an object value that cannot become a string', function (): void {
    $query = SelectFilter::make('status')->allowArbitraryValues()
        ->apply(FilterablePost::query(), new stdClass);

    expect($query->toSql())->toBe(unfilteredSql());
});

// ── unrecognised sentinels ──────────────────────────────────────────────────

it('does not read an unrecognised boolean string as true', function (string $value): void {
    edgePost(['title' => 'Yes', 'is_published' => true]);
    edgePost(['title' => 'No', 'is_published' => false]);

    $filter = BooleanFilter::make('is_published');

    expect($filter->hasValue($value))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), $value)->orderBy('id')->pluck('title')->all())
        ->toBe(['Yes', 'No']);
})->with(['abc', '2', 'null', '-1']);

it('understands the spelled-out boolean values', function (string $value, bool $expected): void {
    $filter = BooleanFilter::make('is_published');

    expect($filter->hasValue($value))->toBeTrue()
        ->and($filter->apply(FilterablePost::query(), $value)->getBindings())->toBe([$expected]);
})->with([
    ['true', true],
    ['on', true],
    ['yes', true],
    ['false', false],
    ['off', false],
    ['no', false],
]);

it('neither applies nor counts an unrecognised null sentinel', function (): void {
    $filter = NullFilter::make('category');

    expect($filter->hasValue('xyz'))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), 'xyz')->toSql())->toBe(unfilteredSql());
});

it('neither applies nor counts an unrecognised trashed sentinel', function (): void {
    $filter = TrashedFilter::make('trashed');

    expect($filter->hasValue('everything'))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), 'everything')->toSql())->toBe(unfilteredSql());
});

// ── soft deletes ────────────────────────────────────────────────────────────

it('raises a package exception when the model has no soft deletes', function (string $value): void {
    PlainPost::create(['title' => 'Plain']);

    expect(fn () => TrashedFilter::make('trashed')->apply(PlainPost::query(), $value))
        ->toThrow(DataTableException::class, 'does not use the SoftDeletes trait');
})->with([TrashedFilter::WITH, TrashedFilter::ONLY]);

// ── unparseable range bounds ────────────────────────────────────────────────

it('ignores an unparseable date bound and keeps the usable one', function (): void {
    edgePost(['title' => 'Jan04', 'published_at' => '2026-01-04 10:00:00']);
    edgePost(['title' => 'Jan06', 'published_at' => '2026-01-06 10:00:00']);

    $filter = DateRangeFilter::make('published_at');
    $query = $filter->apply(FilterablePost::query(), ['from' => 'notadate', 'to' => '2026-01-05']);

    expect($query->pluck('title')->all())->toBe(['Jan04'])
        ->and($query->getBindings())->toHaveCount(1);
});

it('does not count a date range whose bounds are all unusable', function (): void {
    $filter = DateRangeFilter::make('published_at');

    expect($filter->hasValue(['from' => 'notadate', 'to' => '2026-13-45']))->toBeFalse()
        ->and($filter->hasValue(['from' => '']))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), ['from' => 'notadate'])->toSql())
        ->toBe(unfilteredSql());
});

it('does not count a numeric bound that is not a number', function (): void {
    $filter = NumberRangeFilter::make('views');

    expect($filter->hasValue(['min' => 'abc']))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), ['min' => 'abc'])->toSql())
        ->toBe(unfilteredSql())
        ->and($filter->hasValue(['min' => '0']))->toBeTrue()
        ->and($filter->hasValue(['max' => 0]))->toBeTrue();
});

// ── misconfiguration ────────────────────────────────────────────────────────

it('explains an unresolvable relationship instead of querying a bogus column', function (): void {
    expect(fn () => RelationshipFilter::make('author_id')
        ->modelClass(FilterableAuthor::class)
        ->allowArbitraryValues()
        ->apply(FilterablePost::query(), '1'))
        ->toThrow(DataTableException::class, 'cannot resolve a foreign key');
});

it('explains a relationship filter with no model class', function (): void {
    expect(fn () => RelationshipFilter::make('author')->getOptions())
        ->toThrow(DataTableException::class, 'modelClass must be set');

    expect(fn () => RelationshipMultiFilter::make('tags')->getOptions())
        ->toThrow(DataTableException::class, 'modelClass must be set');
});

it('filters on an explicit column when the relationship cannot be derived', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    edgePost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);

    $filter = RelationshipFilter::make('author_id')
        ->modelClass(FilterableAuthor::class)
        ->column('filterable_author_id');

    expect($filter->apply(FilterablePost::query(), (string) $ana->id)->pluck('title')->all())
        ->toBe(['ByAna']);
});

// ── cardinality ─────────────────────────────────────────────────────────────

it('caps a hostile number of whereIn values', function (): void {
    $values = array_map(static fn (int $i): string => (string) $i, range(1, 600));

    $bindings = MultiSelectFilter::make('category')
        ->allowArbitraryValues()
        ->apply(FilterablePost::query(), $values)
        ->getBindings();

    expect($bindings)->toHaveCount(500);
});

// ── views ───────────────────────────────────────────────────────────────────

it('renders a multi-select with no options as a one-row control', function (): void {
    $html = view('datatable::filters.multi-select', [
        'filter' => MultiSelectFilter::make('category'),
        'value'  => null,
    ])->render();

    expect($html)->toContain('size="1"')
        ->and($html)->toContain('dt-select');
});

it('resolves the option list once per render', function (): void {
    $calls = 0;

    $filter = MultiSelectFilter::make('category')->options(function () use (&$calls): array {
        $calls++;

        return ['news' => 'News'];
    });

    view('datatable::filters.multi-select', ['filter' => $filter, 'value' => null])->render();

    expect($calls)->toBe(1);
});

it('marks the current value as selected', function (): void {
    $html = view('datatable::filters.select', [
        'filter' => SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
        'value'  => 'published',
    ])->render();

    expect($html)->toContain('value="published" selected')
        ->and($html)->toContain('value="draft"')
        ->and($html)->not->toContain('value="draft" selected');
});

it('renders a declared default as the selected option', function (): void {
    $filter = SelectFilter::make('status')->options(['draft' => 'Draft'])->default('draft');

    $html = view($filter->getView(), ['filter' => $filter, 'value' => $filter->getDefault()])->render();

    expect($html)->toContain('value="draft" selected');
});

it('renders range filters without an undefined variable', function (): void {
    $number = NumberRangeFilter::make('views');
    $date = DateRangeFilter::make('published_at');

    $numberHtml = view($number->getView(), ['filter' => $number, 'value' => ['min' => '5']])->render();
    $dateHtml = view($date->getView(), ['filter' => $date, 'value' => ['to' => '2026-01-05']])->render();

    expect($numberHtml)->toContain('value="5"')
        ->and($dateHtml)->toContain('value="2026-01-05"')
        ->and($dateHtml)->toContain('title="From"');
});

it('renders a filter view with no value variable at all', function (string $class): void {
    $filter = $class::make('status');

    if (method_exists($filter, 'options')) {
        $filter = $filter->options(['a' => 'A']);
    }

    if (method_exists($filter, 'modelClass')) {
        $filter = $filter->modelClass(FilterableAuthor::class);
    }

    expect(view($filter->getView(), ['filter' => $filter])->render())->toContain('dt-label');
})->with([
    TextFilter::class,
    SelectFilter::class,
    MultiSelectFilter::class,
    BooleanFilter::class,
    NullFilter::class,
    TrashedFilter::class,
    ScopeFilter::class,
    DateRangeFilter::class,
    NumberRangeFilter::class,
    RelationshipFilter::class,
    RelationshipMultiFilter::class,
]);

// ── the falsy-value matrix ──────────────────────────────────────────────────

/**
 * `0`, `'0'` and `false` are values; `null`, `''` and `[]` are not. The two
 * sentinel filters and the two range filters recognise neither, because for them
 * a bare scalar is not a usable value at all.
 *
 * @param  array<string, bool>  $expectations
 */
it('agrees on which falsy values are values', function (string $class, array $expectations): void {
    $filter = $class::make('status');

    foreach ($expectations as $label => $expected) {
        $value = match ($label) {
            'null'   => null,
            'empty'  => '',
            'zero'   => 0,
            'zeroed' => '0',
            'false'  => false,
            'list'   => [],
        };

        expect($filter->hasValue($value))->toBe(
            $expected,
            sprintf('%s::hasValue(%s)', class_basename($class), $label),
        );
    }
})->with([
    TextFilter::class              => [TextFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    SelectFilter::class            => [SelectFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    MultiSelectFilter::class       => [MultiSelectFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    BooleanFilter::class           => [BooleanFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    ScopeFilter::class             => [ScopeFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    RelationshipFilter::class      => [RelationshipFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    RelationshipMultiFilter::class => [RelationshipMultiFilter::class, ['null' => false, 'empty' => false, 'zero' => true, 'zeroed' => true, 'false' => true, 'list' => false]],
    NullFilter::class              => [NullFilter::class, ['null' => false, 'empty' => false, 'zero' => false, 'zeroed' => false, 'false' => false, 'list' => false]],
    TrashedFilter::class           => [TrashedFilter::class, ['null' => false, 'empty' => false, 'zero' => false, 'zeroed' => false, 'false' => false, 'list' => false]],
    DateRangeFilter::class         => [DateRangeFilter::class, ['null' => false, 'empty' => false, 'zero' => false, 'zeroed' => false, 'false' => false, 'list' => false]],
    NumberRangeFilter::class       => [NumberRangeFilter::class, ['null' => false, 'empty' => false, 'zero' => false, 'zeroed' => false, 'false' => false, 'list' => false]],
]);

it('filters a "0" value on every scalar filter type', function (): void {
    edgePost(['title' => 'Zero', 'category' => '0']);
    edgePost(['title' => 'One', 'category' => '1']);

    expect(SelectFilter::make('category')->apply(FilterablePost::query(), '0')->pluck('title')->all())
        ->toBe(['Zero'])
        ->and(MultiSelectFilter::make('category')->apply(FilterablePost::query(), ['0'])->pluck('title')->all())
        ->toBe(['Zero'])
        ->and(TextFilter::make('category')->apply(FilterablePost::query(), '0')->pluck('title')->all())
        ->toBe(['Zero']);
});
