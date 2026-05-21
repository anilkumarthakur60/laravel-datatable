<?php

declare(strict_types=1);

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
use Anil\DataTable\Tests\Fixtures\FilterPanelTable;
use Anil\DataTable\Tests\Fixtures\FilterSchema;
use Anil\DataTable\Tests\Fixtures\Models\FilterableAuthor;
use Anil\DataTable\Tests\Fixtures\Models\FilterablePost;
use Anil\DataTable\Tests\Fixtures\Models\FilterableTag;
use Livewire\Livewire;

/**
 * Happy paths for every shipped filter type: the SQL and bindings it emits, and
 * the rows that come back. Ten of the eleven classes had no coverage at all.
 */
beforeEach(function (): void {
    FilterSchema::create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function filterPost(array $attributes = []): FilterablePost
{
    return FilterablePost::create(array_merge([
        'title'        => 'Untitled',
        'status'       => 'draft',
        'views'        => 0,
        'is_published' => false,
    ], $attributes));
}

/**
 * @return list<string>
 */
function titlesAfter(callable $apply): array
{
    /** @var \Illuminate\Database\Eloquent\Builder<FilterablePost> $query */
    $query = $apply(FilterablePost::query());

    return $query->orderBy('id')->pluck('title')->all();
}

// ── TextFilter ───────────────────────────────────────────────────────────────

it('filters text with a LIKE containment match', function (): void {
    filterPost(['title' => 'Laravel beta']);
    filterPost(['title' => 'Vue guide']);

    $query = TextFilter::make('title')->apply(FilterablePost::query(), 'eta');

    expect($query->toSql())->toContain('"title" like ?')
        ->and($query->getBindings())->toBe(['%eta%'])
        ->and($query->orderBy('id')->pluck('title')->all())->toBe(['Laravel beta']);
});

it('matches a text value of "0"', function (): void {
    filterPost(['title' => 'Chapter 0']);
    filterPost(['title' => 'Chapter 9']);

    expect(titlesAfter(fn ($q) => TextFilter::make('title')->apply($q, '0')))
        ->toBe(['Chapter 0']);
});

it('escapes LIKE wildcards so a % search is not a wildcard', function (): void {
    filterPost(['title' => '50% off']);
    filterPost(['title' => 'Full price']);

    $query = TextFilter::make('title')->apply(FilterablePost::query(), '%');

    expect($query->getBindings())->toBe(['%\%%'])
        ->and($query->count())->toBeLessThan(FilterablePost::count());
});

it('emits different SQL for a case sensitive text filter', function (): void {
    $insensitive = TextFilter::make('title')->apply(FilterablePost::query(), 'x')->toSql();
    $sensitive = TextFilter::make('title')->caseInsensitive(false)
        ->apply(FilterablePost::query(), 'x')->toSql();

    expect($insensitive)->not->toBe($sensitive)
        ->and(TextFilter::make('title')->isCaseInsensitive())->toBeTrue();
});

// ── SelectFilter ─────────────────────────────────────────────────────────────

it('filters a select value with an equality match', function (): void {
    filterPost(['title' => 'Live', 'status' => 'published']);
    filterPost(['title' => 'Draft', 'status' => 'draft']);

    $filter = SelectFilter::make('status')->options(['draft' => 'D', 'published' => 'P']);
    $query = $filter->apply(FilterablePost::query(), 'published');

    expect($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['published'])
        ->and($query->pluck('title')->all())->toBe(['Live']);
});

it('filters a select value of "0" without treating it as empty', function (): void {
    filterPost(['title' => 'Zero', 'views' => 0]);
    filterPost(['title' => 'One', 'views' => 1]);

    $filter = SelectFilter::make('views')->options(['0' => 'None', '1' => 'One']);

    expect(titlesAfter(fn ($q) => $filter->apply($q, '0')))->toBe(['Zero'])
        ->and($filter->hasValue('0'))->toBeTrue();
});

// ── MultiSelectFilter ────────────────────────────────────────────────────────

it('filters a multi-select with whereIn', function (): void {
    filterPost(['title' => 'News', 'category' => 'news']);
    filterPost(['title' => 'Blog', 'category' => 'blog']);
    filterPost(['title' => 'Docs', 'category' => 'docs']);

    $filter = MultiSelectFilter::make('category')
        ->options(['news' => 'News', 'blog' => 'Blog', 'docs' => 'Docs']);
    $query = $filter->apply(FilterablePost::query(), ['news', 'blog']);

    expect($query->toSql())->toContain('"category" in (?, ?)')
        ->and($query->getBindings())->toBe(['news', 'blog'])
        ->and($query->orderBy('id')->pluck('title')->all())->toBe(['News', 'Blog']);
});

it('wraps a scalar handed to a multi-select instead of dropping it', function (): void {
    filterPost(['title' => 'News', 'category' => 'news']);
    filterPost(['title' => 'Blog', 'category' => 'blog']);

    $filter = MultiSelectFilter::make('category')->options(['news' => 'News', 'blog' => 'Blog']);

    expect($filter->hasValue('news'))->toBeTrue()
        ->and(titlesAfter(fn ($q) => $filter->apply($q, 'news')))->toBe(['News']);
});

it('ignores an empty multi-select selection', function (): void {
    filterPost(['title' => 'News', 'category' => 'news']);

    $filter = MultiSelectFilter::make('category')->options(['news' => 'News']);

    expect($filter->hasValue([]))->toBeFalse()
        ->and($filter->apply(FilterablePost::query(), [])->getBindings())->toBe([]);
});

// ── BooleanFilter ────────────────────────────────────────────────────────────

it('filters a boolean column in both directions', function (): void {
    filterPost(['title' => 'Yes', 'is_published' => true]);
    filterPost(['title' => 'No', 'is_published' => false]);

    $filter = BooleanFilter::make('is_published');

    expect(titlesAfter(fn ($q) => $filter->apply($q, '1')))->toBe(['Yes'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, '0')))->toBe(['No'])
        ->and($filter->apply(FilterablePost::query(), '1')->getBindings())->toBe([true]);
});

it('treats an empty boolean value as "any"', function (): void {
    filterPost(['title' => 'Yes', 'is_published' => true]);
    filterPost(['title' => 'No', 'is_published' => false]);

    $filter = BooleanFilter::make('is_published');

    expect($filter->hasValue(''))->toBeFalse()
        ->and(titlesAfter(fn ($q) => $filter->apply($q, '')))->toBe(['Yes', 'No']);
});

// ── NullFilter ───────────────────────────────────────────────────────────────

it('filters null and not-null states', function (): void {
    filterPost(['title' => 'Empty', 'category' => null]);
    filterPost(['title' => 'Filled', 'category' => 'news']);

    $filter = NullFilter::make('category');

    expect(titlesAfter(fn ($q) => $filter->apply($q, NullFilter::IS_NULL)))->toBe(['Empty'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, NullFilter::NOT_NULL)))->toBe(['Filled'])
        ->and($filter->apply(FilterablePost::query(), NullFilter::IS_NULL)->toSql())
        ->toContain('"category" is null');
});

