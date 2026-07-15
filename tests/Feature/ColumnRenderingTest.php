<?php

declare(strict_types=1);

use Anil\DataTable\Columns\AvatarColumn;
use Anil\DataTable\Columns\BadgeColumn;
use Anil\DataTable\Columns\BooleanColumn;
use Anil\DataTable\Columns\ColorColumn;
use Anil\DataTable\Columns\Column;
use Anil\DataTable\Columns\CountColumn;
use Anil\DataTable\Columns\CurrencyColumn;
use Anil\DataTable\Columns\DateColumn;
use Anil\DataTable\Columns\IconColumn;
use Anil\DataTable\Columns\ImageColumn;
use Anil\DataTable\Columns\LinkColumn;
use Anil\DataTable\Columns\NumberColumn;
use Anil\DataTable\Columns\ProgressColumn;
use Anil\DataTable\Columns\RatingColumn;
use Anil\DataTable\Columns\TagsColumn;
use Anil\DataTable\Columns\TextColumn;
use Anil\DataTable\Columns\ToggleColumn;
use Anil\DataTable\Columns\ViewColumn;
use Anil\DataTable\Tests\Fixtures\CastPostsTable;
use Anil\DataTable\Tests\Fixtures\Enums\Priority;
use Anil\DataTable\Tests\Fixtures\Enums\PostStatus;
use Anil\DataTable\Tests\Fixtures\Models\CastPost;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

/**
 * Every column view, rendered.
 *
 * The point of this file is that no cell value can be a 500: `(string) $value`
 * in text.blade.php was a hard fatal for a backed enum, a native enum, an array
 * cast or a Collection, and `Carbon::parse('')` silently rendered today.
 */
beforeEach(function (): void {
    View::addLocation(__DIR__ . '/../Fixtures/views');
});

function dtRenderColumn(Column $column, mixed $value, mixed $row = null): string
{
    return (string) view($column->getView(), [
        'column' => $column,
        'row'    => $row ?? new CastPost,
        'value'  => $value,
    ])->render();
}

/** @return list<Column> */
function dtEveryColumnType(): array
{
    return [
        AvatarColumn::make('title'),
        BadgeColumn::make('title'),
        BooleanColumn::make('title'),
        ColorColumn::make('title'),
        CountColumn::make('title'),
        CurrencyColumn::make('title'),
        DateColumn::make('title'),
        IconColumn::make('title'),
        ImageColumn::make('title'),
        LinkColumn::make('title'),
        NumberColumn::make('title'),
        ProgressColumn::make('title'),
        RatingColumn::make('title'),
        TagsColumn::make('title'),
        TextColumn::make('title'),
        ToggleColumn::make('title'),
        ViewColumn::make('title')->view('dt-fixture-cell'),
    ];
}

// ── no value shape may be fatal (A4-03, A4-13, A4-14) ────────────────────────

it('renders every column type for every value shape without throwing', function (mixed $value): void {
    Storage::fake('public');

    foreach (dtEveryColumnType() as $column) {
        $html = dtRenderColumn($column, $value);

        expect($html)->toBeString();
    }
})->with([
    'null'            => [null],
    'empty string'    => [''],
    'zero'            => [0],
    'string zero'     => ['0'],
    'int'             => [3],
    'float'           => [3.5],
    'true'            => [true],
    'false'           => [false],
    'string'          => ['hello'],
    'backed enum'     => [PostStatus::Published],
    'native enum'     => [Priority::High],
    'array cast'      => [['a', 'b']],
    'empty array'     => [[]],
    'collection'      => [new Collection(['a', 'b'])],
    'carbon'          => [new Carbon('2026-08-20 10:00:00')],
    'carbon immutable' => [new CarbonImmutable('2026-08-20 10:00:00')],
]);

it('renders a backed enum as its value in a text cell', function (): void {
    expect(dtRenderColumn(TextColumn::make('status'), PostStatus::Published))
        ->toContain('published')
        ->not->toContain(chr(0x2014));
});

it('renders a native enum as its name in a text cell', function (): void {
    expect(dtRenderColumn(TextColumn::make('priority'), Priority::High))->toContain('High');
});

it('renders an array cast as a joined list, never the word Array', function (): void {
    expect(dtRenderColumn(TextColumn::make('meta'), ['php', 'laravel']))
        ->toContain('php, laravel')
        ->not->toContain('Array');
});

it('renders a Collection through the tags column', function (): void {
    $html = dtRenderColumn(TagsColumn::make('tags'), new Collection(['php', 'laravel']));

    expect($html)->toContain('php')->toContain('laravel')->not->toContain(chr(0x2014));
});

