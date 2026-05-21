<?php

declare(strict_types=1);

use Anil\DataTable\Exceptions\DataTableException;
use Anil\DataTable\Filters\MultiSelectFilter;
use Anil\DataTable\Filters\RelationshipFilter;
use Anil\DataTable\Filters\RelationshipMultiFilter;
use Anil\DataTable\Filters\ScopeFilter;
use Anil\DataTable\Filters\SelectFilter;
use Anil\DataTable\Filters\TrashedFilter;
use Anil\DataTable\Tests\Fixtures\FilterPanelTable;
use Anil\DataTable\Tests\Fixtures\FilterSchema;
use Anil\DataTable\Tests\Fixtures\Models\FilterableAuthor;
use Anil\DataTable\Tests\Fixtures\Models\FilterablePost;
use Livewire\Livewire;

/**
 * `activeFilters` is a public, #[Url]-bound Livewire property: every key and
 * value in it is attacker supplied. These are the attack-shaped tests for the
 * three ways that used to go wrong: a scope that silently matched nothing, a
 * value outside the offered option set, and a filter the viewer may not use.
 */
beforeEach(function (): void {
    FilterSchema::create();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function securedPost(array $attributes = []): FilterablePost
{
    return FilterablePost::create(array_merge([
        'title'  => 'Untitled',
        'status' => 'draft',
    ], $attributes));
}

// ── F-02 · a #[Scope] attribute scope must actually constrain ────────────────

it('applies a scope declared with the #[Scope] attribute', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);
    securedPost(['title' => 'Draft', 'status' => 'draft']);

    $query = ScopeFilter::make('published')->apply(FilterablePost::query(), '1');

    expect($query->toSql())->toContain('"status" = ?')
        ->and($query->getBindings())->toBe(['published'])
        ->and($query->pluck('title')->all())->toBe(['Live']);
});

it('refuses to silently pass through an unknown scope name', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);

    expect(fn () => ScopeFilter::make('visibleToNobody')->apply(FilterablePost::query(), '1'))
        ->toThrow(DataTableException::class, 'has no named scope [visibleToNobody]');
});

it('rejects a scope value outside the declared option set', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);
    securedPost(['title' => 'Gone', 'status' => 'archived']);

    $filter = ScopeFilter::make('state')
        ->scope('statusIs')
        ->options(['published' => 'Published']);

    $query = $filter->apply(FilterablePost::query(), 'archived');

    expect($query->toSql())->toContain('0 = 1')
        ->and($query->pluck('title')->all())->toBe([]);
});

// ── F-03 · submitted values are validated against options() ──────────────────

it('does not query a select value that is not one of the options', function (): void {
    // The realistic shape of this: options are the teams the current user
    // belongs to, and ?filters[team_id]=999 asks for someone else's rows.
    securedPost(['title' => 'Mine', 'status' => 'draft']);
    securedPost(['title' => 'Theirs', 'status' => 'archived']);

    $filter = SelectFilter::make('status')->options(['draft' => 'Draft']);
    $query = $filter->apply(FilterablePost::query(), 'archived');

    expect($query->toSql())->toContain('0 = 1')
        ->and($query->getBindings())->toBe([])
        ->and($query->pluck('title')->all())->toBe([]);
});

it('lets a filter opt out of option validation', function (): void {
    securedPost(['title' => 'Theirs', 'status' => 'archived']);

    $filter = SelectFilter::make('status')
        ->options(['draft' => 'Draft'])
        ->allowArbitraryValues();

    expect($filter->apply(FilterablePost::query(), 'archived')->pluck('title')->all())
        ->toBe(['Theirs'])
        ->and($filter->restrictsToOptions())->toBeFalse();
});

it('skips validation when no options are declared', function (): void {
    securedPost(['title' => 'Anything', 'status' => 'whatever']);

    expect(SelectFilter::make('status')->apply(FilterablePost::query(), 'whatever')->pluck('title')->all())
        ->toBe(['Anything']);
});

it('drops the multi-select values that are not offered', function (): void {
    securedPost(['title' => 'News', 'category' => 'news']);
    securedPost(['title' => 'Secret', 'category' => 'internal']);

    $filter = MultiSelectFilter::make('category')->options(['news' => 'News']);
    $query = $filter->apply(FilterablePost::query(), ['news', 'internal']);

    expect($query->getBindings())->toBe(['news'])
        ->and($query->pluck('title')->all())->toBe(['News']);
});