it('filters a null state on an aliased column', function (): void {
    filterPost(['title' => 'Empty', 'category' => null]);
    filterPost(['title' => 'Filled', 'category' => 'news']);

    $filter = NullFilter::make('missing_category')->column('category');

    expect(titlesAfter(fn ($q) => $filter->apply($q, NullFilter::IS_NULL)))->toBe(['Empty']);
});

// ── DateRangeFilter ──────────────────────────────────────────────────────────

it('filters an inclusive date range on a datetime column', function (): void {
    filterPost(['title' => 'Before', 'published_at' => '2026-01-04 23:59:59']);
    filterPost(['title' => 'Start', 'published_at' => '2026-01-05 00:00:00']);
    filterPost(['title' => 'Midday', 'published_at' => '2026-01-05 14:00:00']);
    filterPost(['title' => 'EndOfDay', 'published_at' => '2026-01-05 23:59:59']);
    filterPost(['title' => 'After', 'published_at' => '2026-01-06 00:00:00']);

    $filter = DateRangeFilter::make('published_at');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['from' => '2026-01-05', 'to' => '2026-01-05'])))
        ->toBe(['Start', 'Midday', 'EndOfDay']);
});

it('filters an open-ended date range', function (): void {
    filterPost(['title' => 'Jan04', 'published_at' => '2026-01-04 10:00:00']);
    filterPost(['title' => 'Jan06', 'published_at' => '2026-01-06 10:00:00']);

    $filter = DateRangeFilter::make('published_at');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['from' => '2026-01-05'])))->toBe(['Jan06'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, ['to' => '2026-01-05'])))->toBe(['Jan04']);
});