// ── placeholders and dt-* markup ─────────────────────────────────────────────

it('renders the shared placeholder for an absent value', function (Column $column): void {
    Storage::fake('public');

    expect(dtRenderColumn($column, null))->toContain('-');
})->with([
    'badge'    => [fn () => BadgeColumn::make('t')],
    'color'    => [fn () => ColorColumn::make('t')],
    'currency' => [fn () => CurrencyColumn::make('t')],
    'date'     => [fn () => DateColumn::make('t')],
    'icon'     => [fn () => IconColumn::make('t')],
    'image'    => [fn () => ImageColumn::make('t')],
    'number'   => [fn () => NumberColumn::make('t')],
    'progress' => [fn () => ProgressColumn::make('t')],
    'rating'   => [fn () => RatingColumn::make('t')],
    'tags'     => [fn () => TagsColumn::make('t')],
    'text'     => [fn () => TextColumn::make('t')],
]);

it('honours a custom placeholder everywhere', function (): void {
    expect(dtRenderColumn(TextColumn::make('t')->emptyValue('not set'), null))->toContain('not set')
        ->and(dtRenderColumn(NumberColumn::make('t')->emptyValue('not set'), null))->toContain('not set')
        ->and(dtRenderColumn(DateColumn::make('t')->emptyValue('not set'), null))->toContain('not set')
        ->and(dtRenderColumn(TagsColumn::make('t')->emptyValue('not set'), []))->toContain('not set');
});

it('keeps the dt-* class names the host stylesheet depends on', function (): void {
    Storage::fake('public');

    expect(dtRenderColumn(BadgeColumn::make('t'), 'x'))->toContain('dt-badge dt-badge--secondary')
        ->and(dtRenderColumn(BadgeColumn::make('t')->pill(), 'x'))->toContain('dt-badge--pill')
        ->and(dtRenderColumn(CountColumn::make('t'), 3))->toContain('dt-badge dt-badge--secondary')
        ->and(dtRenderColumn(ColorColumn::make('t'), '#abc'))->toContain('dt-swatch dt-swatch--square')
        ->and(dtRenderColumn(ColorColumn::make('t')->circular(), '#abc'))->toContain('dt-swatch--circle')
        ->and(dtRenderColumn(TextColumn::make('t'), 'x'))->toContain('dt-nowrap')
        ->and(dtRenderColumn(TextColumn::make('t')->wrap(), 'x'))->not->toContain('dt-nowrap')
        ->and(dtRenderColumn(ProgressColumn::make('t'), 40))->toContain('dt-progress__bar dt-progress__bar--primary')
        ->and(dtRenderColumn(ProgressColumn::make('t')->striped()->animated(), 40))
        ->toContain('dt-progress__bar--striped')->toContain('dt-progress__bar--animated')
        ->and(dtRenderColumn(TagsColumn::make('t'), ['a']))->toContain('dt-tags')
        ->and(dtRenderColumn(ToggleColumn::make('t'), true))->toContain('dt-switch')
        ->and(dtRenderColumn(ImageColumn::make('t')->circular(), 'a.png'))->toContain('dt-img dt-img--circle')
        ->and(dtRenderColumn(ImageColumn::make('t')->rounded(), 'a.png'))->toContain('dt-img dt-img--rounded')
        ->and(dtRenderColumn(AvatarColumn::make('t'), null))->toContain('dt-avatar')
        ->and(dtRenderColumn(BooleanColumn::make('t')->icons(false), true))->toContain('dt-badge dt-badge--success');
});

it('always pairs target=_blank with rel=noopener noreferrer', function (): void {
    $row = ['title' => 'Acme', 'website' => 'https://example.test'];

    $text = dtRenderColumn(TextColumn::make('title')->url('https://example.test')->openInNewTab(), 'Acme', $row);
    $link = dtRenderColumn(LinkColumn::make('title')->hrefAttribute('website')->newTab(), 'Acme', $row);

    foreach ([$text, $link] as $html) {
        expect($html)->toContain('target="_blank"')->toContain('rel="noopener noreferrer"');
    }
});

// ── per-type rendering details ───────────────────────────────────────────────

it('renders a rating as decorative stars with one accessible name', function (): void {
    $html = dtRenderColumn(RatingColumn::make('score')->label('Score'), 4);

    expect($html)
        ->toContain('role="img"')
        ->toContain('aria-label="Score: 4.0 / 5"')
        ->toContain('aria-hidden="true"')
        ->toContain('4.0');

    expect(dtRenderColumn(RatingColumn::make('score')->showValue(false), 4))->not->toContain('>4.0<');
    expect(dtRenderColumn(RatingColumn::make('score')->emptyLabel('Not rated'), null))->toContain('Not rated');
});