it('matches nothing when every multi-select value is unoffered', function (): void {
    securedPost(['title' => 'Secret', 'category' => 'internal']);

    $filter = MultiSelectFilter::make('category')->options(['news' => 'News']);

    expect($filter->apply(FilterablePost::query(), ['internal'])->pluck('title')->all())->toBe([]);
});

it('validates a relationship value through the option query', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    $bob = FilterableAuthor::create(['name' => 'Bob']);

    securedPost(['title' => 'ByAna', 'filterable_author_id' => $ana->id]);
    securedPost(['title' => 'ByBob', 'filterable_author_id' => $bob->id]);

    // The option list is scoped to Ana, so Bob's id is not a legal value even
    // though the column would happily match it.
    $filter = RelationshipFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->optionsQueryUsing(fn ($query) => $query->where('name', 'Ana'));

    expect($filter->apply(FilterablePost::query(), (string) $bob->id)->pluck('title')->all())->toBe([])
        ->and($filter->apply(FilterablePost::query(), (string) $ana->id)->pluck('title')->all())
        ->toBe(['ByAna']);
});

it('validates relationship values beyond the options limit', function (): void {
    $ana = FilterableAuthor::create(['name' => 'Ana']);
    $zoe = FilterableAuthor::create(['name' => 'Zoe']);

    securedPost(['title' => 'ByZoe', 'filterable_author_id' => $zoe->id]);

    // Zoe is outside the (capped) option list but is still a real, permitted
    // record: capping the dropdown must not silently break filtering.
    $filter = RelationshipMultiFilter::make('author')
        ->modelClass(FilterableAuthor::class)
        ->optionsLimit(1)
        ->foreignKey('filterable_author_id');

    expect($filter->getOptions())->toBe([$ana->id => 'Ana'])
        ->and($filter->apply(FilterablePost::query(), [(string) $zoe->id])->pluck('title')->all())
        ->toBe(['ByZoe'])
        ->and($filter->apply(FilterablePost::query(), ['9999'])->pluck('title')->all())->toBe([]);
});

it('does not query a select value outside the options through the component', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);
    securedPost(['title' => 'Gone', 'status' => 'archived']);

    $titles = Livewire::withQueryParams(['filters' => ['status' => 'archived']])
        ->test(FilterPanelTable::class)
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe([]);
});

it('still filters a declared option through the component', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);
    securedPost(['title' => 'Draft', 'status' => 'draft']);

    $titles = Livewire::test(FilterPanelTable::class)
        ->set('activeFilters.status', 'published')
        ->instance()
        ->buildQuery()
        ->pluck('title')
        ->all();

    expect($titles)->toBe(['Live']);
});

// ── F-06 · an array must never collapse to its first element ─────────────────

it('never binds only the first element of an array handed to a scalar filter', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);
    securedPost(['title' => 'Draft', 'status' => 'draft']);

    $filter = SelectFilter::make('status')->options(['draft' => 'D', 'published' => 'P']);
    $query = $filter->apply(FilterablePost::query(), ['published', 'draft']);

    expect($query->getBindings())->toBe([])
        ->and($query->toSql())->toBe('select * from "filter_posts" where "filter_posts"."archived_at" is null')
        ->and($filter->hasValue(['published', 'draft']))->toBeFalse();
});

// ── F-16 · a filter the viewer may not use must not apply ───────────────────

it('cannot reveal trashed rows through a filter that is not visible', function (): void {
    securedPost(['title' => 'Live']);
    securedPost(['title' => 'Gone'])->delete();

    $component = Livewire::withQueryParams(['filters' => ['trashed' => TrashedFilter::ONLY]])
        ->test(FilterPanelTable::class);

    expect($component->instance()->buildQuery()->pluck('title')->all())->toBe(['Live']);

    $component->set('canSeeTrashed', true);

    expect($component->instance()->buildQuery()->pluck('title')->all())->toBe(['Gone']);
});

// ── undeclared keys ─────────────────────────────────────────────────────────

it('ignores activeFilters keys that are not declared filters', function (): void {
    securedPost(['title' => 'Live', 'status' => 'published']);

    $sql = Livewire::withQueryParams(['filters' => ['api_token' => 'tok_a', 'password' => 'x']])
        ->test(FilterPanelTable::class)
        ->instance()
        ->buildQuery()
        ->toSql();

    expect($sql)->not->toContain('api_token')
        ->and($sql)->not->toContain('password');
});