it('does not wrap the date column in a function', function (): void {
    $sql = DateRangeFilter::make('published_at')
        ->apply(FilterablePost::query(), ['from' => '2026-01-05', 'to' => '2026-01-06'])
        ->toSql();

    expect($sql)->toContain('"published_at" >= ?')
        ->and($sql)->toContain('"published_at" < ?')
        ->and($sql)->not->toContain('strftime');
});

it('normalises an inverted date range', function (): void {
    filterPost(['title' => 'Jan05', 'published_at' => '2026-01-05 10:00:00']);

    $filter = DateRangeFilter::make('published_at');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['from' => '2026-01-06', 'to' => '2026-01-04'])))
        ->toBe(['Jan05']);
});

it('buckets a datetime by the display timezone', function (): void {
    // 2026-01-05 19:30 UTC is 2026-01-06 01:15 in Kathmandu (+05:45), which is
    // the date the grid shows when the column is rendered in that timezone.
    filterPost(['title' => 'Late', 'published_at' => '2026-01-05 19:30:00']);

    $filter = DateRangeFilter::make('published_at')->timezone('Asia/Kathmandu');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['from' => '2026-01-06', 'to' => '2026-01-06'])))
        ->toBe(['Late'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, ['to' => '2026-01-05'])))->toBe([]);
});

it('filters a plain date column without a timezone shift', function (): void {
    filterPost(['title' => 'Due05', 'due_on' => '2026-01-05']);
    filterPost(['title' => 'Due06', 'due_on' => '2026-01-06']);

    $filter = DateRangeFilter::make('due_on')->timezone('Asia/Kathmandu');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['from' => '2026-01-05', 'to' => '2026-01-05'])))
        ->toBe(['Due05']);
});

// ── NumberRangeFilter ────────────────────────────────────────────────────────

it('filters a numeric range inclusively', function (): void {
    filterPost(['title' => 'Zero', 'views' => 0]);
    filterPost(['title' => 'Five', 'views' => 5]);
    filterPost(['title' => 'Ten', 'views' => 10]);

    $filter = NumberRangeFilter::make('views');
    $query = $filter->apply(FilterablePost::query(), ['min' => '0', 'max' => '5']);

    expect($query->toSql())->toContain('"views" >= ?')
        ->and($query->getBindings())->toBe([0, 5])
        ->and($query->orderBy('id')->pluck('title')->all())->toBe(['Zero', 'Five']);
});

it('binds numbers rather than the submitted strings', function (): void {
    $bindings = NumberRangeFilter::make('views')
        ->apply(FilterablePost::query(), ['min' => '1e3', 'max' => ' 7 '])
        ->getBindings();

    expect($bindings)->toBe([7, 1000.0]);
});

it('accepts a float bound and a comma decimal separator', function (): void {
    filterPost(['title' => 'Low', 'rating' => 1.4]);
    filterPost(['title' => 'High', 'rating' => 1.6]);

    $filter = NumberRangeFilter::make('rating');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['min' => '1.5'])))->toBe(['High'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, ['min' => '1,5'])))->toBe(['High']);
});

it('normalises an inverted numeric range', function (): void {
    filterPost(['title' => 'Five', 'views' => 5]);

    $filter = NumberRangeFilter::make('views');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['min' => '10', 'max' => '1'])))->toBe(['Five']);
});

// ── ScopeFilter ──────────────────────────────────────────────────────────────

it('applies a legacy scopeFoo() scope with the submitted value', function (): void {
    filterPost(['title' => 'Live', 'status' => 'published']);
    filterPost(['title' => 'Draft', 'status' => 'draft']);

    $filter = ScopeFilter::make('status')->scope('statusIs');
    $query = $filter->apply(FilterablePost::query(), 'published');

    expect($query->getBindings())->toBe(['published'])
        ->and($query->pluck('title')->all())->toBe(['Live']);
});