it('renders a date, not today, for an empty or broken value', function (): void {
    $today = Carbon::now()->format('d M Y');

    expect(dtRenderColumn(DateColumn::make('d'), ''))->toContain('-')->not->toContain($today)
        ->and(dtRenderColumn(DateColumn::make('d'), 'N/A'))->toContain('-')->not->toContain($today)
        ->and(dtRenderColumn(DateColumn::make('d'), '2026-08-20'))->toContain('20 Aug 2026');
});

it('puts the absolute date in the title under diffForHumans', function (): void {
    $html = dtRenderColumn(DateColumn::make('d')->diffForHumans(), '2020-01-02');

    expect($html)->toContain('title="02 Jan 2020"')->toContain('ago');
});

it('renders the +N overflow badge for a limited tag list', function (): void {
    expect(dtRenderColumn(TagsColumn::make('t')->limit(2), ['a', 'b', 'c', 'd']))->toContain('+2')
        ->and(dtRenderColumn(TagsColumn::make('t')->limit(2)->showRemaining(false), ['a', 'b', 'c', 'd']))->not->toContain('+2')
        ->and(dtRenderColumn(TagsColumn::make('t')->limit(4), ['a', 'b']))->not->toContain('+');
});

it('renders an avatar fallback without an inline event handler', function (): void {
    Storage::fake('public');
    $row = ['title' => 'Ada Lovelace'];

    $html = dtRenderColumn(AvatarColumn::make('title'), 'avatars/1.png', $row);

    expect($html)->not->toContain('onerror=')
        ->toContain('x-on:error')
        ->toContain('AL');
});

it('renders nothing rather than exploding for a view column with no view', function (): void {
    expect(trim(dtRenderColumn(ViewColumn::make('actions'), 'x')))->toBe('')
        ->and(dtRenderColumn(ViewColumn::make('actions')->view('dt-fixture-cell'), 'hello'))->toContain('hello');
});

it('renders a toggle input that is disabled and inert when the row says so', function (): void {
    $enabled = dtRenderColumn(ToggleColumn::make('is_active'), true, ['id' => 1]);
    $disabled = dtRenderColumn(
        ToggleColumn::make('is_active')->disabledUsing(fn (): bool => true),
        true,
        ['id' => 1],
    );

    expect($enabled)->toContain('wire:click="toggleIsActive(1)"')->toContain('checked')
        ->and($disabled)->toContain('disabled')->not->toContain('wire:click');
});

it('gives the toggle, swatch and progress bar an accessible name', function (): void {
    expect(dtRenderColumn(ToggleColumn::make('is_active')->label('Active'), true, ['id' => 1]))
        ->toContain('aria-label="Active: Active"')
        ->and(dtRenderColumn(ColorColumn::make('brand')->label('Brand'), '#abc'))
        ->toContain('aria-label="Brand: #ABC"')
        ->and(dtRenderColumn(ProgressColumn::make('done')->label('Done'), 50))
        ->toContain('aria-label="Done"')
        ->and(dtRenderColumn(IconColumn::make('state')->label('State'), null))
        ->toContain('-');
});

// ── end to end (the A4-03 repro) ─────────────────────────────────────────────

it('renders a whole table of enum, array, boolean, date and collection columns', function (): void {
    CastPost::forceCreate([
        'title'        => 'Hello world',
        'status'       => PostStatus::Published,
        'category'     => ['php', 'laravel'],
        'priority'     => 'high',
        'views'        => 3,
        'is_published' => true,
    ]);

    $component = Livewire::test(CastPostsTable::class)
        ->assertOk()
        ->assertSee('Hello world')
        ->assertSee('published')
        ->assertSee('php, laravel');

    expect($component->html())
        ->toContain('dt-badge--success')   // the enum reached the colors() map
        ->toContain('High')               // pure-enum accessor
        ->toContain('livewire');          // Collection accessor through TagsColumn
});

it('starts an inline edit on an enum column without a fatal', function (): void {
    $post = CastPost::forceCreate([
        'title'  => 'Editable',
        'status' => PostStatus::Draft,
    ]);

    Livewire::test(CastPostsTable::class)
        ->call('startEditing', $post->getKey(), 'status', 'draft')
        ->assertOk()
        ->assertHasNoErrors();
});