it('coerces the submitted value to the scope parameter type', function (): void {
    filterPost(['title' => 'Few', 'views' => 1]);
    filterPost(['title' => 'Many', 'views' => 50]);

    $filter = ScopeFilter::make('min_views')->scope('minViews');
    $query = $filter->apply(FilterablePost::query(), '10');

    expect($query->getBindings())->toBe([10])
        ->and($query->pluck('title')->all())->toBe(['Many']);
});

it('passes an array to a scope that declares an array parameter', function (): void {
    filterPost(['title' => 'Live', 'status' => 'published']);
    filterPost(['title' => 'Draft', 'status' => 'draft']);
    filterPost(['title' => 'Gone', 'status' => 'archived']);

    $filter = ScopeFilter::make('statuses')->scope('statusIn');

    expect(titlesAfter(fn ($q) => $filter->apply($q, ['published', 'draft'])))
        ->toBe(['Live', 'Draft']);
});

it('renames the scope independently of the filter key', function (): void {
    expect(ScopeFilter::make('state')->scope('statusIs')->getScopeName())->toBe('statusIs')
        ->and(ScopeFilter::make('statusIs')->getScopeName())->toBe('statusIs');
});

// ── TrashedFilter ────────────────────────────────────────────────────────────

it('shows only live rows by default', function (): void {
    filterPost(['title' => 'Live']);
    filterPost(['title' => 'Gone'])->delete();

    expect(FilterablePost::query()->pluck('title')->all())->toBe(['Live']);
});

it('includes trashed rows for "with" and restricts to them for "only"', function (): void {
    filterPost(['title' => 'Live']);
    filterPost(['title' => 'Gone'])->delete();

    $filter = TrashedFilter::make('trashed');

    expect(titlesAfter(fn ($q) => $filter->apply($q, TrashedFilter::WITH)))->toBe(['Live', 'Gone'])
        ->and(titlesAfter(fn ($q) => $filter->apply($q, TrashedFilter::ONLY)))->toBe(['Gone']);
});

it('honours a custom DELETED_AT column', function (): void {
    filterPost(['title' => 'Gone'])->delete();

    $sql = TrashedFilter::make('trashed')
        ->apply(FilterablePost::query(), TrashedFilter::ONLY)
        ->toSql();

    expect($sql)->toContain('"filter_posts"."archived_at" is not null')
        ->and($sql)->not->toContain('deleted_at');
});

// ── RelationshipFilter ───────────────────────────────────────────────────────

it('filters on a belongsTo relationship by its foreign key', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    $bob = FilterableAuthor::create(['name' => 'Bob']);

    filterPost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);
    filterPost(['title' => 'ByBob', 'filterable_author_id' => $bob->id]);

    $filter = RelationshipFilter::make('author')->modelClass(FilterableAuthor::class);
    $query = $filter->apply(FilterablePost::query(), (string) $ana->id);

    expect($query->toSql())->toContain('"filterable_author_id" = ?')
        ->and($query->pluck('title')->all())->toBe(['ByAna']);
});

it('derives the foreign key of a camelCase relationship with a custom key', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);

    filterPost(['title' => 'Edited', 'editor_id' => $ana->id]);
    filterPost(['title' => 'Unedited']);

    $filter = RelationshipFilter::make('editor')
        ->relationship('primaryEditor')
        ->modelClass(FilterableAuthor::class);

    $query = $filter->apply(FilterablePost::query(), (string) $ana->id);

    expect($query->toSql())->toContain('"editor_id" = ?')
        ->and($query->pluck('title')->all())->toBe(['Edited']);
});

it('lists the related records as options, once', function (): void {
    FilterableAuthor::create(['name' => 'Zoe']);
    FilterableAuthor::create(['name' => 'Ana']);

    $filter = RelationshipFilter::make('author')->modelClass(FilterableAuthor::class);

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    expect(array_values($filter->getOptions()))->toBe(['Ana', 'Zoe'])
        ->and(array_values($filter->getOptions()))->toBe(['Ana', 'Zoe'])
        ->and($queries)->toBe(1);
});

it('bounds the option query', function (): void {
    FilterableAuthor::create(['name' => 'Ana']);
    FilterableAuthor::create(['name' => 'Bob']);

    $filter = RelationshipFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->optionsLimit(1);

    expect($filter->getOptions())->toHaveCount(1);
});

// ── RelationshipMultiFilter ──────────────────────────────────────────────────

it('filters a many-to-many relationship with whereHas', function (): void {
    $php = FilterableTag::create(['name' => 'php']);
    $js = FilterableTag::create(['name' => 'js']);

    $one = filterPost(['title' => 'One']);
    $two = filterPost(['title' => 'Two']);
    filterPost(['title' => 'Three']);

    $one->tags()->attach($php);
    $two->tags()->attach($js);

    $filter = RelationshipMultiFilter::make('tags')->modelClass(FilterableTag::class);
    $query = $filter->apply(FilterablePost::query(), [(string) $php->id]);

    expect($query->toSql())->toContain('exists')
        ->and($query->toSql())->toContain('"filter_tags"."id" in (?)')
        ->and($query->pluck('title')->all())->toBe(['One']);
});

it('returns the same rows through the foreign key fast path', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    $bob = FilterableAuthor::create(['name' => 'Bob']);

    filterPost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);
    filterPost(['title' => 'ByBob', 'filterable_author_id' => $bob->id]);

    $whereHas = RelationshipMultiFilter::make('author')->modelClass(FilterableAuthor::class);
    $viaKey = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->foreignKey('filterable_author_id');

    expect(titlesAfter(fn ($q) => $whereHas->apply($q, [(string) $ana->id])))->toBe(['ByAna'])
        ->and(titlesAfter(fn ($q) => $viaKey->apply($q, [(string) $ana->id])))->toBe(['ByAna'])
        ->and($viaKey->apply(FilterablePost::query(), [(string) $ana->id])->toSql())
        ->toContain('"filter_posts"."filterable_author_id" in (?)');
});

it('qualifies the foreign key so a joined query stays unambiguous', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    filterPost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);

    $filter = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->foreignKey('filterable_author_id');

    $rows = $filter
        ->apply(
            FilterablePost::query()
                ->join('filter_authors', 'filter_authors.id', '=', 'filter_posts.filterable_author_id')
                ->select('filter_posts.*'),
            [(string) $ana->id],
        )
        ->pluck('title')
        ->all();

    expect($rows)->toBe(['ByAna']);
});

it('excludes rows whose related record is soft deleted in whereHas mode', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    filterPost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);
    $ana->delete();

    $whereHas = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->allowArbitraryValues();

    $viaKey = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->allowArbitraryValues()
        ->foreignKey('filterable_author_id');

    expect(titlesAfter(fn ($q) => $whereHas->apply($q, [(string) $ana->id])))->toBe([])
        ->and(titlesAfter(fn ($q) => $viaKey->apply($q, [(string) $ana->id])))->toBe(['ByAna']);
});

// ── end to end through the component ─────────────────────────────────────────

it('renders every filter type in the panel', function (): void {
    FilterableAuthor::create(['name' => 'Ana']);
    FilterableTag::create(['name' => 'php']);

    Livewire::test(FilterPanelTable::class)
        ->call('toggleFilters')
        ->assertSee('dt-filter-grid', false)
        ->assertSee('activeFilters.title', false)
        ->assertSee('activeFilters.published_at.from', false)
        ->assertSee('activeFilters.views.min', false)
        ->assertSee('activeFilters.tags', false)
        ->assertSee('Hold Ctrl/Cmd to select multiple.');
});

it('applies typed filters through the component', function (): void {
    filterPost(['title' => 'Live', 'status' => 'published', 'views' => 10]);
    filterPost(['title' => 'Draft', 'status' => 'draft', 'views' => 1]);

    $titles = Livewire::test(FilterPanelTable::class)
        ->set('activeFilters', ['status' => 'published', 'views' => ['min' => '5']])
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Live']);
});
